<?php

namespace Tests\Feature;

use App\Livewire\Orders\OrderEditor;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\Product;
use App\Models\User;
use App\Models\ValidationForm;
use App\Services\Engineering\AttachmentService;
use App\Services\Engineering\ProcessSheetService;
use App\Services\Planning\OrderIntakeService;
use App\Services\Quality\ValidationFormService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OrderEditorImpactAndLockTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;

    private User $engineer;

    private Order $order;

    private Product $otherProduct;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake(AttachmentService::DISK);

        $this->sales = User::create([
            'nombre' => 'Ventas Prueba',
            'usuario' => 'ventas_imp_'.uniqid(),
            'contrasena' => 'Clave-segura-2026',
            'perfil' => 'ventas',
            'activo' => true,
        ]);

        $this->engineer = User::create([
            'nombre' => 'Ingeniería Prueba',
            'usuario' => 'ing_imp_'.uniqid(),
            'contrasena' => 'Clave-segura-2026',
            'perfil' => 'ingenieria',
            'activo' => true,
        ]);

        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Industrias Impacto SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'PRD-IMP-01',
            'nombre' => 'Carcasa Inicial',
            'material_id' => $material->id,
            'peso_unitario_kg' => 18,
        ]);
        $this->otherProduct = Product::create([
            'codigo_interno' => 'PRD-IMP-02',
            'nombre' => 'Carcasa Modificada',
            'material_id' => $material->id,
            'peso_unitario_kg' => 25,
        ]);

        $this->order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-IMP-100',
            'po_fecha_compromiso' => today()->addDays(15)->toDateString(),
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 4,
            'peso_unitario_kg' => 18,
        ], $this->sales, UploadedFile::fake()->create('modelo.pdf', 50, 'application/pdf'));
    }

    private function advanceToEngineeringValidated(): ValidationForm
    {
        $forms = app(ValidationFormService::class);
        $form = $forms->saveDimensional($this->order->id, ValidationForm::TYPE_ING_RDM, [
            'descripcion' => 'Carcasa Inicial',
            'codigo' => 'PRD-IMP-01',
            'rev_dibujo' => '01',
            'prototipo' => false,
            'fecha_inspeccion' => now()->toDateString(),
            'tolerancia_default' => '0.070',
            'operador' => $this->engineer->nombre,
            'linea' => 'Línea 1',
            'cotas_lista' => [['codigo' => 'A', 'nominal' => '50.000', 'tol_mas' => '0.070', 'tol_menos' => '0.070']],
        ], $this->engineer);
        $forms->attachSignedFile($form->id, UploadedFile::fake()->create('ing-firmado.pdf', 12, 'application/pdf'), $this->engineer);

        $this->order->update([
            'modelo_ingenieria_liberado_en' => now(),
            'modelo_ingenieria_liberado_por' => $this->engineer->id,
            'modelo_ingenieria_notas' => 'Aprobado en 1ª validación',
        ]);

        return $form->refresh();
    }

    public function test_minor_change_during_validation_preserves_engineering_progress(): void
    {
        $ingForm = $this->advanceToEngineeringValidated();

        $this->actingAs($this->sales);

        Livewire::test(OrderEditor::class, ['selectedOrderId' => $this->order->id])
            ->assertSet('stageAlertModalOpen', true)
            ->assertSee('Este pedido ya está en Control de calidad')
            ->call('acknowledgeStageAlert')
            ->assertSet('stageAlertModalOpen', false)
            ->set('observaciones', 'Corrección menor de observación administrativa')
            ->call('saveOrder')
            ->assertSet('impactModalOpen', true)
            ->set('impactChoice', 'minor')
            ->call('confirmImpactAction')
            ->assertHasNoErrors()
            ->assertSet('impactModalOpen', false);

        $this->order->refresh()->load('purchaseOrder');
        $this->assertTrue($this->order->hasEngineeringModelRelease());
        $this->assertSame('Corrección menor de observación administrativa', $this->order->observaciones);
        $this->assertSame(ValidationForm::STATUS_SIGNED, $ingForm->refresh()->estatus);
    }

    public function test_heavy_change_or_document_replace_during_validation_reverts_process(): void
    {
        $ingForm = $this->advanceToEngineeringValidated();

        $drawing = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $this->order->id)
            ->where('categoria', 'acreditacion_visual')
            ->firstOrFail();

        $this->actingAs($this->sales);

        Livewire::test(OrderEditor::class, ['selectedOrderId' => $this->order->id])
            ->call('selectDrawingForReplace', $drawing->id)
            ->set('drawingReplaceFile', UploadedFile::fake()->create('modelo_rev2.pdf', 60, 'application/pdf'))
            ->call('replaceDrawingFile')
            ->assertSet('impactModalOpen', true)
            ->assertSet('impactChoice', 'heavy')
            ->set('revertReason', 'Cliente envió nueva revisión de plano con cambio geométrico')
            ->call('confirmImpactAction')
            ->assertHasNoErrors()
            ->assertSet('impactModalOpen', false);

        $this->order->refresh()->load('purchaseOrder');
        $this->assertFalse($this->order->hasEngineeringModelRelease());
        $this->assertSame('pendiente', $this->order->modelo_estado);
        $this->assertFalse((bool) $this->order->modelo_recibido);
        $this->assertSame('revertido', $ingForm->refresh()->estatus);

        $step4 = ProcessChecklistStep::query()->where('pedido_id', $this->order->id)->where('numero', 4)->firstOrFail();
        $this->assertSame('pendiente', $step4->estado);
    }

    public function test_order_in_process_sheet_blocks_documents_and_technical_fields_but_allows_minor_edits(): void
    {
        $this->advanceToEngineeringValidated();
        $this->order->update(['modelo_estado' => 'liberado', 'modelo_recibido' => true]);
        ProcessChecklistStep::query()
            ->where('pedido_id', $this->order->id)
            ->where('numero', 4)
            ->update(['estado' => 'completado']);

        app(ProcessSheetService::class)->save($this->order->id, [
            'alimentacion' => 'Mazarota lateral 120mm',
            'metodo_moldeo' => 'Arena resina',
        ], $this->engineer, true);

        $drawing = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $this->order->id)
            ->where('categoria', 'acreditacion_visual')
            ->firstOrFail();

        $this->actingAs($this->sales);

        // 1) Bloquea reemplazar o eliminar documentos y abre modal de alerta al ingresar
        Livewire::test(OrderEditor::class, ['selectedOrderId' => $this->order->id])
            ->assertSet('stageAlertModalOpen', true)
            ->assertSee('Este pedido ya está en Hoja de proceso')
            ->call('acknowledgeStageAlert')
            ->assertSet('stageAlertModalOpen', false)
            ->assertSee('Bloqueado en Hoja de proceso')
            ->call('selectDrawingForReplace', $drawing->id)
            ->set('drawingReplaceFile', UploadedFile::fake()->create('bloqueado.pdf', 30, 'application/pdf'))
            ->call('replaceDrawingFile')
            ->assertHasErrors(['archivo'])
            ->call('deleteDrawingFile', $drawing->id)
            ->assertHasErrors(['archivo']);

        // 2) Bloquea cambios técnicos pesados (producto/cantidad)
        Livewire::test(OrderEditor::class, ['selectedOrderId' => $this->order->id])
            ->set('producto_id', $this->otherProduct->id)
            ->call('saveOrder')
            ->assertHasErrors(['producto_id']);

        // 3) Permite cambios administrativos menores (OC externa / observaciones) sin revertir Hoja de proceso
        Livewire::test(OrderEditor::class, ['selectedOrderId' => $this->order->id])
            ->set('po_numero_cliente', 'OC-CLI-999')
            ->set('observaciones', 'Actualización menor de contacto en embarque')
            ->call('saveOrder')
            ->assertHasNoErrors();

        $this->order->refresh()->load('purchaseOrder');
        $this->assertSame('OC-CLI-999', $this->order->purchaseOrder->numero_externo);
        $this->assertSame('Actualización menor de contacto en embarque', $this->order->observaciones);
        $this->assertNotNull($this->order->hoja_proceso_generada_en);
        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'accion' => 'pedido.editado_comercial',
            'entidad' => 'pedidos',
            'entidad_id' => $this->order->id,
        ]);

        $audit = AuditLog::query()
            ->where('entidad', 'pedidos')
            ->where('entidad_id', $this->order->id)
            ->where('accion', 'pedido.editado_comercial')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('ventas', $audit->detalles['usuario_perfil'] ?? null);
        $this->assertSame('OC-CLI-999', $audit->detalles['cambios']['oc_externa']['despues'] ?? null);
        $this->assertSame('Actualización menor de contacto en embarque', $audit->detalles['cambios']['observaciones']['despues'] ?? null);
    }

    public function test_only_master_admin_and_sales_can_access_order_editor(): void
    {
        $compras = User::create([
            'nombre' => 'Compras Prueba',
            'usuario' => 'compras_imp_'.uniqid(),
            'contrasena' => 'Clave-segura-2026',
            'perfil' => 'compras',
            'activo' => true,
        ]);

        $this->actingAs($compras)->get(route('orders.editor'))->assertForbidden();
        $this->actingAs($this->engineer)->get(route('orders.editor'))->assertForbidden();
        $this->actingAs($this->sales)->get(route('orders.editor'))->assertOk();
    }
}
