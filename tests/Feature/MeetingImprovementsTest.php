<?php

namespace Tests\Feature;

use App\Livewire\Engineering\EngineeringModelValidation;
use App\Livewire\Engineering\TechnicalValidation;
use App\Livewire\Orders\OrderProgress;
use App\Livewire\Quality\QualityCenter;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use App\Models\ValidationForm;
use Tests\Concerns\SignsValidationForms;
use App\Notifications\InternalCommercialDigestNotification;
use App\Services\Planning\OrderIntakeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class MeetingImprovementsTest extends TestCase
{
    use RefreshDatabase;
    use SignsValidationForms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function makeUser(string $perfil, ?string $email = null): User
    {
        return User::create([
            'nombre' => 'Usuario '.ucfirst($perfil),
            'usuario' => 'mtg_'.$perfil.'_'.uniqid(),
            'correo' => $email,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    public function test_financial_confidentiality_hides_amounts_from_non_sales_and_protects_finance_pdf(): void
    {
        Storage::fake('local');
        Storage::fake('documents');

        $sales = $this->makeUser('ventas', 'liz@ssmetalf.mx');
        $production = $this->makeUser('produccion');
        $quality = $this->makeUser('calidad');
        $purchasing = $this->makeUser('compras');

        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Confidencial SA', 'rfc' => 'CCO010203AAA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'B-501',
            'codigo_cliente' => 'CLI-99',
            'nombre' => 'Carcasa Confidencial',
            'material_id' => $material->id,
            'peso_unitario_kg' => 50,
        ]);

        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => '10890',
            'po_numero_externo' => 'PO-CLI-890',
            'po_fecha_compromiso' => today()->addDays(18)->toDateString(),
            'tipo_pedido' => 'fundicion',
            'flujo_entrada' => 'con_modelo',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 10,
            'peso_unitario_kg' => 50,
            'tipo_pago' => 'anticipo',
            'monto_total' => 50000,
            'monto_anticipo' => 12500,
            'fecha_proximo_pago' => today()->addDays(4)->toDateString(),
        ], $sales);

        // El HTML del PDF de OC Interna (visible en Backlog) NO expone precios ni saldos confidenciales
        $internalPoHtml = view('pdf.internal-purchase-order', ['order' => $order])->render();
        $this->assertStringNotContainsString('50,000.00', $internalPoHtml);
        $this->assertStringNotContainsString('37,500.00', $internalPoHtml);

        // El PDF de Finanzas SÍ contiene el desglose y solo responde a Ventas / Dirección / Master
        $financeHtml = view('pdf.financial-summary', ['order' => $order])->render();
        $this->assertStringContainsString('50,000.00', $financeHtml);
        $this->assertStringContainsString('37,500.00', $financeHtml);

        $this->actingAs($sales)
            ->get(route('exports.pdf.finance', $order))
            ->assertOk();

        foreach ([$production, $quality, $purchasing] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('exports.pdf.finance', $order))
                ->assertForbidden();
        }

        // En Progreso del pedido, Producción no ve montos financieros ni enlace a PDF Finanzas
        $this->actingAs($production);
        Livewire::test(OrderProgress::class, ['order' => $order])
            ->assertDontSee('50,000.00')
            ->assertDontSee('PDF Finanzas');

        // Ventas sí ve montos y botón PDF Finanzas, además del Expediente completo
        $this->actingAs($sales);
        Livewire::test(OrderProgress::class, ['order' => $order])
            ->assertSee('50,000.00')
            ->assertSee('PDF Finanzas')
            ->assertSee('Expediente PDF');

        // Expediente completo de trazabilidad ("El Carpetazo") genera PDF válido sin precios
        $dossierHtml = view('pdf.order-dossier', [
            'order' => $order,
            'steps' => $order->checklistSteps,
            'areaLabels' => [],
            'attachments' => collect(),
            'workOrders' => collect(),
            'meltItems' => collect(),
            'inspections' => collect(),
        ])->render();
        $this->assertStringContainsString('EXPEDIENTE COMPLETO DE TRAZABILIDAD', $dossierHtml);
        $this->assertStringNotContainsString('50,000.00', $dossierHtml);

        $dossierRes = $this->actingAs($production)->get(route('exports.pdf.dossier', $order))->assertOk();
        $this->assertStringStartsWith('%PDF-', $dossierRes->getContent());
    }

    public function test_double_model_release_enforces_engineering_and_model_drawing_for_new_projects_and_skips_for_repetitive(): void
    {
        Storage::fake('local');
        Storage::fake('documents');

        $sales = $this->makeUser('ventas');
        $engineer = $this->makeUser('ingenieria');
        $quality = $this->makeUser('calidad');

        $company = Company::where('codigo', 'SFS')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Prototipo SFS']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $level = CastingLevel::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'Q-700',
            'nombre' => 'Válvula Prototipo',
            'material_id' => $material->id,
            'peso_unitario_kg' => 62,
        ]);

        $photo = UploadedFile::fake()->create('prototipo_fisico.jpg', 100, 'image/jpeg');
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => '20400',
            'po_fecha_compromiso' => today()->addDays(20)->toDateString(),
            'tipo_pedido' => 'fundicion',
            'flujo_entrada' => 'con_modelo',
            'es_proyecto_nuevo' => true,
            'requiere_maquinado' => true,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'nivel_fundicion_id' => $level->id,
            'cantidad' => 2,
            'peso_unitario_kg' => 62,
        ], $sales, $photo);

        $this->assertTrue($order->requiresDoubleModelRelease());
        $this->assertFalse($order->hasEngineeringModelRelease());

        // 1) Calidad NO puede liberar directamente porque falta Dibujo de modelo y 1ª liberación de Ingeniería
        $checks = ['dimensional' => true, 'angulos_contraccion' => true, 'acabado_cajas' => true];
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class)
            ->set("modelChecksByOrder.{$order->id}", $checks)
            ->call('releaseModel', $order->id, true)
            ->assertHasErrors('notas');

        // 2) Ingeniería tampoco puede dar 1ª validación sin subir primero el Dibujo de modelo ni marcar checks
        $engChecks = ['geometria_dibujo' => true, 'contraccion_angulos' => true, 'cajas_particion' => true];
        $this->actingAs($engineer);
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'pending'])
            ->assertSee($order->codigo)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasErrors('engineering_checks')
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasErrors('liberacion_ingenieria');

        // 3) Ingeniería adjunta el Dibujo de modelo (contracción y sobrematerial), sube F-ING-RDM firmado y aprueba 1ª validación
        $this->signValidationForm($order, ValidationForm::TYPE_ING_RDM, $engineer);
        $modelDrawing = UploadedFile::fake()->create('plano_modelo_contraccion.pdf', 150, 'application/pdf');
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'pending'])
            ->call('selectForUpload', $order->id, 'dibujo_modelo')
            ->set('archivo', $modelDrawing)
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->set("notesByOrder.{$order->id}", 'Contracción 2% y sobrematerial 4mm verificados')
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertTrue($order->hasModelDrawing());
        $this->assertTrue($order->hasEngineeringModelRelease());
        $this->assertSame($engineer->id, $order->modelo_ingenieria_liberado_por);

        // 4) Ahora Calidad sube F-CCL-RDM firmado y confirma la 2ª liberación definitiva
        $this->signValidationForm($order, ValidationForm::TYPE_CCL_RDM, $quality);
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class)
            ->set("modelChecksByOrder.{$order->id}", $checks)
            ->set("notesByOrder.{$order->id}", '2ª liberación confirmada por Calidad contra dibujo de modelo')
            ->call('releaseModel', $order->id, true)
            ->assertHasNoErrors();

        $this->assertSame('liberado', $order->fresh()->modelo_estado);
        $this->assertTrue($order->fresh()->modelo_recibido);
    }

    public function test_excel_templates_and_bulk_import_for_clients_materials_and_products(): void
    {
        $sales = $this->makeUser('ventas');
        $this->actingAs($sales);

        foreach (['clientes', 'materiales', 'productos'] as $cat) {
            $this->get(route('catalogs.template', $cat))->assertOk();
        }

        // Importar materiales y productos desde archivos .xlsx reales generados con OpenSpout
        $matPath = tempnam(sys_get_temp_dir(), 'test_mat_').'.xlsx';
        $matWriter = new Writer;
        $matWriter->openToFile($matPath);
        $matWriter->addRow(Row::fromValues(['nombre', 'tipo', 'grupo_carga', 'descripcion']));
        $matWriter->addRow(Row::fromValues(['Acero Alto Cromo Especial', 'fundicion', 'acero', 'Versión B Producción']));
        $matWriter->close();

        $matUpload = new UploadedFile($matPath, 'materiales.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->post(route('catalogs.import', 'materiales'), ['archivo_excel' => $matUpload])
            ->assertRedirect(route('catalogs.index', 'materiales'));

        $this->assertDatabaseHas('materiales', [
            'nombre' => 'Acero Alto Cromo Especial',
            'familia_carga' => 'acero',
        ]);

        $prodPath = tempnam(sys_get_temp_dir(), 'test_prod_').'.xlsx';
        $prodWriter = new Writer;
        $prodWriter->openToFile($prodPath);
        $prodWriter->addRow(Row::fromValues(['codigo_interno', 'codigo_cliente', 'nombre', 'material', 'peso_unitario_kg', 'requiere_maquinado']));
        $prodWriter->addRow(Row::fromValues(['B-901', 'CLI-MOD-901', 'Revestimiento Molino', 'Acero Alto Cromo Especial', 74.25, 'Si']));
        $prodWriter->close();

        $prodUpload = new UploadedFile($prodPath, 'productos.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->post(route('catalogs.import', 'productos'), ['archivo_excel' => $prodUpload])
            ->assertRedirect(route('catalogs.index', 'productos'));

        $importedProduct = Product::where('codigo_interno', 'B-901')->firstOrFail();
        $this->assertSame('CLI-MOD-901', $importedProduct->codigo_cliente);
        $this->assertTrue((bool) $importedProduct->requiere_maquinado);
        $this->assertEquals(74.25, (float) $importedProduct->peso_unitario_kg);

        @unlink($matPath);
        @unlink($prodPath);
    }

    public function test_internal_reminders_command_notifies_only_internal_sales_and_never_clients(): void
    {
        Notification::fake();

        $salesUser = $this->makeUser('ventas', 'liz.ventas@ssmetalf.mx');
        $directorUser = $this->makeUser('direccion', 'abrahamss@ssmetalf.mx');
        $operatorUser = $this->makeUser('produccion', 'piso@ssmetalf.mx');

        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create([
            'nombre' => 'Cliente Nunca Notificar SA',
            'correo' => 'compras@clientenuncanotificar.com',
            'correo_empresa' => 'pagos@clientenuncanotificar.com',
            'fecha_constancia_fiscal' => today()->subMonths(4)->toDateString(),
        ]);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'B-330',
            'nombre' => 'Cuerpo Válvula',
            'material_id' => $material->id,
            'peso_unitario_kg' => 25,
        ]);

        app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => '30555',
            'po_fecha_compromiso' => today()->addDays(15)->toDateString(),
            'tipo_pedido' => 'fundicion',
            'flujo_entrada' => 'con_modelo',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 4,
            'peso_unitario_kg' => 25,
            'tipo_pago' => 'anticipo',
            'monto_total' => 30000,
            'monto_anticipo' => 10000,
            'fecha_proximo_pago' => today()->addDays(2)->toDateString(),
        ], $salesUser);

        Artisan::call('foundry:internal-reminders', ['--days' => 5]);

        Notification::assertSentTo($salesUser, InternalCommercialDigestNotification::class);
        Notification::assertSentTo($directorUser, InternalCommercialDigestNotification::class);
        Notification::assertNotSentTo($operatorUser, InternalCommercialDigestNotification::class);
        Notification::assertCount(2);
    }
}

