<?php

namespace Tests\Feature;

use Tests\TestCase;

class UiShowcaseTest extends TestCase
{
    public function test_ui_showcase_renders_all_design_system_sections_in_testing(): void
    {
        $response = $this->get(route('ui.showcase'));

        $response->assertOk()
            ->assertSee('Sistema de Diseño Glassmorphism')
            ->assertSee('glass-modal', false)
            ->assertSee('badge-ember', false)
            ->assertSee('Franja Verde')
            ->assertSee('Franja Naranja')
            ->assertSee('Franja Roja')
            ->assertSee('Logística y envío')
            ->assertSee('nav.warehouse')
            ->assertSee('<svg', false);
    }
}

