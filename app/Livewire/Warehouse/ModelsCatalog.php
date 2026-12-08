<?php

namespace App\Livewire\Warehouse;

use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Warehouse\ModelFabricationService;
use App\Services\Warehouse\ModelWarehouseQuery;
use App\Services\Warehouse\ModelWarehouseService;
use App\Support\Modules;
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

    public string $propiedad = '';

    public string $estado = '';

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

    public bool $showModelForm = false;

    /** @var array<int, string> */
    public array $selectedModelByOrder = [];

    /** @var array<int, string> */
    public array $carSolutionByOrder = [];

    /** @var array<int, string> */
    public array $fabricationNotesByOrder = [];

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = Modules::enabled('warehouse_shipping') ? ['modelos', 'embarques'] : ['modelos'];
        if (! in_array($this->tab, $allowed, true)) {
            $this->tab = 'modelos';
        }
    }

    public function setTab(string $tab): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = Modules::enabled('warehouse_shipping') ? ['modelos', 'embarques'] : ['modelos'];
        if (in_array($tab, $allowed, true)) {
            $this->tab = $tab;
        }
    }

    public function toggleModelForm(): void
    {
        abort_unless($this->currentUser()?->canManageWarehouse(), 403);
        if ($this->showModelForm) {
            $this->resetModelForm();
            $this->showModelForm = false;

            return;
        }
        $this->showModelForm = true;
    }

    public function editModel(int $modelId): void
    {
        abort_unless($this->currentUser()?->canManageWarehouse(), 403);

        $model = WarehouseModel::query()->findOrFail($modelId);
        $this->editingId = $model->id;
        $this->showModelForm = true;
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
            'propiedad', 'estado', 'zona', 'estante', 'repisa', 'descripcion_ubicacion', 'notas',
        ]);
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
        $this->showModelForm = false;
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

    public function linkModelToOrder(int $orderId, ModelWarehouseService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManageWarehouse(), 403);
        $this->resetErrorBag("orderModel.{$orderId}");

        $modelId = $this->selectedModelByOrder[$orderId] ?? '';
        if (! is_numeric($modelId)) {
            $this->addError("orderModel.{$orderId}", 'Elige un modelo físico del catálogo antes de confirmar.');

            return;
        }

        $order = $service->assignModelToOrder($orderId, (int) $modelId, $user);
        unset($this->selectedModelByOrder[$orderId]);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: "Modelo vinculado a {$order->codigo}. Listo para siguiente etapa.");
    }

    public function finishFabrication(int $orderId, ModelFabricationService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canFabricateModel(), 403);
        $this->resetErrorBag('solucion_car');

        $rawModel = $this->selectedModelByOrder[$orderId] ?? '';
        $modelId = is_numeric($rawModel) ? (int) $rawModel : null;

        try {
            $order = $service->finishFabrication(
                $orderId,
                $modelId,
                $this->carSolutionByOrder[$orderId] ?? null,
                $user,
                $this->fabricationNotesByOrder[$orderId] ?? null,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        unset($this->carSolutionByOrder[$orderId], $this->fabricationNotesByOrder[$orderId], $this->selectedModelByOrder[$orderId]);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: "Fabricación finalizada. {$order->codigo} enviado a Liberación de Calidad.");
    }

    public function completeShipping(int $orderId, ModelWarehouseService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManageWarehouse(), 403);

        $service->completeShipping($orderId, $user);
        $this->dispatch('order-360-updated');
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
    #[On('order-360-updated')]
    public function refreshCatalog(): void {}

    public function render(ModelWarehouseQuery $query): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $data = $query->build($this->search, $this->statusFilter, $user);

        foreach ($data['defaultSelectedModels'] as $orderId => $modelId) {
            if (! isset($this->selectedModelByOrder[$orderId])) {
                $this->selectedModelByOrder[$orderId] = $modelId;
            }
        }

        unset($data['defaultSelectedModels']);

        return view('livewire.warehouse.models-catalog', $data);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
