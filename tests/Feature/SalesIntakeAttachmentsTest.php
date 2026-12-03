<?php

namespace Tests\Feature;

use App\Livewire\Planning\SalesOrderIntake;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use App\Models\WarehouseModel;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class SalesIntakeAttachmentsTest extends TestCase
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
            'usuario' => 'att_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    public function test_warehouse_model_picker_shows_10_most_recent_loads_gradually_and_filters_by_client_or_location(): void
    {
        $sales = $this->user('ventas');
        $clientA = Client::create(['nombre' => 'Minera Norte SA']);
        $clientB = Client::create(['nombre' => 'Bombas Sur SA']);

        for ($i = 1; $i <= 14; $i++) {
            WarehouseModel::create([
                'codigo_interno' => sprintf('MOD-OLD-%02d', $i),
                'nombre' => "Modelo Antiguo {$i}",
                'cliente_id' => $clientB->id,
                'propiedad' => 'cliente',
                'estado' => 'en_resguardo',
                'zona' => 'Nave B',
                'estante' => 'Rack 9',
            ]);
        }

        WarehouseModel::create([
            'codigo_interno' => 'MOD-REC-15',
            'nombre' => 'Impulsor Reciente',
            'cliente_id' => $clientA->id,
            'propiedad' => 'cliente',
            'estado' => 'en_resguardo',
            'zona' => 'Nave Norte',
            'estante' => 'E-77',
        ]);

        $this->actingAs($sales);

        Livewire::test(SalesOrderIntake::class)
            ->set('po_cliente_id', (string) $clientA->id)
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->assertSee('Buscar en ventana')
            ->assertSee('Concentrado de Modelos · Almacén')
            ->assertDontSee('wm-inline-')
            ->assertViewHas('warehouseModels', fn ($models): bool => $models->count() === 10)
            ->assertViewHas('warehouseModelsTotal', 15)
            ->assertSee('MOD-REC-15')
            ->assertSee('Cargar 10 más (10 de 15)')
            ->call('loadMoreModels')
            ->assertViewHas('warehouseModels', fn ($models): bool => $models->count() === 15)
            ->assertDontSee('Cargar 10 más')
            ->call('toggleOnlyClientModels')
            ->assertViewHas('warehouseModels', fn ($models): bool => $models->count() === 1)
            ->assertSee('MOD-REC-15')
            ->call('toggleOnlyClientModels')
            ->set('modelSearch', 'Minera Norte')
            ->assertSee('wm-inline-')
            ->assertSee('Coincidencias: 1 de 1')
            ->assertSee('MOD-REC-15')
            ->set('modelSearch', 'E-77')
            ->assertSee('MOD-REC-15');
    }

    public function test_dropzone_validates_extensions_case_insensitively_and_previews_temp_files_inline(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Archivos SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-ARC-01',
            'nombre' => 'Soporte CAD',
            'material_id' => $material->id,
            'peso_unitario_kg' => 30,
        ]);

        $this->actingAs($sales);

        $invalid = UploadedFile::fake()->create('especificacion.docx', 50);
        Livewire::test(SalesOrderIntake::class)
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'sin_modelo')
            ->set('evidencia_archivo', $invalid)
            ->assertHasErrors('evidencia_archivo')
            ->assertSet('evidencia_archivo', null);

        $upperPdf = UploadedFile::fake()->create('generate_tickets.PDF', 54, 'application/pdf');
        $component = Livewire::test(SalesOrderIntake::class)
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'sin_modelo')
            ->set('evidencia_archivo', $upperPdf)
            ->assertHasNoErrors()
            ->assertSee('generate_tickets.PDF')
            ->assertSee('Ver');

        /** @var TemporaryUploadedFile $tempFile */
        $tempFile = $component->get('evidencia_archivo');
        $signedUrl = URL::temporarySignedRoute(
            'attachments.preview-temp',
            now()->addMinutes(10),
            ['filename' => $tempFile->getFilename()],
        );

        $this->get($signedUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('attachments.preview-temp', ['filename' => $tempFile->getFilename()]))
            ->assertForbidden();

        $upperDwg = UploadedFile::fake()->create('pieza_molde.DWG', 120);
        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $company->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-DWG-01')
            ->set('po_fecha_compromiso', today()->addDays(10)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'sin_modelo')
            ->call('selectMachining', false)
            ->set('evidencia_archivo', $upperDwg)
            ->assertHasNoErrors()
            ->assertSee('CAD · DWG')
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('peso_unitario_kg', '30')
            ->set('cantidad', '2')
            ->call('createOrder')
            ->assertHasNoErrors();

        $this->assertSame('dwg', Attachment::where('nombre_original', 'pieza_molde.DWG')->value('extension'));
    }

    public function test_submit_button_stays_disabled_until_required_fields_or_valid_exception_are_complete(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Bloqueo Botón SA']);
        $castingMat = Material::where('tipo', 'fundicion')->firstOrFail();
        $modelMat = Material::where('tipo', 'modelo')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-LOCK-01',
            'nombre' => 'Tapa Bloqueo',
            'material_id' => $castingMat->id,
            'peso_unitario_kg' => 25,
        ]);

        $this->actingAs($sales);

        // Vacío -> bloqueado
        $component = Livewire::test(SalesOrderIntake::class)
            ->assertViewHas('canSubmit', false)
            ->assertSee('Falta completar:');

        // Fundición completa excepto evidencia -> sigue bloqueado
        $component
            ->set('po_empresa_id', (string) $company->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-LOCK-01')
            ->set('po_fecha_compromiso', today()->addDays(10)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->set('producto_id', (string) $product->id)
            ->set('cantidad', '5')
            ->assertViewHas('canSubmit', false)
            ->set('confirmar_sin_evidencia', true)
            ->set('motivo_excepcion_evidencia', 'abc')
            ->assertViewHas('canSubmit', false)
            ->set('motivo_excepcion_evidencia', 'Cliente manda foto hoy')
            ->assertViewHas('canSubmit', true);

        // Con archivo en lugar de excepción -> también desbloqueado
        $photo = UploadedFile::fake()->create('modelo_ok.jpg', 80, 'image/jpeg');
        $component
            ->set('confirmar_sin_evidencia', false)
            ->set('motivo_excepcion_evidencia', '')
            ->assertViewHas('canSubmit', false)
            ->set('evidencia_archivo', $photo)
            ->assertViewHas('canSubmit', true);

        // Solo Modelo con medidas (sin peso unitario ni maquinado) -> desbloqueado
        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $company->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_externo', 'EXT-LOCK-02')
            ->set('po_fecha_compromiso', today()->addDays(12)->toDateString())
            ->call('selectOrderType', 'modelo')
            ->set('medidas_bosquejo', '300 x 200 mm')
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $modelMat->id)
            ->set('cantidad', '1')
            ->assertViewHas('canSubmit', true)
            ->call('createOrder')
            ->assertHasNoErrors();
    }
}

