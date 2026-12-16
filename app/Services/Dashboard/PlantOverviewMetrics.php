<?php

namespace App\Services\Dashboard;

use App\Models\AuditLog;
use App\Models\CarRequest;
use App\Models\Melt;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\QualityInspection;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PlantOverviewMetrics
{
    /** @var array<int, array{key: string, label: string, area_label: string, icon: string, route: string}> */
    private const PIPELINE_AREAS = [
        ['key' => 'venta', 'label' => 'Alta / Ventas', 'area_label' => 'Comercial', 'icon' => 'nav.orders', 'route' => 'backlog'],
        ['key' => 'modelo', 'label' => 'Modelo / Almacén', 'area_label' => 'Modelería', 'icon' => 'nav.warehouse', 'route' => 'warehouse.models'],
        ['key' => 'calidad_g1', 'label' => 'Liberación de modelo', 'area_label' => 'Control de calidad', 'icon' => 'nav.quality', 'route' => 'quality.center'],
        ['key' => 'hoja_proceso', 'label' => 'Hoja de proceso', 'area_label' => 'Ingeniería', 'icon' => 'nav.engineering', 'route' => 'engineering.index'],
        ['key' => 'fundicion', 'label' => 'Fundición / Piso', 'area_label' => 'Producción', 'icon' => 'nav.molding', 'route' => 'floor.board'],
        ['key' => 'envio', 'label' => 'Calidad y Envío', 'area_label' => 'Cierre', 'icon' => 'nav.logistics', 'route' => 'quality.center'],
    ];

    /** @return array<string, int|float|null> */
    public function productionAndQualityStats(?int $companyId, int $daysWindow): array
    {
        $producedKg = (float) WorkOrder::query()
            ->join('pedidos', 'pedidos.id', '=', 'ordenes_trabajo.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('ordenes_trabajo.estado', 'terminado')
            ->when($daysWindow > 0, fn (Builder $q) => $q->where('ordenes_trabajo.terminado_en', '>=', now()->subDays($daysWindow)))
            ->sum('ordenes_trabajo.peso_kg');

        $qualityRow = QualityInspection::query()
            ->join('ordenes_trabajo', 'ordenes_trabajo.id', '=', 'inspecciones_calidad.orden_trabajo_id')
            ->join('pedidos', 'pedidos.id', '=', 'ordenes_trabajo.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->when($daysWindow > 0, fn (Builder $q) => $q->where('inspecciones_calidad.creado_en', '>=', now()->subDays($daysWindow)))
            ->selectRaw("COUNT(inspecciones_calidad.id) as total, SUM(CASE WHEN inspecciones_calidad.dictamen = 'aprobado' THEN 1 ELSE 0 END) as approved, SUM(CASE WHEN inspecciones_calidad.dictamen = 'rechazado' THEN 1 ELSE 0 END) as rejected")
            ->first();

        $total = (int) ($qualityRow?->total ?? 0);
        $approved = (int) ($qualityRow?->approved ?? 0);
        $rejected = (int) ($qualityRow?->rejected ?? 0);

        return [
            'produced_kg' => $producedKg,
            'quality_total' => $total,
            'quality_approved' => $approved,
            'quality_rejected' => $rejected,
            'quality_pass_rate' => $total > 0 ? round(($approved / $total) * 100, 1) : null,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function pipelineByArea(?int $companyId): array
    {
        $buckets = [];
        foreach (self::PIPELINE_AREAS as $area) {
            $url = match ($area['route']) {
                'backlog' => route('backlog'),
                'warehouse.models' => route('warehouse.models'),
                'quality.center' => route('quality.center'),
                'engineering.index' => route('engineering.index'),
                'floor.board' => route('floor.board'),
            };

            $buckets[$area['key']] = $area + [
                'url' => $url,
                'count' => 0,
                'pending_kg' => 0.0,
                'blocked_count' => 0,
                'is_bottleneck' => false,
            ];
        }

        $rows = Order::query()
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->join('estados_proceso', 'estados_proceso.id', '=', 'pedidos.estado_proceso_id')
            ->leftJoin('checklist_procesos', 'checklist_procesos.pedido_id', '=', 'pedidos.id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->whereNull('pedidos.pedido_padre_id')
            ->where(function (Builder $q): void {
                $q->where(fn (Builder $f) => $f->where('pedidos.tipo_pedido', 'fundicion')->where('pedidos.peso_por_fundir_kg', '>', 0))
                    ->orWhere(fn (Builder $m) => $m->where('pedidos.tipo_pedido', 'modelo')->where('pedidos.cantidad_pendiente', '>', 0));
            })
            ->selectRaw("pedidos.id, pedidos.tipo_pedido, pedidos.peso_por_fundir_kg, pedidos.modelo_recibido, pedidos.bloqueo_motivo, estados_proceso.codigo as status_code, MIN(CASE WHEN checklist_procesos.estado NOT IN ('completado', 'omitido') THEN checklist_procesos.numero ELSE NULL END) as next_step")
            ->groupBy('pedidos.id', 'pedidos.tipo_pedido', 'pedidos.peso_por_fundir_kg', 'pedidos.modelo_recibido', 'pedidos.bloqueo_motivo', 'estados_proceso.codigo')
            ->get();

        foreach ($rows as $row) {
            $key = $this->resolveAreaKey(
                $row->next_step !== null ? (int) $row->next_step : null,
                (string) $row->status_code,
                (string) $row->tipo_pedido,
                (bool) $row->modelo_recibido,
            );

            $buckets[$key]['count']++;
            if ($row->tipo_pedido === 'fundicion') {
                $buckets[$key]['pending_kg'] += (float) $row->peso_por_fundir_kg;
            }
            if ($row->bloqueo_motivo !== null && trim((string) $row->bloqueo_motivo) !== '') {
                $buckets[$key]['blocked_count']++;
            }
        }

        $maxCount = max(array_column($buckets, 'count'));
        if ($maxCount > 0) {
            foreach ($buckets as $key => $bucket) {
                if ($bucket['count'] === $maxCount) {
                    $buckets[$key]['is_bottleneck'] = true;
                    break;
                }
            }
        }

        return array_values($buckets);
    }

    /** @return array{blocked_orders: Collection, blocked_total: int, open_cars: Collection, open_cars_total: int} */
    public function blocksAndCars(?int $companyId): array
    {
        $blockedBase = Order::query()
            ->when($companyId, fn (Builder $q) => $q->whereHas('purchaseOrder', fn (Builder $po) => $po->where('empresa_id', $companyId)))
            ->where(function (Builder $q): void {
                $q->where(fn (Builder $f) => $f->where('tipo_pedido', 'fundicion')->where('peso_por_fundir_kg', '>', 0))
                    ->orWhere(fn (Builder $m) => $m->where('tipo_pedido', 'modelo')->where('cantidad_pendiente', '>', 0));
            })
            ->whereNotNull('bloqueo_motivo')
            ->where('bloqueo_motivo', '!=', '');

        $blockedTotal = (clone $blockedBase)->count();
        $blockedOrders = (clone $blockedBase)
            ->with(['purchaseOrder.company:id,codigo', 'purchaseOrder.client:id,nombre', 'product:id,nombre'])
            ->orderBy('bloqueo_desde')
            ->limit(6)
            ->get();

        $carsBase = CarRequest::query()
            ->whereIn('estado', ['abierto', 'atendido'])
            ->when($companyId, fn (Builder $q) => $q->whereHas('order.purchaseOrder', fn (Builder $po) => $po->where('empresa_id', $companyId)));

        $openCarsTotal = (clone $carsBase)->count();
        $openCars = (clone $carsBase)
            ->with(['order.purchaseOrder.company:id,codigo', 'order.purchaseOrder.client:id,nombre', 'order.product:id,nombre'])
            ->orderBy('creado_en')
            ->limit(6)
            ->get();

        return [
            'blocked_orders' => $blockedOrders,
            'blocked_total' => $blockedTotal,
            'open_cars' => $openCars,
            'open_cars_total' => $openCarsTotal,
        ];
    }

    /** @return array<string, int> */
    public function pendingGatesAndWarehouse(?int $companyId): array
    {
        $unscheduled = Order::query()
            ->when($companyId, fn (Builder $q) => $q->whereHas('purchaseOrder', fn (Builder $po) => $po->where('empresa_id', $companyId)))
            ->where(function (Builder $q): void {
                $q->where(fn (Builder $f) => $f->where('tipo_pedido', 'fundicion')->where('peso_por_fundir_kg', '>', 0))
                    ->orWhere(fn (Builder $m) => $m->where('tipo_pedido', 'modelo')->where('cantidad_pendiente', '>', 0));
            })
            ->whereNull('inicio_programacion')
            ->count();

        $filterOrder = function (Builder $q) use ($companyId): void {
            $q->whereNull('pedido_padre_id')
                ->when($companyId, fn (Builder $o) => $o->whereHas('purchaseOrder', fn (Builder $po) => $po->where('empresa_id', $companyId)));
        };

        $gate1Quality = ProcessChecklistStep::query()
            ->where('numero', 4)
            ->where('estado', 'en_curso')
            ->whereHas('order', function (Builder $q) use ($filterOrder): void {
                $filterOrder($q);
                $q->whereNotNull('modelo_ingenieria_liberado_en')
                    ->whereDoesntHave('carRequests', fn (Builder $c) => $c->where('estado', 'abierto'));
            })
            ->count();

        $engineeringPending = ProcessChecklistStep::query()
            ->where('numero', 5)
            ->whereIn('estado', ['pendiente', 'en_curso'])
            ->whereHas('order', function (Builder $q) use ($filterOrder): void {
                $filterOrder($q);
                $q->where('ruta_flujo', '!=', 'solo_modelo')
                    ->whereHas('checklistSteps', fn (Builder $s) => $s->where('numero', 4)->where('estado', 'completado'));
            })
            ->count();

        $machiningQueue = ProcessChecklistStep::query()
            ->where('numero', 11)
            ->whereIn('estado', ['pendiente', 'en_curso'])
            ->whereHas('order', function (Builder $q) use ($filterOrder): void {
                $filterOrder($q);
                $q->where('maquinado_confirmado', true);
            })
            ->count();

        $shippingPending = ProcessChecklistStep::query()
            ->where('numero', 13)
            ->whereIn('estado', ['pendiente', 'en_curso'])
            ->whereHas('order', function (Builder $q) use ($filterOrder): void {
                $filterOrder($q);
                $q->whereHas('checklistSteps', fn (Builder $s) => $s->where('numero', 12)->where('estado', 'completado'));
            })
            ->count();

        $warehouseStats = WarehouseModel::query()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN estado = 'en_resguardo' THEN 1 ELSE 0 END) as stored, SUM(CASE WHEN estado IN ('en_ingenieria', 'en_produccion') THEN 1 ELSE 0 END) as in_use, SUM(CASE WHEN estado = 'entregado_cliente' THEN 1 ELSE 0 END) as delivered")
            ->first();

        return [
            'unscheduled_orders' => $unscheduled,
            'gate1_quality' => $gate1Quality,
            'engineering_pending' => $engineeringPending,
            'machining_queue' => $machiningQueue,
            'shipping_pending' => $shippingPending,
            'models_total' => (int) ($warehouseStats?->total ?? 0),
            'models_stored' => (int) ($warehouseStats?->stored ?? 0),
            'models_in_use' => (int) ($warehouseStats?->in_use ?? 0),
            'models_delivered' => (int) ($warehouseStats?->delivered ?? 0),
        ];
    }

    /** @return array{top_materials: array<int, array<string, mixed>>, top_clients: array<int, array<string, mixed>>} */
    public function backlogBreakdown(?int $companyId): array
    {
        $materialRows = Order::query()
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->join('materiales', 'materiales.id', '=', 'pedidos.material_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('pedidos.tipo_pedido', 'fundicion')
            ->where('pedidos.peso_por_fundir_kg', '>', 0)
            ->selectRaw('materiales.id, materiales.nombre, SUM(pedidos.peso_por_fundir_kg) as kg_total, COUNT(pedidos.id) as partidas')
            ->groupBy('materiales.id', 'materiales.nombre')
            ->orderByDesc('kg_total')
            ->limit(5)
            ->get();

        $clientRows = Order::query()
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->join('clientes', 'clientes.id', '=', 'ordenes_compra.cliente_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('pedidos.tipo_pedido', 'fundicion')
            ->where('pedidos.peso_por_fundir_kg', '>', 0)
            ->selectRaw('clientes.id, clientes.nombre, SUM(pedidos.peso_por_fundir_kg) as kg_total, COUNT(pedidos.id) as partidas')
            ->groupBy('clientes.id', 'clientes.nombre')
            ->orderByDesc('kg_total')
            ->limit(5)
            ->get();

        return [
            'top_materials' => $this->mapBreakdownRows($materialRows),
            'top_clients' => $this->mapBreakdownRows($clientRows),
        ];
    }

    /** @return array<string, mixed> */
    public function weeklyMelts(): array
    {
        $today = today();
        $weekStart = $today->copy()->startOfWeek()->toDateString();
        $weekEnd = $today->copy()->endOfWeek()->toDateString();
        $todayStr = $today->toDateString();

        /** @var \Illuminate\Database\Eloquent\Collection<int, Melt> $melts */
        $melts = Melt::query()
            ->with(['material:id,nombre', 'furnaces:id,nombre'])
            ->whereDate('fecha', '>=', $weekStart)
            ->whereDate('fecha', '<=', $weekEnd)
            ->where('estado', '!=', 'cancelada')
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->get();

        $totalKg = (float) $melts->sum('peso_asignado_kg');
        $totalCapacityKg = (float) $melts->sum('capacidad_total_kg');

        $upcoming = $melts
            ->filter(fn (Melt $m): bool => $m->fecha !== null && $m->fecha->format('Y-m-d') >= $todayStr)
            ->take(4)
            ->values();

        if ($upcoming->isEmpty()) {
            $upcoming = $melts->take(4)->values();
        }

        return [
            'week_label' => Format::isoWeek((int) $today->isoWeekYear(), (int) $today->isoWeek()),
            'total_count' => $melts->count(),
            'total_kg' => $totalKg,
            'total_capacity_kg' => $totalCapacityKg,
            'avg_load_pct' => $totalCapacityKg > 0 ? (int) min(100, round(($totalKg / $totalCapacityKg) * 100)) : null,
            'by_slot' => [
                'verde' => $melts->where('franja', 'verde')->count(),
                'naranja' => $melts->where('franja', 'naranja')->count(),
                'roja' => $melts->where('franja', 'roja')->count(),
            ],
            'upcoming' => $upcoming,
        ];
    }

    public function recentActivity(): Collection
    {
        return AuditLog::query()
            ->with('user:id,nombre')
            ->orderByDesc('id')
            ->limit(6)
            ->get();
    }

    private function resolveAreaKey(?int $nextStep, string $statusCode, string $orderType, bool $modelReceived): string
    {
        if ($nextStep !== null) {
            return match (true) {
                $nextStep <= 1 => 'venta',
                $nextStep <= 3 => 'modelo',
                $nextStep === 4 => 'calidad_g1',
                $nextStep === 5 => 'hoja_proceso',
                $nextStep <= 11 => 'fundicion',
                default => 'envio',
            };
        }

        if ($statusCode === 'modelo_pendiente' || ($orderType === 'fundicion' && ! $modelReceived)) {
            return 'modelo';
        }

        if (in_array($statusCode, ['moldeo', 'programado', 'fusion', 'tratamiento_termico', 'maquinado', 'acabados'], true)) {
            return 'fundicion';
        }

        if ($statusCode === 'calidad') {
            return 'envio';
        }

        return 'venta';
    }

    /** @return array<int, array<string, mixed>> */
    private function mapBreakdownRows(Collection $rows): array
    {
        $maxKg = (float) ($rows->max('kg_total') ?? 0);

        return $rows->map(function ($row) use ($maxKg): array {
            $kg = (float) $row->kg_total;

            return [
                'id' => (int) $row->id,
                'nombre' => (string) $row->nombre,
                'kg' => $kg,
                'orders_count' => (int) $row->partidas,
                'percent' => $maxKg > 0 ? (int) max(6, round(($kg / $maxKg) * 100)) : 0,
            ];
        })->all();
    }
}

