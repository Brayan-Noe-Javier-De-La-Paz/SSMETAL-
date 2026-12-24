<?php

namespace App\Livewire\Orders;

use App\Models\Attachment;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderEditService;
use App\Support\DbSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.glass')]
#[Title('Editar pedidos')]
class OrderEditor extends Component
{
    use WithFileUploads;

    #[Url(as: 'pedido', except: null)]
    public ?int $selectedOrderId = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    // Datos editables de OC + Pedido
    public string $po_numero_interno = '';

    public string $po_numero_cliente = '';

    public string $po_fecha_compra = '';

    public string $po_fecha_compromiso = '';

    public string $po_observaciones = '';

    public ?int $producto_id = null;

    public ?int $material_id = null;

    public ?int $nivel_fundicion_id = null;

    public int $cantidad = 1;

    public string $peso_unitario_kg = '0';

    public bool $requiere_maquinado = false;

    public string $observaciones = '';

    // 3. Condiciones de pago
    public string $tipo_pago = '';

    public string $monto_total = '';

    public string $monto_anticipo = '';

    public string $fecha_proximo_pago = '';

    // 4. Documentos (OC interna + reemplazo/eliminación de dibujos)
    /** @var UploadedFile|null */
    public mixed $ocFile = null;

    public string $ocNotes = '';

    public ?int $replaceDrawingId = null;

    /** @var UploadedFile|null */
    public mixed $drawingReplaceFile = null;

    public string $drawingReplaceNotes = '';

    /** @var array<int, UploadedFile> */
    public array $newPlanosFiles = [];

    /** @var array<int, UploadedFile> */
    public array $newDibujosFiles = [];

    // Eliminación definitiva (solo Master)
    public bool $confirmDeleteOrder = false;

    public string $deleteReason = '';

    // Modal de alerta al abrir un pedido avanzado (Ingeniería/Calidad o Hoja de proceso)
    public bool $stageAlertModalOpen = false;

    // Modal de impacto para pedidos que ya pasaron por Ingeniería / Calidad
    public bool $impactModalOpen = false;

    public string $pendingAction = '';

    public ?int $pendingAttachmentId = null;

    public string $impactChoice = '';

    public string $revertReason = '';

    public function mount(OrderEditService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canEditOrders(), 403);

        if ($this->selectedOrderId !== null) {
            $this->loadOrderIntoForm($this->selectedOrderId);
            $this->openStageAlertIfNeeded($this->selectedOrderId, $service);
        }
    }

    public function selectOrder(int $orderId, OrderEditService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canEditOrders(), 403);

        $this->selectedOrderId = $orderId;
        $this->reset(['ocFile', 'ocNotes', 'replaceDrawingId', 'drawingReplaceFile', 'drawingReplaceNotes', 'newPlanosFiles', 'newDibujosFiles', 'confirmDeleteOrder', 'deleteReason', 'stageAlertModalOpen', 'impactModalOpen', 'pendingAction', 'pendingAttachmentId', 'impactChoice', 'revertReason']);
        $this->resetErrorBag();
        $this->loadOrderIntoForm($orderId);
        $this->openStageAlertIfNeeded($orderId, $service);
    }

    public function acknowledgeStageAlert(): void
    {
        $this->stageAlertModalOpen = false;
    }

    private function openStageAlertIfNeeded(int $orderId, OrderEditService $service): void
    {
        $order = Order::query()->with('checklistSteps')->find($orderId);
        if (! $order) {
            return;
        }

        $this->stageAlertModalOpen = $service->editStageFor($order) !== OrderEditService::STAGE_INITIAL;
    }

    public function clearSelection(): void
    {
        $this->selectedOrderId = null;
        $this->reset(['ocFile', 'ocNotes', 'replaceDrawingId', 'drawingReplaceFile', 'drawingReplaceNotes', 'newPlanosFiles', 'newDibujosFiles', 'confirmDeleteOrder', 'deleteReason', 'stageAlertModalOpen', 'impactModalOpen', 'pendingAction', 'pendingAttachmentId', 'impactChoice', 'revertReason']);
        $this->resetErrorBag();
    }

    public function cancelImpactModal(): void
    {
        $this->reset(['impactModalOpen', 'pendingAction', 'pendingAttachmentId', 'impactChoice', 'revertReason']);
        $this->resetErrorBag(['impactChoice', 'revertReason']);
    }

    public function saveOrder(OrderEditService $service, \App\Services\Engineering\AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canEditOrders(), 403);

        if ($this->selectedOrderId === null) {
            return;
        }

        $this->resetErrorBag();

        $order = Order::query()->with('checklistSteps')->findOrFail($this->selectedOrderId);
        $stage = $service->editStageFor($order);

        $hasNewDocs = ! empty(array_filter($this->newPlanosFiles, static fn ($f): bool => $f instanceof UploadedFile))
            || ! empty(array_filter($this->newDibujosFiles, static fn ($f): bool => $f instanceof UploadedFile));

        if ($stage === OrderEditService::STAGE_PROCESS_SHEET_LOCKED && $hasNewDocs) {
            $this->addError('archivo', 'Este pedido ya avanzó hasta Hoja de proceso; no se pueden adjuntar ni modificar documentos.');

            return;
        }

        if ($stage === OrderEditService::STAGE_VALIDATION_ADVANCED) {
            $this->pendingAction = 'save_order';
            $this->pendingAttachmentId = null;
            $this->impactChoice = $hasNewDocs ? 'heavy' : '';
            $this->revertReason = '';
            $this->impactModalOpen = true;

            return;
        }

        $this->executeSaveOrder($service, $attachments, $user, 'minor', null);
    }

    public function confirmImpactAction(OrderEditService $service, \App\Services\Engineering\AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canEditOrders(), 403);
        $this->resetErrorBag(['impactChoice', 'revertReason']);

        if ($this->selectedOrderId === null || $this->pendingAction === '') {
            $this->cancelImpactModal();

            return;
        }

        $hasNewDocs = ! empty(array_filter($this->newPlanosFiles, static fn ($f): bool => $f instanceof UploadedFile))
            || ! empty(array_filter($this->newDibujosFiles, static fn ($f): bool => $f instanceof UploadedFile));
        $isDocAction = $this->pendingAction !== 'save_order' || $hasNewDocs;

        if (! in_array($this->impactChoice, ['minor', 'heavy'], true)) {
            $this->addError('impactChoice', 'Selecciona si el cambio es menor o pesado antes de continuar.');

            return;
        }

        if ($isDocAction && $this->impactChoice !== 'heavy') {
            $this->addError('impactChoice', 'Modificar, reemplazar o eliminar documentos siempre se considera un cambio pesado y requiere revertir el proceso.');

            return;
        }

        $reason = trim($this->revertReason);
        if ($this->impactChoice === 'heavy' && mb_strlen($reason) < 5) {
            $this->addError('revertReason', 'Indica el motivo del cambio pesado (mínimo 5 caracteres) para revertir el proceso.');

            return;
        }

        $action = $this->pendingAction;
        $choice = $this->impactChoice;
        $attId = $this->pendingAttachmentId;

        $ok = match ($action) {
            'save_order' => $this->executeSaveOrder($service, $attachments, $user, $choice, $choice === 'heavy' ? $reason : null),
            'replace_oc' => $this->executeReplaceOc($service, $user, true, $reason),
            'replace_drawing' => $this->executeReplaceDrawing($service, $user, true, $reason),
            'delete_drawing' => $attId !== null && $this->executeDeleteDrawing($attId, $service, $user, true, $reason),
            default => false,
        };

        if ($ok) {
            $this->cancelImpactModal();
        }
    }

    private function executeSaveOrder(
        OrderEditService $service,
        \App\Services\Engineering\AttachmentService $attachments,
        User $user,
        string $impact,
        ?string $revertReason,
    ): bool {
        try {
            $updated = $service->updateOrder($this->selectedOrderId, [
                'po_numero_interno' => $this->po_numero_interno,
                'po_numero_cliente' => $this->po_numero_cliente,
                'po_fecha_compra' => $this->po_fecha_compra !== '' ? $this->po_fecha_compra : null,
                'po_fecha_compromiso' => $this->po_fecha_compromiso !== '' ? $this->po_fecha_compromiso : null,
                'po_observaciones' => $this->po_observaciones,
                'producto_id' => $this->producto_id,
                'material_id' => $this->material_id,
                'nivel_fundicion_id' => $this->nivel_fundicion_id,
                'cantidad' => $this->cantidad,
                'peso_unitario_kg' => $this->peso_unitario_kg,
                'requiere_maquinado' => $this->requiere_maquinado,
                'observaciones' => $this->observaciones,
                'tipo_pago' => $this->tipo_pago,
                'monto_total' => $this->monto_total,
                'monto_anticipo' => $this->monto_anticipo,
                'fecha_proximo_pago' => $this->fecha_proximo_pago !== '' ? $this->fecha_proximo_pago : null,
            ], $user, $impact, $revertReason);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return false;
        }

        if (! $service->hasReachedProcessSheet($updated)) {
            foreach (array_filter($this->newPlanosFiles, static fn ($f): bool => $f instanceof UploadedFile) as $file) {
                $attachments->store($file, Order::class, $this->selectedOrderId, 'plano', $user);
            }
            foreach (array_filter($this->newDibujosFiles, static fn ($f): bool => $f instanceof UploadedFile) as $file) {
                $attachments->store($file, Order::class, $this->selectedOrderId, 'dibujo_modelo', $user);
            }
        }
        $this->reset(['newPlanosFiles', 'newDibujosFiles']);

        $this->dispatch('order-360-updated');
        $message = match (true) {
            $impact === 'heavy' => 'Cambio pesado aplicado. El proceso del modelo se revirtió para reiniciar validación desde el inicio.',
            $service->hasReachedProcessSheet($updated) => 'Cambios administrativos menores guardados (documentos y proceso sin modificar).',
            default => 'Pedido actualizado y PDF de Orden de compra interna regenerado.',
        };
        $this->dispatch('toast', type: $impact === 'heavy' ? 'warning' : 'success', message: $message);

        return true;
    }

    public function replaceOcFile(OrderEditService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canEditOrders(), 403);
        $this->resetErrorBag(['ocFile', 'archivo']);

        if ($this->selectedOrderId === null || ! $this->ocFile instanceof UploadedFile) {
            $this->addError('ocFile', 'Selecciona un archivo PDF o imagen de la Orden de compra interna.');

            return;
        }

        $order = Order::query()->with('checklistSteps')->findOrFail($this->selectedOrderId);
        if ($service->editStageFor($order) === OrderEditService::STAGE_VALIDATION_ADVANCED) {
            $this->pendingAction = 'replace_oc';
            $this->pendingAttachmentId = null;
            $this->impactChoice = 'heavy';
            $this->revertReason = '';
            $this->impactModalOpen = true;

            return;
        }

        $this->executeReplaceOc($service, $user, false, null);
    }

    private function executeReplaceOc(OrderEditService $service, User $user, bool $revert, ?string $reason): bool
    {
        try {
            $service->replaceInternalPurchaseOrder(
                $this->selectedOrderId,
                $this->ocFile,
                $user,
                $this->ocNotes !== '' ? $this->ocNotes : null,
                $revert,
                $reason,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return false;
        }

        $this->reset(['ocFile', 'ocNotes']);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: $revert ? 'warning' : 'success', message: $revert
            ? 'Orden de compra interna reemplazada y proceso revertido para reiniciar validación.'
            : 'Orden de compra interna actualizada.');

        return true;
    }

    public function selectDrawingForReplace(int $attachmentId): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canEditOrders(), 403);
        $this->replaceDrawingId = $attachmentId;
        $this->reset(['drawingReplaceFile', 'drawingReplaceNotes']);
        $this->resetErrorBag(['drawingReplaceFile', 'archivo']);
    }

    public function cancelDrawingReplace(): void
    {
        $this->reset(['replaceDrawingId', 'drawingReplaceFile', 'drawingReplaceNotes']);
        $this->resetErrorBag(['drawingReplaceFile', 'archivo']);
    }

    public function replaceDrawingFile(OrderEditService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canEditOrders(), 403);
        $this->resetErrorBag(['drawingReplaceFile', 'archivo']);

        if ($this->selectedOrderId === null || $this->replaceDrawingId === null || ! $this->drawingReplaceFile instanceof UploadedFile) {
            $this->addError('drawingReplaceFile', 'Selecciona un archivo PDF, DWG o imagen válida antes de reemplazar.');

            return;
        }

        $order = Order::query()->with('checklistSteps')->findOrFail($this->selectedOrderId);
        if ($service->editStageFor($order) === OrderEditService::STAGE_VALIDATION_ADVANCED) {
            $this->pendingAction = 'replace_drawing';
            $this->pendingAttachmentId = $this->replaceDrawingId;
            $this->impactChoice = 'heavy';
            $this->revertReason = '';
            $this->impactModalOpen = true;

            return;
        }

        $this->executeReplaceDrawing($service, $user, false, null);
    }

    private function executeReplaceDrawing(OrderEditService $service, User $user, bool $revert, ?string $reason): bool
    {
        try {
            $service->replaceDrawingAttachment(
                $this->selectedOrderId,
                $this->replaceDrawingId,
                $this->drawingReplaceFile,
                $user,
                $this->drawingReplaceNotes !== '' ? $this->drawingReplaceNotes : null,
                $revert,
                $reason,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return false;
        }

        $this->reset(['replaceDrawingId', 'drawingReplaceFile', 'drawingReplaceNotes']);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: $revert ? 'warning' : 'success', message: $revert
            ? 'Documento reemplazado y proceso revertido para reiniciar validación desde el inicio.'
            : 'Archivo de dibujo/modelo reemplazado.');

        return true;
    }

    public function deleteDrawingFile(int $attachmentId, OrderEditService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canEditOrders(), 403);

        if ($this->selectedOrderId === null) {
            return;
        }

        $order = Order::query()->with('checklistSteps')->findOrFail($this->selectedOrderId);
        if ($service->editStageFor($order) === OrderEditService::STAGE_VALIDATION_ADVANCED) {
            $this->pendingAction = 'delete_drawing';
            $this->pendingAttachmentId = $attachmentId;
            $this->impactChoice = 'heavy';
            $this->revertReason = '';
            $this->impactModalOpen = true;

            return;
        }

        $this->executeDeleteDrawing($attachmentId, $service, $user, false, null);
    }

    private function executeDeleteDrawing(int $attachmentId, OrderEditService $service, User $user, bool $revert, ?string $reason): bool
    {
        try {
            $service->deleteDrawingAttachment($this->selectedOrderId, $attachmentId, $user, $revert, $reason);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return false;
        }

        if ($this->replaceDrawingId === $attachmentId) {
            $this->reset(['replaceDrawingId', 'drawingReplaceFile', 'drawingReplaceNotes']);
        }
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: $revert ? 'warning' : 'info', message: $revert
            ? 'Documento eliminado y proceso revertido para reiniciar validación desde el inicio.'
            : 'Archivo eliminado del pedido.');

        return true;
    }

    public function deleteSelectedOrder(OrderEditService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->isMaster(), 403);

        if ($this->selectedOrderId === null) {
            return;
        }

        if (! $this->confirmDeleteOrder) {
            $this->addError('deleteOrder', 'Marca la casilla de confirmación obligatoria antes de eliminar el pedido.');

            return;
        }

        $service->deleteOrderPermanently(
            $this->selectedOrderId,
            $user,
            $this->deleteReason !== '' ? $this->deleteReason : null,
        );

        $this->clearSelection();
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'info', message: 'Pedido y documentos eliminados permanentemente (registrado en bitácora).');
    }

    public function render(OrderEditService $editService): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canEditOrders(), 403);

        $term = trim($this->search);

        $orders = Order::query()
            ->with([
                'purchaseOrder.company:id,codigo',
                'purchaseOrder.client:id,nombre',
                'product:id,codigo_interno,nombre',
                'material:id,nombre',
                'processStatus:id,codigo,nombre',
                'checklistSteps',
            ])
            ->withCount('workOrders')
            ->whereNull('pedido_padre_id')
            ->when($term !== '', fn ($q) => DbSearch::applyOrderSearch($q, $term))
            ->orderByDesc('creado_en')
            ->limit(60)
            ->get();

        $orderMetaById = $this->buildOrderListMeta($orders);

        $selectedOrder = $this->selectedOrderId !== null
            ? ($orders->firstWhere('id', $this->selectedOrderId)
                ?? Order::query()->with(['purchaseOrder.company', 'purchaseOrder.client', 'product', 'material', 'processStatus', 'castingLevel', 'checklistSteps'])->find($this->selectedOrderId))
            : null;

        $editStage = $selectedOrder ? $editService->editStageFor($selectedOrder) : OrderEditService::STAGE_INITIAL;
        $editTimeline = $selectedOrder ? $editService->editTimelineFor($selectedOrder) : null;
        $isProcessSheetLocked = $editStage === OrderEditService::STAGE_PROCESS_SHEET_LOCKED;
        $isValidationAdvanced = $editStage === OrderEditService::STAGE_VALIDATION_ADVANCED;
        $hasPendingDocChange = $this->pendingAction !== '' && $this->pendingAction !== 'save_order'
            || ! empty(array_filter($this->newPlanosFiles, static fn ($f): bool => $f instanceof UploadedFile))
            || ! empty(array_filter($this->newDibujosFiles, static fn ($f): bool => $f instanceof UploadedFile));

        $orderAttachments = $selectedOrder
            ? Attachment::query()
                ->where('entidad_tipo', Order::class)
                ->where('entidad_id', $selectedOrder->id)
                ->latest('id')
                ->get()
            : collect();

        $ocAttachment = $orderAttachments->firstWhere('categoria', OrderEditService::INTERNAL_PO_CATEGORY);
        $drawingAttachments = $orderAttachments
            ->whereIn('categoria', OrderEditService::EDITABLE_DRAWING_CATEGORIES)
            ->values();

        $castingLevels = \App\Models\CastingLevel::query()->orderBy('nivel')->get();
        $selectedLevel = $this->nivel_fundicion_id
            ? $castingLevels->firstWhere('id', $this->nivel_fundicion_id)
            : $castingLevels->firstWhere('nivel', 3);
        $totalLevelCharacteristics = max(1, (int) $castingLevels->max(
            static fn (mixed $l): int => $l instanceof \App\Models\CastingLevel ? count($l->caracteristicas ?? []) : 0
        ));

        $editHistory = $selectedOrder
            ? \App\Models\AuditLog::query()
                ->with('user:id,nombre,perfil')
                ->where('entidad', 'pedidos')
                ->where('entidad_id', $selectedOrder->id)
                ->whereIn('accion', [
                    'pedido.editado_comercial',
                    'pedido.editado_con_reversion',
                    'pedido.documento_reemplazado',
                    'pedido.documento_eliminado',
                ])
                ->orderByDesc('id')
                ->limit(15)
                ->get()
            : collect();

        return view('livewire.orders.order-editor', [
            'orders' => $orders,
            'orderMetaById' => $orderMetaById,
            'editHistory' => $editHistory,
            'companyList' => \App\Models\Company::query()->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
            'selectedOrder' => $selectedOrder,
            'editStage' => $editStage,
            'editTimeline' => $editTimeline,
            'isProcessSheetLocked' => $isProcessSheetLocked,
            'isValidationAdvanced' => $isValidationAdvanced,
            'hasPendingDocChange' => $hasPendingDocChange,
            'hasWorkOrders' => $selectedOrder ? $selectedOrder->workOrders()->exists() : false,
            'canViewFinancials' => $user->canViewFinancials(),
            'isMaster' => $user->isMaster(),
            'ocAttachment' => $ocAttachment,
            'drawingAttachments' => $drawingAttachments,
            'products' => Product::query()->with('material:id,nombre')->orderBy('nombre')->get(['id', 'codigo_interno', 'codigo_cliente', 'nombre', 'material_id']),
            'materials' => Material::query()->orderBy('nombre')->get(['id', 'nombre', 'tipo']),
            'castingLevels' => $castingLevels,
            'selectedLevel' => $selectedLevel,
            'totalLevelCharacteristics' => $totalLevelCharacteristics,
        ]);
    }

    /**
     * Calcula sin N+1 el estatus real y nivel de edición de cada pedido en el listado.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Order>  $orders
     * @return array<int, array{stage: string, edit_label: string, edit_variant: string, accent: string, status_text: string, hint: string}>
     */
    private function buildOrderListMeta(\Illuminate\Database\Eloquent\Collection $orders): array
    {
        $ids = $orders->pluck('id')->all();
        if ($ids === []) {
            return [];
        }

        $sheetAttIds = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->whereIn('entidad_id', $ids)
            ->where('categoria', 'hoja_proceso')
            ->pluck('entidad_id')
            ->flip()
            ->all();

        $activeForms = \App\Models\ValidationForm::query()
            ->whereIn('pedido_id', $ids)
            ->whereIn('tipo_formato', \App\Services\Quality\ValidationFormService::CYCLE_SCOPED_TYPES)
            ->where('estatus', '!=', 'revertido')
            ->get(['pedido_id', 'tipo_formato'])
            ->groupBy('pedido_id');

        $meta = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $steps = $order->checklistSteps;
            $step4 = $steps->firstWhere('numero', 4)?->estado ?? 'pendiente';
            $step5 = $steps->firstWhere('numero', 5)?->estado ?? 'pendiente';
            $hasProd = ((int) ($order->work_orders_count ?? 0)) > 0
                || $steps->contains(static fn ($s): bool => (int) $s->numero >= 6 && in_array($s->estado, ['en_curso', 'completado'], true));
            $hasSheetData = is_array($order->hoja_proceso_datos)
                && count(array_filter($order->hoja_proceso_datos, static fn ($v): bool => is_string($v) && trim($v) !== '')) > 0;
            $hasSheet = $order->hoja_proceso_generada_en !== null
                || $hasSheetData
                || $hasProd
                || isset($sheetAttIds[$order->id])
                || $step5 === 'completado';

            $qualityReleased = $step4 === 'completado' || $order->modelo_estado === 'liberado';
            $engReleased = $order->hasEngineeringModelRelease() || $qualityReleased;
            $formsForOrder = $activeForms[$order->id] ?? collect();
            $hasCclForm = $formsForOrder->contains(static fn ($f): bool => $f->tipo_formato === \App\Models\ValidationForm::TYPE_CCL_RDM);
            $hasIngForm = $formsForOrder->contains(static fn ($f): bool => $f->tipo_formato === \App\Models\ValidationForm::TYPE_ING_RDM);

            if ($hasSheet) {
                $statusText = $hasProd
                    ? 'En Producción'
                    : ($step5 === 'completado' || $order->hoja_proceso_generada_en !== null
                        ? 'Hoja de proceso aprobada'
                        : 'En Hoja de proceso');
                $meta[$order->id] = [
                    'stage' => OrderEditService::STAGE_PROCESS_SHEET_LOCKED,
                    'edit_label' => 'Solo cambios menores',
                    'edit_variant' => 'bad',
                    'accent' => 'row-accent-bad',
                    'status_text' => $statusText,
                    'hint' => 'Documentos y datos técnicos bloqueados',
                ];
            } elseif ($engReleased || $hasIngForm || $hasCclForm) {
                $statusText = match (true) {
                    $qualityReleased => 'Modelo liberado por Calidad',
                    $engReleased && $hasCclForm => 'En 2ª Validación Calidad',
                    $engReleased => '1ª Val. Ingeniería lista · En Calidad',
                    default => 'En 1ª Validación Ingeniería',
                };
                $meta[$order->id] = [
                    'stage' => OrderEditService::STAGE_VALIDATION_ADVANCED,
                    'edit_label' => 'Con validación · Precaución',
                    'edit_variant' => 'warn',
                    'accent' => 'row-accent-warn',
                    'status_text' => $statusText,
                    'hint' => 'Cambios de documentos revierten el proceso',
                ];
            } else {
                $meta[$order->id] = [
                    'stage' => OrderEditService::STAGE_INITIAL,
                    'edit_label' => 'Edición libre',
                    'edit_variant' => 'ok',
                    'accent' => 'row-accent-ok',
                    'status_text' => 'En Flujo de modelos',
                    'hint' => 'Todos los campos y documentos editables',
                ];
            }
        }

        return $meta;
    }

    private function loadOrderIntoForm(int $orderId): void
    {
        $order = Order::query()->with('purchaseOrder')->find($orderId);
        if (! $order) {
            return;
        }

        $po = $order->purchaseOrder;
        $this->po_numero_interno = (string) ($po?->numero_interno ?? '');
        $this->po_numero_cliente = (string) ($po?->numero_externo ?? '');
        $this->po_fecha_compra = $po?->fecha_compra instanceof \DateTimeInterface
            ? $po->fecha_compra->format('Y-m-d')
            : (string) ($po?->fecha_compra ?? '');
        $this->po_fecha_compromiso = $po?->fecha_compromiso instanceof \DateTimeInterface
            ? $po->fecha_compromiso->format('Y-m-d')
            : (string) ($po?->fecha_compromiso ?? '');
        $this->po_observaciones = (string) ($po?->observaciones ?? '');
        $this->producto_id = $order->producto_id;
        $this->material_id = $order->material_id;
        $this->nivel_fundicion_id = $order->nivel_fundicion_id;
        $this->cantidad = (int) $order->cantidad;
        $this->peso_unitario_kg = (string) $order->peso_unitario_kg;
        $this->requiere_maquinado = (bool) $order->requiere_maquinado;
        $this->observaciones = (string) ($order->observaciones ?? '');
        $this->tipo_pago = (string) ($order->tipo_pago ?? '');
        $this->monto_total = $order->monto_total !== null ? (string) $order->monto_total : '';
        $this->monto_anticipo = $order->monto_anticipo !== null ? (string) $order->monto_anticipo : '';
        $this->fecha_proximo_pago = $order->fecha_proximo_pago instanceof \DateTimeInterface
            ? $order->fecha_proximo_pago->format('Y-m-d')
            : (string) ($order->fecha_proximo_pago ?? '');
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

