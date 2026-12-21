<?php

namespace Tests\Unit;

use App\Services\Quality\DimensionalEvaluator;
use PHPUnit\Framework\TestCase;

class DimensionalEvaluatorTest extends TestCase
{
    public function test_evaluates_mampara_rockmaster_inspections_accurately(): void
    {
        $evaluator = new DimensionalEvaluator;

        // Caso real Mampara Rockmaster QLP48CX-A-17 · Inspección I1 (todo OK ±0.070)
        $i1 = $evaluator->evaluate([
            'A' => ['nominal' => '27.830', 'medido' => '27.875'],
            'G' => ['nominal' => '1.588', 'medido' => '1.590'],
            'I' => ['nominal' => '1.588', 'medido' => '1.600'],
            'J' => ['nominal' => '3.399', 'medido' => '3.407'],
            'Q' => ['nominal' => '0.641', 'medido' => '0.650'],
        ], 0.070);

        $this->assertFalse($i1['has_out_of_tolerance']);
        $this->assertSame([], $i1['out_of_tolerance']);
        $this->assertSame('OK', $i1['cotas']['A']['estado']);

        // Caso real Mampara Rockmaster QLP48CX-A-17 · Inspección I2 (fuera en G, I, J, Q)
        $i2 = $evaluator->evaluate([
            'A' => ['nominal' => '27.830', 'medido' => '27.880'],
            'G' => ['nominal' => '1.588', 'medido' => '1.484'],
            'I' => ['nominal' => '1.588', 'medido' => '1.453'],
            'J' => ['nominal' => '3.399', 'medido' => '3.324'],
            'K' => ['nominal' => '3.399', 'medido' => '3.395'],
            'Q' => ['nominal' => '0.641', 'medido' => '0.718'],
        ], 0.070);

        $this->assertTrue($i2['has_out_of_tolerance']);
        $outLetters = array_column($i2['out_of_tolerance'], 'cota');
        $this->assertSame(['G', 'I', 'J', 'Q'], $outLetters);
        $this->assertSame(-0.104, $i2['cotas']['G']['desviacion']);
        $this->assertSame(-0.135, $i2['cotas']['I']['desviacion']);
        $this->assertSame(-0.075, $i2['cotas']['J']['desviacion']);
        $this->assertSame(0.077, $i2['cotas']['Q']['desviacion']);
        $this->assertStringContainsString('Cota G', $i2['summary']);
        $this->assertStringContainsString('Cota Q', $i2['summary']);
    }

    public function test_evaluates_asymmetric_plus_minus_tolerances_per_dimension(): void
    {
        $evaluator = new DimensionalEvaluator;

        $res = $evaluator->evaluate([
            'A' => ['nominal' => '2.916', 'tol_mas' => '0.500', 'tol_menos' => '0.050', 'medido' => '3.300'], // +0.384 <= +0.500 -> OK
            'B' => ['nominal' => '2.916', 'tol_mas' => '0.500', 'tol_menos' => '0.050', 'medido' => '2.850'], // -0.066 < -0.050 -> FUERA
        ], 0.070);

        $this->assertSame('OK', $res['cotas']['A']['estado']);
        $this->assertSame('FUERA', $res['cotas']['B']['estado']);
        $this->assertTrue($res['has_out_of_tolerance']);
        $this->assertStringContainsString('+0.500/-0.050', $res['summary']);
    }
}

