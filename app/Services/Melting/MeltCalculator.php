<?php

namespace App\Services\Melting;

class MeltCalculator
{
    /**
     * Evalúa capacidad combinada de hornos, carga total, subcarga y moldeo en el mismo día.
     *
     * @param  array<int, float|int>  $furnaceCapacities
     * @param  array<int, array{piezas: int, peso_unitario_kg: float|int, fecha_moldeo?: string|null}>  $items
     * @return array<string, int|float|bool>
     */
    public function evaluate(
        array $furnaceCapacities,
        array $items,
        string $meltDate,
        ?int $underloadThreshold = null,
    ): array {
        $threshold = $underloadThreshold ?? (int) config('foundry.underload_threshold_percent', 80);

        $capacityTotal = 0.0;
        foreach ($furnaceCapacities as $capacity) {
            $capacityTotal += max(0.0, (float) $capacity);
        }
        $capacityTotal = round($capacityTotal, 3);

        $assignedKg = 0.0;
        $sameDayCount = 0;

        foreach ($items as $item) {
            $pieces = max(0, (int) ($item['piezas'] ?? 0));
            $unitWeight = max(0.0, (float) ($item['peso_unitario_kg'] ?? 0));
            $assignedKg += $pieces * $unitWeight;

            $moldingDate = trim((string) ($item['fecha_moldeo'] ?? ''));
            if ($moldingDate !== '' && $moldingDate === $meltDate) {
                $sameDayCount++;
            }
        }
        $assignedKg = round($assignedKg, 3);

        $utilizationPct = $capacityTotal > 0
            ? round(($assignedKg / $capacityTotal) * 100, 1)
            : 0.0;

        $overCapacity = $capacityTotal > 0 && $assignedKg > $capacityTotal;
        $underloaded = $capacityTotal > 0 && $assignedKg > 0 && $utilizationPct < $threshold;
        $hasSameDayWarning = $sameDayCount > 0;

        return [
            'capacity_total_kg' => $capacityTotal,
            'assigned_kg' => $assignedKg,
            'remaining_kg' => round(max(0.0, $capacityTotal - $assignedKg), 3),
            'excess_kg' => round(max(0.0, $assignedKg - $capacityTotal), 3),
            'utilization_pct' => $utilizationPct,
            'over_capacity' => $overCapacity,
            'underloaded' => $underloaded,
            'underload_threshold' => $threshold,
            'same_day_count' => $sameDayCount,
            'has_same_day_warning' => $hasSameDayWarning,
            'requires_confirmation' => $underloaded || $hasSameDayWarning,
        ];
    }

    public function suggestSlot(string $start, string $end, float $assignedKg): string
    {
        $minutes = $this->durationMinutes($start, $end);
        $maxOrangeMinutes = (int) config('foundry.slot_orange_max_minutes', 180);

        if ($minutes > $maxOrangeMinutes || $assignedKg >= 1000.0) {
            return 'roja';
        }

        return 'naranja';
    }

    private function durationMinutes(string $start, string $end): int
    {
        if (! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end)) {
            return 0;
        }

        [$startH, $startM] = array_map('intval', explode(':', $start));
        [$endH, $endM] = array_map('intval', explode(':', $end));

        return max(0, ($endH * 60 + $endM) - ($startH * 60 + $startM));
    }
}

