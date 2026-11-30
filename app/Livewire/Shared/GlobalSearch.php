<?php

namespace App\Livewire\Shared;

use App\Models\Client;
use App\Models\Order;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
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
        $like = "%{$term}%";

        return Order::query()
            ->select(['id', 'codigo', 'tipo_pedido', 'producto_id', 'peso_por_fundir_kg'])
            ->with('product:id,nombre')
            ->where('codigo', 'like', $like)
            ->orWhereHas('product', fn ($q) => $q->where('nombre', 'like', $like)->orWhere('codigo_interno', 'like', $like))
            ->limit(5)
            ->get();
    }

    private function searchWorkOrders(string $term): Collection
    {
        return WorkOrder::query()
            ->select(['id', 'codigo', 'tipo', 'estado', 'avance'])
            ->where('codigo', 'like', "%{$term}%")
            ->limit(5)
            ->get();
    }

    private function searchClients(string $term): Collection
    {
        $like = "%{$term}%";

        return Client::query()
            ->select(['id', 'nombre', 'rfc'])
            ->where('nombre', 'like', $like)
            ->orWhere('rfc', 'like', $like)
            ->limit(5)
            ->get();
    }

    private function searchModels(string $term): Collection
    {
        $like = "%{$term}%";

        return WarehouseModel::query()
            ->select(['id', 'codigo_interno', 'nombre', 'zona', 'estante', 'repisa', 'estado'])
            ->where('codigo_interno', 'like', $like)
            ->orWhere('nombre', 'like', $like)
            ->limit(5)
            ->get();
    }
}
