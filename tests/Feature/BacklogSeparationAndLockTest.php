<?php

namespace Tests\Feature;

use App\Livewire\Planning\BacklogBoard;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Melting\MeltPlannerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BacklogSeparationAndLockTest extends TestCase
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
            'usuario' => 'bls_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    public function test_backlog_separates_casting_from_models_separates_companies_and_blocks_planning_without_process_sheet(): void
    {
        config()->set('ssmf_modules.melting_planner', true);
        $planner = $this->user('master');
        $ssmf = Company::where('codigo', 'SSMF')->firstOrFail();
        $sfs = Company::where('codigo', 'SFS')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Multi Semana']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $modelMaterial = Material::where('tipo', 'modelo')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-MULTI-20',
            'nombre' => 'Muela Trituradora',
            'material_id' => $material->id,
            'peso_unitario_kg' => 50,
        ]);

        $poSsmf = PurchaseOrder::create([
            'empresa_id' => $ssmf->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-MULTI-20',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(25),
        ]);
        $poSfs = PurchaseOrder::create([
            'empresa_id' => $sfs->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-MULTI-21',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(20),
        ]);

        $castingSsmf = Order::create([
            'codigo' => 'SSMF-PF-2026-00950',
            'orden_compra_id' => $poSsmf->id,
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
            'modelo_estado' => 'liberado',
            'hoja_proceso_generada_en' => null,
        ]);

        $castingSfs = Order::create([
            'codigo' => 'SFS-PF-2026-00951',
            'orden_compra_id' => $poSfs->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'cantidad' => 5,
            'cantidad_pendiente' => 5,
            'peso_unitario_kg' => 50,
            'peso_por_fundir_kg' => 250,
            'modelo_recibido' => true,
            'modelo_estado' => 'liberado',
            'hoja_proceso_generada_en' => now(),
        ]);

        $modelOrder = Order::create([
            'codigo' => 'SSMF-PM-2026-00952',
            'orden_compra_id' => $poSsmf->id,
            'producto_id' => $product->id,
            'material_id' => $modelMaterial->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'moldeo')->value('id'),
            'flujo_entrada' => 'sin_modelo',
            'ruta_flujo' => 'solo_modelo',
            'tipo_pedido' => 'modelo',
            'cantidad' => 1,
            'cantidad_pendiente' => 1,
            'peso_unitario_kg' => 0,
            'peso_por_fundir_kg' => 0,
            'modelo_recibido' => false,
        ]);

        $this->actingAs($planner);

        // Backlog de Fundición muestra SSMF y SFS separados y NO mezcla el pedido de Modelo
        Livewire::test(BacklogBoard::class)
            ->assertSee('@container/table', false)
            ->assertSee('SS Metal Foundry')
            ->assertSee('Steel Fused Solutions')
            ->assertSee('SSMF-PF-2026-00950')
            ->assertSee('SFS-PF-2026-00951')
            ->assertDontSee('SSMF-PM-2026-00952')
            ->assertSee('PDF OC')
            ->assertSee('Requiere Hoja Proceso')
            ->set("weekDateByOrder.{$castingSsmf->id}", '2026-12-03')
            ->call('assignOrderWeek', $castingSsmf->id);

        $castingSsmf->refresh();
        $this->assertNull($castingSsmf->inicio_programacion);

        // Al aprobar Hoja de Proceso, ya permite asignar semana y programar fusión
        $castingSsmf->update(['hoja_proceso_generada_en' => now()]);
        $furnace = Furnace::create(['nombre' => 'Horno Backlog', 'capacidad_kg' => 500, 'estado' => 'disponible']);
        app(MeltPlannerService::class)->schedule([
            'fecha' => today()->addDays(2)->toDateString(),
            'hora_inicio' => '08:00',
            'hora_fin' => '11:00',
            'franja' => 'naranja',
            'horno_ids' => [$furnace->id],
            'partidas' => [['pedido_id' => $castingSsmf->id, 'piezas_programadas' => 6]],
            'confirmar_excepcion' => true,
            'motivo_excepcion' => 'Reparto semanal',
        ], $planner);

        Livewire::test(BacklogBoard::class)
            ->assertSee('14 pzas libres')
            ->assertSee('6 en fusión (1)')
            ->set("weekDateByOrder.{$castingSsmf->id}", '2026-12-03')
            ->call('assignOrderWeek', $castingSsmf->id)
            ->assertHasNoErrors();

        $scheduled = Order::query()->findOrFail($castingSsmf->id);
        $this->assertNotNull($scheduled->inicio_programacion);
        $this->assertSame('2026-11-30', $scheduled->inicio_programacion->format('Y-m-d'));

        // Pestaña Backlog de Modelos muestra únicamente pedidos de modelo
        Livewire::test(BacklogBoard::class)
            ->call('setBacklogType', 'modelo')
            ->assertSee('SSMF-PM-2026-00952')
            ->assertDontSee('SSMF-PF-2026-00950');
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

        for ($i = 1; $i <= 18; $i++) {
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

    public function test_backlog_filters_only_list_values_registered_in_active_backlog(): void
    {
        $planner = $this->user('master');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Filtros Dinámicos SA']);
        $usedMaterial = Material::create(['nombre' => 'Material Activo Test', 'tipo' => 'fundicion']);
        $unusedMaterial = Material::create(['nombre' => 'Material Sin Pedidos Test', 'tipo' => 'fundicion']);
        $product = Product::create([
            'codigo_interno' => 'P-FLT-01',
            'nombre' => 'Pieza Filtro Dinámico',
            'material_id' => $usedMaterial->id,
            'peso_unitario_kg' => 30,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-FLT-01',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(15),
        ]);
        $statusId = ProcessStatus::where('codigo', 'pendiente')->value('id');

        Order::create([
            'codigo' => 'SSMF-PF-2026-00980',
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $usedMaterial->id,
            'estado_proceso_id' => $statusId,
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'cantidad' => 3,
            'cantidad_pendiente' => 3,
            'peso_unitario_kg' => 30,
            'peso_por_fundir_kg' => 90,
            'modelo_recibido' => true,
        ]);

        $this->actingAs($planner);

        Livewire::test(BacklogBoard::class)
            ->assertSee('Material Activo Test')
            ->assertDontSee('Material Sin Pedidos Test')
            ->assertSee('Modelo entregado por cliente')
            ->assertDontSee('Fabricar modelo nuevo')
            ->assertSee('Sin asignar')
            ->assertDontSee('Programadas');
    }
}

