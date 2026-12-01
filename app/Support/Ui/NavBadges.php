<?php

namespace App\Support\Ui;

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

        return Cache::remember('ssmf_nav_badges_v1', now()->addSeconds(20), self::compute(...));
    }

    /** @return array<string, int> */
    private static function compute(): array
    {
        try {
            return [
                'backlog' => (int) Order::query()->where('cantidad_pendiente', '>', 0)->count(),
                'engineering' => (int) ProcessChecklistStep::query()
                    ->where('numero', 4)
                    ->whereIn('estado', ['pendiente', 'en_curso'])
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
                    ->whereIn('numero', [5, 12])
                    ->whereIn('estado', ['pendiente', 'en_curso'])
                    ->count(),
            ];
        } catch (Throwable) {
            return [];
        }
    }
}

