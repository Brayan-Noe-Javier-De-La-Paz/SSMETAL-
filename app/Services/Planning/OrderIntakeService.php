<?php

namespace App\Services\Planning;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\DocumentCode;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class OrderIntakeService
{
    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly AttachmentService $attachments,
        private readonly OrderIntakeValidator $validator,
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

        $poMode = (string) ($payload['modo_compra'] ?? (! empty($payload['orden_compra_id']) ? 'existente' : 'nueva'));
        $validated = $this->validator->validateOrderAndPurchase($payload, $poMode);
        $poData = $validated['po'];
        $data = $validated['order'];
        $flow = $validated['flow'];
        $kind = $validated['kind'];
        $routeFlow = $kind === 'modelo' ? 'solo_modelo' : 'completa';

        $exceptionReason = $this->validator->guardEvidenceRule($data, $flow, $evidenceFile);

        return DB::transaction(function () use (
            $data,
            $poData,
            $user,
            $flow,
            $kind,
            $routeFlow,
            $evidenceFile,
            $clientDrawingFile,
            $exceptionReason,
        ): Order {
            $po = $poData !== null
                ? $this->persistPurchaseOrder($poData, $user)
                : PurchaseOrder::query()->findOrFail($data['orden_compra_id']);

            $modelId = $data['modelo_almacen_id'] ?? null;
            if ($flow === 'con_modelo' && $modelId === null && ! empty($data['nuevo_modelo_codigo'])) {
                $modelId = $this->createModelDuringIntake($data, $po, $user)->id;
            }

            $schedule = $this->isoWeekFields($data['fecha_semana'] ?? null);
            $statusCode = $flow === 'sin_modelo' ? 'modelo_pendiente' : 'pendiente';
            $statusId = ProcessStatus::query()->where('codigo', $statusCode)->value('id')
                ?? ProcessStatus::query()->orderBy('posicion')->value('id');

            $qty = (int) $data['cantidad'];
            $unitKg = $kind === 'modelo' ? (float) ($data['peso_unitario_kg'] ?? 0) : (float) $data['peso_unitario_kg'];
            $now = now();

            $order = Order::create([
                'codigo' => DocumentCode::next($po->empresa_id, $kind === 'modelo' ? 'PM' : 'PF'),
                'orden_compra_id' => $po->id,
                'producto_id' => (int) $data['producto_id'],
                'material_id' => (int) $data['material_id'],
                'nivel_fundicion_id' => $kind === 'modelo' ? null : ($data['nivel_fundicion_id'] ?? null),
                'estado_proceso_id' => $statusId,
                'modelo_almacen_id' => $modelId,
                'flujo_entrada' => $flow,
                'ruta_flujo' => $routeFlow,
                'tipo_pedido' => $kind,
                'cantidad' => $qty,
                'cantidad_pendiente' => $qty,
                'peso_unitario_kg' => $unitKg,
                'peso_por_fundir_kg' => round($qty * $unitKg, 3),
                'requiere_maquinado' => $kind === 'modelo' ? false : (bool) ($data['requiere_maquinado'] ?? false),
                'modelo_recibido' => $flow === 'con_modelo',
                'observaciones' => $data['observaciones'] ?? null,
                'medidas_bosquejo' => $this->validator->nullableTrim($data['medidas_bosquejo'] ?? null),
                'acreditacion_visual_notas' => $this->validator->nullableTrim($data['acreditacion_visual_notas'] ?? null),
                'excepcion_evidencia_motivo' => $exceptionReason,
                'excepcion_evidencia_usuario_id' => $exceptionReason !== null ? $user->id : null,
                'excepcion_evidencia_en' => $exceptionReason !== null ? $now : null,
            ] + $schedule);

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

            if ($exceptionReason !== null) {
                AuditLog::create([
                    'usuario_id' => $user->id,
                    'accion' => 'pedido.excepcion_evidencia',
                    'entidad' => 'pedidos',
                    'entidad_id' => $order->id,
                    'detalles' => [
                        'codigo' => $order->codigo,
                        'flujo' => $flow,
                        'motivo' => $exceptionReason,
                        'usuario' => $user->nombre,
                        'en' => $now->toIso8601String(),
                    ],
                ]);
            }

            $this->initializeChecklist($order, $flow, $routeFlow, $modelId !== null, $user, $evidenceFile !== null, $exceptionReason, $data['cotizacion_modelo'] ?? null);

            if ($flow === 'sin_modelo' && $kind === 'fundicion') {
                $this->createSiblingModelOrder($order, $po, $schedule, $user, $data['cotizacion_modelo'] ?? null);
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
                    'modelo_almacen_id' => $modelId,
                ],
            ]);

            return $order->load(['purchaseOrder.company', 'purchaseOrder.client', 'product', 'material', 'warehouseModel', 'childModelOrder']);
        }, 3);
    }

    public function assignWeek(int $orderId, ?string $anyDateInWeek, User $user): Order
    {
        abort_unless($user->canManage(), 403);

        return DB::transaction(function () use ($orderId, $anyDateInWeek, $user): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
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

    /** @param array<string, mixed> $data */
    private function createModelDuringIntake(array $data, PurchaseOrder $po, User $user): WarehouseModel
    {
        $model = WarehouseModel::create([
            'codigo_interno' => trim((string) $data['nuevo_modelo_codigo']),
            'nombre' => trim((string) $data['nuevo_modelo_nombre']),
            'cliente_id' => $po->cliente_id,
            'producto_id' => (int) $data['producto_id'],
            'propiedad' => 'cliente',
            'estado' => 'en_resguardo',
            'zona' => $data['nuevo_modelo_zona'] ?? null,
            'estante' => $data['nuevo_modelo_estante'] ?? null,
            'repisa' => $data['nuevo_modelo_repisa'] ?? null,
        ]);

        $loc = implode(' / ', array_filter([$model->zona, $model->estante, $model->repisa]));
        $model->movements()->create([
            'usuario_id' => $user->id,
            'tipo' => 'ingreso',
            'ubicacion_nueva' => $loc ?: null,
            'notas' => 'Alta directa desde recepción de pedido con modelo',
        ]);

        return $model;
    }

    private function initializeChecklist(
        Order $order,
        string $flow,
        string $routeFlow,
        bool $hasWarehouseModel,
        User $user,
        bool $hasFile,
        ?string $exceptionReason,
        ?string $quote,
    ): void {
        $this->checklist->ensureForOrder($order);

        $step1Note = $exceptionReason !== null
            ? "Alta con excepción: {$exceptionReason}"
            : ($flow === 'sin_modelo'
                ? ($hasFile ? 'Dibujo/bosquejo adjunto' : 'Medidas de bosquejo capturadas').($quote ? " · {$quote}" : '')
                : ($hasFile ? 'Acreditación visual adjunta' : 'Modelo existente vinculado'));

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->where('numero', 1)
            ->update([
                'estado' => 'completado',
                'responsable_id' => $user->id,
                'completado_en' => now(),
                'notas' => trim($step1Note),
            ]);

        if ($flow === 'sin_modelo') {
            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 2)
                ->update([
                    'estado' => 'en_curso',
                    'responsable_id' => $user->id,
                    'notas' => $quote ? trim($quote) : 'Fabricación de modelo a partir de dibujo/medidas',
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
            ->where('numero', 3)
            ->update([
                'estado' => $hasWarehouseModel ? 'completado' : 'omitido',
                'responsable_id' => $user->id,
                'completado_en' => $hasWarehouseModel ? now() : null,
                'notas' => $hasWarehouseModel ? 'Modelo vinculado al alta' : 'Ingreso directo por acreditación visual',
            ]);

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->where('numero', 4)
            ->update([
                'estado' => 'en_curso',
                'responsable_id' => $user->id,
                'notas' => 'Acreditación visual lista para inspección de Calidad',
            ]);
    }

    /** @param array<string, mixed> $schedule */
    private function createSiblingModelOrder(Order $parent, PurchaseOrder $po, array $schedule, User $user, ?string $quote): void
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
            'medidas_bosquejo' => $parent->medidas_bosquejo,
            'observaciones' => trim("Suborden automática de modelo para {$parent->codigo}".($quote ? " · {$quote}" : '')),
        ] + $schedule);

        $this->checklist->ensureForOrder($sibling);
        ProcessChecklistStep::query()
            ->where('pedido_id', $sibling->id)
            ->where('numero', 1)
            ->update(['estado' => 'completado', 'responsable_id' => $user->id, 'completado_en' => now()]);
        ProcessChecklistStep::query()
            ->where('pedido_id', $sibling->id)
            ->where('numero', 2)
            ->update(['estado' => 'en_curso', 'responsable_id' => $user->id]);
        ProcessChecklistStep::query()
            ->where('pedido_id', $sibling->id)
            ->whereBetween('numero', [5, 13])
            ->update([
                'estado' => 'omitido',
                'responsable_id' => $user->id,
                'notas' => 'Ruta corta (Suborden PM): concluye al liberar Calidad',
            ]);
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
