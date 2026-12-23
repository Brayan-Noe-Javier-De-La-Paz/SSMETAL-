<?php

namespace Tests\Unit;

use App\Support\CarDetailFormatter;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class CarDetailFormatterTest extends TestCase
{
    public function test_parses_structured_car_reason_action_and_solution_cleanly(): void
    {
        $rawReason = '[Severidad: Crítica · Detiene liberación · Detectado en: Verificación dimensional de modelo · Disposición: Reparación en taller · Ref. F-CCL-RDM: SFS-F-CCL-RDM-2026-00002] Cota A fuera de tolerancia | Contención inmediata: Retener en cuarentena | Causa raíz preliminar: Desgaste en caja de corazones';
        $rawAction = 'Ajustar cota A a plano vigente | Fecha compromiso sugerida: 23/12/2026';

        $parsed = CarDetailFormatter::parse($rawReason, $rawAction);

        $this->assertSame('Crítica · Detiene liberación', $parsed['severidad']);
        $this->assertSame('Verificación dimensional de modelo', $parsed['detectado_en']);
        $this->assertSame('Reparación en taller', $parsed['disposicion']);
        $this->assertSame('SFS-F-CCL-RDM-2026-00002', $parsed['ref_ccl_rdm']);
        $this->assertSame('Cota A fuera de tolerancia', $parsed['motivo']);
        $this->assertSame('Retener en cuarentena', $parsed['contencion']);
        $this->assertSame('Desgaste en caja de corazones', $parsed['causa_raiz']);
        $this->assertSame('Ajustar cota A a plano vigente', $parsed['accion']);
        $this->assertSame('23/12/2026', $parsed['fecha_compromiso']);

        $sol = CarDetailFormatter::parseSolution('[Ejecución: Reparación interna · Tipo: Ajuste dimensional · Responsable: Taller · Fecha: 24/12/2026] Se rectificó la cota A.');
        $this->assertSame('Reparación interna', $sol['ejecucion']);
        $this->assertSame('Ajuste dimensional', $sol['tipos']);
        $this->assertSame('Se rectificó la cota A.', $sol['texto_limpio']);
    }

    public function test_car_summary_component_renders_separated_blocks_without_raw_brackets(): void
    {
        $html = Blade::render(
            '<x-ui.car-summary :motivo="$motivo" :accion="$accion" />',
            [
                'motivo' => '[Severidad: Crítica · Detiene liberación · Detectado en: Verificación dimensional de modelo] Desviación en brida | Contención inmediata: Cuarentena | Causa raíz preliminar: Error de plantilla',
                'accion' => 'Corregir brida | Fecha compromiso sugerida: 28/12/2026',
            ],
        );

        $this->assertStringContainsString('Crítica · Detiene liberación', $html);
        $this->assertStringContainsString('Desviación en brida', $html);
        $this->assertStringContainsString('Contención inmediata', $html);
        $this->assertStringContainsString('Cuarentena', $html);
        $this->assertStringContainsString('Causa raíz preliminar', $html);
        $this->assertStringContainsString('Error de plantilla', $html);
        $this->assertStringContainsString('Corregir brida', $html);
        $this->assertStringContainsString('28/12/2026', $html);
        $this->assertStringNotContainsString('[Severidad:', $html);
    }
}

