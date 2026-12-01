<?php

namespace Tests\Feature;

use App\Livewire\Shared\OrderDrawer360;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\QualityGateService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OrderDrawer360Test extends TestCase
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
            'usuario' => 'd360_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    private function makeOrder(): Order
    {
        $material = Material::firstOrFail();
        $client = Client::create(['nombre' => 'Cliente 360 SA']);
        $product = Product::create([
            'codigo_interno' => 'P-360-01',
            'nombre' => 'Carcasa 360',
            'material_id' => $material->id,
            'peso_unitario_kg' => 80,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => Company::where('codigo', 'SSMF')->value('id'),
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-360-01',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(4),
        ]);

        return Order::create([
            'codigo' => 'SSMF-PF-2026-00966',
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'cantidad' => 5,
            'cantidad_pendiente' => 5,
            'peso_unitario_kg' => 80,
            'peso_por_fundir_kg' => 400,
            'modelo_recibido' => true,
        ]);
    }

    public function test_drawer_lazy_loads_tabs_and_handles_manual_blocking_and_next_action(): void
    {
        $sales = $this->user('ventas');
        $viewer = $this->user('consulta');
        $order = $this->makeOrder();

        // Consulta no puede bloquear ni liberar
        $this->actingAs($viewer);
        Livewire::test(OrderDrawer360::class)
            ->call('open', $order->id)
            ->assertSet('open', true)
            ->assertSet('loadedTabs', ['resumen' => true])
            ->assertSee('Solo Ventas / Comercial puede completar esta etapa.')
            ->set('blockReason', 'Falta plano')
            ->call('applyBlock')
            ->assertForbidden();

        // Ventas abre drawer, carga pestañas bajo demanda, aplica/libera bloqueo y avanza etapa 1
        $this->actingAs($sales);
        $component = Livewire::test(OrderDrawer360::class)
            ->call('open', $order->id)
            ->assertSet('activeTab', 'resumen')
            ->assertSet('loadedTabs', ['resumen' => true])
            ->assertSee('1. Venta')
            ->assertSee('6. Envío')
            ->call('selectTab', 'planos')
            ->assertSet('loadedTabs.planos', true)
            ->assertSee('Aún no hay planos cargados para este pedido')
            ->assertSee('Ir a Ingeniería')
            ->call('selectTab', 'ots')
            ->assertSet('loadedTabs.ots', true)
            ->assertSee('Este pedido todavía no tiene órdenes de trabajo')
            ->call('selectTab', 'calidad')
            ->assertSet('loadedTabs.calidad', true)
            ->assertSee('Ir a Calidad')
            ->set('blockReason', 'Esperando material')
            ->call('applyBlock')
            ->assertHasNoErrors()
            ->assertDispatched('order-360-updated');

        $this->assertSame('Esperando material', $order->fresh()->bloqueo_motivo);
        $this->assertDatabaseHas('bitacora_sistema', [
            'accion' => 'pedido.bloqueado',
            'entidad_id' => $order->id,
        ]);

        $component->call('releaseBlock')
            ->assertDispatched('order-360-updated')
            ->call('executeNextAction')
            ->assertDispatched('order-360-updated')
            ->assertDispatched('toast');

        $this->assertNull($order->fresh()->bloqueo_motivo);
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 1)->value('estado'));
    }

    public function test_drawer_shows_engineering_and_quality_records_read_only_and_triggers_on_views(): void
    {
        Storage::fake('local');
        $eng = $this->user('ingenieria');
        $quality = $this->user('calidad');
        $master = $this->user('master');

        $order = $this->makeOrder();
        $furnace = Furnace::create(['nombre' => 'Horno 360', 'capacidad_kg' => 500, 'estado' => 'disponible']);
        $wo = WorkOrder::create([
            'pedido_id' => $order->id,
            'creado_por' => $master->id,
            'horno_id' => $furnace->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00966',
            'peso_kg' => 400,
            'minutos_estimados' => 120,
            'avance' => 100,
            'fase' => 'Terminado',
            'estado' => 'terminado',
            'terminado_en' => now(),
        ]);

        $checklist = app(ChecklistService::class);
        $checklist->ensureForOrder($order);
        $checklist->updateStep($order->id, 1, 'completado', $master);
        $checklist->updateStep($order->id, 2, 'completado', $eng);
        $checklist->updateStep($order->id, 3, 'completado', $master);
        $checklist->updateStep($order->id, 4, 'completado', $eng);

        app(AttachmentService::class)->store(
            UploadedFile::fake()->create('plano_360.pdf', 120, 'application/pdf'),
            Order::class,
            $order->id,
            'plano',
            $eng,
        );

        app(QualityGateService::class)->inspectAndRelease(
            $wo->id,
            ['dictamen' => 'aprobado', 'observaciones' => 'Lote aprobado 360'],
            $quality,
            true,
        );

        $this->actingAs($quality);
        Livewire::test(OrderDrawer360::class)
            ->call('open', $order->id, 'planos')
            ->assertSee('plano_360.pdf')
            ->call('selectTab', 'calidad')
            ->assertSee('SSMF-OTI-2026-00966')
            ->assertSee('Lote aprobado 360')
            ->call('executeNextAction')
            ->assertHasNoErrors();

        $this->assertSame('completado', $order->checklistSteps()->where('numero', 5)->value('estado'));

        // Verificar disparadores en Backlog, Producción hoy y Reportes
        $this->actingAs($master);
        $this->get(route('backlog'))->assertOk()->assertSee('Ver ficha 360°');
        $this->get(route('dashboard.operations'))->assertOk()->assertSee('Ver ficha 360°');
        $this->get(route('reports.index'))->assertOk()->assertSee('Ver ficha 360°');
    }
}
