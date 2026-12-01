<?php

namespace App\Services\Dashboard;

use App\Models\Company;
use App\Models\Order;
use App\Models\WorkOrder;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ExecutiveMetrics
{
    /** @return array<string, mixed> */
    public function snapshot(?int $companyId = null, int $daysWindow = 30): array
    {
        $furnaceData = FurnaceSnapshot::collect();

        return [
            'kpis' => $this->kpis($companyId, $daysWindow),
            'companies' => $this->companyComparison($daysWindow),
            'weekly_load' => $this->weeklyLoad($companyId),
            'furnaces' => $furnaceData['items'],
            'furnace_summary' => $furnaceData['summary'],
            'risk_orders' => $this->riskOrders($companyId),
        ];
    }

    /** @return array<string, int|float|null> */
    private function kpis(?int $companyId, int $daysWindow): array
    {
        $pendingBase = $this->pendingOrdersJoinQuery($companyId);
        $pendingKg = (float) (clone $pendingBase)
            ->where('pedidos.tipo_pedido', 'fundicion')
            ->sum('pedidos.peso_por_fundir_kg');
        $pendingOrders = (clone $pendingBase)->count('pedidos.id');

        $activeBase = $this->workOrdersJoinQuery($companyId)->where('ordenes_trabajo.estado', 'en_proceso');
        $activeWorkOrders = (clone $activeBase)->count('ordenes_trabajo.id');
        $activeKg = (float) (clone $activeBase)->sum('ordenes_trabajo.peso_kg');

        $compliance = $this->complianceStats($companyId, $daysWindow);

        $todayStr = today()->toDateString();
        $horizonStr = today()->addDays(7)->toDateString();

        $atRiskCount = (clone $pendingBase)
            ->whereDate('ordenes_compra.fecha_compromiso', '<=', $horizonStr)
            ->count('pedidos.id');
        $overdueCount = (clone $pendingBase)
            ->whereDate('ordenes_compra.fecha_compromiso', '<', $todayStr)
            ->count('pedidos.id');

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
