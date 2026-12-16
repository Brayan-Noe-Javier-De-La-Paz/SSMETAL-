<?php

namespace Tests\Feature;

use App\Livewire\Models\ModelWorkflowBoard;
use App\Livewire\Orders\OrderEditor;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Planning\OrderIntakeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OrderEditorAndModelReplaceTest extends TestCase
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
            'usuario' => 'edit_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    public function test_model_workflow_replaces_only_model_or_drawing_files_and_order_editor_edits_order_and_oc(): void
    {
        Storage::fake(AttachmentService::DISK);

        $sales = $this->makeUser('ventas');
        $viewer = $this->makeUser('visualizador');

        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Editor Pedidos SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'PRD-ED-01',
            'nombre' => 'Válvula Editable',
            'material_id' => $material->id,
            'peso_unitario_kg' => 20,
        ]);

        $photo = UploadedFile::fake()->create('acreditacion_v1.pdf', 80, 'application/pdf');
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-ED-100',
            'po_fecha_compromiso' => today()->addDays(15)->toDateString(),
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 3,
            'peso_unitario_kg' => 20,
        ], $sales, $photo);

        $visualAtt = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->where('categoria', 'acreditacion_visual')
            ->firstOrFail();

        $ocAtt = app(AttachmentService::class)->store(
            UploadedFile::fake()->create('oc_interna_v1.pdf', 70, 'application/pdf'),
            Order::class,
            $order->id,
            'orden_compra_interna',
            $sales,
        );

        // 1) En Flujo de modelos: NO se puede reemplazar la OC interna, pero SÍ el archivo de acreditación visual del modelo
        $this->actingAs($sales);
        Livewire::test(ModelWorkflowBoard::class, ['selectedOrderId' => $order->id])
            ->call('selectAttachmentForReplace', $ocAtt->id)
            ->assertHasErrors('archivo')
            ->assertSet('replaceAttachmentId', null)
            ->call('selectAttachmentForReplace', $visualAtt->id)
            ->assertHasNoErrors()
            ->assertSet('replaceAttachmentId', $visualAtt->id)
            ->set('replaceFile', UploadedFile::fake()->create('acreditacion_v2.pdf', 90, 'application/pdf'))
            ->call('replaceAttachment')
            ->assertHasNoErrors();

        $this->assertSame('acreditacion_v2.pdf', $visualAtt->fresh()->nombre_original);

        // 2) Visualizador no puede entrar al nuevo apartado Editar pedidos
        $this->actingAs($viewer)
            ->get(route('orders.editor'))
            ->assertForbidden();

        // 3) Ventas/Comercial entra a Editar pedidos, actualiza OC/Pedido y reemplaza la OC interna
        $this->actingAs($sales)
            ->get(route('orders.editor'))
            ->assertOk()
            ->assertSee('Editar pedidos');

        Livewire::test(OrderEditor::class, ['selectedOrderId' => $order->id])
            ->set('po_numero_interno', 'OCI-ED-200')
            ->set('cantidad', 5)
            ->set('peso_unitario_kg', '25')
            ->set('observaciones', 'Ajuste de cantidad solicitado por cliente')
            ->call('saveOrder')
            ->assertHasNoErrors()
            ->set('ocFile', UploadedFile::fake()->create('oc_interna_v2.pdf', 95, 'application/pdf'))
            ->call('replaceOcFile')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame('OCI-ED-200', $order->purchaseOrder->numero_interno);
        $this->assertSame(5, $order->cantidad);
        $latestOc = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->where('categoria', 'orden_compra_interna')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('oc_interna_v2.pdf', $latestOc->nombre_original);
        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'accion' => 'pedido.editado_comercial',
            'entidad' => 'pedidos',
            'entidad_id' => $order->id,
        ]);

        // 4) Ventas NO puede eliminar el pedido (403); solo Master puede eliminarlo permanentemente con trazabilidad en bitácora
        $this->actingAs($sales);
        Livewire::test(OrderEditor::class, ['selectedOrderId' => $order->id])
            ->assertDontSee('Eliminar pedido permanentemente')
            ->set('confirmDeleteOrder', true)
            ->call('deleteSelectedOrder')
            ->assertForbidden();

        $master = $this->makeUser('master');
        $deletedOrderId = $order->id;
        $this->actingAs($master);
        Livewire::test(OrderEditor::class, ['selectedOrderId' => $deletedOrderId])
            ->assertSee('Eliminar pedido permanentemente')
            ->set('deleteReason', 'Pedido duplicado en prueba')
            ->set('confirmDeleteOrder', true)
            ->call('deleteSelectedOrder')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('pedidos', ['id' => $deletedOrderId]);
        $this->assertDatabaseMissing('archivos_adjuntos', ['entidad_tipo' => Order::class, 'entidad_id' => $deletedOrderId]);
        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'accion' => 'pedido.eliminado_master',
            'entidad' => 'pedidos',
            'entidad_id' => $deletedOrderId,
        ]);
    }
}

