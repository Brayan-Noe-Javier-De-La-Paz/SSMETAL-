<?php

namespace App\Services\Warehouse;

use App\Models\Attachment;
use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Floor\ChecklistService;
use App\Support\DbSearch;
use App\Support\Labels;
use App\Support\Ui\SearchableOptions;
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
        $fabricationOrders = $this->loadFabricationOrders();

        $fabIds = $fabricationOrders->pluck('id')->all();
        $fabricationAttachments = $fabIds === []
            ? collect()
            : Attachment::query()
                ->where('entidad_tipo', Order::class)
                ->whereIn('entidad_id', $fabIds)
                ->orderByDesc('creado_en')
                ->get()
                ->groupBy('entidad_id');

        $clientRecords = Client::query()
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'razon_social', 'rfc', 'ciudad_estado']);
        $productRecords = Product::query()
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo_interno', 'codigo_cliente']);

        return [
            'models' => $this->loadModels($search, $statusFilter),
            'fabricationOrders' => $fabricationOrders,
            'fabricationAttachments' => $fabricationAttachments,
            'pendingModelOrders' => $pendingModelOrders,
            'allModelsOptions' => $this->loadModelOptions(),
            'shippingOrders' => $this->loadShippingOrders(),
            'clients' => $clientRecords->pluck('nombre', 'id')->all(),
            'clientOptions' => SearchableOptions::clients($clientRecords),
            'products' => $productRecords->pluck('nombre', 'id')->all(),
            'productOptions' => SearchableOptions::products($productRecords),
            'statusOptions' => Labels::options('model_status'),
            'ownershipOptions' => Labels::options('model_ownership'),
            'movementOptions' => Labels::options('model_movement'),
            'canManageWarehouse' => $user->canManageWarehouse(),
            'canFabricateModel' => $user->canFabricateModel(),
            'defaultSelectedModels' => $this->extractDefaultSelections($pendingModelOrders),
        ];
    }

    /**
     * @return Collection<int, Order>
     */
    private function loadFabricationOrders(): Collection
    {
        return Order::query()
            ->with([
                'purchaseOrder.company:id,codigo',
                'purchaseOrder.client:id,nombre',
                'product:id,nombre',
                'material:id,nombre',
                'warehouseModel:id,codigo_interno,zona,estante,repisa',
                'childModelOrder:id,pedido_padre_id,codigo',
                'checklistSteps',
                'carRequests.creator:id,nombre',
            ])
            ->whereNull('pedido_padre_id')
            ->where(function ($q): void {
                $q->whereHas('checklistSteps', fn ($s) => $s->where('numero', 2)->where('estado', 'en_curso'))
                    ->orWhereHas('carRequests', fn ($c) => $c->where('estado', 'abierto'));
            })
            ->orderByDesc('actualizado_en')
            ->limit(35)
            ->get();
    }

    /**
     * @return Collection<int, WarehouseModel>
     */
    private function loadModels(string $search, string $statusFilter): Collection
    {
        $term = trim($search);

        return WarehouseModel::query()
            ->with([
                'client:id,nombre',
                'product:id,nombre',
                'movements' => fn ($q) => $q->latest('creado_en')->limit(2),
            ])
            ->when($statusFilter !== '', fn ($q) => $q->where('estado', $statusFilter))
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    DbSearch::whereCode($sub, 'codigo_interno', $term);
                    DbSearch::orWhereText($sub, 'nombre', $term);
                    DbSearch::orWhereText($sub, 'zona', $term);
                    DbSearch::orWhereCode($sub, 'estante', $term);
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
