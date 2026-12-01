<?php

namespace Tests\Unit;

use App\Services\Melting\MeltCalculator;
use Tests\TestCase;

class MeltCalculatorTest extends TestCase
{
    public function test_evaluates_multi_furnace_optimal_load(): void
    {
        $calc = new MeltCalculator;

        $result = $calc->evaluate(
            [1000, 500],
            [
                ['piezas' => 10, 'peso_unitario_kg' => 80, 'fecha_moldeo' => '2026-11-30'],
                ['piezas' => 6, 'peso_unitario_kg' => 100, 'fecha_moldeo' => null],
            ],
            '2026-12-01',
            80,
        );

        $this->assertSame(1500.0, $result['capacity_total_kg']);
        $this->assertSame(1400.0, $result['assigned_kg']);
        $this->assertSame(100.0, $result['remaining_kg']);
        $this->assertSame(0.0, $result['excess_kg']);
        $this->assertSame(93.3, $result['utilization_pct']);
        $this->assertFalse($result['over_capacity']);
        $this->assertFalse($result['underloaded']);
        $this->assertFalse($result['has_same_day_warning']);
        $this->assertFalse($result['requires_confirmation']);
    }

    public function test_detects_over_capacity(): void
    {
        $calc = new MeltCalculator;

        $result = $calc->evaluate(
            [1000],
            [['piezas' => 11, 'peso_unitario_kg' => 100]],
            '2026-12-01',
            80,
        );

        $this->assertTrue($result['over_capacity']);
        $this->assertSame(100.0, $result['excess_kg']);
    }

    public function test_detects_underload_and_same_day_molding_warnings(): void
    {
        $calc = new MeltCalculator;

        $underload = $calc->evaluate(
            [1000],
            [['piezas' => 5, 'peso_unitario_kg' => 100, 'fecha_moldeo' => '2026-11-30']],
            '2026-12-01',
            80,
        );

        $this->assertTrue($underload['underloaded']);
        $this->assertFalse($underload['has_same_day_warning']);
        $this->assertTrue($underload['requires_confirmation']);

        $sameDay = $calc->evaluate(
            [1000],
            [['piezas' => 9, 'peso_unitario_kg' => 100, 'fecha_moldeo' => '2026-12-01']],
            '2026-12-01',
            80,
        );

        $this->assertFalse($sameDay['underloaded']);
        $this->assertTrue($sameDay['has_same_day_warning']);
        $this->assertSame(1, $sameDay['same_day_count']);
        $this->assertTrue($sameDay['requires_confirmation']);
    }

    public function test_suggests_orange_or_red_slot(): void
    {
        $calc = new MeltCalculator;

        $this->assertSame('naranja', $calc->suggestSlot('07:00', '09:30', 600));
        $this->assertSame('roja', $calc->suggestSlot('07:00', '11:30', 600));
        $this->assertSame('roja', $calc->suggestSlot('07:00', '09:00', 1200));
    }
}

