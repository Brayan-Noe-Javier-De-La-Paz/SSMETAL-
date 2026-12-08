<?php

namespace Tests\Feature;

use App\Livewire\Admin\AuditLogViewer;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\QualityInspection;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use App\Services\Catalogs\QuickCatalogService;
use App\Services\Melting\MeltPlannerService;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class ReportsAndAdminTest extends TestCase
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
            'usuario' => 'f9_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    /** @return array<int, array<int, mixed>> */
    private function readXlsxRows(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();

        return $rows;
    }

    public function test_reports_and_audit_log_enforce_permissions(): void
    {
        $this->actingAs($this->user('consulta'))->get(route('reports.index'))->assertOk();
        $this->actingAs($this->user('master'))->get(route('admin.audit'))->assertOk();

        foreach (['operador', 'ventas', 'consulta', 'calidad'] as $denied) {
            $this->actingAs($this->user($denied))->get(route('admin.audit'))->assertForbidden();
        }
    }

    public function test_excel_and_pdf_exports_generate_valid_documents(): void
    {
        $master = $this->user('master');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Export SA']);
        $material = Material::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-EXP-01',
            'nombre' => 'Carcasa Exportación',
            'material_id' => $material->id,
            'peso_unitario_kg' => 100,
        ]);
        $model = WarehouseModel::create([
            'codigo_interno' => 'MOD-EXP-01',
            'nombre' => 'Modelo Exportación',
            'cliente_id' => $client->id,
            'producto_id' => $product->id,
            'propiedad' => 'cliente',
            'estado' => 'en_resguardo',
            'zona' => 'Almacén',
            'estante' => 'E-09',
            'repisa' => 'R-01',
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-EXP-1',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(10),
        ]);
        $monday = CarbonImmutable::today()->startOfWeek();
        $order = Order::create([
            'codigo' => 'SSMF-PF-2026-00999',
            'orden_compra_id' => $po->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'modelo_almacen_id' => $model->id,
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'cantidad' => 10,
            'cantidad_pendiente' => 10,
            'peso_unitario_kg' => 100,
            'peso_por_fundir_kg' => 1000,
            'anio_programacion' => $monday->isoWeekYear(),
            'semana_programacion' => $monday->isoWeek(),
            'inicio_programacion' => $monday->format('Y-m-d'),
            'fin_programacion' => $monday->endOfWeek()->format('Y-m-d'),
            'modelo_recibido' => true,
            'hoja_proceso_generada_en' => now(),
        ]);

        $furnace = Furnace::create(['nombre' => 'Horno Export 1', 'capacidad_kg' => 1000, 'estado' => 'disponible']);
        $melt = app(MeltPlannerService::class)->schedule([
            'fecha' => $monday->format('Y-m-d'),
            'hora_inicio' => '08:00',
            'hora_fin' => '11:00',
            'franja' => 'naranja',
            'horno_ids' => [$furnace->id],
            'partidas' => [['pedido_id' => $order->id, 'piezas_programadas' => 8]],
        ], $master);

        $wo = WorkOrder::create([
            'pedido_id' => $order->id,
            'horno_id' => $furnace->id,
            'creado_por' => $master->id,
            'tipo' => 'interna',
            'codigo' => 'SSMF-OTI-2026-00999',
            'peso_kg' => 800,
            'minutos_estimados' => 120,
            'avance' => 100,
            'fase' => 'Terminado',
            'estado' => 'terminado',
            'terminado_en' => now(),
            'terminado_a_tiempo' => true,
        ]);
        QualityInspection::create([
            'orden_trabajo_id' => $wo->id,
            'usuario_id' => $master->id,
            'carbono' => 0.25,
            'silicio' => 0.42,
            'dictamen' => 'aprobado',
            'porosidad' => false,
        ]);

        $this->actingAs($master);

        // Excel Backlog .xlsx
        $backlogRes = $this->get(route('exports.excel.backlog'))->assertOk();
        $backlogRows = $this->readXlsxRows($backlogRes->getFile()->getPathname());
        $this->assertSame('Folio Pedido', $backlogRows[0][0]);
        $this->assertSame('SSMF-PF-2026-00999', $backlogRows[1][0]);

        // Excel Kilos Semanales .xlsx
        $kilosRes = $this->get(route('exports.excel.weekly-kilos'))->assertOk();
        $kilosRows = $this->readXlsxRows($kilosRes->getFile()->getPathname());
        $this->assertSame('Año ISO', $kilosRows[0][0]);
        $this->assertSame(1000, (int) $kilosRows[1][4]);

        // Excel Fusiones Semana .xlsx
        $meltsRes = $this->get(route('exports.excel.melts', ['semana' => $monday->format('Y-m-d')]))->assertOk();
        $meltsRows = $this->readXlsxRows($meltsRes->getFile()->getPathname());
        $this->assertSame('Folio Fusión', $meltsRows[0][0]);
        $this->assertSame($melt->codigo, $meltsRows[1][0]);

        // 4 PDFs institucionales válidos (%PDF-)
        foreach ([
            route('exports.pdf.checklist', $order),
            route('exports.pdf.weekly-melts', ['semana' => $monday->format('Y-m-d')]),
            route('exports.pdf.model-receipt', $model),
            route('exports.pdf.quality', $wo),
        ] as $pdfRoute) {
            $pdfRes = $this->get($pdfRoute)->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
        }
    }

    public function test_audit_log_viewer_lists_and_filters_events(): void
    {
        $admin = $this->user('master');

        AuditLog::create([
            'usuario_id' => $admin->id,
            'accion' => 'fusion.excepcion_confirmada',
            'entidad' => 'fusiones',
            'entidad_id' => 15,
            'detalles' => ['motivo' => 'Urgencia'],
        ]);
        AuditLog::create([
            'usuario_id' => $admin->id,
            'accion' => 'usuario.guardado',
            'entidad' => 'usuarios',
            'entidad_id' => $admin->id,
        ]);

        $this->actingAs($admin);
        Livewire::test(AuditLogViewer::class)
            ->assertSee('fusion.excepcion_confirmada')
            ->assertSee('Excepción de fusión confirmada')
            ->assertSee('usuario.guardado')
            ->assertSee('Usuario guardado')
            ->assertSee('Urgencia')
            ->set('entity', 'fusiones')
            ->assertSee('fusion.excepcion_confirmada')
            ->assertDontSee('usuario.guardado')
            ->call('clearFilters')
            ->set('search', 'Urgencia')
            ->assertSee('fusion.excepcion_confirmada')
            ->assertDontSee('usuario.guardado')
            ->set('search', 'usuario.guardado')
            ->assertSee('usuario.guardado')
            ->assertDontSee('fusion.excepcion_confirmada');
    }

    public function test_audit_log_viewer_paginates_and_shows_readable_catalog_details(): void
    {
        $admin = $this->user('master');

        app(QuickCatalogService::class)->createLevel([
            'nivel' => 1,
            'nombre' => 'Pieza ligera',
        ], $admin);

        $latest = AuditLog::query()->latest('id')->firstOrFail();
        $this->assertSame('catalogo.guardado', $latest->accion);
        $this->assertSame('levels', $latest->entidad);
        $this->assertSame('Nivel 1', $latest->detalles['nivel'] ?? null);
        $this->assertSame('Pieza ligera', $latest->detalles['nombre'] ?? null);

        for ($i = 1; $i <= 11; $i++) {
            AuditLog::create([
                'usuario_id' => $admin->id,
                'accion' => 'pedido.actualizado',
                'entidad' => 'pedidos',
                'entidad_id' => $i,
                'detalles' => ['codigo' => "SFS-PF-2026-000{$i}"],
            ]);
        }

        $this->actingAs($admin);
        Livewire::test(AuditLogViewer::class)
            ->set('perPage', 10)
            ->assertSee('Pedido actualizado')
            ->assertSeeText('Mostrando 1–10 de 12 registros')
            ->assertSeeText('Página 1 de 2')
            ->call('gotoPage', 2)
            ->assertSee('Catálogo actualizado')
            ->assertSee('Niveles de fundición')
            ->assertSee('Pieza ligera')
            ->assertSeeText('Mostrando 11–12 de 12 registros')
            ->assertSeeText('Página 2 de 2');
    }
}
