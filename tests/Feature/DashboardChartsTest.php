<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\ExecutiveDashboard;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Melt;
use App\Models\MeltItem;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\QualityInspection;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createMaster(): User
    {
        return User::create([
            'nombre' => 'Master Charts',
            'usuario' => 'charts_master_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => 'master',
            'activo' => true,
        ]);
    }

    private function createOrder(string $companyCode): Order
    {
        $material = Material::firstOrFail();
        $client = Client::create(['nombre' => uniqid('Cliente ')]);
        $product = Product::create([
            'codigo_interno' => uniqid('PC-'),
            'nombre' => 'Pieza '.uniqid(),
            'material_id' => $material->id,
            'peso_unitario_kg' => 50,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => Company::where('codigo', $companyCode)->value('id'),
            'cliente_id' => $client->id,
            'numero_interno' => uniqid('OCI-'),
            'fecha_compra' => today()->subDays(45),
            'fecha_compromiso' => today()->addDays(10),
        ]);

        return Order::create([
            'codigo' => uniqid($companyCode.'-PF-2026-'),
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'tipo_pedido' => 'fundicion',
            'cantidad' => 20,
            'cantidad_pendiente' => 20,
            'peso_unitario_kg' => 50,
            'peso_por_fundir_kg' => 1000,
            'modelo_recibido' => true,
        ]);
    }

    public function test_overview_dashboard_renders_dynamic_charts_trends_and_floor_pulse(): void
    {
        $master = $this->createMaster();
        $order = $this->createOrder('SSMF');
        $material = Material::firstOrFail();

        // Periodo anterior (hace 40 días): 500 kg cerrada tarde
        WorkOrder::create([
            'pedido_id' => $order->id,
            'creado_por' => $master->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00701',
            'peso_kg' => 500,
            'minutos_estimados' => 60,
            'avance' => 100,
            'fase' => 'Terminado',
            'estado' => 'terminado',
            'terminado_en' => now()->subDays(40),
            'terminado_a_tiempo' => false,
        ]);

        // Periodo actual (hace 3 días): 1000 kg cerrada a tiempo (+100% kg, +100 pts cumplimiento)
        $currentWo = WorkOrder::create([
            'pedido_id' => $order->id,
            'creado_por' => $master->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00702',
            'peso_kg' => 1000,
            'minutos_estimados' => 60,
            'avance' => 100,
            'fase' => 'Terminado',
            'estado' => 'terminado',
            'terminado_en' => now()->subDays(3),
            'terminado_a_tiempo' => true,
        ]);

        $inspection = QualityInspection::create([
            'orden_trabajo_id' => $currentWo->id,
            'usuario_id' => $master->id,
            'dictamen' => 'aprobado',
            'porosidad' => true,
        ]);
        $inspection->forceFill(['creado_en' => now()->subDays(2)])->save();

        // OT activa en piso
        WorkOrder::create([
            'pedido_id' => $order->id,
            'creado_por' => $master->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00703',
            'peso_kg' => 450,
            'minutos_estimados' => 90,
            'avance' => 65,
            'fase' => 'Fusión',
            'estado' => 'en_proceso',
            'iniciado_en' => now()->subHour(),
        ]);

        // Pulso semanal de piso (Moldeo vs Vaciado)
        $melt = Melt::create([
            'codigo' => 'FUS-PULSO-01',
            'material_id' => $material->id,
            'creado_por' => $master->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '13:00',
            'franja' => 'verde',
            'estado' => 'en_proceso',
            'capacidad_total_kg' => 1000,
            'peso_asignado_kg' => 500,
        ]);

        $meltItem = MeltItem::create([
            'fusion_id' => $melt->id,
            'pedido_id' => $order->id,
            'piezas_programadas' => 10,
            'piezas_moldeadas' => 8,
            'piezas_vaciadas' => 5,
            'peso_programado_kg' => 500,
        ]);

        $this->actingAs($master);

        $component = Livewire::test(ExecutiveDashboard::class)
            ->assertSee('+100.0 % vs periodo ant.')
            ->assertSee('+100.0 pts vs periodo ant.')
            ->assertSee('Tendencia de producción cerrada')
            ->assertSee('<svg', false)
            ->assertSee('Indicadores vivos de desempeño')
            ->assertSee('65 %')
            ->assertSee('Pulso de piso semanal: Moldeo vs Vaciado')
            ->assertSee('8 pzas · 80 %')
            ->assertSee('5 pzas · 50 %')
            ->assertSee('OTs activas por fase de fundición')
            ->assertSee('Fusión');

        // Simula cambio real en piso y verifica actualización inmediata
        $meltItem->update(['piezas_vaciadas' => 9]);

        $component
            ->dispatch('checklist-updated')
            ->assertSee('9 pzas · 90 %')
            ->set('period', 7)
            ->assertSee('Por día')
            ->assertDontSee('NaN')
            ->set('period', 0)
            ->assertSee('Últimos 6 meses')
            ->assertDontSee('NaN');
    }
}

