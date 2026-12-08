<?php

namespace App\Services\Dashboard;

use App\Models\MeltItem;
use App\Models\QualityInspection;
use App\Models\WorkOrder;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class PlantChartsMetrics
{
    private const MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    /** @return array<string, string|null> */
    public function periodTrends(?int $companyId, int $daysWindow): array
    {
        if ($daysWindow <= 0) {
            return [
                'produced_kg_trend' => null,
                'produced_kg_delta' => null,
                'on_time_trend' => null,
                'on_time_delta' => null,
                'quality_trend' => null,
                'quality_delta' => null,
            ];
        }

        $now = now();
        $currStart = $now->copy()->subDays($daysWindow);
        $prevStart = $now->copy()->subDays($daysWindow * 2);

        $currWo = $this->woWindowStats($companyId, $currStart, $now);
        $prevWo = $this->woWindowStats($companyId, $prevStart, $currStart);

        $producedTrend = null;
        $producedDelta = null;
        if ($prevWo['kg'] > 0) {
            $pctDiff = round((($currWo['kg'] - $prevWo['kg']) / $prevWo['kg']) * 100, 1);
            $producedTrend = $pctDiff > 0 ? 'up' : ($pctDiff < 0 ? 'down' : null);
            $producedDelta = ($pctDiff > 0 ? '+' : '').Format::number($pctDiff, 1).' % vs periodo ant.';
        }

        $onTimeTrend = null;
        $onTimeDelta = null;
        if ($currWo['completed'] > 0 && $prevWo['completed'] > 0) {
            $ptsDiff = round($currWo['on_time_rate'] - $prevWo['on_time_rate'], 1);
            $onTimeTrend = $ptsDiff > 0 ? 'up' : ($ptsDiff < 0 ? 'down' : null);
            $onTimeDelta = ($ptsDiff > 0 ? '+' : '').Format::number($ptsDiff, 1).' pts vs periodo ant.';
        }

        $currQ = $this->qualityWindowStats($companyId, $currStart, $now);
        $prevQ = $this->qualityWindowStats($companyId, $prevStart, $currStart);

        $qualityTrend = null;
        $qualityDelta = null;
        if ($currQ['total'] > 0 && $prevQ['total'] > 0) {
            $qDiff = round($currQ['rate'] - $prevQ['rate'], 1);
            $qualityTrend = $qDiff > 0 ? 'up' : ($qDiff < 0 ? 'down' : null);
            $qualityDelta = ($qDiff > 0 ? '+' : '').Format::number($qDiff, 1).' pts vs periodo ant.';
        }

        return [
            'produced_kg_trend' => $producedTrend,
            'produced_kg_delta' => $producedDelta,
            'on_time_trend' => $onTimeTrend,
            'on_time_delta' => $onTimeDelta,
            'quality_trend' => $qualityTrend,
            'quality_delta' => $qualityDelta,
        ];
    }

    /** @return array<string, mixed> */
    public function productionTrendSeries(?int $companyId, int $daysWindow): array
    {
        [$granularity, $buckets] = $this->buildBuckets($daysWindow);
        $firstStart = $buckets[0]['start'];
        $lastEnd = $buckets[count($buckets) - 1]['end'];

        $rows = WorkOrder::query()
            ->join('pedidos', 'pedidos.id', '=', 'ordenes_trabajo.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('ordenes_trabajo.estado', 'terminado')
            ->whereNotNull('ordenes_trabajo.terminado_en')
            ->where('ordenes_trabajo.terminado_en', '>=', $firstStart)
            ->where('ordenes_trabajo.terminado_en', '<=', $lastEnd)
            ->get(['ordenes_trabajo.peso_kg', 'ordenes_trabajo.terminado_en', 'ordenes_trabajo.terminado_a_tiempo']);

        foreach ($rows as $wo) {
            $finishedAt = $wo->terminado_en;
            if (! $finishedAt) {
                continue;
            }
            foreach ($buckets as $index => $bucket) {
                if ($finishedAt->betweenIncluded($bucket['start'], $bucket['end'])) {
                    $buckets[$index]['kg'] += (float) $wo->peso_kg;
                    $buckets[$index]['completed_ots']++;
                    if ($wo->terminado_a_tiempo) {
                        $buckets[$index]['on_time_ots']++;
                    }
                    break;
                }
            }
        }

        $maxKg = 0.0;
        $totalKg = 0.0;
        $totalOts = 0;
        foreach ($buckets as $bucket) {
            $maxKg = max($maxKg, $bucket['kg']);
            $totalKg += $bucket['kg'];
            $totalOts += $bucket['completed_ots'];
        }

        $formatted = array_map(static function (array $b) use ($maxKg): array {
            $heightPct = $b['kg'] > 0 && $maxKg > 0
                ? max(8, (int) round(($b['kg'] / $maxKg) * 100))
                : 0;

            return [
                'key' => $b['key'],
                'label' => $b['label'],
                'kg' => round($b['kg'], 1),
                'completed_ots' => $b['completed_ots'],
                'on_time_ots' => $b['on_time_ots'],
                'height_pct' => $heightPct,
            ];
        }, $buckets);

        return [
            'granularity' => $granularity,
            'buckets' => $formatted,
            'max_kg' => round($maxKg, 1),
            'total_kg' => round($totalKg, 1),
            'total_ots' => $totalOts,
            'has_data' => $totalOts > 0 || $totalKg > 0,
        ];
    }

    /**
     * @param  array<string, int|float|null>  $kpis
     * @return array<string, array<string, mixed>>
     */
    public function liveHealthGauges(?int $companyId, int $daysWindow, array $kpis): array
    {
        $activeStats = WorkOrder::query()
            ->join('pedidos', 'pedidos.id', '=', 'ordenes_trabajo.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('ordenes_trabajo.estado', 'en_proceso')
            ->selectRaw("COUNT(ordenes_trabajo.id) as active_count, AVG(ordenes_trabajo.avance) as avg_progress, SUM(CASE WHEN ordenes_trabajo.tipo = 'interna' THEN 1 ELSE 0 END) as internal_count, SUM(CASE WHEN ordenes_trabajo.tipo = 'externa' THEN 1 ELSE 0 END) as external_count")
            ->first();

        $porosityCount = QualityInspection::query()
            ->join('ordenes_trabajo', 'ordenes_trabajo.id', '=', 'inspecciones_calidad.orden_trabajo_id')
            ->join('pedidos', 'pedidos.id', '=', 'ordenes_trabajo.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->when($daysWindow > 0, fn (Builder $q) => $q->where('inspecciones_calidad.creado_en', '>=', now()->subDays($daysWindow)))
            ->where('inspecciones_calidad.porosidad', true)
            ->count('inspecciones_calidad.id');

        $onTimeRate = $kpis['on_time_rate'] !== null ? (float) $kpis['on_time_rate'] : null;
        $completedCount = (int) $kpis['completed_count'];
        $onTimeCount = (int) $kpis['on_time_count'];

        $qualityRate = $kpis['quality_pass_rate'] !== null ? (float) $kpis['quality_pass_rate'] : null;
        $qualityTotal = (int) $kpis['quality_total'];

        $activeCount = (int) ($activeStats?->active_count ?? 0);
        $avgProgress = $activeCount > 0 && $activeStats?->avg_progress !== null
            ? round((float) $activeStats->avg_progress, 1)
            : null;

        return [
            'on_time' => [
                'rate' => $onTimeRate,
                'completed' => $completedCount,
                'on_time' => $onTimeCount,
                'late' => max(0, $completedCount - $onTimeCount),
                'tone' => match (true) {
                    $onTimeRate === null => 'neutral',
                    $onTimeRate >= 85 => 'ok',
                    $onTimeRate >= 65 => 'warn',
                    default => 'bad',
                },
            ],
            'quality' => [
                'rate' => $qualityRate,
                'total' => $qualityTotal,
                'approved' => (int) $kpis['quality_approved'],
                'rejected' => (int) $kpis['quality_rejected'],
                'porosity_count' => $porosityCount,
                'tone' => match (true) {
                    $qualityRate === null => 'neutral',
                    $qualityRate >= 90 => 'ok',
                    $qualityRate >= 75 => 'warn',
                    default => 'bad',
                },
            ],
            'floor_progress' => [
                'rate' => $avgProgress,
                'active_count' => $activeCount,
                'internal_count' => (int) ($activeStats?->internal_count ?? 0),
                'external_count' => (int) ($activeStats?->external_count ?? 0),
                'tone' => $activeCount > 0 ? 'ember' : 'neutral',
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function floorPulseAndPhases(?int $companyId): array
    {
        $today = today();
        $weekStart = $today->copy()->startOfWeek()->toDateString();
        $weekEnd = $today->copy()->endOfWeek()->toDateString();

        $floorRow = MeltItem::query()
            ->join('fusiones', 'fusiones.id', '=', 'fusion_partidas.fusion_id')
            ->join('pedidos', 'pedidos.id', '=', 'fusion_partidas.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->whereDate('fusiones.fecha', '>=', $weekStart)
            ->whereDate('fusiones.fecha', '<=', $weekEnd)
            ->where('fusiones.estado', '!=', 'cancelada')
            ->selectRaw('COUNT(fusion_partidas.id) as items_count, COALESCE(SUM(fusion_partidas.piezas_programadas), 0) as scheduled_pieces, COALESCE(SUM(fusion_partidas.piezas_moldeadas), 0) as molded_pieces, COALESCE(SUM(fusion_partidas.piezas_vaciadas), 0) as poured_pieces')
            ->first();

        $scheduled = (int) ($floorRow?->scheduled_pieces ?? 0);
        $molded = (int) ($floorRow?->molded_pieces ?? 0);
        $poured = (int) ($floorRow?->poured_pieces ?? 0);

        /** @var \Illuminate\Database\Eloquent\Collection<int, WorkOrder> $activeWos */
        $activeWos = WorkOrder::query()
            ->join('pedidos', 'pedidos.id', '=', 'ordenes_trabajo.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('ordenes_trabajo.estado', 'en_proceso')
            ->get(['ordenes_trabajo.fase', 'ordenes_trabajo.peso_kg', 'ordenes_trabajo.avance', 'ordenes_trabajo.tipo']);

        $grouped = $activeWos->groupBy(fn (WorkOrder $wo): string => $wo->fase ?: 'Sin fase');
        $maxCount = (int) ($grouped->map->count()->max() ?? 0);

        $phases = $grouped->map(function ($items, string $fase) use ($maxCount): array {
            $count = $items->count();

            return [
                'fase' => $fase,
                'count' => $count,
                'kg' => round((float) $items->sum('peso_kg'), 1),
                'avg_progress' => (int) round((float) $items->avg('avance')),
                'percent' => $maxCount > 0 ? max(12, (int) round(($count / $maxCount) * 100)) : 0,
            ];
        })->sortByDesc('count')->values()->all();

        return [
            'week_label' => Format::isoWeek((int) $today->isoWeekYear(), (int) $today->isoWeek()),
            'items_count' => (int) ($floorRow?->items_count ?? 0),
            'scheduled_pieces' => $scheduled,
            'molded_pieces' => $molded,
            'poured_pieces' => $poured,
            'molded_pct' => $scheduled > 0 ? (int) min(100, round(($molded / $scheduled) * 100)) : 0,
            'poured_pct' => $scheduled > 0 ? (int) min(100, round(($poured / $scheduled) * 100)) : 0,
            'internal_count' => $activeWos->where('tipo', 'interna')->count(),
            'external_count' => $activeWos->where('tipo', 'externa')->count(),
            'phases' => $phases,
        ];
    }

    /** @return array{kg: float, completed: int, on_time_rate: float} */
    private function woWindowStats(?int $companyId, Carbon $from, Carbon $to): array
    {
        $row = WorkOrder::query()
            ->join('pedidos', 'pedidos.id', '=', 'ordenes_trabajo.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('ordenes_trabajo.estado', 'terminado')
            ->where('ordenes_trabajo.terminado_en', '>=', $from)
            ->where('ordenes_trabajo.terminado_en', '<', $to)
            ->selectRaw('COALESCE(SUM(ordenes_trabajo.peso_kg), 0) as kg_total, COUNT(ordenes_trabajo.id) as completed, SUM(CASE WHEN ordenes_trabajo.terminado_a_tiempo IS TRUE THEN 1 ELSE 0 END) as on_time')
            ->first();

        $completed = (int) ($row?->completed ?? 0);
        $onTime = (int) ($row?->on_time ?? 0);

        return [
            'kg' => (float) ($row?->kg_total ?? 0),
            'completed' => $completed,
            'on_time_rate' => $completed > 0 ? ($onTime / $completed) * 100 : 0.0,
        ];
    }

    /** @return array{total: int, rate: float} */
    private function qualityWindowStats(?int $companyId, Carbon $from, Carbon $to): array
    {
        $row = QualityInspection::query()
            ->join('ordenes_trabajo', 'ordenes_trabajo.id', '=', 'inspecciones_calidad.orden_trabajo_id')
            ->join('pedidos', 'pedidos.id', '=', 'ordenes_trabajo.pedido_id')
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn (Builder $q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('inspecciones_calidad.creado_en', '>=', $from)
            ->where('inspecciones_calidad.creado_en', '<', $to)
            ->selectRaw("COUNT(inspecciones_calidad.id) as total, SUM(CASE WHEN inspecciones_calidad.dictamen = 'aprobado' THEN 1 ELSE 0 END) as approved")
            ->first();

        $total = (int) ($row?->total ?? 0);
        $approved = (int) ($row?->approved ?? 0);

        return [
            'total' => $total,
            'rate' => $total > 0 ? ($approved / $total) * 100 : 0.0,
        ];
    }

    /** @return array{0: string, 1: array<int, array<string, mixed>>} */
    private function buildBuckets(int $daysWindow): array
    {
        $today = today();
        $buckets = [];

        if ($daysWindow === 7) {
            for ($i = 6; $i >= 0; $i--) {
                $day = $today->copy()->subDays($i);
                $buckets[] = $this->emptyBucket($day->toDateString(), $this->shortDayMonth($day), $day->copy()->startOfDay(), $day->copy()->endOfDay());
            }

            return ['Por día', $buckets];
        }

        if ($daysWindow === 30 || $daysWindow === 90) {
            $span = $daysWindow === 30 ? 5 : 15;
            $offset = $daysWindow - 1;
            for ($i = 0; $i < 6; $i++) {
                $start = $today->copy()->subDays($offset - ($i * $span))->startOfDay();
                $end = $start->copy()->addDays($span - 1)->endOfDay();
                $label = $start->month === $end->month
                    ? $start->format('d').'–'.$this->shortDayMonth($end)
                    : $this->shortDayMonth($start).'–'.$this->shortDayMonth($end);
                $buckets[] = $this->emptyBucket('b-'.$i, $label, $start, $end);
            }

            return ["Bloques de {$span} días", $buckets];
        }

        for ($i = 5; $i >= 0; $i--) {
            $month = $today->copy()->startOfMonth()->subMonths($i);
            $label = self::MONTHS[$month->month - 1].' '.$month->format('y');
            $buckets[] = $this->emptyBucket($month->format('Y-m'), $label, $month->copy()->startOfMonth(), $month->copy()->endOfMonth());
        }

        return ['Últimos 6 meses', $buckets];
    }

    /** @return array<string, mixed> */
    private function emptyBucket(string $key, string $label, Carbon $start, Carbon $end): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'start' => $start,
            'end' => $end,
            'kg' => 0.0,
            'completed_ots' => 0,
            'on_time_ots' => 0,
        ];
    }

    private function shortDayMonth(Carbon $date): string
    {
        return $date->format('d').' '.self::MONTHS[$date->month - 1];
    }
}

