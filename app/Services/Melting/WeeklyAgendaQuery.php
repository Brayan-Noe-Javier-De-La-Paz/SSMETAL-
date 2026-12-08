<?php

namespace App\Services\Melting;

use App\Models\Melt;
use App\Models\MeltItem;
use App\Models\Order;
use App\Support\Format;
use Carbon\CarbonImmutable;

class WeeklyAgendaQuery
{
    private const DAY_NAMES = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    private const MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    /** @return array<string, mixed> */
    public function weekGrid(CarbonImmutable $monday, ?int $materialId = null, ?string $loadFamily = null): array
    {
        $start = $monday->startOfWeek();
        $end = $start->addDays(6);

        $melts = Melt::query()
            ->with([
                'material:id,nombre,familia_carga',
                'furnaces:id,nombre,capacidad_kg',
                'items.order:id,codigo,producto_id',
                'items.order.product:id,nombre',
            ])
            ->whereBetween('fecha', [$start->toDateString(), $end->toDateString()])
            ->when($materialId, fn ($q) => $q->where('material_id', $materialId))
            ->when($loadFamily, fn ($q) => $q->whereHas('material', fn ($m) => $m->where('familia_carga', $loadFamily)))
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->get();

        $meltsByDate = [];
        foreach ($melts as $melt) {
            /** @var Melt $melt */
            $meltsByDate[$melt->fecha->toDateString()][] = $melt;
        }

        $hasSundayMelts = ! empty($meltsByDate[$end->toDateString()]);
        $dayCount = $hasSundayMelts ? 7 : 6;
        $workdaySlots = config('foundry.workday_slots', []);
        $todayStr = today()->toDateString();

        $days = [];
        $totalMelts = 0;
        $totalKg = 0.0;
        $orangeCount = 0;
        $redCount = 0;
        $freeSlotsCount = 0;

        for ($i = 0; $i < $dayCount; $i++) {
            $day = $start->addDays($i);
            $dateStr = $day->toDateString();
            $dayMelts = array_values(array_filter(
                $meltsByDate[$dateStr] ?? [],
                fn (Melt $m): bool => $m->estado !== 'cancelada',
            ));

            $dayKg = 0.0;
            foreach ($dayMelts as $m) {
                $totalMelts++;
                $dayKg += (float) $m->peso_asignado_kg;
                if ($m->franja === 'roja') {
                    $redCount++;
                } else {
                    $orangeCount++;
                }
            }
            $totalKg += $dayKg;

            $freeSlots = [];
            foreach ($workdaySlots as $slot) {
                if (! $this->overlapsDayMelts($dayMelts, $slot['start'], $slot['end'])) {
                    $freeSlots[] = $slot;
                    $freeSlotsCount++;
                }
            }

            $days[] = [
                'date' => $dateStr,
                'day_name' => self::DAY_NAMES[(int) $day->isoWeekday()],
                'day_label' => $day->format('d').' '.self::MONTHS[(int) $day->format('n') - 1],
                'is_today' => $dateStr === $todayStr,
                'melts' => $dayMelts,
                'free_slots' => $freeSlots,
                'total_kg' => round($dayKg, 3),
            ];
        }

        return [
            'days' => $days,
            'summary' => [
                'week_label' => Format::isoWeek($start->isoWeekYear, $start->isoWeek),
                'total_melts' => $totalMelts,
                'total_kg' => round($totalKg, 3),
                'orange_count' => $orangeCount,
                'red_count' => $redCount,
                'free_slots_count' => $freeSlotsCount,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function pendingCandidates(?int $materialId = null, string $search = '', ?string $loadFamily = null): array
    {
        $like = trim($search) !== '' ? '%'.trim($search).'%' : null;

        $orders = Order::query()
            ->with([
                'purchaseOrder.company:id,codigo',
                'purchaseOrder.client:id,nombre',
                'product:id,nombre',
                'material:id,nombre,familia_carga',
            ])
            ->where('tipo_pedido', 'fundicion')
            ->where('peso_por_fundir_kg', '>', 0)
            ->where('cantidad_pendiente', '>', 0)
            ->where(function ($q): void {
                $q->whereNotNull('hoja_proceso_generada_en')
                    ->orWhereHas('checklistSteps', fn ($s) => $s->where('numero', 5)->where('estado', 'completado'));
            })
            ->when($materialId, fn ($q) => $q->where('material_id', $materialId))
            ->when($loadFamily, fn ($q) => $q->whereHas('material', fn ($m) => $m->where('familia_carga', $loadFamily)))
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->where('codigo', 'like', $like)
                        ->orWhereHas('product', fn ($p) => $p->where('nombre', 'like', $like))
                        ->orWhereHas('purchaseOrder.client', fn ($c) => $c->where('nombre', 'like', $like));
                });
            })
            ->orderBy('creado_en')
            ->limit(40)
            ->get();

        if ($orders->isEmpty()) {
            return [];
        }

        $orderIds = $orders->pluck('id')->all();
        $committedByOrder = MeltItem::query()
            ->join('fusiones', 'fusiones.id', '=', 'fusion_partidas.fusion_id')
            ->whereIn('fusion_partidas.pedido_id', $orderIds)
            ->whereIn('fusiones.estado', ['programada', 'en_proceso'])
            ->selectRaw('fusion_partidas.pedido_id, SUM(fusion_partidas.piezas_programadas - fusion_partidas.piezas_vaciadas) as comprometidas')
            ->groupBy('fusion_partidas.pedido_id')
            ->pluck('comprometidas', 'fusion_partidas.pedido_id');

        $candidates = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $committed = max(0, (int) ($committedByOrder[$order->id] ?? 0));
            $availablePieces = max(0, (int) $order->cantidad_pendiente - $committed);

            if ($availablePieces <= 0) {
                continue;
            }

            $unitWeight = (float) $order->peso_unitario_kg;
            $candidates[] = [
                'order_id' => $order->id,
                'codigo' => $order->codigo,
                'company_code' => $order->purchaseOrder?->company?->codigo ?? Format::EMPTY,
                'client_name' => $order->purchaseOrder?->client?->nombre ?? Format::EMPTY,
                'product_name' => $order->product?->nombre ?? Format::EMPTY,
                'material_id' => (int) $order->material_id,
                'material_name' => $order->material?->nombre ?? Format::EMPTY,
                'load_family' => $order->material?->familia_carga,
                'pending_pieces' => (int) $order->cantidad_pendiente,
                'committed_pieces' => $committed,
                'available_pieces' => $availablePieces,
                'unit_weight_kg' => $unitWeight,
                'available_weight_kg' => round($availablePieces * $unitWeight, 3),
                'model_available' => (bool) $order->modelo_recibido,
            ];
        }

        return $candidates;
    }

    /** @param array<int, Melt> $melts */
    private function overlapsDayMelts(array $melts, string $start, string $end): bool
    {
        foreach ($melts as $melt) {
            if ($melt->hora_inicio < $end && $melt->hora_fin > $start) {
                return true;
            }
        }

        return false;
    }
}
