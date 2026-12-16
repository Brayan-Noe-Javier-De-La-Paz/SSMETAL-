<?php

namespace Tests\Unit;

use App\Support\Ui\Icons;
use App\Support\Ui\ViewMeta;
use Tests\TestCase;

class ViewMetaTest extends TestCase
{
    public function test_every_route_meta_has_a_title_and_valid_registered_icon(): void
    {
        $routes = ViewMeta::all();
        $this->assertNotEmpty($routes);

        foreach ($routes as $routeName => $meta) {
            $this->assertNotSame('', trim($meta['title']), "Título vacío para la ruta {$routeName}");
            $this->assertNotSame('', Icons::name($meta['icon']), "Icono inválido para la ruta {$routeName}");
        }
    }

    public function test_resolves_specific_routes_and_falls_back_cleanly(): void
    {
        $this->assertSame('view.executive', ViewMeta::icon('dashboard.executive'));
        $this->assertSame('Panel general', ViewMeta::title('dashboard.executive'));

        $this->assertSame('Nuevo pedido', ViewMeta::title('sales.intake'));
        $this->assertSame('Backlog de pedidos', ViewMeta::title('backlog'));
        $this->assertSame('Progreso de pedidos', ViewMeta::title('orders.progress.index'));
        $this->assertSame('Progreso del pedido', ViewMeta::title('orders.progress'));
        $this->assertSame('Nueva orden de trabajo', ViewMeta::title('work-orders.create'));
        $this->assertSame('Hoja de proceso', ViewMeta::title('engineering.index'));
        $this->assertSame('Validación de Ingeniería', ViewMeta::title('engineering.validation'));
        $this->assertSame('Dibujos y modelos', ViewMeta::title('models.workflow'));
        $this->assertSame('Control de calidad', ViewMeta::title('quality.center'));

        $this->assertSame('view.orders', ViewMeta::icon('backlog'));
        $this->assertSame('view.catalogs', ViewMeta::icon('catalogs.index'));

        $this->assertNotSame('', Icons::name(ViewMeta::icon('ruta.inexistente')));
        $this->assertSame('Control de producción', ViewMeta::title('ruta.inexistente'));
        $this->assertSame('Control de producción', ViewMeta::title(null));
    }
}

