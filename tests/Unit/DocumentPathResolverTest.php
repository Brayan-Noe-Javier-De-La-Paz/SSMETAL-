<?php

namespace Tests\Unit;

use App\Enums\DocumentCategory;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Engineering\AttachmentService;
use App\Services\Engineering\DocumentPathResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPathResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolves_standardized_directories_and_audit_filenames_for_all_entities(): void
    {
        $resolver = new DocumentPathResolver;

        $company = Company::create(['codigo' => 'SSMF', 'nombre' => 'SS Metal Foundry']);
        $client = Client::create(['nombre' => 'Aceros & Fundición León S.A.']);
        $material = Material::create(['nombre' => 'Acero al Carbón 1045', 'tipo' => 'fundicion']);
        $status = ProcessStatus::create(['codigo' => 'pendiente', 'nombre' => 'Pendiente', 'posicion' => 1]);
        $product = Product::create([
            'codigo_interno' => 'P-01',
            'nombre' => 'Carcasa',
            'material_id' => $material->id,
            'peso_unitario_kg' => 10,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-1',
        ]);
        $order = Order::create([
            'codigo' => 'SSMF-PF-2026-00001',
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => $status->id,
            'cantidad' => 1,
            'cantidad_pendiente' => 1,
            'peso_unitario_kg' => 10,
            'peso_por_fundir_kg' => 10,
        ]);
        $model = WarehouseModel::create([
            'codigo_interno' => 'MOD-001',
            'nombre' => 'Modelo Carcasa',
            'cliente_id' => $client->id,
            'producto_id' => $product->id,
        ]);

        // 01_CLIENTES
        $this->assertSame(
            "01_CLIENTES/{$client->id}-ACEROS-FUNDICION-LEON-S-A/FISCAL",
            $resolver->resolveDirectory(Client::class, $client->id, DocumentCategory::CONSTANCIA_SITUACION_FISCAL->value),
        );
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}_CSF_CLI-'.sprintf('%03d', $client->id).'_[a-f0-9]{8}\.pdf$/',
            $resolver->buildFilename(Client::class, $client->id, DocumentCategory::CONSTANCIA_SITUACION_FISCAL->value, 'pdf'),
        );

        // 02_PEDIDOS (activas + futuras + subcarpeta CAR)
        $this->assertSame(
            '02_PEDIDOS/2026/SSMF/SSMF-PF-2026-00001/01_COMERCIAL/OC_INTERNA',
            $resolver->resolveDirectory(Order::class, $order->id, DocumentCategory::ORDEN_COMPRA_INTERNA->value),
        );
        $this->assertSame(
            '02_PEDIDOS/2026/SSMF/SSMF-PF-2026-00001/02_INGENIERIA/F_ING_RDM/FIRMADOS',
            $resolver->resolveDirectory(Order::class, $order->id, DocumentCategory::FORMATO_F_ING_RDM_FIRMADO->value),
        );
        $this->assertSame(
            '02_PEDIDOS/2026/SSMF/SSMF-PF-2026-00001/04_CALIDAD/F_CCL_RDM/GENERADOS',
            $resolver->resolveDirectory(Order::class, $order->id, DocumentCategory::FORMATO_F_CCL_RDM_GENERADO->value),
        );
        $this->assertSame(
            '02_PEDIDOS/2026/SSMF/SSMF-PF-2026-00001/04_CALIDAD/CAR_SCAR/SSMF-CAR-2026-00001',
            $resolver->resolveDirectory(Order::class, $order->id, DocumentCategory::EVIDENCIA_CAR->value, 'Evidencia de SSMF-CAR-2026-00001'),
        );
        $this->assertSame(
            '02_PEDIDOS/2026/SSMF/SSMF-PF-2026-00001/05_PRODUCCION/LABORATORIO',
            $resolver->resolveDirectory(Order::class, $order->id, DocumentCategory::LABORATORIO_COLADA->value),
        );
        $this->assertSame(
            '02_PEDIDOS/2026/SSMF/SSMF-PF-2026-00001/06_LOGISTICA/REMISIONES',
            $resolver->resolveDirectory(Order::class, $order->id, DocumentCategory::REMISION_EMBARQUE->value),
        );
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}_OC-INTERNA_SSMF-PF-2026-00001_[a-f0-9]{8}\.pdf$/',
            $resolver->buildFilename(Order::class, $order->id, DocumentCategory::ORDEN_COMPRA_INTERNA->value, 'pdf'),
        );

        // 03_CATALOGOS
        $this->assertSame(
            "03_CATALOGOS/MATERIALES/{$material->id}-ACERO-AL-CARBON-1045/ESPECIFICACIONES",
            $resolver->resolveDirectory(Material::class, $material->id, DocumentCategory::ESPECIFICACION_MATERIAL->value),
        );
        $this->assertSame(
            '03_CATALOGOS/MODELOS/MOD-001/FOTOS',
            $resolver->resolveDirectory(WarehouseModel::class, $model->id, DocumentCategory::FOTO_MODELO->value),
        );

        // 04_PROVEEDORES (futuro)
        $this->assertSame(
            '04_PROVEEDORES/7-MAQUILAS-DEL-CENTRO/ORDENES_COMPRA',
            $resolver->resolveDirectory('proveedor', 7, DocumentCategory::PROVEEDOR_ORDEN_COMPRA->value, 'Maquilas del Centro'),
        );

        // Nombre de descarga estándar {FORMATO}_{PEDIDO}_{OC_INTERNA}.pdf
        $this->assertSame(
            'F-ING-RDM_SSMF-PF-2026-00001_OCI-1.pdf',
            $resolver->buildOrderDocumentFilename('F-ING-RDM', $order),
        );
        $this->assertSame(
            'LIBERACION-MODELO_SSMF-PF-2026-00001_OCI-1_C2.pdf',
            $resolver->buildOrderDocumentFilename('LIBERACION-MODELO', $order, 'pdf', 'C2'),
        );
    }

    public function test_sanitizes_path_traversal_and_special_characters(): void
    {
        $resolver = new DocumentPathResolver;

        $sanitized = $resolver->sanitizeSegment('../../../etc/passwd:<>|?* ÁÉÍÓÚ');
        $this->assertStringNotContainsString('..', $sanitized);
        $this->assertStringNotContainsString('/', $sanitized);
        $this->assertStringNotContainsString('\\', $sanitized);
        $this->assertSame('ETC-PASSWD-AEIOU', $sanitized);
    }

    public function test_attachment_service_stores_files_in_new_structure_lazily(): void
    {
        Storage::fake(AttachmentService::DISK);

        $user = User::factory()->create(['perfil' => 'master', 'activo' => true]);
        $client = Client::create(['nombre' => 'Fundidora Técnica']);

        /** @var AttachmentService $service */
        $service = app(AttachmentService::class);

        $uploaded = UploadedFile::fake()->create('csf.pdf', 12, 'application/pdf');
        $att = $service->store(
            $uploaded,
            Client::class,
            $client->id,
            DocumentCategory::CONSTANCIA_SITUACION_FISCAL->value,
            $user,
        );

        $this->assertStringStartsWith("01_CLIENTES/{$client->id}-FUNDIDORA-TECNICA/FISCAL/", $att->ruta_storage);
        $this->assertTrue(Storage::disk(AttachmentService::DISK)->exists($att->ruta_storage));
        // Creación perezosa: no debe crear COMERCIAL si no se subió ningún archivo ahí
        $this->assertFalse(Storage::disk(AttachmentService::DISK)->exists("01_CLIENTES/{$client->id}-FUNDIDORA-TECNICA/COMERCIAL"));
    }
}