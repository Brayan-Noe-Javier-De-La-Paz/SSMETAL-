<?php

namespace App\Services\Dashboard;

use App\Models\Furnace;

final class FurnaceSnapshot
{
    /** @return array{items: array<int, array<string, mixed>>, summary: array<string, int|float|null>} */
    public static function collect(): array
    {
        $furnaces = Furnace::query()
            ->with('activeWorkOrder.order.product:id,nombre')
            ->orderBy('nombre')
            ->get();

        $items = [];
        foreach ($furnaces as $furnace) {
            /** @var Furnace $furnace */
            $active = $furnace->activeWorkOrder;
            $capacity = (float) $furnace->capacidad_kg;
            $activeKg = $active ? (float) $active->peso_kg : 0.0;
            $utilization = ($active && $capacity > 0)
                ? (int) min(100, round(($activeKg / $capacity) * 100))
                : 0;

            $items[] = [
                'id' => $furnace->id,
                'nombre' => $furnace->nombre,
                'estado' => $furnace->estado,
                'capacidad_kg' => $capacity,
                'temperatura_actual' => $furnace->temperatura_actual,
                'active_code' => $active?->codigo,
                'active_product' => $active?->order?->product?->nombre,
                'active_kg' => $active ? $activeKg : null,
                'active_progress' => $active ? (int) $active->avance : null,
                'utilization_pct' => $utilization,
            ];
        }

        $inProgress = array_values(array_filter($items, fn (array $f): bool => $f['estado'] === 'en_proceso'));
        $avgUtil = $inProgress !== []
            ? round(array_sum(array_column($inProgress, 'utilization_pct')) / count($inProgress), 1)
            : null;

        return [
            'items' => $items,
            'summary' => [
                'total' => count($items),
                'available' => count(array_filter($items, fn (array $f): bool => $f['estado'] === 'disponible')),
                'in_progress' => count($inProgress),
                'maintenance' => count(array_filter($items, fn (array $f): bool => $f['estado'] === 'mantenimiento')),
                'avg_utilization_pct' => $avgUtil,
            ],
        ];
    }
}
