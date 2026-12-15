<?php

namespace Tests\Feature;

use App\Livewire\Planning\QuickCatalogModal;
use App\Livewire\Planning\SalesOrderIntake;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ClientFiscalDocumentationTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        return User::create([
            'nombre' => 'Ejecutivo Ventas Fiscal',
            'usuario' => 'fiscal_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => 'ventas',
            'activo' => true,
        ]);
    }

    public function test_fiscal_certificate_status_and_expiration_calculation(): void
    {
        $ref = CarbonImmutable::parse('2026-06-15');

        $none = new Client(['nombre' => 'Sin Constancia']);
        $this->assertSame('sin_constancia', $none->fiscalCertificateStatus($ref));
        $this->assertNull($none->fiscalCertificateExpiresAt());

        $valid = new Client([
            'nombre' => 'Vigente SA',
            'fecha_constancia_fiscal' => '2026-05-01', // Vence 2026-08-01 (>15 días)
        ]);
        $this->assertSame('vigente', $valid->fiscalCertificateStatus($ref));
        $this->assertFalse($valid->isFiscalCertificateExpired($ref));
        $this->assertFalse($valid->isFiscalCertificateExpiringSoon($ref));

        $soon = new Client([
            'nombre' => 'Por Vencer SA',
            'fecha_constancia_fiscal' => '2026-03-25', // Vence 2026-06-25 (10 días)
        ]);
        $this->assertSame('por_vencer', $soon->fiscalCertificateStatus($ref));
        $this->assertTrue($soon->isFiscalCertificateExpiringSoon($ref));

        $expired = new Client([
            'nombre' => 'Vencida SA',
            'fecha_constancia_fiscal' => '2026-03-01', // Venció 2026-06-01
        ]);
        $this->assertSame('vencida', $expired->fiscalCertificateStatus($ref));
        $this->assertTrue($expired->isFiscalCertificateExpired($ref));
    }

    public function test_quick_catalog_modal_creates_client_with_cfdi_date_and_structured_csf_file(): void
    {
        $user = $this->manager();
        $this->actingAs($user);

        $issueDate = today()->subDays(10)->toDateString();
        $file = UploadedFile::fake()->create('csf_aceros_norte.pdf', 120, 'application/pdf');

        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'client')
            ->call('setClientMode', 'extenso')
            ->assertDontSee('Uso de CFDI')
            ->set('client_nombre', 'Aceros del Norte SA')
            ->set('client_rfc', 'ADN010203XYZ')
            ->set('client_fecha_constancia_fiscal', $issueDate)
            ->set('client_constancia_archivo', $file)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('quick-catalog-created');

        /** @var Client $client */
        $client = Client::query()->where('nombre', 'Aceros del Norte SA')->firstOrFail();
        $this->assertSame('ADN010203XYZ', $client->rfc);
        $this->assertSame($issueDate, $client->fecha_constancia_fiscal?->toDateString());

        /** @var Attachment|null $attachment */
        $attachment = $client->latestFiscalCertificate;
        $this->assertNotNull($attachment);
        $this->assertSame('constancia_situacion_fiscal', $attachment->categoria);
        $this->assertStringStartsWith(
            "informacion_cliente/{$client->id}-aceros-del-norte-sa/constancia_situacion_fiscal/",
            $attachment->ruta_storage,
        );
        $this->assertTrue(Storage::disk(AttachmentService::DISK)->exists($attachment->ruta_storage));

        $this->get(route('attachments.preview', $attachment))->assertOk();
        $this->get(route('attachments.download', $attachment))->assertOk();
    }

    public function test_renewing_csf_in_catalog_preserves_history_and_validates_inputs(): void
    {
        $user = $this->manager();
        $this->actingAs($user);

        $firstDate = today()->subMonths(4)->toDateString();
        $secondDate = today()->subDays(2)->toDateString();

        $this->post(route('catalogs.save', 'clientes'), [
            'nombre' => 'Fundidora del Bajío',
            'rfc' => 'FDB020304ABC',
            'uso_cfdi' => 'G01',
            'fecha_constancia_fiscal' => $firstDate,
            'constancia_fiscal' => UploadedFile::fake()->create('csf_v1.pdf', 80, 'application/pdf'),
        ])->assertRedirect(route('catalogs.index', 'clientes'));

        /** @var Client $client */
        $client = Client::query()->where('nombre', 'Fundidora del Bajío')->firstOrFail();
        $firstDoc = $client->latestFiscalCertificate;
        $this->assertNotNull($firstDoc);
        $this->assertTrue($client->isFiscalCertificateExpired());

        // Validación: uso CFDI inválido, fecha futura, archivo con extensión prohibida
        $this->post(route('catalogs.save', ['clientes', $client->id]), [
            'nombre' => 'Fundidora del Bajío',
            'uso_cfdi' => 'X99',
            'fecha_constancia_fiscal' => today()->addDay()->toDateString(),
            'constancia_fiscal' => UploadedFile::fake()->create('script.exe', 10),
        ])->assertSessionHasErrors(['uso_cfdi', 'fecha_constancia_fiscal', 'constancia_fiscal']);

        // Renovación válida con fecha vigente
        $this->post(route('catalogs.save', ['clientes', $client->id]), [
            'nombre' => 'Fundidora del Bajío',
            'rfc' => 'FDB020304ABC',
            'uso_cfdi' => 'I08',
            'fecha_constancia_fiscal' => $secondDate,
            'constancia_fiscal' => UploadedFile::fake()->create('csf_v2_renovada.pdf', 95, 'application/pdf'),
        ])->assertRedirect(route('catalogs.index', 'clientes'));

        $client->refresh();
        $this->assertSame('I08', $client->uso_cfdi);
        $this->assertSame($secondDate, $client->fecha_constancia_fiscal?->toDateString());
        $this->assertFalse($client->isFiscalCertificateExpired());
        $this->assertSame(2, $client->fiscalCertificates()->count());

        foreach ($client->fiscalCertificates as $doc) {
            $this->assertTrue(Storage::disk(AttachmentService::DISK)->exists($doc->ruta_storage));
        }
    }

    public function test_expired_csf_triggers_alerts_across_topbar_catalogs_and_order_intake_until_renewed(): void
    {
        $user = $this->manager();
        $this->actingAs($user);

        $expiredClient = Client::create([
            'nombre' => 'Cliente Constancia Caducada',
            'rfc' => 'CCC010203AAA',
            'uso_cfdi' => 'G03',
            'fecha_constancia_fiscal' => today()->subMonths(4)->toDateString(),
        ]);

        // Topbar en Backlog y banner en Catálogos -> Clientes muestran alerta
        $this->get(route('backlog'))
            ->assertOk()
            ->assertSee('Constancias')
            ->assertSee('Cliente Constancia Caducada');

        $this->get(route('catalogs.index', 'clientes'))
            ->assertOk()
            ->assertSee('Renovación de Constancia de Situación Fiscal')
            ->assertSee('Cliente Constancia Caducada');

        // Al seleccionar el cliente en Nuevo pedido aparece el aviso contextual
        Livewire::test(SalesOrderIntake::class)
            ->set('po_cliente_id', (string) $expiredClient->id)
            ->assertSee('Constancia de Situación Fiscal vencida')
            ->assertSee('Renovar en Catálogos');

        // Tras renovar la constancia, desaparecen las alertas
        $expiredClient->update(['fecha_constancia_fiscal' => today()->toDateString()]);

        $this->get(route('catalogs.index', 'clientes'))
            ->assertOk()
            ->assertDontSee('Renovación de Constancia de Situación Fiscal');

        Livewire::test(SalesOrderIntake::class)
            ->set('po_cliente_id', (string) $expiredClient->id)
            ->assertDontSee('Constancia de Situación Fiscal vencida');
    }

    public function test_csf_file_can_be_saved_without_issue_date_in_modal_and_catalog(): void
    {
        $user = $this->manager();
        $this->actingAs($user);

        $pdfModal = UploadedFile::fake()->create('csf_sin_fecha_modal.pdf', 64, 'application/pdf');

        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'client')
            ->call('setClientMode', 'extenso')
            ->set('client_nombre', 'Cliente Sin Fecha Modal')
            ->set('client_constancia_archivo', $pdfModal)
            ->assertDontSee('Fecha de emisión de constancia (opcional)')
            ->assertSee('Fecha de emisión pendiente')
            ->call('save')
            ->assertHasNoErrors();

        $modalClient = Client::query()->where('nombre', 'Cliente Sin Fecha Modal')->firstOrFail();
        $this->assertNull($modalClient->fecha_constancia_fiscal);
        $this->assertNotNull($modalClient->latestFiscalCertificate);
        $this->assertTrue(Storage::disk(AttachmentService::DISK)->exists($modalClient->latestFiscalCertificate->ruta_storage));

        $pdfCatalog = UploadedFile::fake()->create('csf_sin_fecha_catalogo.pdf', 72, 'application/pdf');
        $this->post(route('catalogs.save', 'clientes'), [
            'nombre' => 'Cliente Sin Fecha Catálogo',
            'constancia_fiscal' => $pdfCatalog,
        ])->assertRedirect(route('catalogs.index', 'clientes'));

        $catalogClient = Client::query()->where('nombre', 'Cliente Sin Fecha Catálogo')->firstOrFail();
        $this->assertNull($catalogClient->fecha_constancia_fiscal);
        $this->assertNotNull($catalogClient->latestFiscalCertificate);
        $this->assertTrue(Storage::disk(AttachmentService::DISK)->exists($catalogClient->latestFiscalCertificate->ruta_storage));

        $this->get(route('catalogs.index', 'clientes'))
            ->assertOk()
            ->assertSee('Sin fecha');
    }

    public function test_issue_date_is_blocked_without_csf_file_and_clears_when_removed(): void
    {
        $user = $this->manager();
        $this->actingAs($user);

        $pdf = UploadedFile::fake()->create('csf_habilita_fecha.pdf', 50, 'application/pdf');

        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'client')
            ->call('setClientMode', 'extenso')
            ->assertSee('Sube primero el archivo de la constancia para habilitar la fecha de emisión')
            ->set('client_nombre', 'Cliente Fecha Bloqueada')
            ->set('client_fecha_constancia_fiscal', today()->subDays(5)->toDateString())
            ->call('save')
            ->assertHasNoErrors();

        $blockedClient = Client::query()->where('nombre', 'Cliente Fecha Bloqueada')->firstOrFail();
        $this->assertNull($blockedClient->fecha_constancia_fiscal);

        Livewire::test(QuickCatalogModal::class)
            ->call('open', 'client')
            ->call('setClientMode', 'extenso')
            ->set('client_constancia_archivo', $pdf)
            ->set('client_fecha_constancia_fiscal', today()->subDays(3)->toDateString())
            ->call('clearClientCertificate')
            ->assertSet('client_constancia_archivo', null)
            ->assertSet('client_fecha_constancia_fiscal', '');
    }
}

