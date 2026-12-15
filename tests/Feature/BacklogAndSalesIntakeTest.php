<?php

namespace Tests\Feature;

use App\Livewire\Planning\SalesOrderIntake;
use App\Models\Attachment;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BacklogAndSalesIntakeTest extends TestCase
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
            'usuario' => 'f8_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    public function test_role_access_for_sales_intake_and_backlog(): void
    {
        foreach (['ventas', 'compras', 'master', 'administrador'] as $allowed) {
            $this->actingAs($this->user($allowed))
                ->get(route('sales.intake'))
                ->assertOk();
        }

        foreach (['operador', 'calidad', 'consulta', 'almacen'] as $denied) {
            $this->actingAs($this->user($denied))
                ->get(route('sales.intake'))
                ->assertForbidden();
        }

        $this->actingAs($this->user('consulta'))
            ->get(route('backlog'))
            ->assertOk();
    }

    public function test_sales_unified_intake_requires_unique_internal_po_generates_pdf_and_allows_repeated_external_po(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $ssmf = Company::where('codigo', 'SSMF')->firstOrFail();
        $sfs = Company::where('codigo', 'SFS')->firstOrFail();
        $clientA = Client::create(['nombre' => 'Cliente Con Modelo SA']);
        $clientB = Client::create(['nombre' => 'Otro Cliente SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $level = CastingLevel::firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'SS-59',
            'codigo_cliente' => '10-18',
            'nombre' => 'Impulsor Acero 12"',
            'material_id' => $material->id,
            'peso_unitario_kg' => 85,
        ]);

        $this->actingAs($sales);

        // Valida obligatorios incluyendo po_numero_interno y po_fecha_compromiso
        Livewire::test(SalesOrderIntake::class)
            ->call('createOrder')
            ->assertHasErrors([
                'po_empresa_id', 'po_cliente_id', 'po_numero_interno', 'po_fecha_compromiso',
                'flujo_entrada', 'producto_id', 'material_id', 'tipo_pedido', 'cantidad',
            ]);

        // Alta con modelo, foto, plano del cliente y nivel de fundición -> genera PDF OC Interna automático
        $photo = UploadedFile::fake()->create('modelo_cliente.jpg', 120, 'image/jpeg');
        $clientPlan = UploadedFile::fake()->create('plano_respaldo.pdf', 200, 'application/pdf');

        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $ssmf->id)
            ->set('po_cliente_id', (string) $clientA->id)
            ->set('po_numero_interno', 'OCI-2026-500')
            ->set('po_numero_externo', 'EXT-CLI-500')
            ->set('po_fecha_compromiso', today()->addDays(14)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->set('evidencia_archivo', $photo)
            ->set('dibujo_cliente_archivo', $clientPlan)
            ->set('acreditacion_visual_notas', 'Foto frontal y lateral verificada')
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('nivel_fundicion_id', (string) $level->id)
            ->set('peso_unitario_kg', '85')
            ->assertSee('Interno: SS-59')
            ->assertSee('Cliente: 10-18')
            ->set('cantidad', '10')
            ->assertSee('Peso bruto est. c/ alimentación (+38%)')
            ->call('createOrder')
            ->assertHasNoErrors();

        $po = PurchaseOrder::where('numero_interno', 'OCI-2026-500')->firstOrFail();
        $order = Order::where('orden_compra_id', $po->id)->where('tipo_pedido', 'fundicion')->firstOrFail();

        $this->assertSame('con_modelo', $order->flujo_entrada);
        $this->assertSame('completa', $order->ruta_flujo);
        $this->assertNull($order->modelo_almacen_id);
        $this->assertFalse($order->modelo_recibido); // Calidad aún debe liberar
        $this->assertSame('acreditado', $order->modelo_estado);
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 1)->value('estado'));
        $this->assertSame('omitido', $order->checklistSteps()->where('numero', 2)->value('estado'));
        $this->assertSame('omitido', $order->checklistSteps()->where('numero', 3)->value('estado'));
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 4)->value('estado'));
        $this->assertSame(1, Attachment::where('entidad_id', $order->id)->where('categoria', 'orden_compra_interna')->count());
        $this->assertSame(1, Attachment::where('entidad_id', $order->id)->where('categoria', 'acreditacion_visual')->count());
        $this->assertSame(1, Attachment::where('entidad_id', $order->id)->where('categoria', 'plano')->count());

        // PDF de OC Interna responde correctamente
        $pdfRes = $this->get(route('exports.pdf.internal-po', $order))->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // OC Interna duplicada en otra empresa (SFS) debe rechazarse
        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $sfs->id)
            ->set('po_cliente_id', (string) $clientB->id)
            ->set('po_numero_interno', 'OCI-2026-500')
            ->set('po_numero_externo', 'EXT-CLI-500')
            ->set('po_fecha_compromiso', today()->addDays(14)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('peso_unitario_kg', '85')
            ->set('cantidad', '5')
            ->call('createOrder')
            ->assertHasErrors('po_numero_interno');

        // Con nueva OC Interna y MISMA OC Externa de otro cliente debe permitir crear
        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $sfs->id)
            ->set('po_cliente_id', (string) $clientB->id)
            ->set('po_numero_interno', 'OCI-2026-501')
            ->set('po_numero_externo', 'EXT-CLI-500')
            ->set('po_fecha_compromiso', today()->addDays(14)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('peso_unitario_kg', '85')
            ->set('cantidad', '5')
            ->call('createOrder')
            ->assertHasNoErrors();

        $this->assertSame(2, PurchaseOrder::where('numero_externo', 'EXT-CLI-500')->count());
    }

    public function test_machining_step_and_audit_copy_rules_on_sales_intake(): void
    {
        $sales = $this->user('ventas');
        $this->actingAs($sales);

        $this->get(route('sales.intake'))
            ->assertOk()
            ->assertSee('autocomplete="off"', false)
            ->assertSeeInOrder([
                '1. Datos de la orden de compra',
                '2. Producto y cantidad',
                '3. Condiciones y monto de pago',
                '4. Tipo de pedido',
                '5. Requisitos del modelo',
                '6. ¿Requiere maquinado posterior?',
            ])
            ->assertSee('Resumen de pago')
            ->assertSee('Sin definir')
            ->assertSee('Sí, necesitará maquinado')
            ->assertSee('No, no necesitará')
            ->assertDontSee('Concentrado de modelos')
            ->assertDontSee('Registrar pedido sin');

        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $machinedProduct = Product::create([
            'codigo_interno' => 'P-MAQ-CHECK',
            'nombre' => 'Pieza Con Maquinado Catálogo',
            'material_id' => $material->id,
            'peso_unitario_kg' => 15,
            'requiere_maquinado' => true,
        ]);

        Livewire::test(SalesOrderIntake::class)
            ->assertSet('po_fecha_compra', '')
            ->assertSee('Ficha del producto')
            ->assertSee('Sin seleccionar')
            ->set('po_fecha_compra', '2026-12-09')
            ->assertSee('Entrega recomendada (3 semanas sin domingos):')
            ->assertSee('30/12/2026')
            ->set('po_fecha_compra', '')
            ->assertSet('tipo_pedido', '')
            ->assertSet('flujo_entrada', '')
            ->assertSet('requiere_maquinado', null)
            ->assertSet('producto_id', '')
            ->assertSet('material_id', '')
            ->assertSet('peso_unitario_kg', '')
            ->assertSet('cantidad', '')
            ->assertDontSee('aria-pressed="true"', false)
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->set('producto_id', (string) $machinedProduct->id)
            ->assertSet('material_id', (string) $material->id)
            ->assertSet('peso_unitario_kg', (string) $machinedProduct->fresh()->peso_unitario_kg)
            ->assertSet('cantidad', '')
            ->assertSet('requiere_maquinado', null)
            ->set('producto_id', '')
            ->assertSet('material_id', '')
            ->assertSet('peso_unitario_kg', '')
            ->set('producto_id', (string) $machinedProduct->id)
            ->call('createOrder')
            ->assertHasErrors('requiere_maquinado')
            ->call('selectMachining', true)
            ->assertSet('requiere_maquinado', true)
            ->call('selectOrderType', 'modelo')
            ->assertSet('requiere_maquinado', null)
            ->assertDontSee('5. ¿Requiere maquinado posterior?')
            ->assertSee('2. Producto y cantidad')
            ->assertSee('Alcance del modelo (opcional)')
            ->assertSee('Cantidad de modelos');
    }

    public function test_without_model_flow_starts_pending_drawing_and_auto_creates_sibling_pm(): void
    {
        Storage::fake('local');
        $sales = $this->user('compras');
        $company = Company::where('codigo', 'SFS')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Sin Modelo SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-SINMOD-01',
            'nombre' => 'Cuerpo Válvula 6"',
            'material_id' => $material->id,
            'peso_unitario_kg' => 60,
        ]);
        $po = PurchaseOrder::create([
            'empresa_id' => $company->id,
            'cliente_id' => $client->id,
            'numero_interno' => 'OCI-SFS-800',
            'numero_externo' => 'PO-SFS-800',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(20),
        ]);

        $this->actingAs($sales);

        Livewire::test(SalesOrderIntake::class)
            ->call('setPoMode', 'existente')
            ->set('orden_compra_id', (string) $po->id)
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'sin_modelo')
            ->call('selectMachining', false)
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('peso_unitario_kg', '60')
            ->set('cantidad', '10')
            ->set('cotizacion_modelo', 'Modelo nuevo con caja de corazones')
            ->call('createOrder')
            ->assertHasNoErrors();

        $pf = Order::where('orden_compra_id', $po->id)->where('tipo_pedido', 'fundicion')->firstOrFail();
        $pm = Order::where('orden_compra_id', $po->id)->where('tipo_pedido', 'modelo')->firstOrFail();

        $this->assertSame('sin_modelo', $pf->flujo_entrada);
        $this->assertSame('completa', $pf->ruta_flujo);
        $this->assertFalse($pf->modelo_recibido);
        $this->assertSame('pendiente', $pf->dibujo_estado);
        $this->assertSame('pendiente', $pf->modelo_estado);
        $this->assertSame('completado', $pf->checklistSteps()->where('numero', 1)->value('estado'));
        $this->assertSame('pendiente', $pf->checklistSteps()->where('numero', 2)->value('estado'));
        $this->assertSame('omitido', $pf->checklistSteps()->where('numero', 3)->value('estado'));
        $this->assertSame($pf->id, $pm->pedido_padre_id);
        $this->assertSame('solo_modelo', $pm->ruta_flujo);
        $this->assertStringStartsWith('SFS-PM-', $pm->codigo);
        $this->assertSame(1, $pm->cantidad_pendiente);
    }

    public function test_model_only_order_forces_fabrication_uses_model_materials_and_omits_production_stages(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $company = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Solo Modelo SA']);
        $castingMaterial = Material::where('tipo', 'fundicion')->firstOrFail();
        $modelMaterial = Material::where('tipo', 'modelo')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-MODONLY-01',
            'nombre' => 'Modelo Tolva Especial',
            'material_id' => $castingMaterial->id,
            'peso_unitario_kg' => 120,
            'requiere_maquinado' => true,
        ]);

        $this->actingAs($sales);
        $drawing = UploadedFile::fake()->create('tolva.pdf', 100, 'application/pdf');

        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $company->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-MOD-777')
            ->set('po_fecha_compromiso', today()->addDays(10)->toDateString())
            ->call('selectOrderType', 'modelo')
            ->assertSet('flujo_entrada', 'sin_modelo')
            ->assertSee('Ruta corta · Cierra en CAL')
            ->set('evidencia_archivo', $drawing)
            ->set('producto_id', (string) $product->id)
            ->assertSet('material_id', (string) $castingMaterial->id)
            ->set('material_id', (string) $modelMaterial->id)
            ->set('cantidad', '1')
            ->set('peso_unitario_kg', '')
            ->set('medidas_bosquejo', 'Caja de corazones bipartida 600x400 mm')
            ->call('createOrder')
            ->assertHasNoErrors();

        $order = Order::where('tipo_pedido', 'modelo')->whereNull('pedido_padre_id')->firstOrFail();

        $this->assertSame('sin_modelo', $order->flujo_entrada);
        $this->assertSame('solo_modelo', $order->ruta_flujo);
        $this->assertNull($order->nivel_fundicion_id);
        $this->assertFalse($order->requiere_maquinado);
        $this->assertSame('acreditado', $order->dibujo_estado);
        $this->assertSame('en_curso', $order->checklistSteps()->where('numero', 2)->value('estado'));
        $this->assertSame('omitido', $order->checklistSteps()->where('numero', 5)->value('estado'));
        $this->assertSame('omitido', $order->checklistSteps()->where('numero', 13)->value('estado'));
    }

    public function test_sales_intake_handles_contado_anticipo_sin_anticipo_and_credit_payment_terms(): void
    {
        Storage::fake('local');
        $sales = $this->user('ventas');
        $ssmf = Company::where('codigo', 'SSMF')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Pagos SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'P-PAGOS-01',
            'nombre' => 'Bomba Centrífuga',
            'material_id' => $material->id,
            'peso_unitario_kg' => 30,
        ]);

        $this->actingAs($sales);
        $baseDate = today()->toDateString();
        $due15 = today()->addDays(15)->toDateString();
        $due30 = today()->addDays(30)->toDateString();

        // 1. Contado: exige monto_total, liquida 100% con saldo_pendiente = 0
        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $ssmf->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-PAGO-1')
            ->set('po_fecha_compromiso', today()->addDays(14)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('cantidad', '2')
            ->set('peso_unitario_kg', '30')
            ->set('tipo_pago', 'contado')
            ->set('monto_total', '25000')
            ->assertSee('$25,000.00')
            ->assertSee('Pago de contado')
            ->call('createOrder')
            ->assertHasNoErrors();

        $contadoOrder = Order::whereHas('purchaseOrder', fn ($q) => $q->where('numero_interno', 'OCI-PAGO-1'))->firstOrFail();
        $this->assertSame('contado', $contadoOrder->tipo_pago);
        $this->assertSame('25000.00', number_format((float) $contadoOrder->monto_total, 2, '.', ''));
        $this->assertSame('25000.00', number_format((float) $contadoOrder->monto_anticipo, 2, '.', ''));
        $this->assertSame('0.00', number_format((float) $contadoOrder->saldo_pendiente, 2, '.', ''));
        $this->assertNull($contadoOrder->fecha_proximo_pago);

        // 2. Con anticipo: rechaza anticipo mayor al total, calcula resta y guarda fecha próxima de pago
        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $ssmf->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-PAGO-2')
            ->set('po_fecha_compromiso', today()->addDays(14)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('cantidad', '2')
            ->set('peso_unitario_kg', '30')
            ->set('tipo_pago', 'anticipo')
            ->set('monto_total', '40000')
            ->set('monto_anticipo', '50000')
            ->set('fecha_proximo_pago', $due30)
            ->call('createOrder')
            ->assertHasErrors(['monto_anticipo'])
            ->set('monto_anticipo', '15000')
            ->assertSee('$25,000.00')
            ->call('createOrder')
            ->assertHasNoErrors();

        $anticipoOrder = Order::whereHas('purchaseOrder', fn ($q) => $q->where('numero_interno', 'OCI-PAGO-2'))->firstOrFail();
        $this->assertSame('anticipo', $anticipoOrder->tipo_pago);
        $this->assertSame('40000.00', number_format((float) $anticipoOrder->monto_total, 2, '.', ''));
        $this->assertSame('15000.00', number_format((float) $anticipoOrder->monto_anticipo, 2, '.', ''));
        $this->assertSame('25000.00', number_format((float) $anticipoOrder->saldo_pendiente, 2, '.', ''));
        $this->assertSame($due30, $anticipoOrder->fecha_proximo_pago?->toDateString());

        // 3. Sin anticipo: exige monto_total y fecha próxima, abono 0 y resta = total
        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $ssmf->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-PAGO-3')
            ->set('po_fecha_compromiso', today()->addDays(20)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('cantidad', '1')
            ->set('peso_unitario_kg', '30')
            ->set('tipo_pago', 'sin_anticipo')
            ->set('monto_total', '18500')
            ->set('fecha_proximo_pago', $due30)
            ->call('createOrder')
            ->assertHasNoErrors();

        $sinAnticipoOrder = Order::whereHas('purchaseOrder', fn ($q) => $q->where('numero_interno', 'OCI-PAGO-3'))->firstOrFail();
        $this->assertSame('sin_anticipo', $sinAnticipoOrder->tipo_pago);
        $this->assertSame('0.00', number_format((float) $sinAnticipoOrder->monto_anticipo, 2, '.', ''));
        $this->assertSame('18500.00', number_format((float) $sinAnticipoOrder->saldo_pendiente, 2, '.', ''));
        $this->assertSame($due30, $sinAnticipoOrder->fecha_proximo_pago?->toDateString());

        // 4. Crédito 15 días: sugiere fecha automáticamente (+15 días) y refleja el total y fecha en BD
        Livewire::test(SalesOrderIntake::class)
            ->set('po_empresa_id', (string) $ssmf->id)
            ->set('po_cliente_id', (string) $client->id)
            ->set('po_numero_interno', 'OCI-PAGO-4')
            ->set('po_fecha_compra', $baseDate)
            ->set('po_fecha_compromiso', today()->addDays(20)->toDateString())
            ->call('selectOrderType', 'fundicion')
            ->set('flujo_entrada', 'con_modelo')
            ->call('selectMachining', false)
            ->set('producto_id', (string) $product->id)
            ->set('material_id', (string) $material->id)
            ->set('cantidad', '3')
            ->set('peso_unitario_kg', '30')
            ->set('tipo_pago', 'credito_15')
            ->assertSet('fecha_proximo_pago', $due15)
            ->set('monto_total', '60000')
            ->call('createOrder')
            ->assertHasNoErrors();

        $creditoOrder = Order::whereHas('purchaseOrder', fn ($q) => $q->where('numero_interno', 'OCI-PAGO-4'))->firstOrFail();
        $this->assertSame('credito_15', $creditoOrder->tipo_pago);
        $this->assertSame('60000.00', number_format((float) $creditoOrder->saldo_pendiente, 2, '.', ''));
        $this->assertSame($due15, $creditoOrder->fecha_proximo_pago?->toDateString());
    }
}
