<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\ExecutiveDashboard;
use App\Livewire\Dashboard\OperationsDashboard;
use App\Models\AuditLog;
use App\Models\CarRequest;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Melt;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\QualityInspection;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use App\Support\Format;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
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
            'usuario' => 'dash_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    private function makeOrder(string $companyCode, array $poOverrides = [], array $orderOverrides = []): Order
    {
        $material = Material::firstOrFail();
        $client = Client::create(['nombre' => uniqid('Cliente ')]);
        $product = Product::create([
            'codigo_interno' => uniqid('P-'),
            'nombre' => 'Pieza '.uniqid(),
            'material_id' => $material->id,
            'peso_unitario_kg' => 100,
        ]);
        $purchase = PurchaseOrder::create(array_merge([
            'empresa_id' => Company::where('codigo', $companyCode)->value('id'),
            'cliente_id' => $client->id,
            'numero_interno' => uniqid('OCI-'),
            'numero_externo' => 'EXT-10',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(15),
        ], $poOverrides));

        return Order::create(array_merge([
            'codigo' => uniqid($companyCode.'-PF-2026-'),
            'orden_compra_id' => $purchase->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'tipo_pedido' => 'fundicion',
            'cantidad' => 10,
            'cantidad_pendiente' => 10,
            'peso_unitario_kg' => 100,
            'peso_por_fundir_kg' => 1000,
            'modelo_recibido' => true,
        ], $orderOverrides));
    }

    public function test_executive_and_operations_dashboards_enforce_role_access(): void
    {
        foreach (['master', 'administrador', 'direccion', 'supervisor'] as $allowed) {
            $this->actingAs($this->user($allowed))
                ->get(route('dashboard.executive'))
                ->assertOk();
        }

        foreach (['operador', 'produccion', 'consulta', 'almacen', 'ventas', 'calidad', 'maquinados'] as $denied) {
            $this->actingAs($this->user($denied))
                ->get(route('dashboard.executive'))
                ->assertForbidden();
        }

        foreach (['operador', 'produccion', 'consulta', 'master'] as $role) {
            $this->actingAs($this->user($role))
                ->get(route('dashboard.operations'))
                ->assertOk();
        }
    }

    public function test_sidebar_hides_executive_link_from_operators_and_shows_to_direction(): void
    {
        $this->actingAs($this->user('direccion'))
            ->get(route('dashboard.operations'))
            ->assertOk()
            ->assertSee('Panel general')
            ->assertSee('Producción hoy')
            ->assertSee('w-72 xl:w-80', false);

        $this->actingAs($this->user('direccion'))
            ->get(route('dashboard.executive'))
            ->assertOk()
            ->assertSee('Panel general')
            ->assertSee('<svg', false);

        $this->actingAs($this->user('operador'))
            ->get(route('dashboard.operations'))
            ->assertOk()
            ->assertDontSee('Panel general')
            ->assertSee('Producción hoy');
    }

    public function test_executive_dashboard_calculates_kpis_company_comparison_and_filters(): void
    {
        $master = $this->user('master');

        // Sin OTs terminadas: el cumplimiento muestra guion (Format::EMPTY), nunca 0% inventado ni NaN
        $this->actingAs($master);
        Livewire::test(ExecutiveDashboard::class)
            ->assertSee('Sin OTs terminadas en el periodo')
            ->assertDontSee('NaN');

        $ssmfId = Company::where('codigo', 'SSMF')->value('id');
        $monday = Carbon::now()->setISODate(2026, 8, 1);

        // SSMF: 1200 kg pendientes, compromiso vencido ayer, programado semana 8 de 2026
        $orderSsmf = $this->makeOrder(
            'SSMF',
            ['fecha_compromiso' => today()->subDay()],
            [
                'peso_por_fundir_kg' => 1200,
                'anio_programacion' => 2026,
                'semana_programacion' => 8,
                'inicio_programacion' => $monday->toDateString(),
                'fin_programacion' => $monday->copy()->addDays(6)->toDateString(),
            ],
        );

        // SFS: 800 kg pendientes, compromiso dentro de 30 días (fuera de riesgo)
        $orderSfs = $this->makeOrder(
            'SFS',
            ['fecha_compromiso' => today()->addDays(30)],
            ['peso_por_fundir_kg' => 800],
        );

        $furnace = Furnace::create(['nombre' => 'Horno Inducción 1', 'capacidad_kg' => 1000, 'estado' => 'en_proceso', 'temperatura_actual' => 1520]);

        WorkOrder::create([
            'pedido_id' => $orderSsmf->id,
            'horno_id' => $furnace->id,
            'creado_por' => $master->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00011',
            'peso_kg' => 600,
            'minutos_estimados' => 120,
            'avance' => 50,
            'fase' => 'Fusión',
            'estado' => 'en_proceso',
            'iniciado_en' => now()->subMinutes(30),
        ]);

        // 1 OT terminada a tiempo y 1 tarde en SSMF => 50 % cumplimiento
        WorkOrder::create([
            'pedido_id' => $orderSsmf->id,
            'creado_por' => $master->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00012',
            'peso_kg' => 400,
            'minutos_estimados' => 90,
            'avance' => 100,
            'fase' => 'Terminado',
            'estado' => 'terminado',
            'terminado_en' => now()->subDays(2),
            'terminado_a_tiempo' => true,
        ]);

        WorkOrder::create([
            'pedido_id' => $orderSsmf->id,
            'creado_por' => $master->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00013',
            'peso_kg' => 300,
            'minutos_estimados' => 90,
            'avance' => 100,
            'fase' => 'Terminado',
            'estado' => 'terminado',
            'terminado_en' => now()->subDay(),
            'terminado_a_tiempo' => false,
        ]);

        // SFS sin OTs terminadas
        $this->assertNotNull($orderSfs);

        Livewire::test(ExecutiveDashboard::class)
            ->assertSee('2,000 kg')
            ->assertSee('50.0 %')
            ->assertSee('1 de 2 OTs')
            ->assertSee('1 vencidos · próximos 7 días')
            ->assertSee(Format::isoWeek(2026, 8))
            ->assertSee('Horno Inducción 1')
            ->assertSee('1,520 °C')
            ->assertSee($orderSsmf->codigo)
            ->set('companyId', (string) $ssmfId)
            ->assertSee('1,200 kg')
            ->call('resetFilters')
            ->assertSet('companyId', '')
            ->assertSee('2,000 kg');
    }

    public function test_operations_dashboard_shows_furnaces_melts_and_actionable_queues(): void
    {
        $operator = $this->user('produccion');
        $material = Material::firstOrFail();

        $furnace = Furnace::create([
            'nombre' => 'Horno Arco 2',
            'capacidad_kg' => 1500,
            'estado' => 'en_proceso',
            'temperatura_actual' => 1610,
        ]);

        // Pedido sin programar y modelo faltante en SSMF
        $unscheduled = $this->makeOrder('SSMF', [], ['peso_por_fundir_kg' => 950, 'modelo_recibido' => false]);
        // Pedido en SFS programado pero sin modelo
        $sfsOrder = $this->makeOrder('SFS', ['fecha_compromiso' => today()->subDay()], [
            'peso_por_fundir_kg' => 500,
            'modelo_recibido' => true,
            'anio_programacion' => 2026,
            'semana_programacion' => 9,
            'inicio_programacion' => '2026-02-23',
            'fin_programacion' => '2026-03-01',
        ]);

        // OT con retraso en SFS
        WorkOrder::create([
            'pedido_id' => $sfsOrder->id,
            'horno_id' => $furnace->id,
            'creado_por' => $operator->id,
            'tipo' => 'interna',
            'codigo' => 'SFS-OTI-2026-00401',
            'peso_kg' => 500,
            'minutos_estimados' => 60,
            'avance' => 40,
            'fase' => 'Afino',
            'estado' => 'en_proceso',
            'iniciado_en' => now()->subHours(3),
        ]);

        $melt = Melt::create([
            'codigo' => 'FUS-HOY-01',
            'material_id' => $material->id,
            'creado_por' => $operator->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
            'franja' => 'naranja',
            'estado' => 'en_proceso',
            'capacidad_total_kg' => 1500,
            'peso_asignado_kg' => 1100,
        ]);
        $melt->furnaces()->attach($furnace->id, ['capacidad_kg' => 1500]);

        $ssmfId = Company::where('codigo', 'SSMF')->value('id');

        $this->actingAs($operator);
        Livewire::test(OperationsDashboard::class)
            ->assertSee('Horno Arco 2')
            ->assertSee('1,610 °C')
            ->assertSee('FUS-HOY-01')
            ->assertSee('Naranja · Proceso normal')
            ->assertSee($unscheduled->codigo)
            ->assertSee('SFS-OTI-2026-00401')
            ->set('companyId', (string) $ssmfId)
            ->assertSee($unscheduled->codigo)
            ->assertSee('Sin OTs retrasadas')
            ->call('resetFilters')
            ->assertSee('SFS-OTI-2026-00401')
            ->assertDontSee('Sin OTs retrasadas');
    }

    public function test_overview_dashboard_shows_pipeline_blocks_cars_quality_melts_and_activity(): void
    {
        $master = $this->user('master');
        $material = Material::firstOrFail();
        $ssmfId = Company::where('codigo', 'SSMF')->value('id');

        $blockedOrder = $this->makeOrder('SSMF', [], [
            'peso_por_fundir_kg' => 1150,
            'bloqueo_motivo' => 'Falta confirmación de plano cliente',
            'bloqueo_desde' => now()->subHours(5),
        ]);
        ProcessChecklistStep::create([
            'pedido_id' => $blockedOrder->id,
            'numero' => 5,
            'codigo_etapa' => 'hoja_proceso',
            'nombre' => 'Hoja de proceso',
            'area' => 'ingenieria',
            'estado' => 'en_curso',
        ]);

        $carOrder = $this->makeOrder('SFS', [], [
            'peso_por_fundir_kg' => 640,
            'modelo_recibido' => false,
        ]);
        ProcessChecklistStep::create([
            'pedido_id' => $carOrder->id,
            'numero' => 2,
            'codigo_etapa' => 'fabricacion_modelo',
            'nombre' => 'Fabricación de modelo',
            'area' => 'modelos',
            'estado' => 'en_curso',
        ]);
        CarRequest::create([
            'codigo' => 'SFS-CAR-2026-00001',
            'pedido_id' => $carOrder->id,
            'numero_ciclo' => 1,
            'origen' => 'almacen',
            'estado' => 'abierto',
            'motivo' => 'Desajuste dimensional en caja de corazones',
            'creado_por' => $master->id,
        ]);

        $finishedWo = WorkOrder::create([
            'pedido_id' => $blockedOrder->id,
            'creado_por' => $master->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00901',
            'peso_kg' => 750,
            'minutos_estimados' => 120,
            'avance' => 100,
            'fase' => 'Terminado',
            'estado' => 'terminado',
            'terminado_en' => now()->subDay(),
            'terminado_a_tiempo' => true,
        ]);

        QualityInspection::create([
            'orden_trabajo_id' => $finishedWo->id,
            'usuario_id' => $master->id,
            'dictamen' => 'aprobado',
            'porosidad' => false,
        ]);
        QualityInspection::create([
            'orden_trabajo_id' => $finishedWo->id,
            'usuario_id' => $master->id,
            'dictamen' => 'rechazado',
            'porosidad' => true,
        ]);

        $furnace = Furnace::create(['nombre' => 'Horno Inducción 9', 'capacidad_kg' => 1200, 'estado' => 'disponible']);
        $melt = Melt::create([
            'codigo' => 'FUS-SEM-01',
            'material_id' => $material->id,
            'creado_por' => $master->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '08:00',
            'hora_fin' => '11:00',
            'franja' => 'verde',
            'estado' => 'programada',
            'capacidad_total_kg' => 1200,
            'peso_asignado_kg' => 900,
        ]);
        $melt->furnaces()->attach($furnace->id, ['capacidad_kg' => 1200]);

        WarehouseModel::create([
            'codigo_interno' => 'MOD-RES-001',
            'nombre' => 'Modelo Impulsor 12',
            'propiedad' => 'interno',
            'estado' => 'en_resguardo',
        ]);

        AuditLog::create([
            'usuario_id' => $master->id,
            'accion' => 'pedido.bloqueado',
            'entidad' => 'pedidos',
            'entidad_id' => $blockedOrder->id,
            'detalles' => ['codigo' => $blockedOrder->codigo, 'motivo' => 'Falta confirmación de plano cliente'],
        ]);

        $this->actingAs($master);
        Livewire::test(ExecutiveDashboard::class)
            ->assertSee('Panel general')
            ->assertSee('750 kg')
            ->assertSee('50.0 %')
            ->assertSee('1 aprob. · 1 rech.')
            ->assertSee('1 detenidos · 1 CARs')
            ->assertSee('Falta confirmación de plano cliente')
            ->assertSee('SFS-CAR-2026-00001')
            ->assertSee('Desajuste dimensional en caja de corazones')
            ->assertSee($material->nombre)
            ->assertSee('FUS-SEM-01')
            ->assertSee($blockedOrder->codigo)
            ->set('companyId', (string) $ssmfId)
            ->assertSee('1 detenidos · 0 CARs')
            ->assertDontSee('SFS-CAR-2026-00001')
            ->dispatch('order-360-updated')
            ->assertOk();
    }
}
