<?php

namespace App\Services\Orders;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\ValidationForm;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\ValidationFormService;
use App\Services\Reports\PdfExportService;
use App\Support\Ui\NavBadges;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Edita datos comerciales y técnicos básicos de pedidos ya generados y permite reemplazar su OC interna.
 */
class OrderEditService
{
    public const INTERNAL_PO_CATEGORY = 'orden_compra_interna';

    public const EDITABLE_DRAWING_CATEGORIES = ['dibujo_modelo', 'plano', 'acreditacion_visual', 'foto_modelo'];

    public const STAGE_INITIAL = 'initial';

    public const STAGE_VALIDATION_ADVANCED = 'validation_advanced';

    public const STAGE_PROCESS_SHEET_LOCKED = 'process_sheet_locked';

    public function __construct(
        private readonly AttachmentService $attachments,
        private readonly PdfExportService $pdf,
        private readonly ChecklistService $checklist,
        private readonly ValidationFormService $validationForms,
    ) {}

    /**
     * Determina el nivel de restricción de edición según el avance real del pedido:
     * - initial: antes de valoración en Ingeniería/Calidad (edición libre).
     * - validation_advanced: ya pasó por Ingeniería o Calidad pero aún no llega a Hoja de proceso (pregunta impacto menor vs pesado con reversión).
     * - process_sheet_locked: ya avanzó hasta Hoja de proceso o posterior (bloquea documentos y cambios técnicos pesados).
     */
    public function editStageFor(Order $order): string
    {
        if ($this->hasReachedProcessSheet($order)) {
            return self::STAGE_PROCESS_SHEET_LOCKED;
        }

        if ($this->hasAdvancedValidation($order)) {
            return self::STAGE_VALIDATION_ADVANCED;
        }

        return self::STAGE_INITIAL;
    }

    public function hasReachedProcessSheet(Order $order): bool
    {
        if ($order->hoja_proceso_generada_en !== null) {
            return true;
        }

        if (is_array($order->hoja_proceso_datos) && count(array_filter($order->hoja_proceso_datos, static fn ($v): bool => is_string($v) && trim($v) !== '')) > 0) {
            return true;
        }

        if ($order->workOrders()->exists()) {
            return true;
        }

        $hasSheetAttachment = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->where('categoria', 'hoja_proceso')
            ->exists();
        if ($hasSheetAttachment) {
            return true;
        }

        $steps = $order->relationLoaded('checklistSteps')
            ? $order->checklistSteps
            : $order->checklistSteps()->get(['numero', 'estado']);

        $step5 = $steps->firstWhere('numero', 5);
        if ($step5?->estado === 'completado') {
            return true;
        }

        return $steps->contains(static fn ($s): bool => (int) $s->numero >= 6 && in_array($s->estado, ['en_curso', 'completado'], true));
    }

    public function hasAdvancedValidation(Order $order): bool
    {
        if ($order->hasEngineeringModelRelease() || $order->modelo_estado === 'liberado') {
            return true;
        }

        $steps = $order->relationLoaded('checklistSteps')
            ? $order->checklistSteps
            : $order->checklistSteps()->get(['numero', 'estado']);

        if ($steps->firstWhere('numero', 4)?->estado === 'completado') {
            return true;
        }

        return ValidationForm::query()
            ->where('pedido_id', $order->id)
            ->whereIn('tipo_formato', ValidationFormService::CYCLE_SCOPED_TYPES)
            ->where('estatus', '!=', 'revertido')
            ->exists();
    }

    /**
     * Construye la línea del tiempo exacta del avance del pedido para mostrarla en la alerta de Editar pedidos,
     * marcando hasta dónde llegó este pedido y el límite a partir del cual se bloquean cambios documentales.
     *
     * @return array{
     *     alert_badge: string,
     *     alert_title: string,
     *     department_label: string,
     *     current_label: string,
     *     current_index: int,
     *     is_locked: bool,
     *     steps: list<array{key: string, label: string, state: string, is_limit: bool}>
     * }
     */
    public function editTimelineFor(Order $order): array
    {
        $steps = $order->relationLoaded('checklistSteps')
            ? $order->checklistSteps
            : $order->checklistSteps()->get(['numero', 'estado']);

        $step4 = $steps->firstWhere('numero', 4)?->estado ?? 'pendiente';
        $step5 = $steps->firstWhere('numero', 5)?->estado ?? 'pendiente';
        $hasProd = $order->workOrders()->exists()
            || $steps->contains(static fn ($s): bool => (int) $s->numero >= 6 && in_array($s->estado, ['en_curso', 'completado'], true));

        $hasSheet = $this->hasReachedProcessSheet($order);
        $qualityReleased = $step4 === 'completado' || $order->modelo_estado === 'liberado';
        $engReleased = $order->hasEngineeringModelRelease() || $qualityReleased;

        $hasCclForm = ValidationForm::query()
            ->where('pedido_id', $order->id)
            ->where('tipo_formato', ValidationForm::TYPE_CCL_RDM)
            ->where('estatus', '!=', 'revertido')
            ->exists();
        $hasIngForm = ValidationForm::query()
            ->where('pedido_id', $order->id)
            ->where('tipo_formato', ValidationForm::TYPE_ING_RDM)
            ->where('estatus', '!=', 'revertido')
            ->exists();

        if ($hasProd) {
            $currentIndex = 4;
            $alertBadge = 'Alerta · En Producción';
            $alertTitle = 'Este pedido ya está en Producción';
            $departmentLabel = 'Producción';
            $currentLabel = 'Producción en curso (moldeo, vaciado u OTs iniciadas)';
        } elseif ($hasSheet) {
            $currentIndex = 3;
            $alertBadge = 'Alerta · En Hoja de proceso';
            $alertTitle = 'Este pedido ya está en Hoja de proceso';
            $departmentLabel = 'Hoja de proceso · Ingeniería';
            $currentLabel = $step5 === 'completado' || $order->hoja_proceso_generada_en !== null
                ? 'Hoja de proceso aprobada en Ingeniería'
                : 'Hoja de proceso iniciada en Ingeniería';
        } elseif ($qualityReleased) {
            $currentIndex = 2;
            $alertBadge = 'Alerta · Liberado por Calidad';
            $alertTitle = 'Este pedido ya fue liberado por Control de calidad';
            $departmentLabel = 'Control de calidad (modelo liberado)';
            $currentLabel = 'Modelo liberado por Control de calidad · Previo a Hoja de proceso';
        } elseif ($engReleased) {
            $currentIndex = 2;
            $alertBadge = 'Alerta · En Control de calidad';
            $alertTitle = 'Este pedido ya está en Control de calidad';
            $departmentLabel = 'Control de calidad';
            $currentLabel = $hasCclForm
                ? '2ª Validación en Control de calidad · Formato F-CCL-RDM en curso'
                : '1ª Validación de Ingeniería aprobada · En turno de Control de calidad';
        } elseif ($hasIngForm) {
            $currentIndex = 1;
            $alertBadge = 'Alerta · En Ingeniería';
            $alertTitle = 'Este pedido ya está en Validación de Ingeniería';
            $departmentLabel = 'Validación de Ingeniería';
            $currentLabel = '1ª Validación de Ingeniería · Formato F-ING-RDM iniciado';
        } else {
            $currentIndex = 0;
            $alertBadge = 'Etapa inicial';
            $alertTitle = 'Este pedido está en Flujo de modelos';
            $departmentLabel = 'Flujo de modelos';
            $currentLabel = 'Alta y Flujo de modelos';
        }

        $definitions = [
            ['key' => 'models', 'label' => 'Flujo de modelos', 'is_limit' => false],
            ['key' => 'engineering', 'label' => '1ª Val. Ingeniería', 'is_limit' => false],
            ['key' => 'quality', 'label' => '2ª Val. Calidad', 'is_limit' => false],
            ['key' => 'process_sheet', 'label' => 'Hoja de proceso', 'is_limit' => true],
            ['key' => 'production', 'label' => 'Producción', 'is_limit' => false],
        ];

        $timelineSteps = [];
        foreach ($definitions as $idx => $def) {
            $state = match (true) {
                $idx < $currentIndex => 'done',
                $idx === $currentIndex => 'current',
                default => 'pending',
            };
            $timelineSteps[] = [
                'key' => $def['key'],
                'label' => $def['label'],
                'state' => $state,
                'is_limit' => $def['is_limit'],
            ];
        }

        return [
            'alert_badge' => $alertBadge,
            'alert_title' => $alertTitle,
            'department_label' => $departmentLabel,
            'current_label' => $currentLabel,
            'current_index' => $currentIndex,
            'is_locked' => $hasSheet,
            'steps' => $timelineSteps,
        ];
    }

    /** @param array<string, mixed> $payload */
    public function updateOrder(
        int $orderId,
        array $payload,
        User $user,
        string $impact = 'minor',
        ?string $revertReason = null,
    ): Order {
        abort_unless($user->activo && $user->canEditOrders(), 403);

        $data = Validator::make($payload, [
            'po_numero_interno' => ['required', 'string', 'max:100'],
            'po_numero_cliente' => ['nullable', 'string', 'max:100'],
            'po_fecha_compra' => ['nullable', 'date'],
            'po_fecha_compromiso' => ['nullable', 'date'],
            'po_observaciones' => ['nullable', 'string', 'max:2000'],
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'material_id' => ['required', 'integer', 'exists:materiales,id'],
            'nivel_fundicion_id' => ['nullable', 'integer', 'exists:niveles_fundicion,id'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'peso_unitario_kg' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'requiere_maquinado' => ['required', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'tipo_pago' => ['nullable', 'string', 'max:50'],
            'monto_total' => ['nullable', 'numeric', 'min:0'],
            'monto_anticipo' => ['nullable', 'numeric', 'min:0'],
            'fecha_proximo_pago' => ['nullable', 'date'],
        ], [
            'po_numero_interno.required' => 'El número de OC interna es obligatorio.',
            'cantidad.min' => 'La cantidad debe ser al menos 1 pieza.',
            'peso_unitario_kg.min' => 'El peso unitario no puede ser negativo.',
        ])->validate();

        return DB::transaction(function () use ($orderId, $data, $user, $impact, $revertReason): Order {
            $order = Order::query()->with(['purchaseOrder', 'checklistSteps'])->lockForUpdate()->findOrFail($orderId);
            $stage = $this->editStageFor($order);
            $hasWorkOrders = $order->workOrders()->exists();

            $qty = (int) $data['cantidad'];
            $unitKg = (float) $data['peso_unitario_kg'];

            if ($stage === self::STAGE_PROCESS_SHEET_LOCKED) {
                $newLevel = $order->tipo_pedido === 'modelo'
                    ? null
                    : (! empty($data['nivel_fundicion_id']) ? (int) $data['nivel_fundicion_id'] : $order->nivel_fundicion_id);
                $newMachining = $order->tipo_pedido === 'modelo' ? false : (bool) $data['requiere_maquinado'];

                $changedTechnical = (int) $data['producto_id'] !== (int) $order->producto_id
                    || (int) $data['material_id'] !== (int) $order->material_id
                    || $newLevel !== $order->nivel_fundicion_id
                    || $qty !== (int) $order->cantidad
                    || round($unitKg, 3) !== round((float) $order->peso_unitario_kg, 3)
                    || $newMachining !== (bool) $order->requiere_maquinado;

                if ($changedTechnical) {
                    throw ValidationException::withMessages([
                        'producto_id' => 'Este pedido ya avanzó hasta Hoja de proceso. Solo se permiten modificaciones administrativas menores (observaciones, fechas, OC externa o datos de pago).',
                    ]);
                }
            } elseif ($hasWorkOrders) {
                if ($qty !== (int) $order->cantidad || round($unitKg, 3) !== round((float) $order->peso_unitario_kg, 3)) {
                    throw ValidationException::withMessages([
                        'cantidad' => 'Un pedido con OTs generadas conserva su cantidad y peso unitario.',
                    ]);
                }
            } elseif ($order->tipo_pedido === 'fundicion' && $unitKg <= 0) {
                throw ValidationException::withMessages([
                    'peso_unitario_kg' => 'En pedidos de fundición el peso unitario debe ser mayor a 0.',
                ]);
            }

            $shouldRevert = $impact === 'heavy' && $stage === self::STAGE_VALIDATION_ADVANCED;
            $trimmedReason = trim((string) ($revertReason ?? ''));
            if ($shouldRevert && mb_strlen($trimmedReason) < 5) {
                throw ValidationException::withMessages([
                    'revertReason' => 'Indica el motivo del cambio pesado (mínimo 5 caracteres) para revertir el proceso y dejar trazabilidad en bitácora.',
                ]);
            }

            /** @var PurchaseOrder|null $po */
            $po = $order->purchaseOrder;
            $beforeSnapshot = [
                'oc_interna' => (string) ($po?->numero_interno ?? ''),
                'oc_externa' => (string) ($po?->numero_externo ?? ''),
                'fecha_compra' => $po?->fecha_compra instanceof \DateTimeInterface ? $po->fecha_compra->format('Y-m-d') : (string) ($po?->fecha_compra ?? ''),
                'fecha_compromiso' => $po?->fecha_compromiso instanceof \DateTimeInterface ? $po->fecha_compromiso->format('Y-m-d') : (string) ($po?->fecha_compromiso ?? ''),
                'producto_id' => (int) $order->producto_id,
                'material_id' => (int) $order->material_id,
                'nivel_fundicion_id' => $order->nivel_fundicion_id !== null ? (int) $order->nivel_fundicion_id : null,
                'cantidad' => (int) $order->cantidad,
                'peso_unitario_kg' => round((float) $order->peso_unitario_kg, 3),
                'requiere_maquinado' => (bool) $order->requiere_maquinado,
                'observaciones' => (string) ($order->observaciones ?? ''),
                'tipo_pago' => (string) ($order->tipo_pago ?? ''),
                'monto_total' => $order->monto_total !== null ? round((float) $order->monto_total, 2) : null,
                'monto_anticipo' => $order->monto_anticipo !== null ? round((float) $order->monto_anticipo, 2) : null,
                'fecha_proximo_pago' => $order->fecha_proximo_pago instanceof \DateTimeInterface ? $order->fecha_proximo_pago->format('Y-m-d') : (string) ($order->fecha_proximo_pago ?? ''),
            ];

            if ($po) {
                $po->update([
                    'numero_interno' => trim((string) $data['po_numero_interno']),
                    'numero_externo' => trim((string) ($data['po_numero_cliente'] ?? '')) ?: null,
                    'fecha_compra' => $data['po_fecha_compra'] ?? $po->fecha_compra,
                    'fecha_compromiso' => $data['po_fecha_compromiso'] ?: null,
                ]);
            }

            $obs = trim((string) ($data['observaciones'] ?? ''));
            $updates = [
                'observaciones' => $obs !== '' ? $obs : null,
            ];

            if ($stage !== self::STAGE_PROCESS_SHEET_LOCKED) {
                $updates['producto_id'] = (int) $data['producto_id'];
                $updates['material_id'] = (int) $data['material_id'];
                $updates['nivel_fundicion_id'] = $order->tipo_pedido === 'modelo'
                    ? null
                    : (! empty($data['nivel_fundicion_id']) ? (int) $data['nivel_fundicion_id'] : $order->nivel_fundicion_id);
                $updates['requiere_maquinado'] = $order->tipo_pedido === 'modelo' ? false : (bool) $data['requiere_maquinado'];

                if (! $hasWorkOrders) {
                    $updates['cantidad'] = $qty;
                    $updates['cantidad_pendiente'] = $qty;
                    $updates['peso_unitario_kg'] = $unitKg;
                    $updates['peso_por_fundir_kg'] = round($qty * $unitKg, 3);
                }
            }

            if ($user->canViewFinancials()) {
                $updates['tipo_pago'] = ($data['tipo_pago'] ?? '') !== '' ? $data['tipo_pago'] : null;
                $updates['monto_total'] = isset($data['monto_total']) && $data['monto_total'] !== '' ? (float) $data['monto_total'] : null;
                $updates['monto_anticipo'] = isset($data['monto_anticipo']) && $data['monto_anticipo'] !== '' ? (float) $data['monto_anticipo'] : null;
                $updates['fecha_proximo_pago'] = ! empty($data['fecha_proximo_pago']) ? $data['fecha_proximo_pago'] : null;
            }

            $order->update($updates);

            if ($shouldRevert) {
                $this->revertValidationProcess($order, $user, $trimmedReason);
            }

            $poFresh = $po?->refresh();
            $orderFresh = $order->refresh();
            $afterSnapshot = [
                'oc_interna' => (string) ($poFresh?->numero_interno ?? ''),
                'oc_externa' => (string) ($poFresh?->numero_externo ?? ''),
                'fecha_compra' => $poFresh?->fecha_compra instanceof \DateTimeInterface ? $poFresh->fecha_compra->format('Y-m-d') : (string) ($poFresh?->fecha_compra ?? ''),
                'fecha_compromiso' => $poFresh?->fecha_compromiso instanceof \DateTimeInterface ? $poFresh->fecha_compromiso->format('Y-m-d') : (string) ($poFresh?->fecha_compromiso ?? ''),
                'producto_id' => (int) $orderFresh->producto_id,
                'material_id' => (int) $orderFresh->material_id,
                'nivel_fundicion_id' => $orderFresh->nivel_fundicion_id !== null ? (int) $orderFresh->nivel_fundicion_id : null,
                'cantidad' => (int) $orderFresh->cantidad,
                'peso_unitario_kg' => round((float) $orderFresh->peso_unitario_kg, 3),
                'requiere_maquinado' => (bool) $orderFresh->requiere_maquinado,
                'observaciones' => (string) ($orderFresh->observaciones ?? ''),
                'tipo_pago' => (string) ($orderFresh->tipo_pago ?? ''),
                'monto_total' => $orderFresh->monto_total !== null ? round((float) $orderFresh->monto_total, 2) : null,
                'monto_anticipo' => $orderFresh->monto_anticipo !== null ? round((float) $orderFresh->monto_anticipo, 2) : null,
                'fecha_proximo_pago' => $orderFresh->fecha_proximo_pago instanceof \DateTimeInterface ? $orderFresh->fecha_proximo_pago->format('Y-m-d') : (string) ($orderFresh->fecha_proximo_pago ?? ''),
            ];

            $fieldDiffs = [];
            foreach ($beforeSnapshot as $fieldKey => $oldVal) {
                $newVal = $afterSnapshot[$fieldKey];
                if ($oldVal !== $newVal) {
                    $fieldDiffs[$fieldKey] = ['antes' => $oldVal, 'despues' => $newVal];
                }
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => $shouldRevert ? 'pedido.editado_con_reversion' : 'pedido.editado_comercial',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'codigo' => $order->codigo,
                    'usuario_nombre' => $user->nombre,
                    'usuario_perfil' => $user->perfil,
                    'po_numero_interno' => $poFresh?->numero_interno,
                    'cantidad' => $orderFresh->cantidad,
                    'peso_unitario_kg' => $orderFresh->peso_unitario_kg,
                    'etapa_edicion' => $stage,
                    'impacto' => $shouldRevert ? 'pesado_revertido' : 'menor',
                    'motivo_reversion' => $shouldRevert ? $trimmedReason : null,
                    'cambios' => $fieldDiffs,
                ],
            ]);

            $freshOrder = $order->fresh(['purchaseOrder.company', 'purchaseOrder.client', 'product', 'material', 'castingLevel']);
            if ($stage !== self::STAGE_PROCESS_SHEET_LOCKED) {
                $this->regenerateInternalPurchaseOrderPdf($freshOrder, $user);
            }

            return $freshOrder;
        }, 3);
    }

    /**
     * Revierte las validaciones de Ingeniería y Calidad para reiniciar el ciclo desde Flujo de modelos
     * e impedir que el modelo avance a procesos posteriores sin revalidarse.
     */
    public function revertValidationProcess(Order $order, User $user, string $reason): void
    {
        $this->checklist->ensureForOrder($order);

        $order->update([
            'modelo_recibido' => false,
            'modelo_estado' => $order->flujo_entrada === 'sin_modelo' ? 'en_fabricacion' : 'pendiente',
            'modelo_acreditado_en' => null,
            'modelo_ingenieria_liberado_en' => null,
            'modelo_ingenieria_liberado_por' => null,
            'modelo_ingenieria_notas' => null,
        ]);

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->where('numero', 2)
            ->update([
                'estado' => $order->flujo_entrada === 'sin_modelo' ? 'en_curso' : 'pendiente',
                'responsable_id' => $user->id,
                'completado_en' => null,
                'notas' => "Proceso revertido por cambio pesado en pedido: {$reason}",
            ]);

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->whereIn('numero', [4, 5])
            ->update([
                'estado' => 'pendiente',
                'responsable_id' => $user->id,
                'completado_en' => null,
                'notas' => "Revertido por cambio pesado ({$user->nombre}): {$reason}",
            ]);

        ValidationForm::query()
            ->where('pedido_id', $order->id)
            ->whereIn('tipo_formato', ValidationFormService::CYCLE_SCOPED_TYPES)
            ->where('estatus', '!=', 'revertido')
            ->update([
                'estatus' => 'revertido',
                'actualizado_por' => $user->id,
            ]);

        $verdictAttachments = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->whereIn('categoria', ValidationFormService::VERDICT_ATTACHMENT_CATEGORIES)
            ->get();

        foreach ($verdictAttachments as $att) {
            $path = $att->ruta_storage;
            $att->delete();
            if ($path) {
                AttachmentService::resolveDiskForPath($path)?->delete($path);
            }
        }

        NavBadges::flush();
    }

    private function regenerateInternalPurchaseOrderPdf(Order $order, User $user): void
    {
        $oldAttachments = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->where('categoria', self::INTERNAL_PO_CATEGORY)
            ->get();

        foreach ($oldAttachments as $old) {
            $oldPath = $old->ruta_storage;
            $old->delete();
            if ($oldPath) {
                AttachmentService::resolveDiskForPath($oldPath)?->delete($oldPath);
            }
        }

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
            self::INTERNAL_PO_CATEGORY,
            $user,
            'Respaldo actualizado automáticamente al editar el pedido',
        );
    }

    public function replaceInternalPurchaseOrder(
        int $orderId,
        UploadedFile $file,
        User $user,
        ?string $notes = null,
        bool $revertProcess = false,
        ?string $revertReason = null,
    ): Attachment {
        abort_unless($user->activo && $user->canEditOrders(), 403);

        $order = Order::query()->with('checklistSteps')->findOrFail($orderId);
        if ($this->hasReachedProcessSheet($order)) {
            throw ValidationException::withMessages([
                'archivo' => 'Este pedido ya avanzó hasta Hoja de proceso; no se pueden modificar documentos.',
            ]);
        }

        $reverted = false;
        if ($revertProcess && $this->hasAdvancedValidation($order)) {
            $trimmedReason = trim((string) ($revertReason ?? ''));
            if (mb_strlen($trimmedReason) < 5) {
                throw ValidationException::withMessages([
                    'revertReason' => 'Indica el motivo del cambio documental (mínimo 5 caracteres) para revertir el proceso.',
                ]);
            }
            $this->revertValidationProcess($order, $user, $trimmedReason);
            $reverted = true;
        }

        /** @var Attachment|null $existing */
        $existing = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->where('categoria', self::INTERNAL_PO_CATEGORY)
            ->latest('id')
            ->first();

        $oldName = $existing?->nombre_original;
        $saved = $existing
            ? $this->attachments->replace($existing, $file, $user, $notes, [self::INTERNAL_PO_CATEGORY])
            : $this->attachments->store($file, Order::class, $order->id, self::INTERNAL_PO_CATEGORY, $user, $notes);

        AuditLog::create([
            'usuario_id' => $user->id,
            'accion' => 'pedido.documento_reemplazado',
            'entidad' => 'pedidos',
            'entidad_id' => $order->id,
            'detalles' => [
                'codigo' => $order->codigo,
                'usuario_nombre' => $user->nombre,
                'usuario_perfil' => $user->perfil,
                'categoria' => self::INTERNAL_PO_CATEGORY,
                'archivo_anterior' => $oldName,
                'archivo_nuevo' => $saved->nombre_original,
                'proceso_revertido' => $reverted,
                'motivo_reversion' => $reverted ? trim((string) $revertReason) : null,
            ],
        ]);

        return $saved;
    }

    public function replaceDrawingAttachment(
        int $orderId,
        int $attachmentId,
        UploadedFile $file,
        User $user,
        ?string $notes = null,
        bool $revertProcess = false,
        ?string $revertReason = null,
    ): Attachment {
        abort_unless($user->activo && $user->canEditOrders(), 403);

        $order = Order::query()->with('checklistSteps')->findOrFail($orderId);
        if ($this->hasReachedProcessSheet($order)) {
            throw ValidationException::withMessages([
                'archivo' => 'Este pedido ya avanzó hasta Hoja de proceso; no se pueden modificar documentos.',
            ]);
        }

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $orderId)
            ->firstOrFail();

        $reverted = false;
        if ($revertProcess && $this->hasAdvancedValidation($order)) {
            $trimmedReason = trim((string) ($revertReason ?? ''));
            if (mb_strlen($trimmedReason) < 5) {
                throw ValidationException::withMessages([
                    'revertReason' => 'Indica el motivo del cambio documental (mínimo 5 caracteres) para revertir el proceso.',
                ]);
            }
            $this->revertValidationProcess($order, $user, $trimmedReason);
            $reverted = true;
        }

        $oldName = $attachment->nombre_original;
        $category = (string) $attachment->categoria;
        $saved = $this->attachments->replace($attachment, $file, $user, $notes, self::EDITABLE_DRAWING_CATEGORIES);

        AuditLog::create([
            'usuario_id' => $user->id,
            'accion' => 'pedido.documento_reemplazado',
            'entidad' => 'pedidos',
            'entidad_id' => $order->id,
            'detalles' => [
                'codigo' => $order->codigo,
                'usuario_nombre' => $user->nombre,
                'usuario_perfil' => $user->perfil,
                'categoria' => $category,
                'archivo_anterior' => $oldName,
                'archivo_nuevo' => $saved->nombre_original,
                'proceso_revertido' => $reverted,
                'motivo_reversion' => $reverted ? trim((string) $revertReason) : null,
            ],
        ]);

        return $saved;
    }

    public function deleteDrawingAttachment(
        int $orderId,
        int $attachmentId,
        User $user,
        bool $revertProcess = false,
        ?string $revertReason = null,
    ): void {
        abort_unless($user->activo && $user->canEditOrders(), 403);

        $order = Order::query()->with('checklistSteps')->findOrFail($orderId);
        if ($this->hasReachedProcessSheet($order)) {
            throw ValidationException::withMessages([
                'archivo' => 'Este pedido ya avanzó hasta Hoja de proceso; no se pueden eliminar documentos.',
            ]);
        }

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $orderId)
            ->firstOrFail();

        if (! in_array($attachment->categoria, self::EDITABLE_DRAWING_CATEGORIES, true)) {
            throw ValidationException::withMessages([
                'archivo' => 'Solo se pueden eliminar dibujos o fotos del modelo desde esta vista; la Orden de compra interna solo se puede reemplazar.',
            ]);
        }

        $reverted = false;
        if ($revertProcess && $this->hasAdvancedValidation($order)) {
            $trimmedReason = trim((string) ($revertReason ?? ''));
            if (mb_strlen($trimmedReason) < 5) {
                throw ValidationException::withMessages([
                    'revertReason' => 'Indica el motivo de la eliminación documental (mínimo 5 caracteres) para revertir el proceso.',
                ]);
            }
            $this->revertValidationProcess($order, $user, $trimmedReason);
            $reverted = true;
        }

        $oldName = $attachment->nombre_original;
        $category = (string) $attachment->categoria;
        $this->attachments->delete($attachment, $user);

        AuditLog::create([
            'usuario_id' => $user->id,
            'accion' => 'pedido.documento_eliminado',
            'entidad' => 'pedidos',
            'entidad_id' => $order->id,
            'detalles' => [
                'codigo' => $order->codigo,
                'usuario_nombre' => $user->nombre,
                'usuario_perfil' => $user->perfil,
                'categoria' => $category,
                'archivo_anterior' => $oldName,
                'proceso_revertido' => $reverted,
                'motivo_reversion' => $reverted ? trim((string) $revertReason) : null,
            ],
        ]);
    }

    /**
     * Elimina permanentemente un pedido, sus archivos físicos y registros relacionados (solo Master)
     * dejando trazabilidad completa en bitácora de auditoría.
     */
    public function deleteOrderPermanently(int $orderId, User $user, ?string $reason = null): void
    {
        abort_unless($user->activo && $user->isMaster(), 403);

        DB::transaction(function () use ($orderId, $user, $reason): void {
            $order = Order::query()
                ->with(['purchaseOrder.client:id,nombre', 'purchaseOrder.company:id,codigo', 'product:id,codigo_interno,nombre'])
                ->lockForUpdate()
                ->findOrFail($orderId);

            $purchaseOrderId = $order->orden_compra_id;
            $snapshot = [
                'codigo' => $order->codigo,
                'empresa' => $order->purchaseOrder?->company?->codigo,
                'cliente' => $order->purchaseOrder?->client?->nombre,
                'po_numero_interno' => $order->purchaseOrder?->numero_interno,
                'producto' => $order->product?->nombre,
                'cantidad' => $order->cantidad,
                'motivo' => trim((string) ($reason ?? '')) ?: 'Eliminación definitiva autorizada por Master',
            ];

            // Eliminar archivos adjuntos y sus ficheros físicos
            $attachments = Attachment::query()
                ->where('entidad_tipo', Order::class)
                ->where('entidad_id', $order->id)
                ->get();

            $deletedFiles = [];
            foreach ($attachments as $att) {
                $deletedFiles[] = $att->nombre_original;
                $path = $att->ruta_storage;
                $att->delete();
                if ($path) {
                    AttachmentService::resolveDiskForPath($path)?->delete($path);
                }
            }

            // Eliminar registros dependientes del pedido
            $order->carRequests()->delete();
            $order->checklistSteps()->delete();
            $order->workOrders()->delete();
            Order::query()->where('pedido_padre_id', $order->id)->delete();

            $deletedOrderId = $order->id;
            $order->delete();

            // Si la Orden de compra quedó sin pedidos, eliminarla también
            if ($purchaseOrderId && ! Order::query()->where('orden_compra_id', $purchaseOrderId)->exists()) {
                PurchaseOrder::query()->whereKey($purchaseOrderId)->delete();
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.eliminado_master',
                'entidad' => 'pedidos',
                'entidad_id' => $deletedOrderId,
                'detalles' => $snapshot + ['archivos_eliminados' => $deletedFiles],
            ]);

            NavBadges::flush();
        }, 3);
    }
}

