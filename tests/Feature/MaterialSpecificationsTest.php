<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\MaterialSpecification;
use App\Models\User;
use App\Services\Catalogs\MaterialSpecParser;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MaterialSpecificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function makeUser(string $perfil): User
    {
        return User::create([
            'nombre' => 'Usuario '.ucfirst($perfil),
            'usuario' => 'mat_spec_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    private function sampleMarkdown(string $materialName = '316-TEST', string $maxCarbon = '0.08'): string
    {
        return <<<MD
# ESPECIFICACION TECNICA PARA MATERIALES FUNDIDOS

MATERIAL

{$materialName}

GRUPO: ACERO INOXIDABLE

NORMA: ASTM A 351

GRADO: CF8M

| Elemento | Min (%) | Max (%) | Optimo | Elementos Residuales | Min (%) | Max (%) | Optimo |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Carbón ( C ) |  | {$maxCarbon} | -- | Cobre ( Cu ) |  | 0.30 | - |
| Silicio ( Si ) |  | 1.50 | 1.15 | Tungsteno (W) |  | 0.10 | - |
| Cromo ( Cr ) | 18.00 | 21.00 | 18.50 |  |  |  |  |

Propiedades Mecánicas.

| Propiedades | Min | Max |
| --- | --- | --- |
| Esfuerzo a la Tensión (psi) | 70,000 | 95,000 |
| Dureza ( HB ) | 147 | 200 |

Tratamiento Térmico.

Solubilizado entre 1060°C y 1150°C.

Reparación por Soldadura

De acuerdo a ASTM A351 y WPS.

Código: F-CCL-EST | Versión: B | Fecha de Revisión: 30 de Noviembre del 2026
MD;
    }

    public function test_parser_extracts_header_chemistry_mechanical_and_sections(): void
    {
        $parsed = app(MaterialSpecParser::class)->parse($this->sampleMarkdown());

        $this->assertSame('316-TEST', $parsed['material']);
        $this->assertSame('ACERO INOXIDABLE', $parsed['grupo']);
        $this->assertSame('ASTM A 351', $parsed['norma']);
        $this->assertSame('CF8M', $parsed['grado']);
        $this->assertSame('acero', $parsed['familia_carga']);
        $this->assertSame('0.08', $parsed['composicion_quimica']['C']['max']);
        $this->assertSame('18.50', $parsed['composicion_quimica']['Cr']['optimo']);
        $this->assertTrue($parsed['composicion_quimica']['Cu']['residual']);
        $this->assertSame('147', $parsed['propiedades_mecanicas']['dureza_hb']['min']);
        $this->assertStringContainsString('1060°C', (string) $parsed['tratamiento_termico']);
    }

    public function test_non_master_upload_creates_pending_version_and_only_master_can_authorize_without_duplicating_material(): void
    {
        $sales = $this->makeUser('ventas');
        $admin = $this->makeUser('administrador');
        $master = $this->makeUser('master');

        // 1) Ventas sube ficha .md -> crea material y versión 1 en estado pendiente
        $fileV1 = UploadedFile::fake()->createWithContent('316-TEST WORD.md', $this->sampleMarkdown('316-TEST', '0.08'));
        $this->actingAs($sales)
            ->post(route('catalogs.materials.import-spec'), [
                'archivo_ficha' => $fileV1,
                'motivo_cambio' => 'Alta inicial desde ficha',
            ])
            ->assertRedirect(route('catalogs.index', 'materiales'));

        $material = Material::where('nombre', '316-TEST')->firstOrFail();
        /** @var MaterialSpecification $v1 */
        $v1 = $material->specifications()->firstOrFail();
        $this->assertSame(1, $v1->numero_version);
        $this->assertSame('pendiente', $v1->estado);

        // 2) Ni Ventas ni Administrador pueden autorizar -> 403
        $this->actingAs($sales)
            ->post(route('catalogs.materials.authorize-spec', $v1))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('catalogs.materials.authorize-spec', $v1))
            ->assertForbidden();

        // 3) Master (Ing. Juan) autoriza v1
        $this->actingAs($master)
            ->post(route('catalogs.materials.authorize-spec', $v1))
            ->assertRedirect(route('catalogs.index', 'materiales'));

        $this->assertSame('autorizada', $v1->fresh()->estado);
        $this->assertSame($master->id, $v1->fresh()->autorizado_por);

        // 4) Nueva ficha del mismo material con ajuste de %C -> crea v2 sin duplicar material y obsoleta v1 al autorizar Master
        $fileV2 = UploadedFile::fake()->createWithContent('316-TEST-v2.md', $this->sampleMarkdown('316-TEST', '0.06'));
        $this->actingAs($master)
            ->post(route('catalogs.materials.import-spec'), [
                'archivo_ficha' => $fileV2,
                'motivo_cambio' => 'Ajuste de carbono máximo a 0.06%',
            ])
            ->assertRedirect(route('catalogs.index', 'materiales'));

        $this->assertSame(1, Material::where('nombre', '316-TEST')->count());
        $this->assertSame(2, $material->specifications()->count());
        $this->assertSame('obsoleta', $v1->fresh()->estado);

        $active = $material->activeSpecification()->firstOrFail();
        $this->assertSame(2, $active->numero_version);
        $this->assertSame('0.06', $active->composicion_quimica['C']['max']);

        // 5) El PDF oficial F-CCL-EST replica las 2 páginas con los datos de la versión vigente
        $pdfRes = $this->actingAs($sales)
            ->get(route('exports.pdf.material-spec', $material))
            ->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }
}

