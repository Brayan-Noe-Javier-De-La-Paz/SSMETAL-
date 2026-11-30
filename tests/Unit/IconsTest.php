<?php

namespace Tests\Unit;

use App\Support\Ui\Icons;
use Illuminate\Support\Facades\Blade;
use InvalidArgumentException;
use Tests\TestCase;

class IconsTest extends TestCase
{
    public function test_every_registered_icon_is_a_valid_lucide_name(): void
    {
        $all = config()->all();
        $this->assertArrayHasKey('ui_icons', $all);

        foreach ($all['ui_icons'] as $group => $icons) {
            foreach ($icons as $key => $name) {
                $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $name, "ui_icons.{$group}.{$key} tiene un nombre inválido");
            }
        }
    }

    public function test_resolves_semantic_keys(): void
    {
        $this->assertSame('layout-dashboard', Icons::name('nav.dashboard'));
        $this->assertSame('lucide-flame', Icons::component('nav.brand'));
    }

    public function test_every_registered_icon_renders_an_svg(): void
    {
        foreach (config()->all()['ui_icons'] as $group => $icons) {
            foreach (array_keys($icons) as $key) {
                $html = Blade::render('<x-ui.icon :name="$name" />', ['name' => "{$group}.{$key}"]);
                $this->assertStringContainsString('<svg', $html, "El icono {$group}.{$key} no renderizó un <svg>");
            }
        }
    }

    public function test_unregistered_key_fails_outside_production(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Icons::name('nav.no_existe');
    }
}
