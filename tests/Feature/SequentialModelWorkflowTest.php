<?php

namespace Tests\Feature;

use App\Livewire\Engineering\EngineeringModelValidation;
use App\Livewire\Engineering\TechnicalValidation;
use App\Livewire\Models\ModelWorkflowBoard;
use App\Livewire\Planning\BacklogBoard;
use App\Livewire\Quality\QualityCenter;
use App\Models\Attachment;
use App\Models\CarRequest;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use App\Models\ValidationForm;
use Tests\Concerns\SignsValidationForms;
use App\Services\Planning\OrderIntakeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SequentialModelWorkflowTest extends TestCase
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
            'usuario' => 'seq_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    public function test_sequential_flow_blocks_fabrication_without_drawing_supports_engineering_survey_and_scar_cycle(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $engineer = $this->user('ingenieria');
        $production = $this->user('produccion');
        $quality = $this->user('calidad');

        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Fundidora Certificada SA']);
        $material = Material::where('nombre', 'Acero al Carbón')->firstOrFail();
        $level = CastingLevel::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'A1124',
            'nombre' => 'Carcasa A1124',
            'material_id' => $material->id,
            'peso_unitario_kg' => 95,
        ]);

        // 1) Alta con OC Interna obligatoria y sin dibujo aún
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-SEQ-1124',
            'po_numero_externo' => 'CLI-1124',
            'po_fecha_compromiso' => today()->addDays(20)->toDateString(),
            'tipo_pedido' => 'fundicion',
            'flujo_entrada' => 'sin_modelo',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'nivel_fundicion_id' => $level->id,
            'cantidad' => 4,
            'peso_unitario_kg' => 95,
        ], $sales);

        // PDF automático de OC Interna quedó guardado en archivos_adjuntos y visible en Backlog
        $this->assertSame(1, Attachment::where('entidad_id', $order->id)->where('categoria', 'orden_compra_interna')->count());
        $this->actingAs($sales);
        Livewire::test(BacklogBoard::class)
            ->assertSee('OCI-SEQ-1124')
            ->assertSee('PDF OC')
            ->assertSee('Requiere Hoja Proceso');

        // 2) Regla estricta: NO se puede fabricar modelo si no existe dibujo acreditado
        $this->actingAs($production);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee('Paso requerido: Acreditación de Dibujo')
            ->call('sendFabricationToQuality', $order->id)
            ->assertHasErrors('dibujo');

        // 3) Si no existe dibujo, se envía a Ingeniería para levantamiento
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->set('surveyNotes', 'abc')
            ->call('sendToEngineeringSurvey', $order->id)
            ->assertHasErrors('levantamiento')
            ->set('surveyNotes', 'Levantamiento en planta de pieza muestra A1124')
            ->call('sendToEngineeringSurvey', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('levantamiento_ingenieria', $order->fresh()->dibujo_estado);

        // En Flujo de modelos solo muestra redirección a Ingeniería (no deja subir el dibujo aquí)
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee('Enviado a Ingeniería para levantamiento de dibujo')
            ->assertSee('Ir a Levantamiento en Ingeniería')
            ->assertDontSee('Acreditar dibujo y pasar a Modelo');

        // Ingeniería ve el pedido en Levantamiento de dibujo y sube el plano acreditado
        $this->actingAs($engineer);
        $drawingFile = UploadedFile::fake()->create('A1124_plano_levantado.dwg', 250);
        Livewire::test(TechnicalValidation::class, ['statusFilter' => 'drawing'])
            ->assertSee($order->codigo)
            ->set('archivo', $drawingFile)
            ->call('uploadSurveyDrawing', $order->id)
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame('acreditado', $order->dibujo_estado);
        $this->assertSame('en_fabricacion', $order->modelo_estado);

        // 4) Ahora sí se fabrica el modelo (con proveedor externo) y se envía a Calidad
        $this->actingAs($production);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee('Paso requerido: Fabricación de modelo')
            ->set('fabricationOrigin', 'proveedor_externo')
            ->set('fabricationNotes', 'Modelo recibido de Taller Externo Norte')
            ->set('fabricationPhotoFile', UploadedFile::fake()->image('modelo-fab.jpg'))
            ->set('fabricationConfirmed', true)
            ->call('sendFabricationToQuality', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('acreditado', $order->fresh()->modelo_estado);
        $this->assertSame('proveedor_externo', $order->fresh()->modelo_origen);

        // En Flujo de modelos avisa que está en 1ª Validación de Ingeniería antes de Calidad
        $this->actingAs($quality);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee('En turno: 1ª Validación de Ingeniería')
            ->assertSee('Ir a Validación de Ingeniería')
            ->assertDontSee('Compuerta 1')
            ->assertDontSee('Rechazar · Generar')
            ->assertDontSee('Liberar → Hoja de Proceso');

        // 4.5) Ingeniería adjunta plano/dibujo obligatorio, sube F-ING-RDM firmado y envía a Control de calidad
        $this->signValidationForm($order, ValidationForm::TYPE_ING_RDM, $engineer);
        $engChecks = ['geometria_dibujo' => true, 'contraccion_angulos' => true, 'cajas_particion' => true];
        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'pending'])
            ->assertSee($order->codigo)
            ->call('selectForUpload', $order->id, 'dibujo_modelo')
            ->set('archivo', UploadedFile::fake()->create('dibujo_seq.pdf', 80, 'application/pdf'))
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->set("notesByOrder.{$order->id}", '1ª validación técnica aprobada por Ingeniería')
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        $this->actingAs($quality);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee('Enviado a Control de calidad')
            ->assertSee('Ir a Control de calidad');

        // 5) Calidad rechaza exclusivamente desde Control de calidad -> exige proveedor y genera SCAR
        Livewire::test(QualityCenter::class, ['gate1Filter' => 'ready'])
            ->assertSee($order->codigo)
            ->set("carTypeByOrder.{$order->id}", 'SCAR')
            ->set("notesByOrder.{$order->id}", 'Desfase en caja de corazones de 4mm')
            ->set("carActionByOrder.{$order->id}", 'Ajustar caja de corazones a medida de plano')
            ->call('releaseModel', $order->id, false)
            ->assertHasErrors('proveedor_externo')
            ->set("carSupplierByOrder.{$order->id}", 'Modelos Industriales del Norte SA')
            ->call('releaseModel', $order->id, false)
            ->assertHasNoErrors();

        $scar = CarRequest::where('pedido_id', $order->id)->firstOrFail();
        $this->assertSame('SCAR', $scar->tipo);
        $this->assertStringStartsWith('SSMF-SCAR-', $scar->codigo);
        $this->assertSame('proveedor_externo', $scar->categoria_origen);
        $this->assertSame('Modelos Industriales del Norte SA', $scar->proveedor_externo);
        $this->assertSame('abierto', $scar->estado);

        // Con incidencia abierta, Control de calidad no permite dictaminar hasta que Flujo de modelos atienda el SCAR
        Livewire::test(QualityCenter::class)
            ->assertSee('Incidencia abierta · En corrección en Flujo de modelos');

        // 6) Regresa en ciclo a reparación, se atiende SCAR y Calidad libera hacia la puerta de Hoja de Proceso
        $this->actingAs($production);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee($scar->codigo)
            ->set('fabricationOrigin', 'proveedor_externo')
            ->set('carSolution', 'Proveedor corrigió caja de corazones a medida exacta')
            ->set('fabricationPhotoFile', UploadedFile::fake()->image('scar-fix.jpg'))
            ->set('fabricationConfirmed', true)
            ->call('sendFabricationToQuality', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('atendido', $scar->fresh()->estado);
        $this->assertFalse($order->fresh()->hasEngineeringModelRelease());

        // Tras corrección de SCAR, pasa de nuevo por 1ª Validación de Ingeniería y luego 2ª Validación en Calidad
        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'pending'])
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        $this->signValidationForm($order, ValidationForm::TYPE_CCL_RDM, $quality);
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class, ['gate1Filter' => 'ready'])
            ->set("notesByOrder.{$order->id}", 'Dimensiones conformes tras SCAR')
            ->set("modelChecksByOrder.{$order->id}", ['dimensional' => true, 'angulos_contraccion' => true, 'acabado_cajas' => true])
            ->call('releaseModel', $order->id, true)
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame('cerrado', $scar->fresh()->estado);
        $this->assertTrue($order->modelo_recibido);
        $this->assertSame('liberado', $order->modelo_estado);
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 5)->value('estado'));

        // Queda listo en la puerta de Hoja de Proceso (visible en Ingeniería), y aún bloqueado en Planeación
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee('Modelo liberado por Calidad · Listo en puerta de Hoja de Proceso');
    }

    public function test_client_model_requires_photo_and_can_raise_car_for_warehouse_or_client_damage(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $engineer = $this->user('ingenieria');
        $quality = $this->user('calidad');
        $production = $this->user('produccion');

        $company = Company::where('codigo', 'SFS')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Modelo Dañado SA']);
        $material = Material::where('nombre', 'Hierro Gris')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'HG-200',
            'nombre' => 'Polea HG',
            'material_id' => $material->id,
            'peso_unitario_kg' => 40,
        ]);

        // Alta sin foto
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-HG-200',
            'po_fecha_compromiso' => today()->addDays(12)->toDateString(),
            'tipo_pedido' => 'fundicion',
            'flujo_entrada' => 'con_modelo',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 3,
            'peso_unitario_kg' => 40,
        ], $sales);

        // Antes de subir la foto, Flujo de modelos exige foto y Control de calidad muestra "En espera de envío"
        $this->actingAs($quality);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->assertSee('Paso requerido: Acreditación física del modelo del cliente');
        Livewire::test(QualityCenter::class, ['search' => $order->codigo])
            ->assertSee('En espera de envío desde Flujo de modelos')
            ->assertDontSee('No liberar · Generar');

        // Se sube la foto de condiciones físicas en Flujo de Modelos
        $this->actingAs($sales);
        $photo = UploadedFile::fake()->create('polea_fisica.jpg', 120, 'image/jpeg');
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->set('modelPhotoFile', $photo)
            ->set('modelNotes', 'Llegó con astilla en mazarota')
            ->call('accreditClientModel', $order->id)
            ->assertHasNoErrors();

        $this->assertSame('acreditado', $order->fresh()->modelo_estado);

        // 1ª Validación de Ingeniería antes de pasar a Calidad
        $this->signValidationForm($order, ValidationForm::TYPE_ING_RDM, $engineer);
        $engChecks = ['geometria_dibujo' => true, 'contraccion_angulos' => true, 'cajas_particion' => true];
        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'pending'])
            ->call('selectForUpload', $order->id, 'plano')
            ->set('archivo', UploadedFile::fake()->create('plano_cliente.pdf', 80, 'application/pdf'))
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        // Calidad levanta CAR específico por daño en modelo del cliente exclusivamente en Control de calidad
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class, ['gate1Filter' => 'ready'])
            ->set("carTypeByOrder.{$order->id}", 'CAR')
            ->set("carOriginByOrder.{$order->id}", 'dano_cliente')
            ->set("notesByOrder.{$order->id}", 'Grieta en guía del modelo del cliente')
            ->set("carActionByOrder.{$order->id}", 'Resanar guía con masilla epóxica')
            ->call('releaseModel', $order->id, false)
            ->assertHasNoErrors();

        $car = CarRequest::where('pedido_id', $order->id)->firstOrFail();
        $this->assertSame('CAR', $car->tipo);
        $this->assertSame('dano_cliente', $car->categoria_origen);
        $this->assertNull($car->proveedor_externo);

        // Reparación atiende primer CAR, luego Calidad abre segundo CAR por daño en almacén desde Control de calidad
        $this->actingAs($production);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->set('fabricationOrigin', 'cliente')
            ->set('carSolution', 'Se resanó guía con masilla epóxica')
            ->set('fabricationPhotoFile', UploadedFile::fake()->image('car1-fix.jpg'))
            ->set('fabricationConfirmed', true)
            ->call('sendFabricationToQuality', $order->id)
            ->assertHasNoErrors();

        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'pending'])
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        $this->actingAs($quality);
        Livewire::test(QualityCenter::class, ['gate1Filter' => 'ready'])
            ->set("carTypeByOrder.{$order->id}", 'CAR')
            ->set("carOriginByOrder.{$order->id}", 'dano_almacen')
            ->set("notesByOrder.{$order->id}", 'Daño menor en caja durante resguardo en almacén')
            ->set("carActionByOrder.{$order->id}", 'Reparar caja de corazones en taller')
            ->call('releaseModel', $order->id, false)
            ->assertHasNoErrors();

        $car2 = CarRequest::where('pedido_id', $order->id)->latest('id')->firstOrFail();
        $this->assertSame('CAR', $car2->tipo);
        $this->assertSame('dano_almacen', $car2->categoria_origen);

        // Segunda corrección atiende CAR de almacén y Calidad libera en Control de calidad
        $this->actingAs($production);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->set('fabricationOrigin', 'fabricacion_interna')
            ->set('carSolution', 'Se reparó la caja de corazones en taller')
            ->set('fabricationPhotoFile', UploadedFile::fake()->image('car2-fix.jpg'))
            ->set('fabricationConfirmed', true)
            ->call('sendFabricationToQuality', $order->id)
            ->assertHasNoErrors();

        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'pending'])
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        $this->signValidationForm($order, ValidationForm::TYPE_CCL_RDM, $quality);
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class, ['gate1Filter' => 'ready'])
            ->set("notesByOrder.{$order->id}", 'Reparación aprobada')
            ->set("modelChecksByOrder.{$order->id}", ['dimensional' => true, 'angulos_contraccion' => true, 'acabado_cajas' => true])
            ->call('releaseModel', $order->id, true)
            ->assertHasNoErrors();

        $this->assertTrue($order->fresh()->modelo_recibido);
        $this->assertSame('cerrado', $car->fresh()->estado);
        $this->assertSame('cerrado', $car2->fresh()->estado);
    }
}

