<?php

namespace Tests\Feature;

use App\Livewire\Engineering\TechnicalValidation;
use App\Livewire\Quality\QualityCenter;
use App\Livewire\Warehouse\ModelsCatalog;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\QualityInspection;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use App\Services\Floor\ChecklistService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WarehouseEngineeringQualityTest extends TestCase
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
            'usuario' => 'f7_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    private function makeOrder(?WarehouseModel $warehouseModel = null): Order
    {
        $material = Material::firstOrFail();
        $client = Client::create(['nombre' => uniqid('Cliente ')]);
        $product = Product::create([
            'codigo_interno' => uniqid('PRD-'),
            'nombre' => 'Pieza '.uniqid(),
            'material_id' => $material->id,
            'peso_unitario_kg' => 110,
        ]);
        $purchase = PurchaseOrder::create([
            'empresa_id' => Company::where('codigo', 'SSMF')->value('id'),
            'cliente_id' => $client->id,
            'numero_interno' => uniqid('OCI-'),
            'numero_externo' => 'EXT-77',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(5),
        ]);

        return Order::create([
            'codigo' => uniqid('SSMF-PF-2026-'),
            'orden_compra_id' => $purchase->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'modelo_almacen_id' => $warehouseModel?->id,
            'tipo_pedido' => 'fundicion',
            'cantidad' => 5,
            'cantidad_pendiente' => 5,
            'peso_unitario_kg' => 110,
            'peso_por_fundir_kg' => 550,
            'modelo_recibido' => false,
        ]);
    }

    public function test_role_gates_protect_warehouse_engineering_and_quality_actions(): void
    {
        $viewer = $this->user('consulta');
        $operator = $this->user('produccion');
        $order = $this->makeOrder();

        $this->actingAs($viewer)->get(route('warehouse.models'))->assertOk();
        $this->actingAs($viewer)->get(route('engineering.index'))->assertOk();
        $this->actingAs($viewer)->get(route('quality.center'))->assertOk();

        Livewire::test(ModelsCatalog::class)
            ->set('codigo_interno', 'MOD-X')
            ->set('nombre', 'Prohibido')
            ->call('saveModel')
            ->assertForbidden();

        $this->actingAs($operator);
        Livewire::test(TechnicalValidation::class)
            ->call('markStep', $order->id, 4, 'completado')
            ->assertForbidden();

        Livewire::test(QualityCenter::class)
            ->call('releaseModel', $order->id, true)
            ->assertForbidden();
    }

    public function test_warehouse_saves_model_with_location_registers_movement_and_completes_shipping(): void
    {
        $warehouseUser = $this->user('almacen');
        $qualityUser = $this->user('calidad');
        $client = Client::create(['nombre' => 'Cliente Almacén SA']);

        $this->actingAs($warehouseUser);
        Livewire::test(ModelsCatalog::class)
            ->set('codigo_interno', 'MOD-2020-V')
            ->set('nombre', 'Vaso verde código 2020')
            ->set('cliente_id', (string) $client->id)
            ->set('propiedad', 'cliente')
            ->set('estado', 'en_resguardo')
            ->set('zona', 'Almacén')
            ->set('estante', 'Estante 4')
            ->set('repisa', 'Repisa 3')
            ->set('descripcion_ubicacion', 'Vaso verde código 2020 — Almacén, Estante 4, Repisa 3')
            ->call('saveModel')
            ->assertHasNoErrors();

        $model = WarehouseModel::where('codigo_interno', 'MOD-2020-V')->firstOrFail();
        $this->assertSame('Estante 4', $model->estante);
        $this->assertSame('Repisa 3', $model->repisa);
        $this->assertCount(1, $model->movements);

        // Movimiento a Ingeniería
        Livewire::test(ModelsCatalog::class)
            ->call('openMovement', $model->id)
            ->set('movementType', 'prestamo_ingenieria')
            ->set('movementNotes', 'Revisión de alimentación y camisa')
            ->call('registerMovement')
            ->assertHasNoErrors();

        $this->assertSame('en_ingenieria', $model->fresh()->estado);
        $this->assertCount(2, $model->movements()->get());

        // Pedido con etapa 12 liberada -> aparece en Logística y Embarque
        $order = $this->makeOrder($model);
        app(ChecklistService::class)->updateStep($order->id, 12, 'completado', $qualityUser, 'Lote aprobado');

        Livewire::test(ModelsCatalog::class, ['tab' => 'embarques'])
            ->assertSee($order->codigo)
            ->call('completeShipping', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('completado', $order->checklistSteps()->where('numero', 13)->value('estado'));
        $this->assertSame('terminado', $order->fresh()->processStatus->codigo);

        // Pedido pendiente sin modelo: Almacén lo vincula desde la bandeja 'pendientes'
        $pendingOrder = $this->makeOrder();
        $this->assertFalse($pendingOrder->modelo_recibido);

        Livewire::test(ModelsCatalog::class, ['tab' => 'pendientes'])
            ->assertSee($pendingOrder->codigo)
            ->set("selectedModelByOrder.{$pendingOrder->id}", (string) $model->id)
            ->call('linkModelToOrder', $pendingOrder->id)
            ->assertHasNoErrors()
            ->assertDispatched('order-360-updated');

        $pendingOrder->refresh();
        $this->assertTrue($pendingOrder->modelo_recibido);
        $this->assertSame($model->id, $pendingOrder->modelo_almacen_id);
        $this->assertSame('completado', $pendingOrder->checklistSteps()->where('numero', 3)->value('estado'));
        $this->assertDatabaseHas('bitacora_sistema', [
            'accion' => 'almacen.modelo_vinculado',
            'entidad_id' => $pendingOrder->id,
        ]);
    }

    public function test_engineering_uploads_pdf_and_dwg_rejects_invalid_extensions_and_validates_steps(): void
    {
        Storage::fake('local');
        $engineer = $this->user('ingenieria');
        $order = $this->makeOrder();

        $this->actingAs($engineer);

        // Extensión inválida (.exe) debe rechazarse
        Livewire::test(TechnicalValidation::class)
            ->call('selectForUpload', $order->id)
            ->set('archivo', UploadedFile::fake()->create('script.exe', 20))
            ->call('uploadAttachment')
            ->assertHasErrors('archivo');

        $this->assertSame(0, Attachment::count());

        // Subir PDF y DWG válidos
        $pdf = UploadedFile::fake()->create('plano_impulsor.pdf', 120, 'application/pdf');
        $dwg = UploadedFile::fake()->create('modelo_cad.dwg', 240, 'application/acad');

        Livewire::test(TechnicalValidation::class)
            ->call('selectForUpload', $order->id)
            ->set('categoria', 'plano')
            ->set('archivo', $pdf)
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->call('selectForUpload', $order->id)
            ->set('categoria', 'simulacion')
            ->set('archivo', $dwg)
            ->call('uploadAttachment')
            ->assertHasNoErrors();

        $this->assertSame(2, Attachment::where('entidad_id', $order->id)->count());

        $savedPdf = Attachment::where('extension', 'pdf')->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($savedPdf->ruta_storage));

        $this->actingAs($engineer)
            ->get(route('attachments.download', $savedPdf))
            ->assertOk();

        // Cerrar etapas 2 (Dibujo) y 4 (Validación técnica)
        Livewire::test(TechnicalValidation::class)
            ->set("notesByOrder.{$order->id}", 'Camisa exotérmica y alimentación verificadas')
            ->call('markStep', $order->id, 2, 'completado')
            ->call('markStep', $order->id, 4, 'completado')
            ->assertHasNoErrors();

        $this->assertSame('completado', $order->checklistSteps()->where('numero', 2)->value('estado'));
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 4)->value('estado'));
    }

    public function test_quality_double_gate_releases_model_and_records_final_inspection(): void
    {
        $quality = $this->user('calidad');
        $order = $this->makeOrder();

        $wo = WorkOrder::create([
            'pedido_id' => $order->id,
            'creado_por' => $quality->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00777',
            'peso_kg' => 550,
            'minutos_estimados' => 120,
            'avance' => 100,
            'fase' => 'Terminado',
            'estado' => 'terminado',
            'terminado_en' => now(),
            'terminado_a_tiempo' => true,
        ]);

        $this->actingAs($quality);

        // Compuerta 1: rechazar sin motivo falla
        Livewire::test(QualityCenter::class)
            ->call('releaseModel', $order->id, false)
            ->assertHasErrors('notas');

        // Rechazar con motivo guarda observación y deja etapa 5 pendiente
        Livewire::test(QualityCenter::class)
            ->set("notesByOrder.{$order->id}", 'Falta ángulo de salida en nervadura')
            ->call('releaseModel', $order->id, false)
            ->assertHasNoErrors();

        $this->assertFalse($order->fresh()->modelo_recibido);
        $this->assertSame('pendiente', $order->checklistSteps()->where('numero', 5)->value('estado'));

        // Liberar modelo en Compuerta 1
        Livewire::test(QualityCenter::class)
            ->set("notesByOrder.{$order->id}", 'Corregido y liberado')
            ->call('releaseModel', $order->id, true)
            ->assertHasNoErrors();

        $this->assertTrue($order->fresh()->modelo_recibido);
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 5)->value('estado'));

        // Compuerta 2: Inspección química + porosidad y liberación final de etapa 12
        Livewire::test(QualityCenter::class, ['tab' => 'inspecciones'])
            ->call('openInspection', $wo->id)
            ->set('dictamen', 'aprobado')
            ->set('carbono', '0.24')
            ->set('silicio', '0.45')
            ->set('manganeso', '0.85')
            ->set('porosidad', false)
            ->set('releaseFinalOrder', true)
            ->set('observaciones', 'Colada dentro de norma ASTM')
            ->call('submitInspection')
            ->assertHasNoErrors();

        $this->assertSame(1, QualityInspection::where('orden_trabajo_id', $wo->id)->count());
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 12)->value('estado'));
    }
}
