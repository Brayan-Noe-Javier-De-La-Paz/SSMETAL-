<?php

namespace Tests\Feature;

use App\Models\PostalCode;
use App\Models\User;
use App\Services\Catalogs\PostalCodeLookupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PostalCodeLookupTest extends TestCase
{
    use RefreshDatabase;

    private function activeUser(): User
    {
        return User::create([
            'nombre' => 'Usuario Captura CP',
            'usuario' => 'cp_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => 'ventas',
            'activo' => true,
        ]);
    }

    public function test_layer_1_returns_local_postal_code_without_http_requests(): void
    {
        Http::preventStrayRequests();

        PostalCode::create([
            'codigo_postal' => '55740',
            'colonia' => 'Galaxias Cuautitlán',
            'tipo_asentamiento' => 'Fraccionamiento',
            'municipio' => 'Cuautitlán',
            'ciudad' => 'Cuautitlán',
            'estado' => 'México',
            'origen' => PostalCode::ORIGIN_SEPOMEX,
        ]);
        PostalCode::create([
            'codigo_postal' => '55740',
            'colonia' => 'Los Héroes Tecámac II',
            'tipo_asentamiento' => 'Fraccionamiento',
            'municipio' => 'Tecámac',
            'ciudad' => 'Tecámac',
            'estado' => 'México',
            'origen' => PostalCode::ORIGIN_SEPOMEX,
        ]);

        $this->actingAs($this->activeUser())
            ->getJson(route('postal-codes.show', '55740'))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'source' => PostalCodeLookupService::SOURCE_LOCAL,
                'codigo_postal' => '55740',
                'estado' => 'México',
                'colonias' => ['Galaxias Cuautitlán', 'Los Héroes Tecámac II'],
            ]);
    }

    public function test_layer_2_fetches_remote_zippopotam_caches_in_db_and_serves_locally_next_time(): void
    {
        config(['services.postal_codes.url' => 'https://api.zippopotam.us/mx/{cp}']);

        Http::fake([
            'api.zippopotam.us/mx/64320' => Http::response([
                'post code' => '64320',
                'country' => 'Mexico',
                'places' => [
                    ['place name' => 'Mitras Norte', 'state' => 'Nuevo León', 'city' => 'Monterrey'],
                    ['place name' => 'Mitras Poniente', 'state' => 'Nuevo León', 'city' => 'Monterrey'],
                ],
            ], 200),
        ]);

        $user = $this->activeUser();
        $this->actingAs($user)
            ->getJson(route('postal-codes.show', '64320'))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'source' => PostalCodeLookupService::SOURCE_REMOTE,
                'codigo_postal' => '64320',
                'estado' => 'Nuevo León',
                'ciudad' => 'Monterrey',
                'colonias' => ['Mitras Norte', 'Mitras Poniente'],
            ]);

        $this->assertSame(2, PostalCode::where('codigo_postal', '64320')->count());
        $this->assertDatabaseHas('codigos_postales', [
            'codigo_postal' => '64320',
            'colonia' => 'Mitras Norte',
            'origen' => PostalCode::ORIGIN_REMOTE,
        ]);

        // Segunda consulta: ya vive local, sin volver a llamar HTTP
        Http::fake();
        $this->actingAs($user)
            ->getJson(route('postal-codes.show', '64320'))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'source' => PostalCodeLookupService::SOURCE_LOCAL,
            ]);
        Http::assertNothingSent();
    }

    public function test_layer_3_falls_back_gracefully_when_offline_or_unauthenticated(): void
    {
        $this->get(route('postal-codes.show', '99999'))->assertRedirect('/login');

        config(['services.postal_codes.url' => 'https://api.zippopotam.us/mx/{cp}']);
        Http::fake([
            '*' => Http::response([], 404),
        ]);

        $this->actingAs($this->activeUser())
            ->getJson(route('postal-codes.show', '99999'))
            ->assertOk()
            ->assertJson([
                'found' => false,
                'source' => PostalCodeLookupService::SOURCE_NONE,
                'colonias' => [],
            ]);
    }

    public function test_sepomex_importer_loads_pipe_delimited_catalog_in_utf8(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'sepomex_');
        $this->assertNotFalse($tmpFile);

        $content = implode("\n", [
            'd_codigo|d_asenta|d_tipo_asenta|D_mnpio|d_estado|d_ciudad',
            '66600|Apodaca Centro|Colonia|Apodaca|Nuevo León|Apodaca',
            '66600|Parque Industrial Apodaca|Zona industrial|Apodaca|Nuevo León|Apodaca',
            'invalid|bad',
        ]);
        file_put_contents($tmpFile, $content);

        try {
            $this->artisan('sepomex:importar', ['archivo' => $tmpFile])
                ->assertSuccessful();
        } finally {
            @unlink($tmpFile);
        }

        $this->assertDatabaseHas('codigos_postales', [
            'codigo_postal' => '66600',
            'colonia' => 'Parque Industrial Apodaca',
            'municipio' => 'Apodaca',
            'estado' => 'Nuevo León',
            'origen' => PostalCode::ORIGIN_SEPOMEX,
        ]);
    }

    public function test_layer_2_parses_sepomex_zip_codes_payload_and_stores_settlement_type(): void
    {
        config([
            'services.postal_codes.url' => 'https://sepomex.kurenn.dev/api/v1/zip_codes?zip_code={cp}&per_page=100',
            'services.postal_codes.fallback_url' => '',
        ]);

        Http::fake([
            'sepomex.kurenn.dev/*' => Http::response([
                'zip_codes' => [
                    [
                        'd_codigo' => '55754',
                        'd_asenta' => 'Santo Domingo Ajoloapan',
                        'd_tipo_asenta' => 'Pueblo',
                        'd_mnpio' => 'Tecámac',
                        'd_ciudad' => 'Tecámac de Felipe Villanueva',
                        'd_estado' => 'México',
                    ],
                    [
                        'd_codigo' => '55754',
                        'd_asenta' => 'Paseos de Tecámac',
                        'd_tipo_asenta' => 'Fraccionamiento',
                        'd_mnpio' => 'Tecámac',
                        'd_ciudad' => 'Tecámac de Felipe Villanueva',
                        'd_estado' => 'México',
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($this->activeUser())
            ->getJson(route('postal-codes.show', '55754'))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'source' => PostalCodeLookupService::SOURCE_REMOTE,
                'codigo_postal' => '55754',
                'estado' => 'México',
                'municipio' => 'Tecámac',
                'ciudad' => 'Tecámac de Felipe Villanueva',
                'colonias' => ['Paseos de Tecámac', 'Santo Domingo Ajoloapan'],
            ]);

        $this->assertDatabaseHas('codigos_postales', [
            'codigo_postal' => '55754',
            'colonia' => 'Santo Domingo Ajoloapan',
            'tipo_asentamiento' => 'Pueblo',
            'municipio' => 'Tecámac',
            'origen' => PostalCode::ORIGIN_REMOTE,
        ]);
    }

    public function test_layer_2_uses_fallback_url_when_primary_api_fails(): void
    {
        config([
            'services.postal_codes.url' => 'https://sepomex.kurenn.dev/api/v1/zip_codes?zip_code={cp}&per_page=100',
            'services.postal_codes.fallback_url' => 'https://api.zippopotam.us/mx/{cp}',
        ]);

        Http::fake([
            'sepomex.kurenn.dev/*' => Http::response([], 500),
            'api.zippopotam.us/mx/55754' => Http::response([
                'post code' => '55754',
                'country' => 'Mexico',
                'places' => [
                    ['place name' => 'Santo Domingo Ajoloapan', 'state' => 'Mexico'],
                ],
            ], 200),
        ]);

        $this->actingAs($this->activeUser())
            ->getJson(route('postal-codes.show', '55754'))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'source' => PostalCodeLookupService::SOURCE_REMOTE,
                'codigo_postal' => '55754',
                'estado' => 'Mexico',
                'colonias' => ['Santo Domingo Ajoloapan'],
            ]);

        $this->assertDatabaseHas('codigos_postales', [
            'codigo_postal' => '55754',
            'colonia' => 'Santo Domingo Ajoloapan',
            'origen' => PostalCode::ORIGIN_REMOTE,
        ]);
    }
}

