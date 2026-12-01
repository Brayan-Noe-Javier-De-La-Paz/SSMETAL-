<?php

namespace App\Services\Warehouse;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Floor\ChecklistService;
use App\Support\Labels;
use Illuminate\Database\Eloquent\Collection;

/**
 * Consultas de lectura para el módulo Almacén de modelos.
 */
class ModelWarehouseQuery
{
    public function __construct(
        private readonly ChecklistService $checklist,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $search, string $statusFilter, User $user): array
    {
        $pendingModelOrders = $this->loadPendingModelOrders();

        return [
            'models' => $this->loadModels($search, $statusFilter),
            'pendingModelOrders' => $pendingModelOrders,
            'allModelsOptions' => $this->loadModelOptions(),
            'shippingOrders' => $this->loadShippingOrders(),
            'clients' => Client::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'products' => Product::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'statusOptions' => Labels::options('model_status'),
            'ownershipOptions' => Labels::options('model_ownership'),
            'movementOptions' => Labels::options('model_movement'),
            'canManageWarehouse' => $user->canManageWarehouse(),
            'defaultSelectedModels' => $this->extractDefaultSelections($pendingModelOrders),
        ];
    }

    /**
     * @return Collection<int, WarehouseModel>
     */
    private function loadModels(string $search, string $statusFilter): Collection
    {
        $like = trim($search) !== '' ? '%'.trim($search).'%' : null;

        return WarehouseModel::query()
            ->with([
                'client:id,nombre',
                'product:id,nombre',
                'movements' => fn ($q) => $q->latest('creado_en')->limit(2),
            ])
            ->when($statusFilter !== '', fn ($q) => $q->where('estado', $statusFilter))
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
    }

    /**
     * @return Collection<int, Order>
     */
    private function loadShippingOrders(): Collection
    {
        $shippingOrders = Order::query()
            ->with(['purchaseOrder.company:id,codigo', 'purchaseOrder.client:id,nombre', 'product:id,nombre', 'warehouseModel:id,codigo_interno,zona,estante,repisa', 'checklistSteps'])
            ->whereHas('checklistSteps', fn ($q) => $q->where('numero', 12)->where('estado', 'completado'))
            ->orderByDesc('actualizado_en')
            ->limit(30)
            ->get();

        foreach ($shippingOrders as $order) {
            /** @var Order $order */
            if ($order->checklistSteps->count() < 13) {
                $this->checklist->ensureForOrder($order);
            }
        }

        return $shippingOrders;
    }

    /**
     * @return Collection<int, Order>
     */
    private function loadPendingModelOrders(): Collection
    {
        return Order::query()
            ->with(['purchaseOrder.company:id,codigo', 'purchaseOrder.client:id,nombre', 'product:id,nombre', 'warehouseModel:id,codigo_interno,zona,estante,repisa', 'checklistSteps'])
            ->where('tipo_pedido', 'fundicion')
            ->where('cantidad_pendiente', '>', 0)
            ->where(function ($q): void {
                $q->where('modelo_recibido', false)
                    ->orWhereHas('checklistSteps', fn ($s) => $s->where('numero', 3)->whereIn('estado', ['pendiente', 'en_curso']));
            })
            ->orderByDesc('creado_en')
            ->limit(35)
            ->get();
    }

    /**
     * @return array<int, string>
     */
    private function loadModelOptions(): array
    {
        $models = WarehouseModel::query()
            ->orderBy('codigo_interno')
            ->get(['id', 'codigo_interno', 'nombre', 'zona', 'estante', 'repisa']);

        $options = [];
        foreach ($models as $m) {
            /** @var WarehouseModel $m */
            $loc = collect([$m->zona, $m->estante, $m->repisa])->filter()->implode(' / ');
            $options[(int) $m->id] = "{$m->codigo_interno} · {$m->nombre}".($loc !== '' ? " ({$loc})" : '');
        }

        return $options;
    }

    /**
     * @param  Collection<int, Order>  $pendingModelOrders
     * @return array<int, string>
     */
    private function extractDefaultSelections(Collection $pendingModelOrders): array
    {
        $defaults = [];

        foreach ($pendingModelOrders as $pendingOrder) {
            /** @var Order $pendingOrder */
            if ($pendingOrder->modelo_almacen_id) {
                $defaults[(int) $pendingOrder->id] = (string) $pendingOrder->modelo_almacen_id;
            }
        }

        return $defaults;
    }
}

