<?php

namespace App\Livewire\Orders;

use App\Models\Attachment;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderEditService;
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

    public function mount(): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canManage(), 403);

        if ($this->selectedOrderId !== null) {
            $this->loadOrderIntoForm($this->selectedOrderId);
        }
    }

    public function selectOrder(int $orderId): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canManage(), 403);

        $this->selectedOrderId = $orderId;
        $this->reset(['ocFile', 'ocNotes', 'replaceDrawingId', 'drawingReplaceFile', 'drawingReplaceNotes', 'newPlanosFiles', 'newDibujosFiles', 'confirmDeleteOrder', 'deleteReason']);
        $this->resetErrorBag();
        $this->loadOrderIntoForm($orderId);
    }

    public function clearSelection(): void
    {
        $this->selectedOrderId = null;
        $this->reset(['ocFile', 'ocNotes', 'replaceDrawingId', 'drawingReplaceFile', 'drawingReplaceNotes', 'newPlanosFiles', 'newDibujosFiles', 'confirmDeleteOrder', 'deleteReason']);
        $this->resetErrorBag();
    }

    public function saveOrder(OrderEditService $service, \App\Services\Engineering\AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canManage(), 403);

        if ($this->selectedOrderId === null) {
            return;
        }

        $this->resetErrorBag();

        try {
            $service->updateOrder($this->selectedOrderId, [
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
            ], $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        foreach (array_filter($this->newPlanosFiles, static fn ($f): bool => $f instanceof UploadedFile) as $file) {
            $attachments->store($file, Order::class, $this->selectedOrderId, 'plano', $user);
        }
        foreach (array_filter($this->newDibujosFiles, static fn ($f): bool => $f instanceof UploadedFile) as $file) {
            $attachments->store($file, Order::class, $this->selectedOrderId, 'dibujo_modelo', $user);
        }
        $this->reset(['newPlanosFiles', 'newDibujosFiles']);

        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Pedido actualizado y PDF de Orden de compra interna regenerado.');
    }

    public function replaceOcFile(OrderEditService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canManage(), 403);
        $this->resetErrorBag(['ocFile', 'archivo']);

        if ($this->selectedOrderId === null || ! $this->ocFile instanceof UploadedFile) {
            $this->addError('ocFile', 'Selecciona un archivo PDF o imagen de la Orden de compra interna.');

            return;
        }

        try {
            $service->replaceInternalPurchaseOrder(
                $this->selectedOrderId,
                $this->ocFile,
                $user,
                $this->ocNotes !== '' ? $this->ocNotes : null,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['ocFile', 'ocNotes']);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Orden de compra interna actualizada.');
    }

    public function selectDrawingForReplace(int $attachmentId): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canManage(), 403);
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
        abort_unless($user && $user->activo && $user->canManage(), 403);
        $this->resetErrorBag(['drawingReplaceFile', 'archivo']);

        if ($this->selectedOrderId === null || $this->replaceDrawingId === null || ! $this->drawingReplaceFile instanceof UploadedFile) {
            $this->addError('drawingReplaceFile', 'Selecciona un archivo PDF, DWG o imagen válida antes de reemplazar.');

            return;
        }

        try {
            $service->replaceDrawingAttachment(
                $this->selectedOrderId,
                $this->replaceDrawingId,
                $this->drawingReplaceFile,
                $user,
                $this->drawingReplaceNotes !== '' ? $this->drawingReplaceNotes : null,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['replaceDrawingId', 'drawingReplaceFile', 'drawingReplaceNotes']);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Archivo de dibujo/modelo reemplazado.');
    }

    public function deleteDrawingFile(int $attachmentId, OrderEditService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canManage(), 403);

        if ($this->selectedOrderId === null) {
            return;
        }

        try {
            $service->deleteDrawingAttachment($this->selectedOrderId, $attachmentId, $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        if ($this->replaceDrawingId === $attachmentId) {
            $this->reset(['replaceDrawingId', 'drawingReplaceFile', 'drawingReplaceNotes']);
        }
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'info', message: 'Archivo eliminado del pedido.');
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

    public function render(): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canManage(), 403);

        $like = trim($this->search) !== '' ? '%'.trim($this->search).'%' : null;

        $orders = Order::query()
            ->with([
                'purchaseOrder.company:id,codigo',
                'purchaseOrder.client:id,nombre',
                'product:id,codigo_interno,nombre',
                'material:id,nombre',
                'processStatus:id,codigo,nombre',
            ])
            ->whereNull('pedido_padre_id')
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->whereLike('codigo', $like)
                        ->orWhereHas('product', fn ($p) => $p->whereLike('nombre', $like))
                        ->orWhereHas('purchaseOrder', fn ($po) => $po->whereLike('numero_interno', $like))
                        ->orWhereHas('purchaseOrder.client', fn ($c) => $c->whereLike('nombre', $like));
                });
            })
            ->orderByDesc('creado_en')
            ->limit(60)
            ->get();

        $selectedOrder = $this->selectedOrderId !== null
            ? ($orders->firstWhere('id', $this->selectedOrderId)
                ?? Order::query()->with(['purchaseOrder.company', 'purchaseOrder.client', 'product', 'material', 'processStatus', 'castingLevel'])->find($this->selectedOrderId))
            : null;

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
            static fn (\App\Models\CastingLevel $l): int => count($l->caracteristicas ?? [])
        ));

        return view('livewire.orders.order-editor', [
            'orders' => $orders,
            'companyList' => \App\Models\Company::query()->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
            'selectedOrder' => $selectedOrder,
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

    private function loadOrderIntoForm(int $orderId): void
    {
        $order = Order::query()->with('purchaseOrder')->find($orderId);
        if (! $order) {
            return;
        }

        $po = $order->purchaseOrder;
        $this->po_numero_interno = (string) ($po?->numero_interno ?? '');
        $this->po_numero_cliente = (string) ($po?->numero_cliente ?? '');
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

