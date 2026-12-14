<?php

namespace App\Services\Dashboard;

use App\Models\Melt;
use App\Models\Order;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ProductionSummary
{
    /** @return array<string, mixed> */
    public function snapshot(?int $companyId = null): array
    {
        if (app()->runningUnitTests()) {
            return $this->computeSnapshot($companyId);
        }

        $key = 'ssmf_prod_summary_v1_'.($companyId ?? 'all');

        return Cache::remember($key, now()->addSeconds(15), fn (): array => $this->computeSnapshot($companyId));
    }

    /** @return array<string, mixed> */
    private function computeSnapshot(?int $companyId): array
    {
        $furnaceData = FurnaceSnapshot::collect();
        $todayMelts = $this->todayMelts();
        $activeWos = $this->activeWorkOrders($companyId);

        $unscheduledBase = $this->pendingOrdersQuery($companyId)->whereNull('inicio_programacion');
        $missingModelsBase = Order::query()
            ->when($companyId, fn ($q) => $q->whereHas('purchaseOrder', fn ($po) => $po->where('empresa_id', $companyId)))
            ->where('tipo_pedido', 'fundicion')
            ->where('peso_por_fundir_kg', '>', 0)
            ->where('modelo_recibido', false);

        $unscheduledCount = (clone $unscheduledBase)->count();
        $missingModelsCount = (clone $missingModelsBase)->count();

        $delayedWos = $this->filterDelayedWorkOrders($activeWos);

        return [
            'counters' => [
                'furnaces_active' => $furnaceData['summary']['in_progress'],
                'furnaces_available' => $furnaceData['summary']['available'],
                'furnaces_total' => $furnaceData['summary']['total'],
                'active_wos' => $activeWos->count(),
                'today_melts' => $todayMelts->count(),
                'unscheduled_count' => $unscheduledCount,
                'missing_models_count' => $missingModelsCount,
                'delayed_wos_count' => $delayedWos->count(),
                'open_alerts' => $unscheduledCount + $missingModelsCount + $delayedWos->count(),
            ],
            'furnaces' => $furnaceData['items'],
            'today_melts' => $todayMelts,
            'phase_summary' => $this->phaseSummary($activeWos),
            'unscheduled_orders' => (clone $unscheduledBase)
                ->with(['purchaseOrder.company:id,codigo', 'purchaseOrder.client:id,nombre', 'product:id,nombre'])
                ->orderBy('creado_en')
                ->limit(8)
                ->get(),
            'missing_model_orders' => (clone $missingModelsBase)
                ->with(['purchaseOrder.company:id,codigo', 'purchaseOrder.client:id,nombre', 'product:id,nombre'])
                ->orderBy('creado_en')
                ->limit(8)
                ->get(),
            'delayed_wos' => $delayedWos->take(8)->values(),
        ];
    }

    private function todayMelts(): Collection
    {
        return Melt::query()
            ->with(['material:id,nombre', 'furnaces:id,nombre', 'items'])
            ->whereDate('fecha', today())
            ->orderBy('hora_inicio')
            ->get();
    }

    private function activeWorkOrders(?int $companyId): Collection
    {
        return WorkOrder::query()
            ->with([
                'order.purchaseOrder.company:id,codigo',
                'order.purchaseOrder.client:id,nombre',
                'order.product:id,nombre',
                'furnace:id,nombre',
            ])
            ->where('estado', 'en_proceso')
            ->when($companyId, fn ($q) => $q->whereHas('order.purchaseOrder', fn ($po) => $po->where('empresa_id', $companyId)))
            ->orderBy('iniciado_en')
            ->get();
    }

    /** @return array<int, array{fase: string, total: int}> */
    private function phaseSummary(Collection $activeWos): array
    {
        return $activeWos
            ->groupBy(fn (WorkOrder $wo): string => $wo->fase ?: 'Sin fase')
            ->map(fn (Collection $items, string $fase): array => [
                'fase' => $fase,
                'total' => $items->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    private function filterDelayedWorkOrders(Collection $activeWos): Collection
    {
        $today = today();

        return $activeWos->filter(function (WorkOrder $wo) use ($today): bool {
            $commitment = $wo->order?->purchaseOrder?->fecha_compromiso;
            if ($commitment && $commitment->lt($today)) {
                return true;
            }

            return $wo->iniciado_en !== null
                && (int) $wo->minutos_estimados > 0
                && $wo->iniciado_en->copy()->addMinutes((int) $wo->minutos_estimados)->isPast();
        });
    }

    private function pendingOrdersQuery(?int $companyId): Builder
    {
        return Order::query()
            ->when($companyId, fn ($q) => $q->whereHas('purchaseOrder', fn ($po) => $po->where('empresa_id', $companyId)))
            ->where(function (Builder $q): void {
                $q->where(fn (Builder $f) => $f->where('tipo_pedido', 'fundicion')->where('peso_por_fundir_kg', '>', 0))
                    ->orWhere(fn (Builder $m) => $m->where('tipo_pedido', 'modelo')->where('cantidad_pendiente', '>', 0));
            });
    }
}
