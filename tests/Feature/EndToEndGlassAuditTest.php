<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndGlassAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createMasterUser(): User
    {
        return User::create([
            'nombre' => 'Auditor Maestro',
            'usuario' => 'auditor_master_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => 'master',
            'activo' => true,
        ]);
    }

    public function test_legacy_css_js_and_obsolete_views_were_removed(): void
    {
        $obsoletePaths = [
            public_path('css/foundry.css'),
            public_path('js/foundry.js'),
            resource_path('views/backlog/index.blade.php'),
            resource_path('views/components/field.blade.php'),
            resource_path('views/components/pagination.blade.php'),
        ];

        foreach ($obsoletePaths as $path) {
            $this->assertFileDoesNotExist($path);
        }
    }

    public function test_all_guest_and_authenticated_screens_render_in_pure_glass(): void
    {
        $guestResponse = $this->get(route('login'));
        $guestResponse->assertOk();
        $guestResponse->assertDontSee('foundry.css', false);
        $guestResponse->assertDontSee('foundry.js', false);

        $master = $this->createMasterUser();
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Auditoría SA']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'AUD-01',
            'nombre' => 'Pieza Auditoría',
            'material_id' => $material->id,
            'peso_unitario_kg' => 50,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-AUD-1',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(7),
        ]);
        $monday = CarbonImmutable::today()->startOfWeek();
        $order = Order::create([
            'codigo' => 'SSMF-PF-2026-00988',
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'cantidad' => 4,
            'cantidad_pendiente' => 4,
            'peso_unitario_kg' => 50,
            'peso_por_fundir_kg' => 200,
            'anio_programacion' => $monday->isoWeekYear(),
            'semana_programacion' => $monday->isoWeek(),
            'inicio_programacion' => $monday->format('Y-m-d'),
            'fin_programacion' => $monday->endOfWeek()->format('Y-m-d'),
            'modelo_recibido' => true,
        ]);
        Furnace::create(['nombre' => 'Horno Auditoría', 'capacidad_kg' => 500, 'estado' => 'disponible']);

        $urls = [
            route('dashboard.executive'),
            route('dashboard.operations'),
            route('melts.planner'),
            route('floor.board'),
            route('machining.queue'),
            route('warehouse.models'),
            route('models.workflow'),
            route('engineering.validation'),
            route('engineering.index'),
            route('quality.center'),
            route('backlog'),
            route('orders.progress.index'),
            route('orders.progress', $order),
            route('sales.intake'),
            route('orders.create'),
            route('orders.edit', $order),
            route('work-orders.create'),
            route('process'),
            route('terminado'),
            route('catalogs.index', 'clientes'),
            route('catalogs.index', 'productos'),
            route('catalogs.index', 'purchases'),
            route('users.index'),
            route('reports.index'),
            route('reports.print'),
            route('admin.audit'),
            route('ui.showcase'),
        ];

        $this->actingAs($master);

        foreach ($urls as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertDontSee('foundry.css', false);
            $response->assertDontSee('foundry.js', false);
        }
    }
}

