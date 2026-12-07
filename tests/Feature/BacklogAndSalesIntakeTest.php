<?php

namespace Tests\Feature;

use App\Livewire\Planning\BacklogBoard;
use App\Livewire\Planning\SalesOrderIntake;
use App\Models\Attachment;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_sales_unified_intake_creates_purchase_and_visual_accreditation_order(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Con Modelo SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'SS-59',
            'codigo_cliente' => '10-18',
            'nombre' => 'Impulsor Acero 12"',
            'material_id' => $material->id,
            'peso_unitario_kg' => 85,
        ]);
        $whModel = WarehouseModel::create([
            'codigo_interno' => 'MOD-104',
            'nombre' => 'Modelo Impulsor 12"',
            'propiedad' => 'cliente',
            'estado' => 'en_resguardo',
            'zona' => 'Nave A',
            'estante' => 'Rack B-2',
        ]);

        $this->actingAs($sales);

        // Valida obligatorios incluyendo po_fecha_compromiso
        Livewire::test(SalesOrderIntake::class)
            ->call('createOrder')
            ->assertHasErrors([
                'po_empresa_id', 'po_cliente_id', 'po_fecha_compromiso',
                'flujo_entrada', 'producto_id', 'material_id', 'tipo_pedido', 'cantidad',
            ]);

        // Rama NO (con_modelo) sin archivo y sin excepción falla por regla estricta
        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $company->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-2026-500')
            ->set('po_numero_externo', 'EXT-CLI-500')
            ->set('po_fecha_compromiso', today()->addDays(14)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('peso_unitario_kg', '85')
            ->set('cantidad', '12')
            ->call('createOrder')
            ->assertHasErrors('evidencia');

        $this->assertSame(0, PurchaseOrder::where('numero_interno', 'OCI-2026-500')->count());

        // Con acreditación visual + modelo del concentrado + dibujo opcional del cliente + cálculo +38%
        $photo = UploadedFile::fake()->create('modelo_cliente.jpg', 120, 'image/jpeg');
        $clientPlan = UploadedFile::fake()->create('plano_respaldo.pdf', 200, 'application/pdf');

        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $company->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-2026-500')
            ->set('po_numero_externo', 'EXT-CLI-500')
            ->set('po_fecha_compromiso', today()->addDays(14)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->call('selectWarehouseModel', $whModel->id)
            ->set('evidencia_archivo', $photo)
            ->set('dibujo_cliente_archivo', $clientPlan)
            ->set('acreditacion_visual_notas', 'Foto frontal y lateral verificada')
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('peso_unitario_kg', '85')
            ->assertSee('Interno: SS-59')
            ->assertSee('Cliente: 10-18')
            ->set('cantidad', '10')
            ->assertSee('Peso bruto est. c/ alimentación (+38%)')
            ->call('createOrder')
            ->assertHasNoErrors();

        $po = PurchaseOrder::where('numero_interno', 'OCI-2026-500')->firstOrFail();
        $order = Order::where('orden_compra_id', $po->id)->where('tipo_pedido', 'fundicion')->firstOrFail();

        $this->assertSame('con_modelo', $order->flujo_entrada);
        $this->assertSame('completa', $order->ruta_flujo);
        $this->assertSame($whModel->id, $order->modelo_almacen_id);
        $this->assertTrue($order->modelo_recibido);
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 1)->value('estado'));
        $this->assertSame('omitido', $order->checklistSteps()->where('numero', 2)->value('estado'));
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 3)->value('estado'));
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 4)->value('estado'));
        $this->assertSame(1, Attachment::where('entidad_id', $order->id)->where('categoria', 'acreditacion_visual')->count());
        $this->assertSame(1, Attachment::where('entidad_id', $order->id)->where('categoria', 'plano')->count());
    }

    public function test_machining_step_and_audit_copy_rules_on_sales_intake(): void
    {
        $sales = $this->user('ventas');
        $this->actingAs($sales);

        $this->get(route('sales.intake'))
            ->assertOk()
            ->assertSee('autocomplete="off"', false)
            ->assertSee('4. ¿Requiere maquinado posterior?')
            ->assertSee('Sí, necesitará maquinado')
            ->assertSee('No, no necesitará')
            ->assertSee('5. Producto, material y cantidad')
            ->assertDontSee('Datos de la partida')
            ->assertDontSee('auditado')
            ->assertDontSee('auditada');

        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $machinedProduct = Product::create([
            'codigo_interno' => 'P-MAQ-CHECK',
            'nombre' => 'Pieza Con Maquinado Catálogo',
            'material_id' => $material->id,
            'peso_unitario_kg' => 15,
            'requiere_maquinado' => true,
        ]);

        Livewire::test(SalesOrderIntake::class)
            ->assertSet('po_fecha_compra', '')
            ->assertSet('tipo_pedido', '')
            ->assertSet('flujo_entrada', '')
            ->assertSet('requiere_maquinado', null)
            ->assertSet('producto_id', '')
            ->assertSet('material_id', '')
            ->assertSet('peso_unitario_kg', '')
            ->assertSet('cantidad', '')
            ->assertDontSee('aria-pressed="true"', false)
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->set('producto_id', (string) $machinedProduct->id)
            ->assertSet('material_id', (string) $material->id)
            ->assertSet('peso_unitario_kg', (string) $machinedProduct->fresh()->peso_unitario_kg)
            ->assertSet('cantidad', '')
            ->assertSet('requiere_maquinado', null)
            ->set('producto_id', '')
            ->assertSet('material_id', '')
            ->assertSet('peso_unitario_kg', '')
            ->set('producto_id', (string) $machinedProduct->id)
            ->assertSee('4. ¿Requiere maquinado posterior?')
            ->assertSee('5. Producto, material y cantidad')
            ->call('createOrder')
            ->assertHasErrors('requiere_maquinado')
            ->call('selectMachining', true)
            ->assertSet('requiere_maquinado', true)
            ->assertSee('Maquinados')
            ->assertDontSee('Ruta que seguirá este pedido')
            ->call('selectOrderType', 'modelo')
            ->assertSet('requiere_maquinado', null)
            ->assertDontSee('4. ¿Requiere maquinado posterior?')
            ->assertSee('4. Producto, material y cantidad')
            ->assertDontSee('Datos de la partida')
            ->assertSee('Alcance del modelo (opcional)')
            ->assertSee('Cantidad (modelos)')
            ->assertDontSee('Alcance / cotización')
            ->assertDontSee('Motivo / nota')
            ->assertDontSee('auditado')
            ->assertDontSee('auditada');
    }

    public function test_without_model_flow_supports_flexible_exception_and_auto_creates_sibling_pm(): void
    {
        $sales = $this->user('compras');
        $company = Company::where('codigo', 'SFS')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Sin Modelo SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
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

        // Excepción marcada sin motivo falla
        Livewire::test(SalesOrderIntake::class)
            ->call('setPoMode', 'existente')
            ->set('orden_compra_id', (string) $po->id)
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'sin_modelo')
            ->call('selectMachining', false)
            ->set('confirmar_sin_evidencia', true)
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('peso_unitario_kg', '60')
            ->set('cantidad', '10')
            ->call('createOrder')
            ->assertHasErrors('motivo_excepcion_evidencia');

        // Con excepción justificada guarda el pedido, audita usuario/fecha y crea suborden PM automática en servidor
        Livewire::test(SalesOrderIntake::class)
            ->call('setPoMode', 'existente')
            ->set('orden_compra_id', (string) $po->id)
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'sin_modelo')
            ->call('selectMachining', false)
            ->set('confirmar_sin_evidencia', true)
            ->set('motivo_excepcion_evidencia', 'Cliente envía plano DWG hoy por la tarde')
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('peso_unitario_kg', '60')
            ->set('cantidad', '10')
            ->set('cotizacion_modelo', 'Modelo nuevo con caja de corazones')
            ->call('createOrder')
            ->assertHasNoErrors();

        $pf = Order::where('orden_compra_id', $po->id)->where('tipo_pedido', 'fundicion')->firstOrFail();
        $pm = Order::where('orden_compra_id', $po->id)->where('tipo_pedido', 'modelo')->firstOrFail();

        $this->assertSame('sin_modelo', $pf->flujo_entrada);
        $this->assertSame('completa', $pf->ruta_flujo);
        $this->assertFalse($pf->modelo_recibido);
        $this->assertSame('Cliente envía plano DWG hoy por la tarde', $pf->excepcion_evidencia_motivo);
        $this->assertSame($sales->id, $pf->excepcion_evidencia_usuario_id);
        $this->assertNotNull($pf->excepcion_evidencia_en);
        $this->assertSame('completado', $pf->checklistSteps()->where('numero', 1)->value('estado'));
        $this->assertSame('en_curso', $pf->checklistSteps()->where('numero', 2)->value('estado'));
        $this->assertSame($pf->id, $pm->pedido_padre_id);
        $this->assertSame('solo_modelo', $pm->ruta_flujo);
        $this->assertStringStartsWith('SFS-PM-', $pm->codigo);
        $this->assertSame(1, $pm->cantidad_pendiente);
        $this->assertDatabaseHas('bitacora_sistema', [
            'accion' => 'pedido.excepcion_evidencia',
            'entidad_id' => $pf->id,
        ]);
    }

    public function test_model_only_order_forces_fabrication_uses_model_materials_and_omits_production_stages(): void
    {
        $sales = $this->user('ventas');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Solo Modelo SA']);
        $castingMaterial = Material::where('tipo', 'fundicion')->firstOrFail();
        $modelMaterial = Material::where('tipo', 'modelo')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-MODONLY-01',
            'nombre' => 'Modelo Tolva Especial',
            'material_id' => $castingMaterial->id,
            'peso_unitario_kg' => 120,
            'requiere_maquinado' => true,
        ]);

        $this->actingAs($sales);

        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $company->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-MOD-777')
            ->set('po_fecha_compromiso', today()->addDays(10)->toDateString())
            ->call('selectOrderType', 'modelo')
            ->assertSet('flujo_entrada', 'sin_modelo')
            ->assertSee('Ruta corta · Cierra en CAL')
            ->assertDontSee('Ruta que seguirá este pedido')
            ->assertSee('Madera')
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $modelMaterial->id)
            ->set('cantidad', '1')
            ->set('peso_unitario_kg', '')
            ->set('medidas_bosquejo', 'Caja de corazones bipartida 600x400 mm')
            ->call('createOrder')
            ->assertHasNoErrors();

        $order = Order::where('tipo_pedido', 'modelo')->whereNull('pedido_padre_id')->firstOrFail();

        $this->assertSame('sin_modelo', $order->flujo_entrada);
        $this->assertSame('solo_modelo', $order->ruta_flujo);
        $this->assertNull($order->nivel_fundicion_id);
        $this->assertFalse($order->requiere_maquinado);
        $this->assertSame(0.0, (float) $order->peso_unitario_kg);
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 2)->value('estado'));
        $this->assertSame('omitido', $order->checklistSteps()->where('numero', 5)->value('estado'));
        $this->assertSame('omitido', $order->checklistSteps()->where('numero', 13)->value('estado'));
    }

    public function test_backlog_shows_multi_week_remaining_pieces_filters_by_flow_and_assigns_week(): void
    {
        config()->set('ssmf_modules.melting_planner', true);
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
