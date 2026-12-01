<?php

namespace App\Livewire\Warehouse;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Floor\ChecklistService;
use App\Services\Warehouse\ModelWarehouseService;
use App\Support\Labels;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Almacén de modelos')]
class ModelsCatalog extends Component
{
    #[Url(as: 'vista', except: 'modelos')]
    public string $tab = 'modelos';

    #[Url(as: 'estado', except: '')]
    public string $statusFilter = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $editingId = null;

    public string $codigo_interno = '';

    public string $nombre = '';

    public string $cliente_id = '';

    public string $producto_id = '';

    public string $propiedad = 'cliente';

    public string $estado = 'en_resguardo';

    public string $zona = '';

    public string $estante = '';

    public string $repisa = '';

    public string $descripcion_ubicacion = '';

    public string $notas = '';

    public ?int $movingModelId = null;

    public string $movementType = 'traslado';

    public string $movementZone = '';

    public string $movementRack = '';

    public string $movementShelf = '';

    public string $movementNotes = '';

    public ?int $checklistOrderId = null;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! in_array($this->tab, ['modelos', 'embarques'], true)) {
            $this->tab = 'modelos';
        }
    }

    public function setTab(string $tab): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (in_array($tab, ['modelos', 'embarques'], true)) {
            $this->tab = $tab;
        }
    }

    public function editModel(int $modelId): void
    {
        abort_unless($this->currentUser()?->canManageWarehouse(), 403);

        $model = WarehouseModel::query()->findOrFail($modelId);
        $this->editingId = $model->id;
        $this->codigo_interno = $model->codigo_interno;
        $this->nombre = $model->nombre;
        $this->cliente_id = (string) ($model->cliente_id ?? '');
        $this->producto_id = (string) ($model->producto_id ?? '');
        $this->propiedad = $model->propiedad;
        $this->estado = $model->estado;
        $this->zona = (string) ($model->zona ?? '');
        $this->estante = (string) ($model->estante ?? '');
        $this->repisa = (string) ($model->repisa ?? '');
        $this->descripcion_ubicacion = (string) ($model->descripcion_ubicacion ?? '');
        $this->notas = (string) ($model->notas ?? '');
        $this->resetErrorBag();
    }

    public function resetModelForm(): void
    {
        $this->reset([
            'editingId', 'codigo_interno', 'nombre', 'cliente_id', 'producto_id',
            'zona', 'estante', 'repisa', 'descripcion_ubicacion', 'notas',
        ]);
        $this->propiedad = 'cliente';
        $this->estado = 'en_resguardo';
        $this->resetErrorBag();
    }

    public function saveModel(ModelWarehouseService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManageWarehouse(), 403);
        $this->resetErrorBag();

        try {
            $model = $service->saveModel([
                'codigo_interno' => trim($this->codigo_interno),
                'nombre' => trim($this->nombre),
                'cliente_id' => is_numeric($this->cliente_id) ? (int) $this->cliente_id : null,
                'producto_id' => is_numeric($this->producto_id) ? (int) $this->producto_id : null,
                'propiedad' => $this->propiedad,
                'estado' => $this->estado,
                'zona' => trim($this->zona) ?: null,
                'estante' => trim($this->estante) ?: null,
                'repisa' => trim($this->repisa) ?: null,
                'descripcion_ubicacion' => trim($this->descripcion_ubicacion) ?: null,
                'notas' => trim($this->notas) ?: null,
            ], $user, $this->editingId);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->resetModelForm();
        $this->dispatch('toast', type: 'success', message: "Modelo {$model->codigo_interno} guardado.");
    }

    public function openMovement(int $modelId): void
    {
        abort_unless($this->currentUser()?->canManageWarehouse(), 403);

        $model = WarehouseModel::query()->findOrFail($modelId);
        $this->movingModelId = $model->id;
        $this->movementType = 'traslado';
        $this->movementZone = (string) ($model->zona ?? '');
        $this->movementRack = (string) ($model->estante ?? '');
        $this->movementShelf = (string) ($model->repisa ?? '');
        $this->movementNotes = '';
    }

    public function registerMovement(ModelWarehouseService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManageWarehouse(), 403);

        if ($this->movingModelId === null) {
            return;
        }

        try {
            $service->registerMovement($this->movingModelId, [
                'tipo' => $this->movementType,
                'zona' => trim($this->movementZone) ?: null,
                'estante' => trim($this->movementRack) ?: null,
                'repisa' => trim($this->movementShelf) ?: null,
                'notas' => trim($this->movementNotes) ?: null,
            ], $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->movingModelId = null;
        $this->dispatch('toast', type: 'success', message: 'Movimiento de modelo registrado.');
    }

    public function completeShipping(int $orderId, ModelWarehouseService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManageWarehouse(), 403);

        $service->completeShipping($orderId, $user);
        $this->dispatch('toast', type: 'success', message: 'Embarque registrado y pedido terminado.');
    }

    public function openChecklist(int $orderId): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->checklistOrderId = $orderId;
    }

    #[On('close-checklist-drawer')]
    public function closeChecklist(): void
    {
        $this->checklistOrderId = null;
    }

    #[On('checklist-updated')]
    public function refreshCatalog(): void {}

    public function render(ChecklistService $checklist): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $like = trim($this->search) !== '' ? '%'.trim($this->search).'%' : null;

        $models = WarehouseModel::query()
            ->with([
                'client:id,nombre',
                'product:id,nombre',
                'movements' => fn ($q) => $q->latest('creado_en')->limit(2),
            ])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('estado', $this->statusFilter))
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->where('codigo_interno', 'like', $like)
                        ->orWhere('nombre', 'like', $like)
                        ->orWhere('zona', 'like', $like)
                        ->orWhere('estante', 'like', $like);
                });
            })
            ->orderBy('codigo_interno')
            ->limit(60)
            ->get();

        $shippingOrders = Order::query()
            ->with(['purchaseOrder.company:id,codigo', 'purchaseOrder.client:id,nombre', 'product:id,nombre', 'warehouseModel:id,codigo_interno,zona,estante,repisa', 'checklistSteps'])
            ->whereHas('checklistSteps', fn ($q) => $q->where('numero', 12)->where('estado', 'completado'))
            ->orderByDesc('actualizado_en')
            ->limit(30)
            ->get();

        foreach ($shippingOrders as $order) {
            /** @var Order $order */
            if ($order->checklistSteps->count() < 13) {
                $checklist->ensureForOrder($order);
            }
        }

        return view('livewire.warehouse.models-catalog', [
            'models' => $models,
            'shippingOrders' => $shippingOrders,
            'clients' => Client::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'products' => Product::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'statusOptions' => Labels::options('model_status'),
            'ownershipOptions' => Labels::options('model_ownership'),
            'movementOptions' => Labels::options('model_movement'),
            'canManageWarehouse' => $user->canManageWarehouse(),
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
