<?php

namespace Tests\Feature;

use App\Livewire\Planning\BacklogBoard;
use App\Livewire\Planning\SalesOrderIntake;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Melting\MeltPlannerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BacklogAndSalesIntakeTest extends TestCase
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
            'usuario' => 'f8_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    public function test_role_access_for_sales_intake_and_backlog(): void
    {
        foreach (['ventas', 'compras', 'master', 'administrador'] as $allowed) {
            $this->actingAs($this->user($allowed))
                ->get(route('sales.intake'))
                ->assertOk();
        }

        foreach (['operador', 'calidad', 'consulta', 'almacen'] as $denied) {
            $this->actingAs($this->user($denied))
                ->get(route('sales.intake'))
                ->assertForbidden();
        }

        $this->actingAs($this->user('consulta'))
            ->get(route('backlog'))
            ->assertOk();
    }

    public function test_sales_creates_purchase_order_and_with_model_flow_creates_warehouse_model_and_checklist(): void
    {
        $sales = $this->user('ventas');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Con Modelo SA']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-IMP-01',
            'nombre' => 'Impulsor Acero 12"',
            'material_id' => $material->id,
            'peso_unitario_kg' => 85,
        ]);

        $this->actingAs($sales);

        Livewire::test(SalesOrderIntake::class, ['tab' => 'compra'])
            ->set('po_empresa_id', (string) $company->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-2026-500')
            ->set('po_numero_externo', 'EXT-CLI-500')
            ->set('po_fecha_compromiso', today()->addDays(14)->toDateString())
            ->call('createPurchase')
            ->assertHasNoErrors();

        $po = PurchaseOrder::where('numero_interno', 'OCI-2026-500')->firstOrFail();

        Livewire::test(SalesOrderIntake::class)
            ->call('createOrder')
            ->assertHasErrors(['flujo_entrada', 'orden_compra_id', 'producto_id', 'material_id', 'tipo_pedido', 'cantidad']);

        Livewire::test(SalesOrderIntake::class)
            ->set('flujo_entrada', 'con_modelo')
            ->set('tipo_pedido', 'fundicion')
            ->set('orden_compra_id', (string) $po->id)
            ->set('producto_id', (string) $product->id)
            ->set('cantidad', '12')
            ->set('nuevo_modelo_codigo', 'MOD-CLI-99')
            ->set('nuevo_modelo_nombre', 'Modelo Impulsor 12"')
            ->set('nuevo_modelo_zona', 'Nave A')
            ->set('nuevo_modelo_estante', 'E-01')
            ->set('nuevo_modelo_repisa', 'R-02')
            ->call('createOrder')
            ->assertHasNoErrors();

        $order = Order::where('orden_compra_id', $po->id)->where('tipo_pedido', 'fundicion')->firstOrFail();
        $model = WarehouseModel::where('codigo_interno', 'MOD-CLI-99')->firstOrFail();

        $this->assertSame('con_modelo', $order->flujo_entrada);
        $this->assertTrue($order->modelo_recibido);
        $this->assertSame($model->id, $order->modelo_almacen_id);
        $this->assertCount(1, $model->movements);
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 3)->value('estado'));
        $this->assertSame('omitido', $order->checklistSteps()->where('numero', 1)->value('estado'));
    }

    public function test_without_model_flow_creates_pf_and_sibling_pm_order(): void
    {
        $sales = $this->user('compras');
        $company = Company::where('codigo', 'SFS')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Sin Modelo SA']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-SINMOD-01',
            'nombre' => 'Cuerpo Válvula 6"',
            'material_id' => $material->id,
            'peso_unitario_kg' => 60,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_externo' => 'PO-SFS-800',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(20),
        ]);

        $this->actingAs($sales);
        Livewire::test(SalesOrderIntake::class)
            ->set('flujo_entrada', 'sin_modelo')
            ->set('tipo_pedido', 'fundicion')
            ->set('orden_compra_id', (string) $po->id)
            ->set('producto_id', (string) $product->id)
            ->set('cantidad', '10')
            ->set('cotizacion_modelo', 'Modelo nuevo con caja de corazones')
            ->set('generar_pedido_modelo', true)
            ->call('createOrder')
            ->assertHasNoErrors();

        $pf = Order::where('orden_compra_id', $po->id)->where('tipo_pedido', 'fundicion')->firstOrFail();
        $pm = Order::where('orden_compra_id', $po->id)->where('tipo_pedido', 'modelo')->firstOrFail();

        $this->assertSame('sin_modelo', $pf->flujo_entrada);
        $this->assertFalse($pf->modelo_recibido);
        $this->assertSame('en_curso', $pf->checklistSteps()->where('numero', 1)->value('estado'));
        $this->assertStringStartsWith('SFS-PM-', $pm->codigo);
        $this->assertSame(1, $pm->cantidad_pendiente);
    }

    public function test_backlog_shows_multi_week_remaining_pieces_filters_by_flow_and_assigns_week(): void
    {
        $planner = $this->user('master');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Multi Semana']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-MULTI-20',
            'nombre' => 'Muela Trituradora',
            'material_id' => $material->id,
            'peso_unitario_kg' => 50,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-MULTI-20',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(25),
        ]);

        $order = Order::create([
            'codigo' => 'SSMF-PF-2026-00950',
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'cantidad' => 20,
            'cantidad_pendiente' => 20,
            'peso_unitario_kg' => 50,
            'peso_por_fundir_kg' => 1000,
            'modelo_recibido' => true,
        ]);

        $furnace = Furnace::create(['nombre' => 'Horno Backlog', 'capacidad_kg' => 500, 'estado' => 'disponible']);
        app(MeltPlannerService::class)->schedule([
            'fecha' => today()->addDays(2)->toDateString(),
            'hora_inicio' => '08:00',
            'hora_fin' => '11:00',
            'franja' => 'naranja',
            'horno_ids' => [$furnace->id],
            'partidas' => [['pedido_id' => $order->id, 'piezas_programadas' => 6]],
            'confirmar_excepcion' => true,
            'motivo_excepcion' => 'Reparto semanal',
        ], $planner);

        $this->actingAs($planner);
        Livewire::test(BacklogBoard::class)
            ->assertSee('@container/table', false)
            ->assertSee('Programación')
            ->assertSee('Comp.')
            ->assertSee('SSMF-PF-2026-00950')
            ->assertSee('14 pzas libres')
            ->assertSee('6 en fusión (1)')
            ->set('entryFlow', 'sin_modelo')
            ->assertDontSee('SSMF-PF-2026-00950')
            ->call('clearFilters')
            ->assertSee('SSMF-PF-2026-00950')
            ->set("weekDateByOrder.{$order->id}", '2026-12-03')
            ->call('assignOrderWeek', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('2026-11-30', $order->fresh()->inicio_programacion->format('Y-m-d'));
        $this->assertSame('2026-12-06', $order->fresh()->fin_programacion->format('Y-m-d'));

        Livewire::test(BacklogBoard::class)
            ->call('setQuickView', 'ready_ot')
            ->assertSee('SSMF-PF-2026-00950')
            ->call('setQuickView', 'missing_model')
            ->assertDontSee('SSMF-PF-2026-00950')
            ->call('setQuickView', 'unscheduled')
            ->assertDontSee('SSMF-PF-2026-00950')
            ->call('setQuickView', '');
    }

    public function test_backlog_renders_spanish_glass_pagination_and_container_adaptive_topbar(): void
    {
        $planner = $this->user('master');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Paginación SA']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-PAG-01',
            'nombre' => 'Pieza Paginada',
            'material_id' => $material->id,
            'peso_unitario_kg' => 25,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-PAG-01',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(20),
        ]);
        $statusId = ProcessStatus::where('codigo', 'pendiente')->value('id');

        for ($i = 1; $i <= 28; $i++) {
            Order::create([
                'codigo' => sprintf('SSMF-PF-2026-%05d', 900 + $i),
                'orden_compra_id' => $po->id,
                'producto_id' => $product->id,
                'material_id' => $material->id,
                'estado_proceso_id' => $statusId,
                'flujo_entrada' => 'con_modelo',
                'tipo_pedido' => 'fundicion',
                'cantidad' => 2,
                'cantidad_pendiente' => 2,
                'peso_unitario_kg' => 25,
                'peso_por_fundir_kg' => 50,
                'modelo_recibido' => true,
            ]);
        }

        $this->actingAs($planner)
            ->get(route('backlog'))
            ->assertOk()
            ->assertSee('@container/topbar', false)
            ->assertSee('Mostrando')
            ->assertSee('Anterior')
            ->assertSee('Siguiente')
            ->assertSee('resultados')
            ->assertDontSee('pagination.previous')
            ->assertDontSee('pagination.next')
            ->assertDontSee('Showing');
    }
}
