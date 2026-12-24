<?php

namespace Tests\Feature;

use App\Livewire\Engineering\EngineeringModelValidation;
use App\Livewire\Models\CarResolutionBoard;
use App\Livewire\Quality\ModelReleasePanel;
use App\Livewire\Quality\QualityCenter;
use App\Livewire\Shared\DimensionalReportModal;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\ValidationForm;
use App\Models\WorkOrder;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\QualityGateService;
use App\Services\Quality\ValidationFormService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ValidationFormsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Order $order;

    private User $engineer;

    private User $quality;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');

        $this->company = Company::create(['codigo' => 'SSMF', 'nombre' => 'SS Metal Foundry', 'activo' => true]);
        $client = Client::create(['nombre' => 'Rockmaster Mining', 'activo' => true]);
        $material = Material::create(['nombre' => 'AC MN SS17', 'tipo' => 'fundicion', 'familia_carga' => 'acero', 'activo' => true]);
        $product = Product::create(['codigo_interno' => 'QLP48CX-A-17', 'nombre' => 'Mampara Rockmaster', 'material_id' => $material->id, 'peso_unitario_kg' => 42.0, 'activo' => true]);
        $status = ProcessStatus::create(['codigo' => 'en_proceso', 'nombre' => 'En proceso', 'orden' => 1]);
        ProcessStatus::create(['codigo' => 'terminado', 'nombre' => 'Terminado', 'orden' => 2]);

        $po = PurchaseOrder::create([
            'empresa_id' => $this->company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-2026-001',
            'fecha_compra' => now()->toDateString(),
            'fecha_compromiso' => now()->addDays(15)->toDateString(),
        ]);

        $this->order = Order::create([
            'codigo' => 'SSMF-PF-2026-00001',
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => $status->id,
            'flujo_entrada' => 'con_modelo',
            'ruta_flujo' => 'completa',
            'tipo_pedido' => 'fundicion',
            'modelo_estado' => 'acreditado',
            'modelo_recibido' => true,
            'cantidad' => 2,
            'cantidad_pendiente' => 2,
            'peso_unitario_kg' => 42.0,
            'peso_por_fundir_kg' => 84.0,
        ]);

        $this->engineer = User::create([
            'usuario' => 'ing_test',
            'nombre' => 'Ing. Prueba',
            'contrasena' => bcrypt('secret'),
            'perfil' => 'ingenieria',
            'activo' => true,
        ]);

        $this->quality = User::create([
            'usuario' => 'cal_test',
            'nombre' => 'Inspector Calidad',
            'contrasena' => bcrypt('secret'),
            'perfil' => 'calidad',
            'activo' => true,
        ]);

        app(ChecklistService::class)->ensureForOrder($this->order);
        ProcessChecklistStep::query()
            ->where('pedido_id', $this->order->id)
            ->whereIn('numero', [1, 2, 3])
            ->update(['estado' => 'completado']);
        ProcessChecklistStep::query()
            ->where('pedido_id', $this->order->id)
            ->where('numero', 4)
            ->update(['estado' => 'en_curso']);

        app(AttachmentService::class)->store(
            UploadedFile::fake()->create('plano.pdf', 100, 'application/pdf'),
            Order::class,
            $this->order->id,
            'plano',
            $this->engineer,
        );
    }

    public function test_engineering_and_quality_require_signed_dimensional_forms_and_generate_pdfs(): void
    {
        $forms = app(ValidationFormService::class);
        $gate = app(QualityGateService::class);

        // 1. Ingeniería intenta liberar sin F-ING-RDM firmado -> bloqueado
        try {
            $gate->releaseModelByEngineering($this->order->id, $this->engineer, 'ok', [
                'geometria_dibujo' => true,
                'contraccion_angulos' => true,
                'cajas_particion' => true,
            ]);
            $this->fail('Debió exigir F-ING-RDM firmado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('formato_firmado', $e->errors());
        }

        // 2. Guarda F-ING-RDM con una cota fuera de tolerancia (NO bloquea, sí avisa)
        $ingForm = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_ING_RDM, [
            'descripcion' => 'Mampara Rockmaster',
            'codigo' => 'QLP48CX-A-17',
            'rev_dibujo' => '00',
            'prototipo' => true,
            'operador' => 'K.S.V.C.',
            'cotas' => [
                'A' => ['nominal' => '27.830', 'medido' => '27.880'],
                'G' => ['nominal' => '1.588', 'medido' => '1.484'],
            ],
        ], $this->engineer);

        $this->assertTrue($ingForm->fuera_de_tolerancia);
        $this->assertCount(1, $ingForm->cotas_fuera_json);

        // Descarga PDF oficial F-ING-RDM
        $this->actingAs($this->engineer)
            ->get(route('exports.pdf.validation-form', $ingForm))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Sube F-ING-RDM firmado -> ahora sí permite 1ª validación
        $forms->attachSignedFile($ingForm->id, UploadedFile::fake()->create('f_ing_rdm_firmado.pdf', 120, 'application/pdf'), $this->engineer);

        $updated = $gate->releaseModelByEngineering($this->order->id, $this->engineer, 'Validado con aviso en G', [
            'geometria_dibujo' => true,
            'contraccion_angulos' => true,
            'cajas_particion' => true,
        ]);
        $this->assertTrue($updated->hasEngineeringModelRelease());

        // 3. Calidad intenta liberar sin F-CCL-RDM firmado -> bloqueado
        try {
            $gate->releaseModel($this->order->id, true, $this->quality, 'ok', null, 'CAR', 'fabricacion_interna', null, [
                'dimensional' => true,
                'angulos_contraccion' => true,
                'acabado_cajas' => true,
            ]);
            $this->fail('Debió exigir F-CCL-RDM firmado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('formato_firmado', $e->errors());
        }

        // Guarda y sube F-CCL-RDM firmado -> libera modelo
        $cclForm = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_CCL_RDM, [
            'descripcion' => 'Mampara Rockmaster',
            'codigo' => 'QLP48CX-A-17',
            'linea' => 'Línea 1',
            'inspecciono' => 'Ing. V.R.S.R.',
            'cotas' => [
                'A' => ['nominal' => '27.830', 'medido' => '27.880'],
            ],
        ], $this->quality);

        $this->actingAs($this->quality)
            ->get(route('exports.pdf.validation-form', $cclForm))
            ->assertOk();

        $forms->attachSignedFile($cclForm->id, UploadedFile::fake()->create('f_ccl_rdm_firmado.pdf', 120, 'application/pdf'), $this->quality);

        $released = $gate->releaseModel($this->order->id, true, $this->quality, 'Liberado', null, 'CAR', 'fabricacion_interna', null, [
            'dimensional' => true,
            'angulos_contraccion' => true,
            'acabado_cajas' => true,
        ]);
        $this->assertSame('liberado', $released->modelo_estado);
    }

    public function test_mold_material_and_rejection_formats_generate_pdfs_and_gate_final_release(): void
    {
        $forms = app(ValidationFormService::class);
        $gate = app(QualityGateService::class);

        // F-CCL-LDM (Liberación de Molde)
        $ldm = $forms->saveMoldRelease($this->order->id, [
            'moldura' => 'Molde Casa Amigos',
            'ot_codigo' => 'OTI-001',
            'macho' => ['A' => '12.5', 'B' => '45.0'],
            'hembra' => ['A' => '12.4', 'B' => '45.1'],
            'plantilla' => ['V' => '10', 'W' => '20'],
        ], $this->quality);
        $this->actingAs($this->quality)->get(route('exports.pdf.validation-form', $ldm))->assertOk();

        // F-CCL-RRI (Rechazo Interno)
        $rri = $forms->saveInternalRejection($this->order->id, [
            'cliente' => 'Interno',
            'detectado_en' => 'Laboratorio',
            'descripcion' => 'Carga de Dameron',
            'material' => 'Dameron',
            'cantidad' => '318 kg',
            'causa' => 'Silicio fuera de especificación en espectrómetro',
            'reparacion' => true,
        ], $this->quality);
        $this->actingAs($this->quality)->get(route('exports.pdf.validation-form', $rri))->assertOk();

        // OT terminada para probar compuerta F-CCL-MTL (etapas 1..11 previas completadas)
        ProcessChecklistStep::query()
            ->where('pedido_id', $this->order->id)
            ->whereBetween('numero', [1, 11])
            ->update(['estado' => 'completado']);

        $wo = WorkOrder::create([
            'codigo' => 'SSMF-OTI-2026-00001',
            'pedido_id' => $this->order->id,
            'tipo' => 'interna',
            'cantidad' => 2,
            'peso_kg' => 84.0,
            'estado' => 'terminado',
            'terminado_en' => now(),
            'creado_por' => $this->quality->id,
        ]);

        // Sin F-CCL-MTL firmado -> bloquea liberación final
        try {
            $gate->inspectAndRelease($wo->id, ['dictamen' => 'aprobado'], $this->quality, true);
            $this->fail('Debió exigir F-CCL-MTL firmado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('formato_firmado', $e->errors());
        }

        // Guarda F-CCL-MTL, descarga PDF y sube firmado -> libera lote final
        $mtl = $forms->saveMaterialRelease($this->order->id, [
            'cliente' => 'Rockmaster Mining',
            'partidas' => [[
                'pzas' => '2',
                'descripcion' => 'Mampara Rockmaster',
                'oc' => '6877',
                'material' => 'AC MN SS17',
                'peso' => '84 kg',
                'documentos' => ['CMTR' => true, 'VT' => true, 'RD' => true],
            ]],
        ], $this->quality, $wo->id);
        $this->actingAs($this->quality)->get(route('exports.pdf.validation-form', $mtl))->assertOk();

        $forms->attachSignedFile($mtl->id, UploadedFile::fake()->create('f_ccl_mtl_firmado.pdf', 120, 'application/pdf'), $this->quality);

        $inspection = $gate->inspectAndRelease($wo->id, ['dictamen' => 'aprobado'], $this->quality, true);
        $this->assertSame('aprobado', $inspection->dictamen);
    }

    public function test_quality_card_hides_release_controls_and_model_release_panel_handles_dictamen_inside_verification_form(): void
    {
        $forms = app(ValidationFormService::class);
        $gate = app(QualityGateService::class);

        $ingForm = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_ING_RDM, [
            'descripcion' => 'Mampara Rockmaster',
            'codigo' => 'QLP48CX-A-17',
            'rev_dibujo' => '00',
            'operador' => 'Ing. Prueba',
            'cotas' => ['A' => ['nominal' => '27.830', 'medido' => '27.830']],
        ], $this->engineer);
        $forms->attachSignedFile($ingForm->id, UploadedFile::fake()->create('ing_firmado.pdf', 100, 'application/pdf'), $this->engineer);
        $gate->releaseModelByEngineering($this->order->id, $this->engineer, 'OK', [
            'geometria_dibujo' => true,
            'contraccion_angulos' => true,
            'cajas_particion' => true,
        ]);

        // En la tarjeta del tablero solo aparece la acción de verificación, sin el formulario de aprobar/rechazar ni rechazo interno
        $this->actingAs($this->quality);
        Livewire::test(QualityCenter::class)
            ->assertSee('Llenar verificación de Calidad')
            ->assertDontSee('Formatos oficiales')
            ->assertDontSee('Rechazo interno')
            ->assertDontSee('Aprobar y liberar')
            ->assertDontSee('Liberar y enviar a Ingeniería');

        // Antes de subir F-CCL-RDM firmado el contenedor de Liberación de modelo permanece oculto
        Livewire::test(DimensionalReportModal::class, [
            'orderId' => $this->order->id,
            'formType' => ValidationForm::TYPE_CCL_RDM,
        ])
            ->assertDontSee('Liberación de modelo')
            ->assertDontSee('wire:model="linea"', false)
            ->assertDontSee('wire:model="noColada"', false)
            ->assertSee('wire:model="fechaInspeccion"', false);

        // Sin F-CCL-RDM firmado no deja liberar ni rechazar desde el panel si se invoca directamente
        Livewire::test(ModelReleasePanel::class, ['orderId' => $this->order->id])
            ->assertSee('Falta formato firmado')
            ->call('releaseModel', true)
            ->assertHasErrors('formato_firmado')
            ->call('releaseModel', false)
            ->assertHasErrors('formato_firmado');

        // Con F-CCL-RDM firmado sí aparece el contenedor de Liberación de modelo y libera correctamente
        $cclForm = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_CCL_RDM, [
            'descripcion' => 'Mampara Rockmaster',
            'codigo' => 'QLP48CX-A-17',
            'linea' => 'Línea 1',
            'inspecciono' => 'Inspector Calidad',
            'cotas' => ['A' => ['nominal' => '27.830', 'medido' => '27.830']],
        ], $this->quality);
        $forms->attachSignedFile($cclForm->id, UploadedFile::fake()->create('ccl_firmado.pdf', 100, 'application/pdf'), $this->quality);

        Livewire::test(DimensionalReportModal::class, [
            'orderId' => $this->order->id,
            'formType' => ValidationForm::TYPE_CCL_RDM,
        ])
            ->assertSee('Liberación de modelo');

        Livewire::test(ModelReleasePanel::class, ['orderId' => $this->order->id])
            ->set('notes', 'Liberado desde formulario de verificación')
            // Sin acta de liberación firmada no deja liberar
            ->call('releaseModel', true)
            ->assertHasErrors('releaseSignedFile')
            // Genera PDF de liberación y sube acta firmada -> ahora sí libera
            ->call('generateReleasePdf')
            ->set('releaseSignedFile', UploadedFile::fake()->create('acta_liberacion_firmada.pdf', 100, 'application/pdf'))
            ->call('uploadSignedRelease')
            ->call('releaseModel', true)
            ->assertHasNoErrors()
            ->assertDispatched('close-validation-form-modal')
            ->assertDispatched('order-360-updated');

        $this->assertSame('liberado', $this->order->fresh()->modelo_estado);
        $this->get(route('exports.pdf.model-release', $this->order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_model_release_panel_generates_structured_car_with_readonly_report_context(): void
    {
        $forms = app(ValidationFormService::class);
        $gate = app(QualityGateService::class);

        $ingForm = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_ING_RDM, [
            'descripcion' => 'Mampara Rockmaster',
            'codigo' => 'QLP48CX-A-17',
            'rev_dibujo' => '00',
            'operador' => 'Ing. Prueba',
            'cotas' => ['A' => ['nominal' => '27.830', 'medido' => '27.830']],
        ], $this->engineer);
        $forms->attachSignedFile($ingForm->id, UploadedFile::fake()->create('ing_firmado.pdf', 100, 'application/pdf'), $this->engineer);
        $gate->releaseModelByEngineering($this->order->id, $this->engineer, 'OK', [
            'geometria_dibujo' => true,
            'contraccion_angulos' => true,
            'cajas_particion' => true,
        ]);

        // Guardamos y subimos F-CCL-RDM firmado con una cota fuera de tolerancia
        $cclForm = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_CCL_RDM, [
            'descripcion' => 'Mampara Rockmaster',
            'codigo' => 'QLP48CX-A-17',
            'linea' => 'Línea 1',
            'inspecciono' => 'Inspector Calidad',
            'cotas' => ['A' => ['nominal' => '27.830', 'medido' => '28.500']],
        ], $this->quality);
        $forms->attachSignedFile($cclForm->id, UploadedFile::fake()->create('ccl_firmado_rechazo.pdf', 100, 'application/pdf'), $this->quality);

        $this->actingAs($this->quality);
        Livewire::test(ModelReleasePanel::class, ['orderId' => $this->order->id])
            ->assertSee('Reporte de rechazo de modelo')
            ->assertSee($this->order->codigo)
            ->assertSee('Rockmaster Mining')
            ->assertSee($cclForm->folio)
            ->assertSee('Copiar al motivo')
            ->call('copyOutOfToleranceToReason')
            ->set('carSeverity', 'critica')
            ->set('carDetectedAt', 'Verificación dimensional de modelo')
            ->set('carDisposition', 'Ajuste dimensional')
            ->set('carContainment', 'Retener modelo en área de cuarentena')
            ->set('carRootCause', 'Desgaste en caja de corazones durante fabricación')
            ->set('carAction', 'Ajustar cota A a tolerancia de plano y reenviar')
            ->set('carTargetDate', '2026-12-28')
            // Sin formato de apertura firmado no deja rechazar
            ->call('releaseModel', false)
            ->assertHasErrors('rejectionSignedFile')
            // Genera PDF de apertura CAR y sube firmado -> ahora sí rechaza y genera CAR
            ->call('generateRejectionPdf')
            ->set('rejectionSignedFile', UploadedFile::fake()->create('apertura_car_firmada.pdf', 100, 'application/pdf'))
            ->call('uploadSignedRejection')
            ->call('releaseModel', false)
            ->assertHasNoErrors()
            ->assertDispatched('close-validation-form-modal');

        $car = $this->order->fresh()->carRequests()->latest('id')->first();
        $this->assertNotNull($car);
        $this->assertSame('abierto', $car->estado);
        $this->assertStringContainsString('Crítica', $car->motivo);
        $this->assertStringContainsString($cclForm->folio, $car->motivo);
        $this->assertStringContainsString('Contención inmediata: Retener modelo en área de cuarentena', $car->motivo);
        $this->assertStringNotContainsString('Causa raíz preliminar', $car->motivo);
        $this->assertStringContainsString('28/12/2026', (string) $car->accion_requerida);

        // Ahora atendemos el CAR desde la nueva vista dedicada CarResolutionBoard sin checkbox de confirmación
        $modelMaker = User::create([
            'usuario' => 'modelos_test',
            'nombre' => 'Taller Modelos',
            'contrasena' => bcrypt('secret'),
            'perfil' => 'produccion',
            'activo' => true,
        ]);

        $this->actingAs($modelMaker);
        // Descarga PDF oficial del CAR
        $this->get(route('exports.pdf.car', $car))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        Livewire::test(CarResolutionBoard::class, ['selectedCarId' => $car->id])
            ->assertOk()
            ->assertSee($car->codigo)
            ->assertDontSee('Confirmo que el modelo cumple con medidas')
            ->assertSet('executionOrigin', '')
            ->assertSet('selectedCorrectionTypes', [])
            ->set('executionOrigin', 'fabricacion_interna')
            ->call('toggleCorrectionType', 'Ajuste dimensional')
            ->set('newCorrectionType', 'Reemplazo de pernos guía')
            ->call('addCustomCorrectionType')
            ->set('carSolution', 'Se rectificó cota A a 27.830 mm en taller')
            ->set('evidenceFiles', [UploadedFile::fake()->image('modelo_reparado.jpg')])
            // Sin subir el formato CAR firmado no deja reiniciar el ciclo
            ->call('submitCorrection')
            ->assertHasErrors('signedCarFile')
            // Guarda corrección (regenera PDF) y sube el CAR firmado -> ahora sí reinicia ciclo
            ->call('saveCorrectionDraft')
            ->set('signedCarFile', UploadedFile::fake()->create('car_firmado.pdf', 100, 'application/pdf'))
            ->call('uploadSignedCar')
            ->call('submitCorrection')
            ->assertOk()
            ->assertHasNoErrors();

        $this->assertSame('atendido', $car->fresh()->estado);
        $this->assertStringContainsString('Ajuste dimensional', (string) $car->fresh()->solucion_aplicada);
        $this->assertStringContainsString('Reemplazo de pernos guía', (string) $car->fresh()->solucion_aplicada);

        // En el Ciclo #2 los formatos firmados del Ciclo #1 ya NO cuentan para aprobar de nuevo
        $this->assertSame(2, $forms->activeCycleNumber($this->order->id));
        $this->assertFalse($forms->hasSignedForm($this->order->id, ValidationForm::TYPE_ING_RDM));
        $this->assertFalse($forms->hasSignedForm($this->order->id, ValidationForm::TYPE_CCL_RDM));

        // En Validación de Ingeniería aparece la carpeta del Ciclo #2 con CAR generado + CAR firmado y el historial del Ciclo #1 colapsado
        $this->actingAs($this->engineer);
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'pending'])
            ->assertSee('Carpeta · Ciclo #2')
            ->assertSee('CAR · Generado')
            ->assertSee('CAR · Firmado')
            ->assertSee('Historial de ciclos anteriores')
            ->assertSee('Llenar formato de validación');
    }

    public function test_next_step_containers_stay_hidden_until_signed_format_is_uploaded(): void
    {
        $forms = app(ValidationFormService::class);

        // 1. Validación de Ingeniería: Envío a Control de calidad oculto antes de firmar F-ING-RDM
        $this->actingAs($this->engineer);
        Livewire::test(DimensionalReportModal::class, [
            'orderId' => $this->order->id,
            'formType' => ValidationForm::TYPE_ING_RDM,
        ])
            ->assertDontSee('Liberación técnica de modelo');

        $ingForm = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_ING_RDM, [
            'fecha_inspeccion' => today()->toDateString(),
            'descripcion' => 'Mampara Rockmaster',
            'codigo' => 'QLP48CX-A-17',
            'cotas' => ['A' => ['nominal' => '27.830', 'tol_mas' => '0.200', 'tol_menos' => '0.200']],
        ], $this->engineer);
        $forms->attachSignedFile($ingForm->id, UploadedFile::fake()->create('ing_firmado.pdf', 100, 'application/pdf'), $this->engineer);

        Livewire::test(DimensionalReportModal::class, [
            'orderId' => $this->order->id,
            'formType' => ValidationForm::TYPE_ING_RDM,
        ])
            ->assertSee('Liberación técnica de modelo');

        app(QualityGateService::class)->releaseModelByEngineering($this->order->id, $this->engineer, 'OK', ['formato' => true]);

        // 2. Control de calidad: Liberación de modelo oculto antes de firmar F-CCL-RDM
        $this->actingAs($this->quality);
        Livewire::test(DimensionalReportModal::class, [
            'orderId' => $this->order->id,
            'formType' => ValidationForm::TYPE_CCL_RDM,
        ])
            ->assertDontSee('Liberación de modelo');

        $cclForm = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_CCL_RDM, [
            'fecha_inspeccion' => today()->toDateString(),
            'descripcion' => 'Mampara Rockmaster',
            'codigo' => 'QLP48CX-A-17',
            'cotas' => ['A' => ['nominal' => '27.830', 'medido' => '27.830']],
        ], $this->quality);
        $forms->attachSignedFile($cclForm->id, UploadedFile::fake()->create('ccl_firmado.pdf', 100, 'application/pdf'), $this->quality);

        Livewire::test(DimensionalReportModal::class, [
            'orderId' => $this->order->id,
            'formType' => ValidationForm::TYPE_CCL_RDM,
        ])
            ->assertSee('Liberación de modelo');
    }
}
