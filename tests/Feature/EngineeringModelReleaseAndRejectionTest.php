<?php

namespace Tests\Feature;

use App\Livewire\Engineering\EngineeringModelReleasePanel;
use App\Livewire\Engineering\EngineeringModelValidation;
use App\Livewire\Models\CarResolutionBoard;
use App\Models\CarRequest;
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
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\ValidationFormService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EngineeringModelReleaseAndRejectionTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    private User $engineer;

    private User $quality;

    private User $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');

        $company = Company::create(['codigo' => 'SSMF', 'nombre' => 'SS Metal Foundry', 'activo' => true]);
        $client = Client::create(['nombre' => 'Cliente Prueba', 'activo' => true]);
        $material = Material::create(['nombre' => 'Acero A216', 'tipo' => 'fundicion', 'familia_carga' => 'acero', 'activo' => true]);
        $product = Product::create(['codigo_interno' => 'PZA-100', 'nombre' => 'Carcasa Bomba', 'material_id' => $material->id, 'peso_unitario_kg' => 30.0, 'activo' => true]);
        $status = ProcessStatus::create(['codigo' => 'en_proceso', 'nombre' => 'En proceso', 'orden' => 1]);
        ProcessStatus::create(['codigo' => 'terminado', 'nombre' => 'Terminado', 'orden' => 2]);

        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-2026-777',
            'fecha_compra' => now()->toDateString(),
            'fecha_compromiso' => now()->addDays(15)->toDateString(),
        ]);

        $this->order = Order::create([
            'codigo' => 'SSMF-PF-2026-00777',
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
            'peso_unitario_kg' => 30.0,
            'peso_por_fundir_kg' => 60.0,
        ]);

        $this->engineer = User::create([
            'usuario' => 'ing_panel',
            'nombre' => 'Ing. Validación',
            'contrasena' => bcrypt('secret'),
            'perfil' => 'ingenieria',
            'activo' => true,
        ]);

        $this->quality = User::create([
            'usuario' => 'cal_panel',
            'nombre' => 'Inspector Calidad',
            'contrasena' => bcrypt('secret'),
            'perfil' => 'calidad',
            'activo' => true,
        ]);

        $this->warehouse = User::create([
            'usuario' => 'alm_panel',
            'nombre' => 'Taller Modelos',
            'contrasena' => bcrypt('secret'),
            'perfil' => 'almacen',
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
            UploadedFile::fake()->create('plano.pdf', 12, 'application/pdf'),
            Order::class,
            $this->order->id,
            'plano',
            $this->engineer,
        );
    }

    private function createSignedIngRdm(): ValidationForm
    {
        $forms = app(ValidationFormService::class);
        $form = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_ING_RDM, [
            'descripcion' => 'Carcasa Bomba',
            'codigo' => 'PZA-100',
            'rev_dibujo' => '01',
            'prototipo' => false,
            'fecha_inspeccion' => now()->toDateString(),
            'tolerancia_default' => '0.070',
            'operador' => $this->engineer->nombre,
            'linea' => 'Línea 1',
            'cotas_lista' => [
                ['codigo' => 'A', 'nominal' => '100.000', 'tol_mas' => '0.070', 'tol_menos' => '0.070'],
            ],
        ], $this->engineer);

        return $forms->attachSignedFile(
            $form->id,
            UploadedFile::fake()->create('f-ing-rdm-firmado.pdf', 10, 'application/pdf'),
            $this->engineer,
        );
    }

    public function test_engineering_can_approve_model_with_signed_release_pdf_and_send_to_quality(): void
    {
        $this->createSignedIngRdm();

        $this->actingAs($this->engineer);

        Livewire::test(EngineeringModelReleasePanel::class, ['orderId' => $this->order->id])
            ->set('notes', 'Contracción y ángulos conformes a plano')
            ->call('submitVerdict', true)
            ->assertHasErrors(['releaseSignedFile'])
            ->call('generateReleasePdf')
            ->set('releaseSignedFile', UploadedFile::fake()->create('acta-ing-firmada.pdf', 15, 'application/pdf'))
            ->call('uploadSignedRelease')
            ->call('submitVerdict', true)
            ->assertHasNoErrors();

        $fresh = $this->order->refresh();
        $this->assertTrue($fresh->hasEngineeringModelRelease());
        $this->assertSame($this->engineer->id, $fresh->modelo_ingenieria_liberado_por);
        $this->assertSame('Contracción y ángulos conformes a plano', $fresh->modelo_ingenieria_notas);
    }

    public function test_engineering_rejection_opens_car_and_returns_to_engineering_in_cycle_2_after_correction(): void
    {
        $this->createSignedIngRdm();

        $this->actingAs($this->engineer);

        Livewire::test(EngineeringModelReleasePanel::class, ['orderId' => $this->order->id])
            ->set('carType', 'CAR')
            ->set('carOrigin', 'fabricacion_interna')
            ->set('carSeverity', 'mayor')
            ->set('carDetectedAt', 'Contracción y ángulos de salida')
            ->set('carDisposition', 'Ajuste dimensional')
            ->set('carTargetDate', now()->addDays(3)->toDateString())
            ->set('notes', 'Sobrematerial insuficiente en brida superior')
            ->set('carContainment', 'Retener modelo en Ingeniería y avisar a taller')
            ->set('carRootCause', 'Factor de contracción incorrecto en caja principal')
            ->set('carAction', 'Ajustar brida superior agregando 3 mm de sobrematerial')
            ->call('generateRejectionPdf')
            ->assertHasNoErrors()
            ->set('rejectionSignedFile', UploadedFile::fake()->create('apertura-ing-car-firmada.pdf', 15, 'application/pdf'))
            ->call('uploadSignedRejection')
            ->call('submitVerdict', false)
            ->assertHasNoErrors();

        $fresh = $this->order->refresh();
        $this->assertFalse($fresh->hasEngineeringModelRelease());
        $this->assertSame('en_fabricacion', $fresh->modelo_estado);

        /** @var CarRequest $car */
        $car = CarRequest::query()->where('pedido_id', $this->order->id)->firstOrFail();
        $this->assertSame('abierto', $car->estado);
        $this->assertSame('CAR', $car->tipo);
        $this->assertSame('validacion_ingenieria', $car->origen);
        $this->assertSame($this->engineer->id, $car->creado_por);

        $step2 = ProcessChecklistStep::query()->where('pedido_id', $this->order->id)->where('numero', 2)->firstOrFail();
        $step4 = ProcessChecklistStep::query()->where('pedido_id', $this->order->id)->where('numero', 4)->firstOrFail();
        $this->assertSame('en_curso', $step2->estado);
        $this->assertSame('pendiente', $step4->estado);

        // Resolver la incidencia en Incidencias CAR y SCAR -> debe regresar a Ingeniería en Ciclo #2
        $this->actingAs($this->warehouse);

        Livewire::test(CarResolutionBoard::class, ['selectedCarId' => $car->id])
            ->set('executionOrigin', 'fabricacion_interna')
            ->set('selectedCorrectionTypes', ['Ajuste dimensional'])
            ->set('correctionDate', now()->toDateString())
            ->set('carSolution', 'Se agregó sobrematerial de 3 mm y se verificó ángulo de salida')
            ->set('evidenceFiles', [UploadedFile::fake()->image('evidencia-reparacion.jpg')])
            ->call('saveCorrectionDraft')
            ->assertHasNoErrors()
            ->set('signedCarFile', UploadedFile::fake()->create('car-firmado.pdf', 12, 'application/pdf'))
            ->call('uploadSignedCar')
            ->call('submitCorrection')
            ->assertHasNoErrors();

        $car->refresh();
        $fresh->refresh();
        $this->assertSame('atendido', $car->estado);
        $this->assertSame('acreditado', $fresh->modelo_estado);
        $this->assertFalse($fresh->hasEngineeringModelRelease());
        $this->assertSame(2, app(ValidationFormService::class)->activeCycleNumber($this->order->id));

        // El pedido vuelve a aparecer en Validación de Ingeniería listo para Ciclo #2
        $this->actingAs($this->engineer);
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'pending'])
            ->assertSee($this->order->codigo)
            ->assertSee('Ciclo #2');
    }

    public function test_quality_user_cannot_execute_engineering_verdict_actions(): void
    {
        $this->createSignedIngRdm();
        $this->actingAs($this->quality);

        Livewire::test(EngineeringModelReleasePanel::class, ['orderId' => $this->order->id])
            ->call('generateReleasePdf')
            ->assertForbidden();
    }
}

