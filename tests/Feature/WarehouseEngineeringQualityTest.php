<?php

namespace Tests\Feature;

use App\Livewire\Engineering\EngineeringModelValidation;
use App\Livewire\Engineering\TechnicalValidation;
use App\Livewire\Models\ModelWorkflowBoard;
use App\Livewire\Quality\QualityCenter;
use App\Livewire\Warehouse\ModelsCatalog;
use App\Models\Attachment;
use App\Models\CarRequest;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\QualityInspection;
use App\Models\User;
use App\Models\ValidationForm;
use App\Models\WarehouseModel;
use Tests\Concerns\SignsValidationForms;
use App\Models\WorkOrder;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Planning\OrderIntakeService;
use App\Services\Warehouse\ModelWarehouseService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WarehouseEngineeringQualityTest extends TestCase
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
        $this->actingAs($viewer)->get(route('models.workflow'))->assertOk();
        $this->actingAs($viewer)->get(route('engineering.validation'))->assertOk();
        $this->actingAs($viewer)->get(route('engineering.index'))->assertOk();
        $this->actingAs($viewer)->get(route('quality.center'))->assertOk();

        Livewire::test(ModelsCatalog::class)
            ->set('codigo_interno', 'MOD-X')
            ->set('nombre', 'Prohibido')
            ->call('saveModel')
            ->assertForbidden();

        $this->actingAs($operator);
        Livewire::test(EngineeringModelValidation::class)
            ->call('validateAndSendToQuality', $order->id)
            ->assertForbidden();

        Livewire::test(TechnicalValidation::class)
            ->call('saveProcessSheet', $order->id, true)
            ->assertForbidden();

        Livewire::test(QualityCenter::class)
            ->call('releaseModel', $order->id, true)
            ->assertForbidden();
    }

    public function test_decoupled_warehouse_saves_model_with_location_and_registers_movement_independently(): void
    {
        $warehouseUser = $this->user('almacen');
        $qualityUser = $this->user('calidad');
        $client = Client::create(['nombre' => 'Cliente Almacén SA']);

        $this->actingAs($warehouseUser);
        $this->get(route('warehouse.models'))
            ->assertOk()
            ->assertSee('Catálogo e inventario independiente')
            ->assertDontSee('Por recibir modelo');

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

        Livewire::test(ModelsCatalog::class)
            ->call('openMovement', $model->id)
            ->set('movementType', 'prestamo_ingenieria')
            ->set('movementNotes', 'Revisión de alimentación y camisa')
            ->call('registerMovement')
            ->assertHasNoErrors();

        $this->assertSame('en_ingenieria', $model->fresh()->estado);
        $this->assertCount(2, $model->movements()->get());

        // Servicio de logística sigue intacto aunque Almacén esté desacoplado del flujo principal
        $order = $this->makeOrder($model);
        $order->update(['modelo_recibido' => true, 'modelo_ingenieria_liberado_en' => now()]);
        app(ChecklistService::class)->ensureForOrder($order);
        \App\Models\ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->whereBetween('numero', [1, 11])
            ->update(['estado' => 'completado', 'completado_en' => now()]);
        app(ChecklistService::class)->updateStep($order->id, 12, 'completado', $qualityUser, 'Lote aprobado');
        app(ModelWarehouseService::class)->completeShipping($order->id, $warehouseUser);

        $this->assertSame('completado', $order->checklistSteps()->where('numero', 13)->value('estado'));
        $this->assertSame('terminado', $order->fresh()->processStatus->codigo);
    }

    public function test_fabrication_quality_car_loop_and_process_sheet_convergence(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $warehouse = $this->user('almacen');
        $quality = $this->user('calidad');
        $engineer = $this->user('ingenieria');

        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Flujo Nuevo SA']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'PRD-CAR-01',
            'nombre' => 'Carcasa CAR',
            'material_id' => $material->id,
            'peso_unitario_kg' => 75,
        ]);

        // 1) Alta en Ventas con dibujo acreditado
        $drawing = UploadedFile::fake()->create('carcasa_dibujo.pdf', 100, 'application/pdf');
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-CAR-01',
            'po_fecha_compromiso' => today()->addDays(15)->toDateString(),
            'flujo_entrada' => 'sin_modelo',
            'medidas_bosquejo' => 'Diámetro 400mm, altura 180mm, caja de corazón central',
            'tipo_pedido' => 'fundicion',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 4,
            'peso_unitario_kg' => 75,
        ], $sales, $drawing);

        $this->assertSame('acreditado', $order->dibujo_estado);
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 2)->value('estado'));

        // 2) Fabricación termina modelo en Flujo de modelos y envía a Calidad
        $this->actingAs($warehouse);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee($order->codigo)
            ->set('fabricationNotes', 'Modelo terminado en madera')
            ->set('fabricationPhotoFile', UploadedFile::fake()->image('modelo-terminado.jpg'))
            ->set('fabricationConfirmed', true)
            ->call('sendFabricationToQuality', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('completado', $order->checklistSteps()->where('numero', 2)->value('estado'));
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 4)->value('estado'));

        // 2.5) Ingeniería adjunta plano/dibujo obligatorio, sube F-ING-RDM firmado y aprueba 1ª validación
        $this->signValidationForm($order, ValidationForm::TYPE_ING_RDM, $engineer);
        $engChecks = ['geometria_dibujo' => true, 'contraccion_angulos' => true, 'cajas_particion' => true];
        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class)
            ->assertDontSee('1ª Validación técnica obligatoria de Ingeniería')
            ->call('selectForUpload', $order->id, 'dibujo_modelo')
            ->set('archivo', UploadedFile::fake()->create('dibujo_modelo.pdf', 80, 'application/pdf'))
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->assertSee('1ª Validación técnica obligatoria de Ingeniería')
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        // 3) Calidad rechaza -> genera CAR y regresa a Fabricación (etapa 2), reiniciando 1ª validación
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class)
            ->call('releaseModel', $order->id, false)
            ->assertHasErrors('notas');

        Livewire::test(QualityCenter::class)
            ->set("notesByOrder.{$order->id}", 'Falta ángulo de salida en nervadura')
            ->set("carActionByOrder.{$order->id}", 'Dar 3 grados de salida en nervadura')
            ->call('releaseModel', $order->id, false)
            ->assertHasNoErrors();

        $car = CarRequest::where('pedido_id', $order->id)->firstOrFail();
        $this->assertStringStartsWith('SSMF-CAR-', $car->codigo);
        $this->assertSame('CAR', $car->tipo);
        $this->assertSame('abierto', $car->estado);
        $this->assertFalse($order->fresh()->modelo_recibido);
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 2)->value('estado'));
        $this->assertSame('pendiente', $order->checklistSteps()->where('numero', 4)->value('estado'));

        // 4) Ingeniería NO puede aprobar Hoja de Proceso mientras Calidad no libere
        $this->actingAs($engineer);
        Livewire::test(TechnicalValidation::class, ['statusFilter' => 'all'])
            ->set("sheetByOrder.{$order->id}.alimentacion", 'Mazarota lateral 4"')
            ->call('saveProcessSheet', $order->id, true)
            ->assertHasErrors('hoja_proceso');

        // 5) Fabricación atiende el CAR (exige describir corrección) y reenvía a Calidad
        $this->actingAs($warehouse);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->set('fabricationPhotoFile', UploadedFile::fake()->image('car-fix.jpg'))
            ->set('fabricationConfirmed', true)
            ->call('sendFabricationToQuality', $order->id)
            ->assertHasErrors('solucion_car')
            ->set('carSolution', 'Se rectificó nervadura con 3 grados')
            ->call('sendFabricationToQuality', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('atendido', $car->fresh()->estado);
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 4)->value('estado'));

        // 5.5) Ingeniería vuelve a aprobar la 1ª validación tras corrección del CAR
        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class)
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        // 6) Calidad no puede liberar sin confirmar los 3 puntos de verificación técnica
        $this->signValidationForm($order, ValidationForm::TYPE_CCL_RDM, $quality);
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class)
            ->set("notesByOrder.{$order->id}", 'Corregido y liberado')
            ->call('releaseModel', $order->id, true)
            ->assertHasErrors('quality_checks')
            ->set("modelChecksByOrder.{$order->id}", ['dimensional' => true, 'angulos_contraccion' => true, 'acabado_cajas' => true])
            ->call('releaseModel', $order->id, true)
            ->assertHasNoErrors();

        $this->assertSame('cerrado', $car->fresh()->estado);
        $this->assertTrue($order->fresh()->modelo_recibido);
        $this->assertSame('liberado', $order->fresh()->modelo_estado);
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 4)->value('estado'));
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 5)->value('estado'));

        // 7) Ingeniería sube plano PDF, rechaza .exe, aprueba Hoja de Proceso y descarga PDF
        $this->actingAs($engineer);
        Livewire::test(TechnicalValidation::class)
            ->call('selectForUpload', $order->id)
            ->set('archivo', UploadedFile::fake()->create('script.exe', 20))
            ->call('uploadAttachment')
            ->assertHasErrors('archivo')
            ->set('categoria', 'plano')
            ->set('archivo', UploadedFile::fake()->create('plano_car.pdf', 120, 'application/pdf'))
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->set("sheetByOrder.{$order->id}.alimentacion", 'Mazarota exotérmica 4"')
            ->set("sheetByOrder.{$order->id}.camisa", 'Camisa aislante Kalmin')
            ->call('saveProcessSheet', $order->id, true)
            ->assertHasNoErrors();

        $this->assertSame('completado', $order->checklistSteps()->where('numero', 5)->value('estado'));
        $this->assertNotNull($order->fresh()->hoja_proceso_generada_en);

        $this->actingAs($engineer)
            ->get(route('exports.pdf.process-sheet', $order))
            ->assertOk();
    }

    public function test_visual_accreditation_branch_previews_image_releases_and_reaches_process_sheet(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $quality = $this->user('calidad');
        $engineer = $this->user('ingenieria');

        $company = Company::where('codigo', 'SFS')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Acreditación SA']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'PRD-VIS-01',
            'nombre' => 'Impulsor Visual',
            'material_id' => $material->id,
            'peso_unitario_kg' => 45,
        ]);

        $photo = UploadedFile::fake()->create('acreditacion_modelo.png', 150, 'image/png');
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-VIS-900',
            'po_numero_externo' => 'PO-VIS-900',
            'po_fecha_compromiso' => today()->addDays(15)->toDateString(),
            'flujo_entrada' => 'con_modelo',
            'acreditacion_visual_notas' => 'Modelo completo con 2 cajas de corazones',
            'tipo_pedido' => 'fundicion',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 6,
            'peso_unitario_kg' => 45,
        ], $sales, $photo);

        $attachment = Attachment::where('entidad_id', $order->id)
            ->where('categoria', 'acreditacion_visual')
            ->firstOrFail();
        $this->actingAs($quality)
            ->get(route('attachments.preview', $attachment))
            ->assertOk();

        // Ingeniería adjunta plano obligatorio, sube F-ING-RDM firmado y envía a Calidad
        $this->signValidationForm($order, ValidationForm::TYPE_ING_RDM, $engineer);
        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class)
            ->call('selectForUpload', $order->id, 'plano')
            ->set('archivo', UploadedFile::fake()->create('plano_visual.pdf', 80, 'application/pdf'))
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->set("checksByOrder.{$order->id}", ['geometria_dibujo' => true, 'contraccion_angulos' => true, 'cajas_particion' => true])
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        // Calidad inspecciona acreditación visual (2ª validación) y libera directo a Hoja de Proceso
        $this->signValidationForm($order, ValidationForm::TYPE_CCL_RDM, $quality);
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class)
            ->set("notesByOrder.{$order->id}", 'Acreditación visual aceptada')
            ->set("modelChecksByOrder.{$order->id}", ['dimensional' => true, 'angulos_contraccion' => true, 'acabado_cajas' => true])
            ->call('releaseModel', $order->id, true)
            ->assertHasNoErrors();

        $this->assertSame('completado', $order->checklistSteps()->where('numero', 4)->value('estado'));
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 5)->value('estado'));

        // Ingeniería aprueba Hoja de Proceso en el mismo punto común
        $this->actingAs($engineer);
        Livewire::test(TechnicalValidation::class)
            ->assertSee($order->codigo)
            ->set("sheetByOrder.{$order->id}.metodo_moldeo", 'Resina autofraguante')
            ->call('saveProcessSheet', $order->id, true)
            ->assertHasNoErrors();

        $this->assertSame('completado', $order->checklistSteps()->where('numero', 5)->value('estado'));
    }

    public function test_quality_gate2_records_chemical_inspection_and_releases_final_order(): void
    {
        $quality = $this->user('calidad');
        $order = $this->makeOrder();
        $order->update(['modelo_recibido' => true, 'modelo_ingenieria_liberado_en' => now()]);
        app(ChecklistService::class)->ensureForOrder($order);
        \App\Models\ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->whereBetween('numero', [1, 11])
            ->update(['estado' => 'completado', 'completado_en' => now()]);

        $wo = WorkOrder::create([
            'pedido_id' => $order->id,
            'creado_por' => $quality->id,
            'tipo' => 'interna',
            'codigo' => 'SFS-OTI-2026-00777',
            'peso_kg' => 270,
            'minutos_estimados' => 120,
            'avance' => 100,
            'fase' => 'Terminado',
            'estado' => 'terminado',
            'terminado_en' => now(),
            'terminado_a_tiempo' => true,
        ]);

        $this->signValidationForm($order, ValidationForm::TYPE_CCL_MTL, $quality, $wo->id);
        $this->actingAs($quality);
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
        $this->assertSame(AttachmentService::ALLOWED_EXTENSIONS, ['pdf', 'dwg', 'jpg', 'jpeg', 'png', 'webp']);
    }

    public function test_model_only_route_terminates_at_quality_release_without_entering_engineering(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $warehouse = $this->user('almacen');
        $quality = $this->user('calidad');
        $engineer = $this->user('ingenieria');

        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Ruta Corta SA']);
        $material = Material::where('tipo', 'modelo')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'PRD-MODCORTA-01',
            'nombre' => 'Modelo Exclusivo',
            'material_id' => $material->id,
            'peso_unitario_kg' => 0,
        ]);

        $drawing = UploadedFile::fake()->create('modelo_corto.pdf', 100, 'application/pdf');
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-SHORT-01',
            'po_fecha_compromiso' => today()->addDays(12)->toDateString(),
            'tipo_pedido' => 'modelo',
            'medidas_bosquejo' => 'Modelo de aluminio 300x300 mm',
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 1,
        ], $sales, $drawing);

        $this->assertSame('solo_modelo', $order->ruta_flujo);

        $this->actingAs($warehouse);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee($order->codigo)
            ->set('fabricationNotes', 'Modelo en aluminio terminado')
            ->set('fabricationPhotoFile', UploadedFile::fake()->image('modelo-aluminio.jpg'))
            ->set('fabricationConfirmed', true)
            ->call('sendFabricationToQuality', $order->id)
            ->assertHasNoErrors();

        $this->signValidationForm($order, ValidationForm::TYPE_ING_RDM, $engineer);
        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class)
            ->call('selectForUpload', $order->id, 'dibujo_modelo')
            ->set('archivo', UploadedFile::fake()->create('dibujo_solo_modelo.pdf', 80, 'application/pdf'))
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->set("checksByOrder.{$order->id}", ['geometria_dibujo' => true, 'contraccion_angulos' => true, 'cajas_particion' => true])
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        $this->signValidationForm($order, ValidationForm::TYPE_CCL_RDM, $quality);
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class)
            ->assertSee('Liberar y finalizar pedido')
            ->set("notesByOrder.{$order->id}", 'Modelo en aluminio aprobado')
            ->set("modelChecksByOrder.{$order->id}", ['dimensional' => true, 'angulos_contraccion' => true, 'acabado_cajas' => true])
            ->call('releaseModel', $order->id, true)
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame('terminado', $order->processStatus->codigo);
        $this->assertSame(0, $order->cantidad_pendiente);
        $this->assertTrue($order->modelo_recibido);
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 4)->value('estado'));
        $this->assertSame('omitido', $order->checklistSteps()->where('numero', 5)->value('estado'));

        // No debe aparecer en Ingeniería (Hoja de Proceso)
        $this->actingAs($engineer);
        Livewire::test(TechnicalValidation::class, ['statusFilter' => 'all'])
            ->assertDontSee($order->codigo);
    }

    public function test_nav_badges_do_not_inflate_quality_with_unstarted_step_12_and_track_engineering_validation(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $engineer = $this->user('ingenieria');

        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Contadores SA']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'PRD-CNT-01',
            'nombre' => 'Pieza Contadores',
            'material_id' => $material->id,
            'peso_unitario_kg' => 30,
        ]);

        $photo = UploadedFile::fake()->create('modelo_cliente.jpg', 100, 'image/jpeg');
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-CNT-01',
            'po_fecha_compromiso' => today()->addDays(10)->toDateString(),
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 2,
            'peso_unitario_kg' => 30,
        ], $sales, $photo);

        $countsBefore = \App\Support\Ui\NavBadges::counts();
        $this->assertSame(0, $countsBefore['models_flow']);
        $this->assertSame(1, $countsBefore['engineering_validation']);
        $this->assertSame(0, $countsBefore['quality']);

        $this->signValidationForm($order, ValidationForm::TYPE_ING_RDM, $engineer);
        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class)
            ->call('selectForUpload', $order->id, 'plano')
            ->set('archivo', UploadedFile::fake()->create('plano_cnt.pdf', 80, 'application/pdf'))
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->set("checksByOrder.{$order->id}", ['geometria_dibujo' => true, 'contraccion_angulos' => true, 'cajas_particion' => true])
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        $countsAfter = \App\Support\Ui\NavBadges::counts();
        $this->assertSame(0, $countsAfter['engineering_validation']);
        $this->assertSame(1, $countsAfter['quality']);
    }

    public function test_uploaded_attachments_cannot_be_deleted_and_can_only_be_replaced_in_their_own_view(): void
    {
        Storage::fake(AttachmentService::DISK);

        $sales = $this->user('ventas');
        $engineer = $this->user('ingenieria');

        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Adjuntos Seguros SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'PRD-ATT-01',
            'nombre' => 'Pieza Adjuntos',
            'material_id' => $material->id,
            'peso_unitario_kg' => 25,
        ]);

        $photo = UploadedFile::fake()->create('acreditacion_inicial.jpg', 80, 'image/jpeg');
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-ATT-01',
            'po_fecha_compromiso' => today()->addDays(10)->toDateString(),
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 2,
            'peso_unitario_kg' => 25,
        ], $sales, $photo);

        $attachmentsService = app(AttachmentService::class);
        /** @var Attachment $otherStageAttachment */
        $otherStageAttachment = $order->attachments()->firstOrFail();
        $drawingAttachment = $attachmentsService->store(
            UploadedFile::fake()->create('dibujo_v1.pdf', 60, 'application/pdf'),
            Order::class,
            $order->id,
            'dibujo_modelo',
            $engineer,
        );

        $this->assertTrue(method_exists(EngineeringModelValidation::class, 'deleteAttachment'));
        $this->assertFalse(method_exists(TechnicalValidation::class, 'deleteAttachment'));

        $this->actingAs($engineer);

        // En 1ª validación no se puede reemplazar ni eliminar un documento de otra etapa (acreditación visual)
        Livewire::test(EngineeringModelValidation::class)
            ->assertSee('Reemplazar')
            ->assertSee('Eliminar')
            ->call('selectForReplace', $order->id, $otherStageAttachment->id)
            ->assertHasErrors('archivo')
            ->assertSet('replaceAttachmentId', null)
            ->call('deleteAttachment', $order->id, $otherStageAttachment->id)
            ->assertHasErrors('archivo');

        $this->assertDatabaseHas($otherStageAttachment->getTable(), ['id' => $otherStageAttachment->id]);

        // Sí se puede reemplazar un documento propio (dibujo_modelo) y deja trazabilidad en bitácora
        Livewire::test(EngineeringModelValidation::class)
            ->call('selectForReplace', $order->id, $drawingAttachment->id)
            ->assertHasNoErrors()
            ->assertSet('replaceAttachmentId', $drawingAttachment->id)
            ->set('archivo', UploadedFile::fake()->create('dibujo_v2.pdf', 75, 'application/pdf'))
            ->call('uploadAttachment')
            ->assertHasNoErrors();

        $this->assertSame('dibujo_v2.pdf', $drawingAttachment->fresh()->nombre_original);
        $this->assertDatabaseHas((new \App\Models\AuditLog)->getTable(), [
            'accion' => 'documento.reemplazado',
            'entidad' => 'archivos_adjuntos',
            'entidad_id' => $drawingAttachment->id,
        ]);

        // Y también se puede eliminar un documento propio antes de validar (dejando trazabilidad en bitácora)
        Livewire::test(EngineeringModelValidation::class)
            ->call('deleteAttachment', $order->id, $drawingAttachment->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing($drawingAttachment->getTable(), ['id' => $drawingAttachment->id]);
        $this->assertDatabaseHas((new \App\Models\AuditLog)->getTable(), [
            'accion' => 'documento.eliminado',
            'entidad' => 'archivos_adjuntos',
            'entidad_id' => $drawingAttachment->id,
        ]);
    }
}
