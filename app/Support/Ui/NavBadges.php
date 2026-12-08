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
            $modelsFlow = (int) Order::query()
                ->whereNull('pedido_padre_id')
                ->where('cantidad_pendiente', '>', 0)
                ->where('modelo_estado', '!=', 'liberado')
                ->whereDoesntHave('checklistSteps', fn ($s) => $s->where('numero', 4)->where('estado', 'completado'))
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

            return [
                'backlog' => (int) Order::query()->where('cantidad_pendiente', '>', 0)->count(),
                'models_flow' => $modelsFlow,
                'warehouse' => 0,
                'engineering' => $surveyPending + $sheetPending,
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

