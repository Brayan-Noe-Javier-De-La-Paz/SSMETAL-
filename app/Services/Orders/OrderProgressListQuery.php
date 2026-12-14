<?php

namespace App\Services\Orders;

use App\Models\Company;
use App\Models\Order;
use App\Models\User;
use App\Services\Floor\ChecklistService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Consulta paginada y resumen por 6 bloques para el directorio de Progreso de pedidos.
 */
class OrderProgressListQuery
{
    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly OrderStageMap $stageMap,
    ) {}

    /**
     * @param  array{search?: string, statusFilter?: string, companyId?: string}  $filters
     * @return array{
     *     orders: LengthAwarePaginator,
     *     summariesByOrder: array<int, array<string, mixed>>,
     *     counts: array<string, int>,
     *     companies: array<int, string>
     * }
     */
    public function paginate(array $filters, User $user, int $perPage = 15): array
    {
        $query = $this->applyFilters(Order::query(), $filters)
            ->with([
                'purchaseOrder.company:id,codigo,nombre',
                'purchaseOrder.client:id,nombre',
                'product:id,codigo_interno,nombre',
                'material:id,nombre',
                'processStatus:id,codigo,nombre',
                'checklistSteps',
                'carRequests',
            ])
            ->orderByRaw('bloqueo_motivo IS NOT NULL DESC')
            ->orderByRaw('cantidad_pendiente > 0 DESC')
            ->orderByRaw('inicio_programacion IS NULL ASC')
            ->orderBy('inicio_programacion')
            ->orderByDesc('id');

        $orders = $query->paginate($perPage);

        $summariesByOrder = [];
        foreach ($orders->getCollection() as $order) {
            /** @var Order $order */
            $steps = $order->checklistSteps->count() >= 13
                ? $order->checklistSteps
                : $this->checklist->ensureForOrder($order);
            $summary = $this->stageMap->build($order, $steps, $user);
            $summary['done_steps'] = $steps->whereIn('estado', ['completado', 'omitido'])->count();
            $summariesByOrder[$order->id] = $summary;
        }

        return [
            'orders' => $orders,
            'summariesByOrder' => $summariesByOrder,
            'counts' => $this->statusCounts(),
            'companies' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
        ];
    }

    /** @param array{search?: string, statusFilter?: string, companyId?: string} $filters */
    private function applyFilters(Builder $query, array $filters): Builder
    {
        $statusFilter = (string) ($filters['statusFilter'] ?? 'all');
        $companyId = (string) ($filters['companyId'] ?? '');
        $search = trim((string) ($filters['search'] ?? ''));

        if ($statusFilter === 'active') {
            $query->where('cantidad_pendiente', '>', 0);
        } elseif ($statusFilter === 'blocked') {
            $query->where(function (Builder $q): void {
                $q->whereNotNull('bloqueo_motivo')
                    ->orWhereHas('carRequests', fn (Builder $c) => $c->where('estado', 'abierto'));
            });
        } elseif ($statusFilter === 'unscheduled') {
            $query->whereNull('inicio_programacion')->where('cantidad_pendiente', '>', 0);
        } elseif ($statusFilter === 'completed') {
            $query->where('cantidad_pendiente', '<=', 0);
        }

        if (is_numeric($companyId)) {
            $query->whereHas('purchaseOrder', fn (Builder $q) => $q->where('empresa_id', (int) $companyId));
        }

        if ($search !== '') {
            if (Str::isUuid($search)) {
                $query->where('uuid', $search);
            } else {
                $term = "%{$search}%";
                $query->where(function (Builder $q) use ($term): void {
                    $q->whereLike('codigo', $term)
                        ->orWhereHas('product', fn (Builder $p) => $p->whereLike('nombre', $term)->orWhereLike('codigo_interno', $term))
                        ->orWhereHas('purchaseOrder', fn (Builder $p) => $p
                            ->whereLike('numero_interno', $term)
                            ->orWhereLike('numero_externo', $term)
                            ->orWhereHas('client', fn (Builder $c) => $c->whereLike('nombre', $term)));
                });
            }
        }

        return $query;
    }

    /** @return array<string, int> */
    private function statusCounts(): array
    {
        $row = Order::query()
            ->selectRaw('COUNT(*) as total_all')
            ->selectRaw('SUM(CASE WHEN cantidad_pendiente > 0 THEN 1 ELSE 0 END) as total_active')
            ->selectRaw('SUM(CASE WHEN inicio_programacion IS NULL AND cantidad_pendiente > 0 THEN 1 ELSE 0 END) as total_unscheduled')
            ->selectRaw('SUM(CASE WHEN cantidad_pendiente <= 0 THEN 1 ELSE 0 END) as total_completed')
            ->first();

        return [
            'all' => (int) ($row->total_all ?? 0),
            'active' => (int) ($row->total_active ?? 0),
            'blocked' => Order::query()->where(function (Builder $q): void {
                $q->whereNotNull('bloqueo_motivo')
                    ->orWhereHas('carRequests', fn (Builder $c) => $c->where('estado', 'abierto'));
            })->count(),
            'unscheduled' => (int) ($row->total_unscheduled ?? 0),
            'completed' => (int) ($row->total_completed ?? 0),
        ];
    }
}

