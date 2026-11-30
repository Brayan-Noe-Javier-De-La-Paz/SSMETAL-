<?php

namespace Tests\Feature;

use App\Livewire\Shared\GlobalSearch;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Melt;
use App\Models\MeltItem;
use App\Models\ModelMovement;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use App\Support\Labels;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class PlanV3SchemaAndShellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createUser(string $perfil = 'master', array $extra = []): User
    {
        return User::create(array_merge([
            'nombre' => 'Usuario '.ucfirst($perfil),
            'usuario' => 'u_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
            'modo_piso' => false,
        ], $extra));
    }

    private function createOrderFixture(?WarehouseModel $warehouseModel = null, ?Client $client = null): Order
    {
        $material = Material::firstOrFail();
        $client ??= Client::create(['nombre' => uniqid('Cliente Acero Norte '), 'rfc' => 'CAN010101AAA']);
        $product = Product::create([
            'codigo_interno' => uniqid('PROD-'),
            'nombre' => 'Impulsor Bronce Industrial',
            'material_id' => $material->id,
            'peso_unitario_kg' => 125.5,
        ]);
        $purchase = PurchaseOrder::create([
            'empresa_id' => Company::where('codigo', 'SSMF')->value('id'),
            'cliente_id' => $client->id,
            'numero_interno' => uniqid('OCI-'),
            'numero_externo' => 'OC-EXT-900',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(5),
        ]);

        return Order::create([
            'codigo' => 'SSMF-PF-2026-'.random_int(10000, 99999),
            'orden_compra_id' => $purchase->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'modelo_almacen_id' => $warehouseModel?->id,
            'flujo_entrada' => $warehouseModel ? 'con_modelo' : 'sin_modelo',
            'maquinado_confirmado' => true,
            'tipo_pedido' => 'fundicion',
            'cantidad' => 8,
            'cantidad_pendiente' => 8,
            'peso_unitario_kg' => 125.5,
            'peso_por_fundir_kg' => 1004,
            'modelo_recibido' => (bool) $warehouseModel,
        ]);
    }

    public function test_plan_v3_tables_and_columns_exist(): void
    {
        foreach ([
            'modelos_almacen',
            'movimientos_modelos',
            'fusiones',
            'fusion_hornos',
            'fusion_partidas',
            'checklist_procesos',
            'archivos_adjuntos',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Falta tabla {$table}");
        }

        $this->assertTrue(Schema::hasColumn('usuarios', 'modo_piso'));
        $this->assertTrue(Schema::hasColumns('pedidos', [
            'modelo_almacen_id',
            'flujo_entrada',
            'maquinado_confirmado',
        ]));
    }

    public function test_plan_v3_models_and_relationships_work_together(): void
    {
        $master = $this->createUser('master');
        $client = Client::create(['nombre' => 'Fundidora del Bajío']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-MOD-10',
            'nombre' => 'Carcasa Bomba 8"',
            'material_id' => $material->id,
            'peso_unitario_kg' => 90,
        ]);

        $model = WarehouseModel::create([
            'codigo_interno' => 'MOD-2026-001',
            'nombre' => 'Modelo Carcasa 8"',
            'cliente_id' => $client->id,
            'producto_id' => $product->id,
            'propiedad' => 'cliente',
            'estado' => 'en_resguardo',
            'zona' => 'Zona A',
            'estante' => 'E-04',
            'repisa' => 'R-02',
        ]);

        ModelMovement::create([
            'modelo_id' => $model->id,
            'usuario_id' => $master->id,
            'tipo' => 'ingreso',
            'ubicacion_nueva' => 'Zona A / E-04 / R-02',
        ]);

        $order1 = $this->createOrderFixture($model);
        $order2 = $this->createOrderFixture($model);

        $wo = WorkOrder::create([
            'pedido_id' => $order1->id,
            'creado_por' => $master->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00991',
            'peso_kg' => 500,
            'minutos_estimados' => 120,
            'avance' => 25,
            'fase' => 'Moldeo',
            'estado' => 'en_proceso',
        ]);

        $f1 = Furnace::create(['nombre' => 'Horno A-500', 'capacidad_kg' => 500, 'estado' => 'disponible']);
        $f2 = Furnace::create(['nombre' => 'Horno B-350', 'capacidad_kg' => 350, 'estado' => 'disponible']);

        $melt = Melt::create([
            'codigo' => 'FUS-2026-0001',
            'material_id' => $material->id,
            'creado_por' => $master->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '08:00',
            'hora_fin' => '11:30',
            'franja' => 'naranja',
            'estado' => 'programada',
            'capacidad_total_kg' => 850,
            'peso_asignado_kg' => 750,
        ]);

        $melt->furnaces()->attach([
            $f1->id => ['capacidad_kg' => 500],
            $f2->id => ['capacidad_kg' => 350],
        ]);

        MeltItem::create([
            'fusion_id' => $melt->id,
            'pedido_id' => $order1->id,
            'orden_trabajo_id' => $wo->id,
            'piezas_programadas' => 4,
            'peso_unitario_kg' => 125.5,
            'peso_total_kg' => 502,
        ]);

        MeltItem::create([
            'fusion_id' => $melt->id,
            'pedido_id' => $order2->id,
            'piezas_programadas' => 2,
            'peso_unitario_kg' => 124,
            'peso_total_kg' => 248,
        ]);

        for ($step = 1; $step <= 13; $step++) {
            ProcessChecklistStep::create([
                'pedido_id' => $order1->id,
                'numero' => $step,
                'codigo_etapa' => 'etapa_'.$step,
                'nombre' => 'Etapa '.$step,
                'area' => 'produccion',
                'estado' => $step === 1 ? 'completado' : 'pendiente',
                'responsable_id' => $master->id,
            ]);
        }

        Attachment::create([
            'entidad_tipo' => Order::class,
            'entidad_id' => $order1->id,
            'subido_por' => $master->id,
            'categoria' => 'plano',
            'nombre_original' => 'impulsor_rev3.dwg',
            'ruta_storage' => 'adjuntos/pedidos/impulsor_rev3.dwg',
            'extension' => 'dwg',
            'tamano_bytes' => 204800,
        ]);

        $melt->refresh();
        $this->assertCount(2, $melt->furnaces);
        $this->assertCount(2, $melt->items);
        $this->assertCount(1, $f1->melts);
        $this->assertCount(13, $order1->checklistSteps);
        $this->assertSame($model->id, $order1->warehouseModel->id);
        $this->assertCount(1, $model->movements);
    }

    public function test_exclusive_profiles_and_master_permissions_plus_user_creation(): void
    {
        $master = $this->createUser('master');
        $direccion = $this->createUser('direccion');
        $ventas = $this->createUser('ventas');
        $compras = $this->createUser('compras');
        $almacen = $this->createUser('almacen');
        $ingenieria = $this->createUser('ingenieria');
        $produccion = $this->createUser('produccion');
        $calidad = $this->createUser('calidad');
        $maquinados = $this->createUser('maquinados');

        $this->assertTrue($master->isMaster());
        $this->assertTrue($master->canManageUsers());
        $this->assertTrue($master->canViewExecutive());
        $this->assertTrue($master->canManage());
        $this->assertTrue($master->canManageWarehouse());
        $this->assertTrue($master->canValidateEngineering());
        $this->assertTrue($master->canOperate());
        $this->assertTrue($master->canInspect());
        $this->assertTrue($master->canMachine());

        $this->assertTrue($direccion->canViewExecutive());
        $this->assertFalse($direccion->canManageUsers());

        $this->assertTrue($ventas->canManage());
        $this->assertFalse($ventas->canOperate());

        $this->assertTrue($compras->canManage());
        $this->assertTrue($almacen->canManageWarehouse());
        $this->assertFalse($almacen->canValidateEngineering());

        $this->assertTrue($ingenieria->canValidateEngineering());
        $this->assertFalse($ingenieria->canManageWarehouse());

        $this->assertTrue($produccion->canOperate());
        $this->assertFalse($produccion->canInspect());

        $this->assertTrue($calidad->canInspect());
        $this->assertFalse($calidad->canMachine());

        $this->assertTrue($maquinados->canMachine());
        $this->assertFalse($maquinados->canInspect());

        // Master puede abrir /usuarios y crear un usuario con perfil exclusivo de ingeniería
        $this->actingAs($master)
            ->get('/usuarios')
            ->assertOk()
            ->assertSee('Master (acceso total)');

        $this->actingAs($master)
            ->post('/usuarios', [
                'nombre' => 'Elena Ingeniería',
                'usuario' => 'elena.ing',
                'correo' => '',
                'perfil' => 'ingenieria',
                'contrasena' => 'Clave-ingenieria-2026',
                'contrasena_confirmation' => 'Clave-ingenieria-2026',
                'activo' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $this->assertSame('ingenieria', User::where('usuario', 'elena.ing')->value('perfil'));
        $this->assertArrayHasKey('maquinados', Labels::options('profile'));
    }

    public function test_glass_login_floor_mode_and_global_search(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('glass-modal', false)
            ->assertSee('name="usuario"', false)
            ->assertSee('name="contrasena"', false);

        $user = $this->createUser('produccion');
        $model = WarehouseModel::create([
            'codigo_interno' => 'MOD-BUSCA-77',
            'nombre' => 'Placa Especial 77',
            'propiedad' => 'interno',
            'estado' => 'en_resguardo',
            'zona' => 'B',
            'estante' => 'E2',
            'repisa' => 'R1',
        ]);
        $order = $this->createOrderFixture($model);
        WorkOrder::create([
            'pedido_id' => $order->id,
            'creado_por' => $user->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-88877',
            'peso_kg' => 300,
            'minutos_estimados' => 90,
            'avance' => 10,
            'fase' => 'Planeación',
            'estado' => 'en_proceso',
        ]);

        // Persistir Modo Piso y verificar atributo data-density="floor" en layout
        $this->actingAs($user)
            ->postJson(route('preferences.floor-mode'), ['modo_piso' => true])
            ->assertOk()
            ->assertJson(['modo_piso' => true]);

        $this->assertTrue((bool) $user->fresh()->modo_piso);

        $this->actingAs($user->fresh())
            ->get(route('backlog'))
            ->assertOk()
            ->assertSee('data-density="floor"', false)
            ->assertSee('Modo piso');

        // Búsqueda Global Livewire (Ctrl+K)
        $this->actingAs($user);
        Livewire::test(GlobalSearch::class)
            ->call('openModal')
            ->assertSet('open', true)
            ->set('q', 'SSMF-OTI-2026-88877')
            ->assertSee('SSMF-OTI-2026-88877')
            ->set('q', 'MOD-BUSCA-77')
            ->assertSee('Placa Especial 77')
            ->set('q', 'Acero Norte')
            ->assertSee('Cliente Acero Norte')
            ->set('q', $order->codigo)
            ->assertSee($order->codigo);
    }
}
