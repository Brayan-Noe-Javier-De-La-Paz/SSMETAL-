<?php

namespace App\Services\Planning;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\DocumentCode;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Reports\PdfExportService;
use App\Support\Ui\NavBadges;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderIntakeService
{
    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly AttachmentService $attachments,
        private readonly OrderIntakeValidator $validator,
        private readonly PdfExportService $pdf,
    ) {}

    /** @param array<string, mixed> $payload */
    public function createPurchaseOrder(array $payload, User $user): PurchaseOrder
    {
        abort_unless($user->canManage(), 403);

        $data = $this->validator->validatePurchaseData($payload, '', false);

        return DB::transaction(fn (): PurchaseOrder => $this->persistPurchaseOrder($data, $user), 3);
    }

    /** @param array<string, mixed> $payload */
    public function createOrderWithFlow(
        array $payload,
        User $user,
        ?UploadedFile $evidenceFile = null,
        ?UploadedFile $clientDrawingFile = null,
    ): Order {
        abort_unless($user->canManage(), 403);

        if (! $user->canViewFinancials()) {
            $payload['tipo_pago'] = null;
            $payload['monto_total'] = null;
            $payload['monto_anticipo'] = null;
            $payload['fecha_proximo_pago'] = null;
        }

        $poMode = (string) ($payload['modo_compra'] ?? (! empty($payload['orden_compra_id']) ? 'existente' : 'nueva'));
        $validated = $this->validator->validateOrderAndPurchase($payload, $poMode);
        $poData = $validated['po'];
        $data = $validated['order'];
        $flow = $validated['flow'];
        $kind = $validated['kind'];
        $routeFlow = $kind === 'modelo' ? 'solo_modelo' : 'completa';

        $order = DB::transaction(function () use (
            $data,
            $poData,
            $user,
            $flow,
            $kind,
            $routeFlow,
            $evidenceFile,
            $clientDrawingFile,
        ): Order {
            $po = $poData !== null
                ? $this->persistPurchaseOrder($poData, $user)
                : PurchaseOrder::query()->findOrFail($data['orden_compra_id']);

            if ($this->validator->nullableTrim($po->numero_interno) === null) {
                throw ValidationException::withMessages([
                    'orden_compra_id' => 'La orden de compra seleccionada no tiene OC Interna registrada.',
                ]);
            }

            $statusCode = $flow === 'sin_modelo' ? 'modelo_pendiente' : 'pendiente';
            $statusId = ProcessStatus::query()->where('codigo', $statusCode)->value('id')
                ?? ProcessStatus::query()->orderBy('posicion')->value('id');

            $qty = (int) $data['cantidad'];
            $unitKg = $kind === 'modelo' ? (float) ($data['peso_unitario_kg'] ?? 0) : (float) $data['peso_unitario_kg'];
            $now = now();

            $hasDrawing = $flow === 'sin_modelo' ? ($evidenceFile !== null) : ($clientDrawingFile !== null);
            $hasPhoto = $flow === 'con_modelo' && $evidenceFile !== null;

            $drawingState = $hasDrawing ? 'acreditado' : 'pendiente';
            $modelState = match (true) {
                $flow === 'sin_modelo' && $hasDrawing => 'en_fabricacion',
                $flow === 'con_modelo' && $hasPhoto => 'acreditado',
                default => 'pendiente',
            };
            $modelOrigin = $flow === 'con_modelo' ? 'cliente' : 'fabricacion_interna';
            $paymentFields = $this->resolvePaymentFields($data);

            $order = Order::create([
                'codigo' => DocumentCode::next($po->empresa_id, $kind === 'modelo' ? 'PM' : 'PF'),
                'orden_compra_id' => $po->id,
                'producto_id' => (int) $data['producto_id'],
                'material_id' => (int) $data['material_id'],
                'nivel_fundicion_id' => $kind === 'modelo' ? null : ($data['nivel_fundicion_id'] ?? null),
                'estado_proceso_id' => $statusId,
                'modelo_almacen_id' => null,
                'flujo_entrada' => $flow,
                'ruta_flujo' => $routeFlow,
                'es_proyecto_nuevo' => (bool) ($data['es_proyecto_nuevo'] ?? false),
                'tipo_pedido' => $kind,
                'cantidad' => $qty,
                'cantidad_pendiente' => $qty,
                'peso_unitario_kg' => $unitKg,
                'peso_por_fundir_kg' => round($qty * $unitKg, 3),
                'requiere_maquinado' => $kind === 'modelo' ? false : (bool) ($data['requiere_maquinado'] ?? false),
                'modelo_recibido' => false,
                'dibujo_estado' => $drawingState,
                'dibujo_acreditado_en' => $hasDrawing ? $now : null,
                'dibujo_acreditado_por' => $hasDrawing ? $user->id : null,
                'modelo_estado' => $modelState,
                'modelo_origen' => $modelOrigin,
                'modelo_acreditado_en' => $hasPhoto ? $now : null,
                'observaciones' => $data['observaciones'] ?? null,
                'tipo_pago' => $paymentFields['tipo_pago'],
                'monto_total' => $paymentFields['monto_total'],
                'monto_anticipo' => $paymentFields['monto_anticipo'],
                'saldo_pendiente' => $paymentFields['saldo_pendiente'],
                'fecha_proximo_pago' => $paymentFields['fecha_proximo_pago'],
                'medidas_bosquejo' => $this->validator->nullableTrim($data['medidas_bosquejo'] ?? null),
                'acreditacion_visual_notas' => $this->validator->nullableTrim($data['acreditacion_visual_notas'] ?? null),
            ]);

            if ($evidenceFile !== null) {
                $category = $flow === 'sin_modelo' ? 'dibujo_bosquejo' : 'acreditacion_visual';
                $notes = $flow === 'sin_modelo' ? $order->medidas_bosquejo : $order->acreditacion_visual_notas;
                $this->attachments->store($evidenceFile, Order::class, $order->id, $category, $user, $notes);
            }

            if ($flow === 'con_modelo' && $clientDrawingFile !== null) {
                $this->attachments->store(
                    $clientDrawingFile,
                    Order::class,
                    $order->id,
                    'plano',
                    $user,
                    'Dibujo de respaldo entregado por el cliente',
                );
            }

            $this->initializeChecklist(
                $order,
                $flow,
                $routeFlow,
                $hasDrawing,
                $hasPhoto,
                $user,
                $data['cotizacion_modelo'] ?? null,
            );

            if ($flow === 'sin_modelo' && $kind === 'fundicion') {
                $this->createSiblingModelOrder($order, $po, $user, $data['cotizacion_modelo'] ?? null);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.creado_flujo',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'codigo' => $order->codigo,
                    'flujo' => $flow,
                    'ruta_flujo' => $routeFlow,
                    'oc_interna' => $po->numero_interno,
                ],
            ]);

            return $order->load([
                'purchaseOrder.company',
                'purchaseOrder.client',
                'product',
                'material',
                'castingLevel',
                'childModelOrder',
            ]);
        }, 3);

        // Generación del PDF fuera de la transacción de BD para no retener locks.
        $this->generateInternalPurchaseOrderPdf($order, $user);
        NavBadges::flush();

        return $order;
    }

    public function assignWeek(int $orderId, ?string $anyDateInWeek, User $user): Order
    {
        abort_unless($user->canManage(), 403);

        return DB::transaction(function () use ($orderId, $anyDateInWeek, $user): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            $isAssigning = $anyDateInWeek !== null && trim($anyDateInWeek) !== '';
            if ($isAssigning && $order->tipo_pedido === 'fundicion' && ! $order->hasCompletedProcessSheet()) {
                throw ValidationException::withMessages([
                    'programacion' => 'No se puede planear este pedido hasta que Ingeniería complete la Hoja de Proceso.',
                ]);
            }

            $schedule = $this->isoWeekFields($anyDateInWeek);
            $order->update($schedule);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.programacion_actualizada',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => $schedule,
            ]);

            return $order->refresh();
        }, 3);
    }

    private function generateInternalPurchaseOrderPdf(Order $order, User $user): void
    {
        $rawPo = $order->purchaseOrder?->numero_interno ?: $order->codigo;
        $safePo = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $rawPo) ?: $order->codigo;
        $pdfBytes = $this->pdf->internalPurchaseOrder($order)->output();

        $this->attachments->storeBinary(
            $pdfBytes,
            "OC_Interna_{$safePo}_{$order->codigo}.pdf",
            'pdf',
            'application/pdf',
            Order::class,
            $order->id,
            'orden_compra_interna',
            $user,
            'Respaldo automático de Orden de Compra Interna',
        );
    }

    /** @param array<string, mixed> $data */
    private function persistPurchaseOrder(array $data, User $user): PurchaseOrder
    {
        $po = PurchaseOrder::create($data);

        AuditLog::create([
            'usuario_id' => $user->id,
            'accion' => 'compra.creada',
            'entidad' => 'ordenes_compra',
            'entidad_id' => $po->id,
            'detalles' => ['interno' => $po->numero_interno, 'externo' => $po->numero_externo],
        ]);

        return $po;
    }

    private function initializeChecklist(
        Order $order,
        string $flow,
        string $routeFlow,
        bool $hasDrawing,
        bool $hasPhoto,
        User $user,
        ?string $quote,
    ): void {
        $this->checklist->ensureForOrder($order);

        $step1Note = $flow === 'sin_modelo'
            ? ($hasDrawing ? 'Dibujo acreditado en alta' : 'Alta registrada · Dibujo pendiente en Flujo de modelos').($quote ? " · {$quote}" : '')
            : ($hasPhoto ? 'Foto física del modelo adjunta' : 'Alta registrada · Foto de modelo pendiente en Flujo de modelos');

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->where('numero', 1)
            ->update([
                'estado' => 'completado',
                'responsable_id' => $user->id,
                'completado_en' => now(),
                'notas' => trim($step1Note),
            ]);

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->where('numero', 3)
            ->update([
                'estado' => 'omitido',
                'responsable_id' => $user->id,
                'notas' => 'Almacén de modelos desacoplado del flujo principal',
            ]);

        if ($flow === 'sin_modelo') {
            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 2)
                ->update([
                    'estado' => $hasDrawing ? 'en_curso' : 'pendiente',
                    'responsable_id' => $user->id,
                    'notas' => $hasDrawing
                        ? ($quote ? trim($quote) : 'Fabricación de modelo con dibujo acreditado')
                        : 'Esperando acreditación de dibujo antes de fabricar modelo',
                ]);

            if ($routeFlow === 'solo_modelo') {
                ProcessChecklistStep::query()
                    ->where('pedido_id', $order->id)
                    ->whereBetween('numero', [5, 13])
                    ->update([
                        'estado' => 'omitido',
                        'responsable_id' => $user->id,
                        'notas' => 'Ruta corta (Solo Modelo): el flujo concluye al liberar Calidad',
                    ]);
            }

            return;
        }

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->where('numero', 2)
            ->update(['estado' => 'omitido', 'responsable_id' => $user->id, 'notas' => 'Cliente aporta modelo']);

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->where('numero', 4)
            ->update([
                'estado' => $hasPhoto ? 'en_curso' : 'pendiente',
                'responsable_id' => $user->id,
                'notas' => $hasPhoto
                    ? 'Acreditación visual lista para inspección de Calidad'
                    : 'Pendiente subir foto del modelo físico en Flujo de modelos',
            ]);
    }

    private function createSiblingModelOrder(Order $parent, PurchaseOrder $po, User $user, ?string $quote): void
    {
        $moldingStatusId = ProcessStatus::query()->where('codigo', 'moldeo')->value('id') ?? $parent->estado_proceso_id;

        $sibling = Order::create([
            'codigo' => DocumentCode::next($po->empresa_id, 'PM'),
            'orden_compra_id' => $po->id,
            'pedido_padre_id' => $parent->id,
            'producto_id' => $parent->producto_id,
            'material_id' => $parent->material_id,
            'estado_proceso_id' => $moldingStatusId,
            'flujo_entrada' => 'sin_modelo',
            'ruta_flujo' => 'solo_modelo',
            'tipo_pedido' => 'modelo',
            'cantidad' => 1,
            'cantidad_pendiente' => 1,
            'peso_unitario_kg' => 0,
            'peso_por_fundir_kg' => 0,
            'requiere_maquinado' => false,
            'modelo_recibido' => false,
            'dibujo_estado' => $parent->dibujo_estado,
            'dibujo_acreditado_en' => $parent->dibujo_acreditado_en,
            'dibujo_acreditado_por' => $parent->dibujo_acreditado_por,
            'modelo_estado' => $parent->modelo_estado,
            'modelo_origen' => $parent->modelo_origen,
            'medidas_bosquejo' => $parent->medidas_bosquejo,
            'observaciones' => trim("Suborden automática de modelo para {$parent->codigo}".($quote ? " · {$quote}" : '')),
        ]);

        $this->checklist->ensureForOrder($sibling);
        ProcessChecklistStep::query()
            ->where('pedido_id', $sibling->id)
            ->where('numero', 1)
            ->update(['estado' => 'completado', 'responsable_id' => $user->id, 'completado_en' => now()]);
        ProcessChecklistStep::query()
            ->where('pedido_id', $sibling->id)
            ->where('numero', 2)
            ->update(['estado' => $parent->hasAccreditedDrawing() ? 'en_curso' : 'pendiente', 'responsable_id' => $user->id]);
        ProcessChecklistStep::query()
            ->where('pedido_id', $sibling->id)
            ->where('numero', 3)
            ->update(['estado' => 'omitido', 'responsable_id' => $user->id, 'notas' => 'Almacén desacoplado']);
        ProcessChecklistStep::query()
            ->where('pedido_id', $sibling->id)
            ->whereBetween('numero', [5, 13])
            ->update([
                'estado' => 'omitido',
                'responsable_id' => $user->id,
                'notas' => 'Ruta corta (Suborden PM): concluye al liberar Calidad',
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{tipo_pago: string|null, monto_total: float|null, monto_anticipo: float|null, saldo_pendiente: float|null, fecha_proximo_pago: string|null}
     */
    private function resolvePaymentFields(array $data): array
    {
        $type = $this->validator->nullableTrim(is_string($data['tipo_pago'] ?? null) ? $data['tipo_pago'] : null);
        if ($type === null) {
            return [
                'tipo_pago' => null,
                'monto_total' => null,
                'monto_anticipo' => null,
                'saldo_pendiente' => null,
                'fecha_proximo_pago' => null,
            ];
        }

        $total = round((float) ($data['monto_total'] ?? 0), 2);

        if ($type === 'contado') {
            return [
                'tipo_pago' => $type,
                'monto_total' => $total,
                'monto_anticipo' => $total,
                'saldo_pendiente' => 0.00,
                'fecha_proximo_pago' => null,
            ];
        }

        if ($type === 'sin_anticipo') {
            return [
                'tipo_pago' => $type,
                'monto_total' => $total,
                'monto_anticipo' => 0.00,
                'saldo_pendiente' => $total,
                'fecha_proximo_pago' => $data['fecha_proximo_pago'] ?? null,
            ];
        }

        $deposit = round((float) ($data['monto_anticipo'] ?? 0), 2);
        $balance = round(max(0, $total - $deposit), 2);

        return [
            'tipo_pago' => $type,
            'monto_total' => $total,
            'monto_anticipo' => $deposit,
            'saldo_pendiente' => $balance,
            'fecha_proximo_pago' => $balance > 0 ? ($data['fecha_proximo_pago'] ?? null) : null,
        ];
    }

    /** @return array{anio_programacion: int|null, semana_programacion: int|null, inicio_programacion: string|null, fin_programacion: string|null} */
    private function isoWeekFields(?string $anyDate): array
    {
        if ($anyDate === null || trim($anyDate) === '') {
            return [
                'anio_programacion' => null,
                'semana_programacion' => null,
                'inicio_programacion' => null,
                'fin_programacion' => null,
            ];
        }

        $start = CarbonImmutable::parse($anyDate)->startOfWeek();

        return [
            'anio_programacion' => $start->isoWeekYear(),
            'semana_programacion' => $start->isoWeek(),
            'inicio_programacion' => $start->toDateString(),
            'fin_programacion' => $start->endOfWeek()->toDateString(),
        ];
    }
}
