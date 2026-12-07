<?php

namespace App\Livewire\Shared;

use App\Models\Client;
use App\Models\Order;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Component;

class GlobalSearch extends Component
{
    public bool $open = false;

    public string $q = '';

    public function openModal(): void
    {
        $this->open = true;
    }

    public function closeModal(): void
    {
        $this->open = false;
        $this->q = '';
    }

    public function render(): View
    {
        $term = trim($this->q);
        $hasQuery = mb_strlen($term) >= 2;

        return view('livewire.shared.global-search', [
            'hasQuery' => $hasQuery,
            'orders' => $hasQuery ? $this->searchOrders($term) : collect(),
            'workOrders' => $hasQuery ? $this->searchWorkOrders($term) : collect(),
            'clients' => $hasQuery ? $this->searchClients($term) : collect(),
            'models' => $hasQuery ? $this->searchModels($term) : collect(),
        ]);
    }

    private function searchOrders(string $term): Collection
    {
        $query = Order::query()
            ->select(['id', 'uuid', 'codigo', 'tipo_pedido', 'producto_id', 'peso_por_fundir_kg'])
            ->with('product:id,nombre');

        if (Str::isUuid($term)) {
            return $query->where('uuid', $term)->limit(5)->get();
        }

        $like = "%{$term}%";

        return $query
            ->where('codigo', 'like', $like)
            ->orWhereHas('product', fn ($q) => $q->where('nombre', 'like', $like)->orWhere('codigo_interno', 'like', $like))
            ->limit(5)
            ->get();
    }

    private function searchWorkOrders(string $term): Collection
    {
        $query = WorkOrder::query()
            ->select(['id', 'uuid', 'codigo', 'tipo', 'estado', 'avance']);

        if (Str::isUuid($term)) {
            return $query->where('uuid', $term)->limit(5)->get();
        }

        return $query
            ->where('codigo', 'like', "%{$term}%")
            ->limit(5)
            ->get();
    }

    private function searchClients(string $term): Collection
    {
        $query = Client::query()
            ->select(['id', 'uuid', 'nombre', 'rfc']);

        if (Str::isUuid($term)) {
            return $query->where('uuid', $term)->limit(5)->get();
        }

        $like = "%{$term}%";

        return $query
            ->where('nombre', 'like', $like)
            ->orWhere('rfc', 'like', $like)
            ->limit(5)
            ->get();
    }

    private function searchModels(string $term): Collection
    {
        $query = WarehouseModel::query()
            ->select(['id', 'uuid', 'codigo_interno', 'nombre', 'zona', 'estante', 'repisa', 'estado']);

        if (Str::isUuid($term)) {
            return $query->where('uuid', $term)->limit(5)->get();
        }

        $like = "%{$term}%";

        return $query
            ->where('codigo_interno', 'like', $like)
            ->orWhere('nombre', 'like', $like)
            ->limit(5)
            ->get();
    }
}
