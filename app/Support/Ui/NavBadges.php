<?php

namespace App\Support\Ui;

use App\Models\CarRequest;
use App\Models\Melt;
use App\Models\MeltItem;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\WorkOrder;
use App\Support\Modules;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Contadores ligeros de pendientes para mostrar en el menú lateral sin ensuciar vistas ni controladores.
 */
final class NavBadges
{
    private const CACHE_KEY = 'ssmf_nav_badges_v5';

    /** @return array<string, int> */
    public static function counts(): array
    {
        if (app()->runningUnitTests()) {
            return self::compute();
        }

        return Cache::remember(self::CACHE_KEY, now()->addSeconds(30), self::compute(...));
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, int> */
    private static function compute(): array
    {
        try {
            $activeOrders = (int) Order::query()
                ->whereNull('pedido_padre_id')
                ->where('cantidad_pendiente', '>', 0)
                ->count();

            $modelsFlow = (int) Order::query()
                ->whereNull('pedido_padre_id')
                ->where('cantidad_pendiente', '>', 0)
                ->where('modelo_estado', '!=', 'liberado')
                ->where('dibujo_estado', '!=', 'levantamiento_ingenieria')
                ->whereDoesntHave('carRequests', fn ($c) => $c->where('estado', 'abierto'))
                ->whereDoesntHave('checklistSteps', fn ($s) => $s->where('numero', 4)->whereIn('estado', ['en_curso', 'completado']))
                ->count();

            $engineeringValidation = (int) Order::query()
                ->whereNull('pedido_padre_id')
                ->whereNull('modelo_ingenieria_liberado_en')
                ->where('modelo_estado', '!=', 'liberado')
                ->whereDoesntHave('carRequests', fn ($c) => $c->where('estado', 'abierto'))
                ->whereHas('checklistSteps', fn ($s) => $s->where('numero', 4)->where('estado', 'en_curso'))
                ->count();

            $surveyPending = (int) Order::query()
                ->whereNull('pedido_padre_id')
                ->where('dibujo_estado', 'levantamiento_ingenieria')
                ->count();

            $sheetPending = (int) ProcessChecklistStep::query()
                ->where('numero', 5)
                ->whereIn('estado', ['pendiente', 'en_curso'])
                ->whereHas('order', fn ($q) => $q->where('ruta_flujo', '!=', 'solo_modelo')->whereNull('pedido_padre_id'))
                ->whereHas('order.checklistSteps', fn ($q) => $q->where('numero', 4)->where('estado', 'completado'))
                ->count();

            $qualityGate1 = (int) Order::query()
                ->whereNull('pedido_padre_id')
                ->whereNotNull('modelo_ingenieria_liberado_en')
                ->where('modelo_estado', '!=', 'liberado')
                ->whereDoesntHave('carRequests', fn ($c) => $c->where('estado', 'abierto'))
                ->whereHas('checklistSteps', fn ($s) => $s->where('numero', 4)->where('estado', 'en_curso'))
                ->count();

            $qualityGate2 = Modules::enabled('quality_gate2')
                ? (int) ProcessChecklistStep::query()
                    ->where('numero', 12)
                    ->whereIn('estado', ['pendiente', 'en_curso'])
                    ->whereHas('order', fn ($q) => $q->whereNull('pedido_padre_id'))
                    ->whereHas('order.workOrders', fn ($q) => $q->where('estado', 'terminado'))
                    ->count()
                : 0;

            $floorPending = (int) MeltItem::query()
                ->whereColumn('piezas_vaciadas', '<', 'piezas_programadas')
                ->whereHas('melt', fn ($m) => $m->where('estado', '!=', 'cancelada'))
                ->count();

            return [
                'backlog' => $activeOrders,
                'models_flow' => $modelsFlow,
                'engineering_validation' => $engineeringValidation,
                'warehouse' => 0,
                'engineering' => $surveyPending + $sheetPending,
                'melts_today' => (int) Melt::query()
                    ->whereDate('fecha', today())
                    ->where('estado', '!=', 'cancelada')
                    ->count(),
                'floor_pending' => $floorPending,
                'process' => (int) WorkOrder::query()->where('estado', 'en_proceso')->count(),
                'machining' => (int) ProcessChecklistStep::query()
                    ->where('numero', 11)
                    ->whereIn('estado', ['pendiente', 'en_curso'])
                    ->whereHas('order', fn ($q) => $q->where('maquinado_confirmado', true))
                    ->count(),
                'quality' => $qualityGate1 + $qualityGate2,
                'open_cars' => (int) CarRequest::query()->where('estado', 'abierto')->count(),
            ];
        } catch (Throwable) {
            return [];
        }
    }
}
