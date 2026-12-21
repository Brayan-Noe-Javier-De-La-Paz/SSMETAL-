<?php

namespace Tests\Feature;

use App\Livewire\Orders\OrderProgress;
use App\Livewire\Orders\OrderProgressIndex;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\ValidationForm;
use App\Models\WorkOrder;
use Tests\Concerns\SignsValidationForms;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\QualityGateService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OrderProgressTest extends TestCase
{
    use RefreshDatabase;
    use SignsValidationForms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $perfil): User
    {
        return User::create([
            'nombre' => 'Usuario '.ucfirst($perfil),
            'usuario' => 'prog_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    private function makeOrder(string $codigo = 'SSMF-PF-2026-00966'): Order
    {
        $material = Material::firstOrFail();
        $client = Client::firstOrCreate(['nombre' => 'Cliente Progreso SA']);
        $product = Product::create([
            'codigo_interno' => 'P-PROG-'.uniqid(),
            'nombre' => 'Carcasa Progreso',
            'material_id' => $material->id,
            'peso_unitario_kg' => 80,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => Company::where('codigo', 'SSMF')->value('id'),
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-PROG-'.uniqid(),
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(4),
        ]);

        return Order::create([
            'codigo' => $codigo,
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
            'hoja_proceso_generada_en' => now(),
        ]);
    }

    public function test_progress_directory_lists_orders_and_filters_by_search_and_status(): void
    {
        $sales = $this->user('ventas');
        $activeOrder = $this->makeOrder('SSMF-PF-2026-00961');
        $blockedOrder = $this->makeOrder('SSMF-PF-2026-00962');
        $blockedOrder->update(['bloqueo_motivo' => 'Falta plano', 'bloqueo_desde' => now()]);

        $this->actingAs($sales);
        $this->get(route('orders.progress.index'))
            ->assertOk()
            ->assertSee('Progreso de pedidos')
            ->assertSee($activeOrder->codigo)
            ->assertSee($blockedOrder->codigo)
            ->assertSee(route('orders.progress', $activeOrder));

        Livewire::test(OrderProgressIndex::class)
            ->call('setStatusFilter', 'blocked')
            ->assertSee($blockedOrder->codigo)
            ->assertDontSee($activeOrder->codigo)
            ->call('setStatusFilter', 'all')
            ->set('search', '00961')
            ->assertSee($activeOrder->codigo)
            ->assertDontSee($blockedOrder->codigo);
    }

    public function test_progress_view_enforces_permissions_allows_editing_checklist_and_order_details(): void
    {
        $sales = $this->user('ventas');
        $viewer = $this->user('consulta');
        $order = $this->makeOrder();

        // Consulta ve solo lectura y no puede bloquear ni editar datos
        $this->actingAs($viewer);
        $this->get(route('orders.progress', $order))
            ->assertOk()
            ->assertSee($order->codigo)
            ->assertSee('Solo Ventas / Comercial puede completar esta etapa.');

        Livewire::test(OrderProgress::class, ['order' => $order])
            ->set('blockReason', 'Falta plano')
            ->call('applyBlock')
            ->assertForbidden();

        Livewire::test(OrderProgress::class, ['order' => $order])
            ->call('saveOrderDetails')
            ->assertForbidden();

        // Ventas edita bloqueo, pestañas, notas/estado de etapas y datos del pedido
        $this->actingAs($sales);
        $moldeoStatus = ProcessStatus::where('codigo', 'moldeo')->firstOrFail();
        $level = CastingLevel::first();

        $component = Livewire::test(OrderProgress::class, ['order' => $order])
            ->assertSet('activeTab', 'progreso')
            ->assertSee('1. Venta')
            ->assertSee('6. Envío')
            ->call('selectTab', 'planos')
            ->assertSee('Aún no hay planos cargados para este pedido')
            ->call('selectTab', 'ots')
            ->assertSee('Este pedido todavía no tiene órdenes de trabajo')
            ->call('selectTab', 'calidad')
            ->assertSee('Ir a Calidad')
            ->call('filterBlock', 'venta')
            ->assertSet('activeTab', 'progreso')
            ->assertSet('selectedBlock', 'venta')
            ->set('blockReason', 'Esperando material')
            ->call('applyBlock')
            ->assertHasNoErrors();

        $this->assertSame('Esperando material', $order->fresh()->bloqueo_motivo);
        $this->assertDatabaseHas('bitacora_sistema', [
            'accion' => 'pedido.bloqueado',
            'entidad_id' => $order->id,
        ]);

        $component->call('releaseBlock')
            ->set('notesByStep.1', 'Requisitos validados por cliente')
            ->call('saveStepNote', 1)
            ->call('executeNextAction')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $this->assertNull($order->fresh()->bloqueo_motivo);
        $step1 = $order->checklistSteps()->where('numero', 1)->firstOrFail();
        $this->assertSame('completado', $step1->estado);
        $this->assertSame('Requisitos validados por cliente', $step1->notas);

        // Reabrir etapa 1 en curso y volverla a completar
        $component->call('setStepStatus', 1, 'en_curso')
            ->assertHasNoErrors();
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 1)->value('estado'));

        // Editar datos del pedido en línea (sin OTs: permite cambiar cantidad, peso, semana, estatus y notas)
        $component->set('editStatusId', (string) $moldeoStatus->id)
            ->set('editCastingLevelId', $level ? (string) $level->id : '')
            ->set('editScheduledWeek', '2026-12-16')
            ->set('editQuantity', '8')
            ->set('editUnitWeight', '75')
            ->set('editObservations', 'Actualizado desde progreso editable')
            ->call('saveOrderDetails')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame($moldeoStatus->id, $order->estado_proceso_id);
        $this->assertSame(8, $order->cantidad);
        $this->assertSame(8, $order->cantidad_pendiente);
        $this->assertEquals(600.0, (float) $order->peso_por_fundir_kg);
        $this->assertNotNull($order->inicio_programacion);
        $this->assertSame('Actualizado desde progreso editable', $order->observaciones);
        $this->assertDatabaseHas('bitacora_sistema', [
            'accion' => 'pedido.actualizado_progreso',
            'entidad_id' => $order->id,
        ]);
    }

    public function test_progress_view_protects_quantity_when_work_order_exists(): void
    {
        $master = $this->user('master');
        $order = $this->makeOrder();
        $this->makeFinishedWorkOrder($order, $master);

        $this->actingAs($master);
        Livewire::test(OrderProgress::class, ['order' => $order])
            ->set('editQuantity', '99')
            ->call('saveOrderDetails')
            ->assertHasErrors('editQuantity');

        $this->assertSame(5, $order->fresh()->cantidad);

        Livewire::test(OrderProgress::class, ['order' => $order])
            ->set('editQuantity', '5')
            ->set('editObservations', 'Nota permitida con OT')
            ->call('saveOrderDetails')
            ->assertHasNoErrors();

        $this->assertSame('Nota permitida con OT', $order->fresh()->observaciones);
    }

    public function test_progress_tabs_follow_sequential_engineering_and_quality_flow(): void
    {
        Storage::fake('local');
        $eng = $this->user('ingenieria');
        $quality = $this->user('calidad');
        $master = $this->user('master');

        $order = $this->makeOrder();
        $wo = $this->makeFinishedWorkOrder($order, $master);

        $checklist = app(ChecklistService::class);
        $checklist->ensureForOrder($order);
        $checklist->updateStep($order->id, 1, 'completado', $master);
        $checklist->updateStep($order->id, 2, 'completado', $master);
        $checklist->updateStep($order->id, 3, 'completado', $master);

        app(AttachmentService::class)->store(
            UploadedFile::fake()->create('plano_prog.pdf', 120, 'application/pdf'),
            Order::class,
            $order->id,
            'plano',
            $eng,
        );

        $this->signValidationForm($order, ValidationForm::TYPE_ING_RDM, $eng);
        $this->actingAs($eng);
        Livewire::test(OrderProgress::class, ['order' => $order])
            ->call('executeNextAction')
            ->assertHasNoErrors();
        $this->assertTrue($order->fresh()->hasEngineeringModelRelease());

        $this->signValidationForm($order, ValidationForm::TYPE_CCL_RDM, $quality);
        $this->actingAs($quality);
        Livewire::test(OrderProgress::class, ['order' => $order, 'activeTab' => 'planos'])
            ->assertSee('plano_prog.pdf')
            ->call('executeNextAction')
            ->assertHasNoErrors();
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 4)->value('estado'));

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->whereBetween('numero', [5, 11])
            ->update(['estado' => 'completado', 'completado_en' => now()]);

        $this->signValidationForm($order, ValidationForm::TYPE_CCL_MTL, $quality, $wo->id);
        app(QualityGateService::class)->inspectAndRelease(
            $wo->id,
            ['dictamen' => 'aprobado', 'observaciones' => 'Lote aprobado progreso'],
            $quality,
            true,
        );

        Livewire::test(OrderProgress::class, ['order' => $order, 'activeTab' => 'calidad'])
            ->assertSee('SSMF-OTI-2026-00966')
            ->assertSee('Lote aprobado progreso');
    }

    public function test_sidebar_order_and_direct_progress_links_replace_drawer_events(): void
    {
        $master = $this->user('master');
        $order = $this->makeOrder();
        $this->makeFinishedWorkOrder($order, $master);

        $this->actingAs($master);
        $this->get(route('backlog'))
            ->assertOk()
            ->assertSeeInOrder([
                'Panel general',
                'Producción hoy',
                'Progreso de pedidos',
                'Backlog de pedidos',
                'Nuevo pedido',
                'Flujo de modelos',
                'Validación de Ingeniería',
                'Control de calidad',
                'Hoja de proceso',
                'Almacén de modelos',
            ])
            ->assertDontSee('Armador de fusiones')
            ->assertDontSee('Levantar OT');

        $progressUrl = route('orders.progress', $order);
        foreach ([route('backlog'), route('dashboard.operations'), route('dashboard.executive'), route('reports.index')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee($progressUrl)
                ->assertDontSee('open-order-360', false);
        }
    }

    private function makeFinishedWorkOrder(Order $order, User $creator): WorkOrder
    {
        $furnace = Furnace::create(['nombre' => 'Horno Progreso '.uniqid(), 'capacidad_kg' => 500, 'estado' => 'disponible']);

        return WorkOrder::create([
            'pedido_id' => $order->id,
            'creado_por' => $creator->id,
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
    }
}

