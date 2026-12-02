<?php

namespace App\Support\Ui;

use App\Models\CarRequest;
use App\Models\Melt;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Contadores ligeros de pendientes para mostrar en el menú lateral sin ensuciar vistas ni controladores.
 */
final class NavBadges
{
    /** @return array<string, int> */
    public static function counts(): array
    {
        if (app()->runningUnitTests()) {
            return self::compute();
        }

        return Cache::remember('ssmf_nav_badges_v2', now()->addSeconds(20), self::compute(...));
    }

    /** @return array<string, int> */
    private static function compute(): array
    {
        try {
            return [
                'backlog' => (int) Order::query()->where('cantidad_pendiente', '>', 0)->count(),
                'warehouse' => (int) Order::query()
                    ->whereNull('pedido_padre_id')
                    ->where(function ($q): void {
                        $q->whereHas('checklistSteps', fn ($s) => $s->where('numero', 2)->where('estado', 'en_curso'))
                            ->orWhereHas('carRequests', fn ($c) => $c->where('estado', 'abierto'));
                    })
                    ->count(),
                'engineering' => (int) ProcessChecklistStep::query()
                    ->where('numero', 5)
                    ->whereIn('estado', ['pendiente', 'en_curso'])
                    ->whereHas('order', fn ($q) => $q->where('ruta_flujo', '!=', 'solo_modelo')->whereNull('pedido_padre_id'))
                    ->whereHas('order.checklistSteps', fn ($q) => $q->where('numero', 4)->where('estado', 'completado'))
                    ->count(),
                'melts_today' => (int) Melt::query()
                    ->whereDate('fecha', today())
                    ->where('estado', '!=', 'cancelada')
                    ->count(),
                'process' => (int) WorkOrder::query()->where('estado', 'en_proceso')->count(),
                'machining' => (int) ProcessChecklistStep::query()
                    ->where('numero', 11)
                    ->whereIn('estado', ['pendiente', 'en_curso'])
                    ->whereHas('order', fn ($q) => $q->where('maquinado_confirmado', true))
                    ->count(),
                'quality' => (int) ProcessChecklistStep::query()
                    ->where(function ($q): void {
                        $q->where(fn ($sub) => $sub->where('numero', 4)->where('estado', 'en_curso'))
                            ->orWhere(fn ($sub) => $sub->where('numero', 12)->whereIn('estado', ['pendiente', 'en_curso']));
                    })
                    ->count(),
            ];
        } catch (Throwable) {
            return [];
        }
    }
}

