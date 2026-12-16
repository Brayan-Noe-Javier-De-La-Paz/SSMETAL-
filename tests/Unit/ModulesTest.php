<?php

namespace Tests\Unit;

use App\Support\Modules;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    public function test_active_and_paused_modules_match_current_diagram_scope(): void
    {
        $active = [
            'executive_dashboard',
            'operations_dashboard',
            'order_progress',
            'backlog',
            'sales_intake',
            'order_editor',
            'models_workflow',
            'engineering_validation',
            'warehouse_models',
            'quality_gate1',
            'engineering_sheet',
            'admin',
        ];

        $paused = [
            'production_ots',
            'melting_planner',
            'floor_board',
            'casting_process',
            'machining',
            'completed_orders',
            'quality_gate2',
            'warehouse_shipping',
            'reports',
        ];

        foreach ($active as $key) {
            $this->assertTrue(Modules::enabled($key), "Se esperaba {$key} activo.");
        }

        foreach ($paused as $key) {
            $this->assertFalse(Modules::enabled($key), "Se esperaba {$key} pausado.");
        }

        $this->assertFalse(Modules::anyEnabled(['production_ots', 'melting_planner']));
        $this->assertTrue(Modules::anyEnabled(['quality_gate1', 'quality_gate2']));
        $this->assertCount(count($active) + count($paused), Modules::all());
    }
}

