<?php

namespace Tests\Feature;

use App\Livewire\Production\FloorBoard;
use App\Livewire\Production\MachiningQueue;
use App\Livewire\Production\OrderChecklistDrawer;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Melt;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Floor\ChecklistService;
use App\Services\Melting\MeltPlannerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FloorAndChecklistTest extends TestCase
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
            'usuario' => 'piso_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    private function makeOrder(int $quantity = 6, float $unitWeightKg = 100, bool $machining = false): Order
    {
        $material = Material::firstOrFail();
        $client = Client::create(['nombre' => uniqid('Cliente ')]);
        $product = Product::create([
            'codigo_interno' => uniqid('PRD-'),
            'nombre' => 'Pieza '.uniqid(),
            'material_id' => $material->id,
            'peso_unitario_kg' => $unitWeightKg,
            'requiere_maquinado' => $machining,
        ]);
        $purchase = PurchaseOrder::create([
            'empresa_id' => Company::where('codigo', 'SSMF')->value('id'),
            'cliente_id' => $client->id,
            'numero_interno' => uniqid('OCI-'),
            'numero_externo' => 'EXT-88',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(7),
        ]);

        return Order::create([
            'codigo' => uniqid('SSMF-PF-2026-'),
            'orden_compra_id' => $purchase->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'flujo_entrada' => 'con_modelo',
            'tipo_pedido' => 'fundicion',
            'cantidad' => $quantity,
            'cantidad_pendiente' => $quantity,
            'peso_unitario_kg' => $unitWeightKg,
            'peso_por_fundir_kg' => round($quantity * $unitWeightKg, 3),
            'requiere_maquinado' => $machining,
            'modelo_recibido' => true,
            'modelo_estado' => 'liberado',
            'modelo_ingenieria_liberado_en' => now(),
            'hoja_proceso_generada_en' => now(),
        ]);
    }

    private function completeStagesUpTo(Order $order, int $upToStage): void
    {
        app(ChecklistService::class)->ensureForOrder($order);
        \App\Models\ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->where('numero', '<=', $upToStage)
            ->update([
                'estado' => 'completado',
                'completado_en' => now(),
            ]);
    }

    private function scheduleMelt(Order $order, User $operator, string $date, int $pieces): Melt
    {
        $furnace = Furnace::create(['nombre' => uniqid('Horno '), 'capacidad_kg' => 2000, 'estado' => 'disponible']);

        return app(MeltPlannerService::class)->schedule([
            'fecha' => $date,
            'hora_inicio' => '08:00',
            'hora_fin' => '11:00',
            'franja' => 'naranja',
            'horno_ids' => [$furnace->id],
            'partidas' => [
                ['pedido_id' => $order->id, 'piezas_programadas' => $pieces],
            ],
            'confirmar_excepcion' => true,
            'motivo_excepcion' => 'Prueba operativa',
        ], $operator);
    }

    public function test_role_authorization_on_floor_and_machining_actions(): void
    {
        $operator = $this->user('produccion');
        $warehouse = $this->user('almacen');
        $machinist = $this->user('maquinados');
        $viewer = $this->user('consulta');

        $order = $this->makeOrder(6, 150);
        $melt = $this->scheduleMelt($order, $operator, today()->addDay()->toDateString(), 6);
        $item = $melt->items->firstOrFail();

        $this->actingAs($viewer)->get(route('floor.board'))->assertOk();
        $this->actingAs($machinist)->get(route('machining.queue'))->assertOk();

        // Consulta y Almacén no pueden tachar moldeo ni vaciado
        $this->actingAs($viewer);
        Livewire::test(FloorBoard::class)
            ->call('tacharMoldeo', $item->id, 1)
            ->assertForbidden();

        $this->actingAs($warehouse);
        Livewire::test(FloorBoard::class)
            ->call('tacharVaciado', $item->id, 1)
            ->assertForbidden();

        // Almacén no puede cerrar etapa 11 (maquinado), pero Maquinados sí
        $this->actingAs($warehouse);
        Livewire::test(MachiningQueue::class)
            ->call('completeMachining', $order->id)
            ->assertForbidden();

        // Maquinados no puede tachar moldeo
        $this->actingAs($machinist);
        Livewire::test(FloorBoard::class)
            ->call('tacharMoldeo', $item->id, 1)
            ->assertForbidden();
    }

    public function test_same_day_molding_requires_confirmation_while_next_day_checks_off_and_pouring_deducts_backlog(): void
    {
        $operator = $this->user('produccion');
        $orderToday = $this->makeOrder(5, 100);
        $orderTomorrow = $this->makeOrder(6, 150);
        $this->completeStagesUpTo($orderToday, 5);
        $this->completeStagesUpTo($orderTomorrow, 5);

        $meltToday = $this->scheduleMelt($orderToday, $operator, today()->toDateString(), 5);
        $meltTomorrow = $this->scheduleMelt($orderTomorrow, $operator, today()->addDay()->toDateString(), 6);

        $itemToday = $meltToday->items->firstOrFail();
        $itemTomorrow = $meltTomorrow->items->firstOrFail();

        $this->actingAs($operator);

        // Regla: no moldear hoy lo que se vacía hoy -> abre modal de confirmación sin guardar
        Livewire::test(FloorBoard::class)
            ->call('tacharMoldeo', $itemToday->id, 2)
            ->assertDispatched('open-modal');

        $this->assertSame(0, $itemToday->fresh()->piezas_moldeadas);

        // Con motivo vacío debe rechazar; con motivo válido registra y audita
        Livewire::test(FloorBoard::class)
            ->call('tacharMoldeo', $itemToday->id, 2)
            ->call('confirmSameDayMolding', '')
            ->assertHasErrors('mismo_dia')
            ->call('confirmSameDayMolding', 'Urgencia de entrega confirmada')
            ->assertHasNoErrors();

        $this->assertSame(2, $itemToday->fresh()->piezas_moldeadas);
        $this->assertTrue($itemToday->fresh()->alerta_mismo_dia);
        $this->assertDatabaseHas('bitacora_sistema', [
            'accion' => 'piso.moldeo_mismo_dia_confirmado',
            'entidad_id' => $itemToday->id,
        ]);

        // Fusión de mañana tacha moldeo directo sin modal
        Livewire::test(FloorBoard::class)
            ->call('tacharMoldeo', $itemTomorrow->id, 4)
            ->assertHasNoErrors();
        $this->assertSame(4, $itemTomorrow->fresh()->piezas_moldeadas);

        // Vaciado: no permite vaciar más piezas que las moldeadas
        Livewire::test(FloorBoard::class)
            ->call('tacharVaciado', $itemTomorrow->id, 5)
            ->assertHasErrors('vaciado');
        $this->assertSame(0, $itemTomorrow->fresh()->piezas_vaciadas);

        // Vaciado válido descuenta piezas y kg pendientes del backlog
        Livewire::test(FloorBoard::class)
            ->call('tacharVaciado', $itemTomorrow->id, 3)
            ->assertHasNoErrors();

        $this->assertSame(3, $itemTomorrow->fresh()->piezas_vaciadas);
        $this->assertSame(3, $orderTomorrow->fresh()->cantidad_pendiente);
        $this->assertSame(450.0, (float) $orderTomorrow->fresh()->peso_por_fundir_kg);
        $this->assertSame('en_proceso', $meltTomorrow->fresh()->estado);

        // Completar moldeo, preparado y vaciado restante cierra la fusión como completada
        $this->completeStagesUpTo($orderTomorrow, 7);
        Livewire::test(FloorBoard::class)
            ->call('tacharMoldeo', $itemTomorrow->id, 2)
            ->call('tacharVaciado', $itemTomorrow->id, 3)
            ->assertHasNoErrors();

        $this->assertSame(0, $orderTomorrow->fresh()->cantidad_pendiente);
        $this->assertSame(0.0, (float) $orderTomorrow->fresh()->peso_por_fundir_kg);
        $this->assertSame('completada', $meltTomorrow->fresh()->estado);
    }

    public function test_13_stage_checklist_explicit_machining_question_and_machining_queue(): void
    {
        $operator = $this->user('produccion');
        $machinist = $this->user('maquinados');
        $order = $this->makeOrder(4, 120);

        $this->actingAs($operator);
        Livewire::test(OrderChecklistDrawer::class, ['orderId' => $order->id])
            ->assertSee('¿Esta pieza pasa a Maquinados?')
            ->assertSee('Logística y Envío')
            ->call('decideMachining', false)
            ->assertDispatched('checklist-updated');

        $steps = app(ChecklistService::class)->ensureForOrder($order->fresh());
        $this->assertCount(13, $steps);
        $this->assertFalse($order->fresh()->maquinado_confirmado);
        $this->assertSame('omitido', $steps->firstWhere('numero', 11)->estado);

        // Ahora confirmar que sí pasa a Maquinados -> aparece en la bandeja /maquinados
        Livewire::test(OrderChecklistDrawer::class, ['orderId' => $order->id])
            ->call('decideMachining', true)
            ->assertDispatched('checklist-updated');

        $this->assertTrue($order->fresh()->maquinado_confirmado);
        $this->completeStagesUpTo($order, 10);

        $this->actingAs($machinist);
        Livewire::test(MachiningQueue::class)
            ->assertSee($order->codigo)
            ->set("notesByOrder.{$order->id}", 'Barrenos y refrentado conforme plano')
            ->call('startMachining', $order->id)
            ->call('completeMachining', $order->id)
            ->assertHasNoErrors();

        $step11 = $order->checklistSteps()->where('numero', 11)->firstOrFail();
        $this->assertSame('completado', $step11->estado);
        $this->assertSame('Barrenos y refrentado conforme plano', $step11->notas);
        $this->assertSame('calidad', $order->fresh()->processStatus->codigo);
    }
}
