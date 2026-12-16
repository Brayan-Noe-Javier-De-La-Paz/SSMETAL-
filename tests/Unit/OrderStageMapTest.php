<?php

namespace Tests\Unit;

use App\Models\CarRequest;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Floor\ChecklistService;
use App\Services\Orders\OrderStageMap;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStageMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $perfil): User
    {
        return User::create([
            'nombre' => 'Usuario '.ucfirst($perfil),
            'usuario' => 'map_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    private function makeOrder(bool $modelReceived = true): Order
    {
        $material = Material::firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Mapa']);
        $product = Product::create([
            'codigo_interno' => 'MAP-01',
            'nombre' => 'Impulsor Mapa',
            'material_id' => $material->id,
            'peso_unitario_kg' => 50,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => Company::where('codigo', 'SSMF')->value('id'),
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-MAP-01',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(5),
        ]);

        return Order::create([
            'codigo' => 'SSMF-PF-2026-00977',
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'flujo_entrada' => $modelReceived ? 'con_modelo' : 'sin_modelo',
            'tipo_pedido' => 'fundicion',
            'cantidad' => 4,
            'cantidad_pendiente' => 4,
            'peso_unitario_kg' => 50,
            'peso_por_fundir_kg' => 200,
            'modelo_recibido' => $modelReceived,
        ]);
    }

    public function test_maps_13_stages_into_6_blocks_and_computes_next_action_permissions(): void
    {
        $checklist = app(ChecklistService::class);
        $map = app(OrderStageMap::class);

        $sales = $this->user('ventas');
        $engineer = $this->user('ingenieria');
        $quality = $this->user('calidad');
        $viewer = $this->user('consulta');

        $order = $this->makeOrder();
        $steps = $checklist->ensureForOrder($order);

        // Completar etapas 1..3 para quedar en etapa 4 (1ª Validación Ingeniería -> 2ª Validación Calidad)
        $checklist->updateStep($order->id, 1, 'completado', $sales);
        $checklist->updateStep($order->id, 2, 'completado', $this->user('almacen'));
        $checklist->updateStep($order->id, 3, 'completado', $this->user('almacen'));
        $steps = $checklist->ensureForOrder($order->fresh());

        $summaryForViewer = $map->build($order->fresh(), $steps, $viewer);
        $this->assertCount(6, $summaryForViewer['blocks']);
        $this->assertSame('completed', $summaryForViewer['blocks'][0]['status']);
        $this->assertSame('completed', $summaryForViewer['blocks'][1]['status']);
        $this->assertSame('current', $summaryForViewer['blocks'][2]['status']);
        $this->assertSame('pending', $summaryForViewer['blocks'][3]['status']);
        $this->assertFalse($summaryForViewer['next_action']['can_execute']);
        $this->assertSame('Solo el área de Ingeniería puede realizar la 1ª validación del modelo.', $summaryForViewer['next_action']['disabled_reason']);

        $summaryForEngineering = $map->build($order->fresh(), $steps, $engineer);
        $this->assertTrue($summaryForEngineering['next_action']['can_execute']);
        $this->assertSame('Validar y enviar a Calidad', $summaryForEngineering['next_action']['label']);

        $order->update(['modelo_ingenieria_liberado_en' => now(), 'modelo_ingenieria_liberado_por' => $engineer->id]);
        $summaryForQuality = $map->build($order->fresh(), $steps, $quality);
        $this->assertTrue($summaryForQuality['next_action']['can_execute']);
        $this->assertSame('Liberar y enviar a Ingeniería', $summaryForQuality['next_action']['label']);
    }

    public function test_open_car_marks_current_block_blocked(): void
    {
        $checklist = app(ChecklistService::class);
        $map = app(OrderStageMap::class);
        $quality = $this->user('calidad');

        $order = $this->makeOrder();
        $checklist->ensureForOrder($order);
        $checklist->updateStep($order->id, 1, 'completado', $this->user('ventas'));

        CarRequest::create([
            'codigo' => 'SSMF-CAR-2026-00001',
            'pedido_id' => $order->id,
            'numero_ciclo' => 1,
            'origen' => 'liberacion_modelo',
            'estado' => 'abierto',
            'motivo' => 'Ángulo de salida insuficiente',
            'creado_por' => $quality->id,
        ]);

        $steps = $checklist->ensureForOrder($order->fresh());
        $summary = $map->build($order->fresh(), $steps, $quality);

        $this->assertSame('blocked', $summary['blocks'][1]['status']);
        $this->assertStringContainsString('SSMF-CAR-2026-00001', (string) $summary['auto_block']);
    }

    public function test_manual_block_marks_current_block_blocked_and_explains_reason(): void
    {
        $checklist = app(ChecklistService::class);
        $map = app(OrderStageMap::class);
        $sales = $this->user('ventas');

        $order = $this->makeOrder();
        $order->update(['bloqueo_motivo' => 'Falta plano', 'bloqueo_desde' => now()->subHours(6)]);
        $steps = $checklist->ensureForOrder($order);

        $summary = $map->build($order->fresh(), $steps, $sales);
        $this->assertSame('blocked', $summary['blocks'][0]['status']);
        $this->assertSame('Falta plano', $summary['manual_block']);
        $this->assertFalse($summary['next_action']['can_execute']);
        $this->assertStringContainsString('Falta plano', (string) $summary['next_action']['disabled_reason']);
    }
}

