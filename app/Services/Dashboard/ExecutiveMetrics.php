<?php

namespace App\Services\Dashboard;

use App\Models\Company;
use App\Models\Order;
use App\Models\WorkOrder;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ExecutiveMetrics
{
    public function __construct(
        private readonly PlantOverviewMetrics $overview = new PlantOverviewMetrics(),
        private readonly PlantChartsMetrics $charts = new PlantChartsMetrics(),
    ) {}

    /** @return array<string, mixed> */
    public function snapshot(?int $companyId = null, int $daysWindow = 30): array
    {
        if (app()->runningUnitTests()) {
            return $this->computeSnapshot($companyId, $daysWindow);
        }

        $key = 'ssmf_exec_metrics_v1_'.($companyId ?? 'all').'_'.$daysWindow;

        return Cache::remember($key, now()->addSeconds(20), fn (): array => $this->computeSnapshot($companyId, $daysWindow));
    }

    /** @return array<string, mixed> */
    private function computeSnapshot(?int $companyId, int $daysWindow): array
    {
        $furnaceData = FurnaceSnapshot::collect();
        $attention = $this->overview->blocksAndCars($companyId);
        $weeklyMelts = $this->overview->weeklyMelts();
        $kpis = $this->kpis($companyId, $daysWindow, $attention, $weeklyMelts);

        return [
            'kpis' => $kpis,
            'trends' => $this->charts->periodTrends($companyId, $daysWindow),
            'charts' => [
                'production_series' => $this->charts->productionTrendSeries($companyId, $daysWindow),
                'gauges' => $this->charts->liveHealthGauges($companyId, $daysWindow, $kpis),
                'floor_pulse' => $this->charts->floorPulseAndPhases($companyId),
            ],
            'companies' => $this->companyComparison($daysWindow),
            'weekly_load' => $this->weeklyLoad($companyId),
            'furnaces' => $furnaceData['items'],
            'furnace_summary' => $furnaceData['summary'],
            'risk_orders' => $this->riskOrders($companyId),
            'pipeline' => $this->overview->pipelineByArea($companyId),
            'attention' => $attention,
            'gates' => $this->overview->pendingGatesAndWarehouse($companyId),
            'breakdown' => $this->overview->backlogBreakdown($companyId),
            'weekly_melts' => $weeklyMelts,
            'recent_activity' => $this->overview->recentActivity(),
        ];
    }

    /**
     * @param  array{blocked_total: int, open_cars_total: int}  $attention
     * @param  array<string, mixed>  $weeklyMelts
     * @return array<string, int|float|null>
     */
    private function kpis(?int $companyId, int $daysWindow, array $attention, array $weeklyMelts): array
    {
        $todayStr = today()->toDateString();
        $horizonStr = today()->addDays(7)->toDateString();

        $pendingRow = $this->pendingOrdersJoinQuery($companyId)
            ->selectRaw("COALESCE(SUM(CASE WHEN pedidos.tipo_pedido = 'fundicion' THEN pedidos.peso_por_fundir_kg ELSE 0 END), 0) as pending_kg")
            ->selectRaw('COUNT(pedidos.id) as pending_orders')
            ->selectRaw('SUM(CASE WHEN ordenes_compra.fecha_compromiso IS NOT NULL AND DATE(ordenes_compra.fecha_compromiso) <= ? THEN 1 ELSE 0 END) as at_risk_count', [$horizonStr])
            ->selectRaw('SUM(CASE WHEN ordenes_compra.fecha_compromiso IS NOT NULL AND DATE(ordenes_compra.fecha_compromiso) < ? THEN 1 ELSE 0 END) as overdue_count', [$todayStr])
            ->first();

        $pendingKg = (float) ($pendingRow->pending_kg ?? 0);
        $pendingOrders = (int) ($pendingRow->pending_orders ?? 0);
        $atRiskCount = (int) ($pendingRow->at_risk_count ?? 0);
        $overdueCount = (int) ($pendingRow->overdue_count ?? 0);

        $activeRow = $this->workOrdersJoinQuery($companyId)
            ->where('ordenes_trabajo.estado', 'en_proceso')
            ->selectRaw('COUNT(ordenes_trabajo.id) as active_work_orders, COALESCE(SUM(ordenes_trabajo.peso_kg), 0) as active_kg')
            ->first();

        $activeWorkOrders = (int) ($activeRow->active_work_orders ?? 0);
        $activeKg = (float) ($activeRow->active_kg ?? 0);

        $compliance = $this->complianceStats($companyId, $daysWindow);
        $prodQuality = $this->overview->productionAndQualityStats($companyId, $daysWindow);

        return [
            'pending_kg' => $pendingKg,
            'pending_orders' => $pendingOrders,
            'active_work_orders' => $activeWorkOrders,
            'active_kg' => $activeKg,
            'on_time_rate' => $compliance['rate'],
            'completed_count' => $compliance['completed'],
            'on_time_count' => $compliance['on_time'],
            'at_risk_count' => $atRiskCount,
            'overdue_count' => $overdueCount,
            'produced_kg' => $prodQuality['produced_kg'],
            'quality_pass_rate' => $prodQuality['quality_pass_rate'],
            'quality_total' => $prodQuality['quality_total'],
            'quality_approved' => $prodQuality['quality_approved'],
            'quality_rejected' => $prodQuality['quality_rejected'],
            'blocked_count' => $attention['blocked_total'],
            'open_cars_count' => $attention['open_cars_total'],
            'blocked_and_cars_count' => $attention['blocked_total'] + $attention['open_cars_total'],
            'week_melts_count' => (int) $weeklyMelts['total_count'],
            'week_melts_kg' => (float) $weeklyMelts['total_kg'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function companyComparison(int $daysWindow): array
    {
        $horizonStr = today()->addDays(7)->toDateString();

        $companies = Company::query()
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'nombre']);

        $result = [];
        foreach ($companies as $company) {
            /** @var Company $company */
            $pending = $this->pendingOrdersJoinQuery($company->id);
            $compliance = $this->complianceStats($company->id, $daysWindow);
            $producedKg = (float) $this->workOrdersJoinQuery($company->id)
                ->where('ordenes_trabajo.estado', 'terminado')
                ->when($daysWindow > 0, fn ($q) => $q->where('ordenes_trabajo.terminado_en', '>=', now()->subDays($daysWindow)))
                ->sum('ordenes_trabajo.peso_kg');

            $result[] = [
                'id' => $company->id,
                'codigo' => $company->codigo,
                'nombre' => $company->nombre,
                'pending_kg' => (float) (clone $pending)->where('pedidos.tipo_pedido', 'fundicion')->sum('pedidos.peso_por_fundir_kg'),
                'pending_orders' => (clone $pending)->count('pedidos.id'),
                'active_wos' => $this->workOrdersJoinQuery($company->id)
                    ->where('ordenes_trabajo.estado', 'en_proceso')
                    ->count('ordenes_trabajo.id'),
                'on_time_rate' => $compliance['rate'],
                'completed_count' => $compliance['completed'],
                'produced_kg' => $producedKg,
                'at_risk_count' => (clone $pending)
                    ->whereDate('ordenes_compra.fecha_compromiso', '<=', $horizonStr)
                    ->count('pedidos.id'),
            ];
        }

        return $result;
    }

    /** @return array<int, array<string, mixed>> */
    private function weeklyLoad(?int $companyId): array
    {
        $rows = Order::query()
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn ($q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('pedidos.peso_por_fundir_kg', '>', 0)
            ->whereNotNull('pedidos.anio_programacion')
            ->whereNotNull('pedidos.semana_programacion')
            ->selectRaw('pedidos.anio_programacion as anio, pedidos.semana_programacion as semana, SUM(pedidos.peso_por_fundir_kg) as kg_total, COUNT(pedidos.id) as partidas')
            ->groupBy('pedidos.anio_programacion', 'pedidos.semana_programacion')
            ->orderBy('pedidos.anio_programacion')
            ->orderBy('pedidos.semana_programacion')
            ->limit(8)
            ->get();

        $maxKg = (float) ($rows->max('kg_total') ?? 0);

        return $rows->map(function ($row) use ($maxKg): array {
            $kg = (float) $row->kg_total;

            return [
                'year' => (int) $row->anio,
                'week' => (int) $row->semana,
                'label' => Format::isoWeek((int) $row->anio, (int) $row->semana),
                'kg' => $kg,
                'orders_count' => (int) $row->partidas,
                'percent' => $maxKg > 0 ? (int) max(4, round(($kg / $maxKg) * 100)) : 0,
            ];
        })->all();
    }

    private function riskOrders(?int $companyId): Collection
    {
        $horizonStr = today()->addDays(7)->toDateString();

        return Order::query()
            ->select('pedidos.*')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->with([
                'purchaseOrder.company:id,codigo,nombre',
                'purchaseOrder.client:id,nombre',
                'product:id,nombre',
                'processStatus:id,codigo,nombre',
            ])
            ->when($companyId, fn ($q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where(function (Builder $q): void {
                $q->where(fn (Builder $f) => $f->where('pedidos.tipo_pedido', 'fundicion')->where('pedidos.peso_por_fundir_kg', '>', 0))
                    ->orWhere(fn (Builder $m) => $m->where('pedidos.tipo_pedido', 'modelo')->where('pedidos.cantidad_pendiente', '>', 0));
            })
            ->whereDate('ordenes_compra.fecha_compromiso', '<=', $horizonStr)
            ->orderBy('ordenes_compra.fecha_compromiso')
            ->limit(10)
            ->get();
    }

    /** @return array{completed: int, on_time: int, rate: float|null} */
    private function complianceStats(?int $companyId, int $daysWindow): array
    {
        $completedQuery = $this->workOrdersJoinQuery($companyId)
            ->where('ordenes_trabajo.estado', 'terminado')
            ->when($daysWindow > 0, fn ($q) => $q->where('ordenes_trabajo.terminado_en', '>=', now()->subDays($daysWindow)));

        $completed = (clone $completedQuery)->count('ordenes_trabajo.id');
        if ($completed === 0) {
            return ['completed' => 0, 'on_time' => 0, 'rate' => null];
        }

        $onTime = (clone $completedQuery)
            ->where('ordenes_trabajo.terminado_a_tiempo', true)
            ->count('ordenes_trabajo.id');

        return [
            'completed' => $completed,
            'on_time' => $onTime,
            'rate' => round(($onTime / $completed) * 100, 1),
        ];
    }

    private function pendingOrdersJoinQuery(?int $companyId): Builder
    {
        return Order::query()
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn ($q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where(function (Builder $q): void {
                $q->where(fn (Builder $f) => $f->where('pedidos.tipo_pedido', 'fundicion')->where('pedidos.peso_por_fundir_kg', '>', 0))
                    ->orWhere(fn (Builder $m) => $m->where('pedidos.tipo_pedido', 'modelo')->where('pedidos.cantidad_pendiente', '>', 0));
            });
    }

    private function workOrdersJoinQuery(?int $companyId): Builder
    {
        return WorkOrder::query()
            ->join('pedidos', 'pedidos.id', '=', 'ordenes_trabajo.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn ($q) => $q->where('ordenes_compra.empresa_id', $companyId));
    }
}
