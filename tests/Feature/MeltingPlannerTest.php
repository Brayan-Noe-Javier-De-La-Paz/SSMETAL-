<?php

namespace Tests\Feature;

use App\Livewire\Production\MeltingPlanner;
use App\Models\AuditLog;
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
use App\Services\Melting\MeltPlannerService;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MeltingPlannerTest extends TestCase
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
            'usuario' => 'fus_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    private function makeOrder(Material $material, int $quantity, float $unitWeightKg): Order
    {
        $client = Client::create(['nombre' => uniqid('Cliente ')]);
        $product = Product::create([
            'codigo_interno' => uniqid('PROD-'),
            'nombre' => 'Pieza '.uniqid(),
            'material_id' => $material->id,
            'peso_unitario_kg' => $unitWeightKg,
        ]);
        $purchase = PurchaseOrder::create([
            'empresa_id' => Company::where('codigo', 'SSMF')->value('id'),
            'cliente_id' => $client->id,
            'numero_interno' => uniqid('OCI-'),
            'numero_externo' => 'EXT-55',
            'fecha_compra' => today(),
            'fecha_compromiso' => today()->addDays(10),
        ]);

        return Order::create([
            'codigo' => uniqid('SSMF-PF-2026-'),
            'orden_compra_id' => $purchase->id,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'estado_proceso_id' => ProcessStatus::where('codigo', 'pendiente')->value('id'),
            'tipo_pedido' => 'fundicion',
            'cantidad' => $quantity,
            'cantidad_pendiente' => $quantity,
            'peso_unitario_kg' => $unitWeightKg,
            'peso_por_fundir_kg' => round($quantity * $unitWeightKg, 3),
            'modelo_recibido' => true,
            'hoja_proceso_generada_en' => now(),
        ]);
    }

    public function test_route_access_and_read_only_roles_cannot_schedule(): void
    {
        $this->actingAs($this->user('produccion'))->get(route('melts.planner'))->assertOk();
        $this->actingAs($this->user('master'))->get(route('melts.planner'))->assertOk();

        $viewer = $this->user('consulta');
        $this->actingAs($viewer)->get(route('melts.planner'))->assertOk();

        Livewire::test(MeltingPlanner::class)
            ->call('attemptSchedule')
            ->assertForbidden();
    }

    public function test_schedules_multi_furnace_multi_order_melt_and_displays_agenda(): void
    {
        $operator = $this->user('produccion');
        $material = Material::firstOrFail();

        $f1 = Furnace::create(['nombre' => 'Horno 1000', 'capacidad_kg' => 1000, 'estado' => 'disponible']);
        $f2 = Furnace::create(['nombre' => 'Horno 500', 'capacidad_kg' => 500, 'estado' => 'disponible']);

        $orderA = $this->makeOrder($material, 10, 100); // 1000 kg
        $orderB = $this->makeOrder($material, 8, 50);   // 400 kg

        $meltDate = CarbonImmutable::today()->startOfWeek()->toDateString();

        $this->actingAs($operator);
        Livewire::test(MeltingPlanner::class)
            ->call('selectFreeSlot', $meltDate, '07:00', '10:00')
            ->call('toggleFurnace', $f1->id)
            ->call('toggleFurnace', $f2->id)
            ->call('addCandidate', $orderA->id)
            ->call('addCandidate', $orderB->id)
            ->set('slot', 'roja')
            ->call('attemptSchedule')
            ->assertHasNoErrors();

        $melt = Melt::with(['furnaces', 'items'])->firstOrFail();
        $this->assertSame('1500.000', (string) $melt->capacidad_total_kg);
        $this->assertSame('1400.000', (string) $melt->peso_asignado_kg);
        $this->assertSame('roja', $melt->franja);
        $this->assertFalse($melt->alerta_subcarga);
        $this->assertCount(2, $melt->furnaces);
        $this->assertCount(2, $melt->items);

        $this->actingAs($operator)
            ->get(route('melts.planner'))
            ->assertSee($melt->codigo)
            ->assertSee('Roja · Proceso largo')
            ->assertSee('Horno 1000 + Horno 500');
    }

    public function test_enforces_multi_day_split_remaining_pieces_material_family_separation_overlap_and_over_capacity(): void
    {
        $operator = $this->user('produccion');
        $steelA = Material::where('nombre', 'Acero al Carbón')->firstOrFail();
        $steelB = Material::where('nombre', 'Acero Inoxidable 316')->firstOrFail();
        $iron = Material::where('nombre', 'Hierro Gris')->firstOrFail();

        $furnace = Furnace::create(['nombre' => 'Horno Único 1000', 'capacidad_kg' => 1000, 'estado' => 'disponible']);

        $order30 = $this->makeOrder($steelA, 30, 50); // 1500 kg en 30 piezas
        $orderOtherSteel = $this->makeOrder($steelB, 4, 100);
        $orderIron = $this->makeOrder($iron, 5, 100);

        $service = app(MeltPlannerService::class);
        $monday = CarbonImmutable::today()->startOfWeek();

        // Día 1: 16 piezas (800 kg = 80%, óptimo sin alerta)
        $service->schedule([
            'fecha' => $monday->toDateString(),
            'hora_inicio' => '07:00',
            'hora_fin' => '10:00',
            'franja' => 'naranja',
            'horno_ids' => [$furnace->id],
            'partidas' => [['pedido_id' => $order30->id, 'piezas_programadas' => 16]],
        ], $operator);

        // Quedan 14 disponibles: intentar programar 15 debe fallar
        try {
            $service->schedule([
                'fecha' => $monday->addDay()->toDateString(),
                'hora_inicio' => '07:00',
                'hora_fin' => '10:00',
                'franja' => 'naranja',
                'horno_ids' => [$furnace->id],
                'partidas' => [['pedido_id' => $order30->id, 'piezas_programadas' => 15]],
            ], $operator);
            $this->fail('Debió bloquear por exceder piezas disponibles.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('partidas', $e->errors());
        }

        // Sí permite mezclar dos aleaciones de Acero en una misma carga
        $service->schedule([
            'fecha' => $monday->addDay()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '13:00',
            'franja' => 'naranja',
            'horno_ids' => [$furnace->id],
            'partidas' => [
                ['pedido_id' => $order30->id, 'piezas_programadas' => 8],
                ['pedido_id' => $orderOtherSteel->id, 'piezas_programadas' => 4],
            ],
        ], $operator);

        // Mezclar Acero con Hierro Gris en una fusión debe fallar
        try {
            $service->schedule([
                'fecha' => $monday->addDays(2)->toDateString(),
                'hora_inicio' => '10:00',
                'hora_fin' => '13:00',
                'franja' => 'naranja',
                'horno_ids' => [$furnace->id],
                'partidas' => [
                    ['pedido_id' => $order30->id, 'piezas_programadas' => 2],
                    ['pedido_id' => $orderIron->id, 'piezas_programadas' => 4],
                ],
            ], $operator);
            $this->fail('Debió rechazar mezcla de Hierro gris con Acero.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('partidas', $e->errors());
        }

        // Pedido sin Hoja de Proceso debe rechazarse en planeación de fusiones
        $noSheetOrder = $this->makeOrder($iron, 4, 100);
        $noSheetOrder->update(['hoja_proceso_generada_en' => null]);
        try {
            $service->schedule([
                'fecha' => $monday->addDays(3)->toDateString(),
                'hora_inicio' => '07:00',
                'hora_fin' => '10:00',
                'franja' => 'naranja',
                'horno_ids' => [$furnace->id],
                'partidas' => [['pedido_id' => $noSheetOrder->id, 'piezas_programadas' => 4]],
            ], $operator);
            $this->fail('Debió bloquear pedido sin Hoja de Proceso.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('partidas', $e->errors());
        }

        // Traslape del mismo horno mismo día y horario debe fallar
        try {
            $service->schedule([
                'fecha' => $monday->toDateString(),
                'hora_inicio' => '08:00',
                'hora_fin' => '11:00',
                'franja' => 'naranja',
                'horno_ids' => [$furnace->id],
                'partidas' => [['pedido_id' => $orderIron->id, 'piezas_programadas' => 5]],
            ], $operator);
            $this->fail('Debió rechazar traslape horario del horno.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('horno_ids', $e->errors());
        }

        // Sobrecapacidad (> 1000 kg) es bloqueo duro incluso en Livewire
        $hugeOrder = $this->makeOrder($iron, 10, 200);
        $this->actingAs($operator);
        Livewire::test(MeltingPlanner::class)
            ->call('toggleFurnace', $furnace->id)
            ->call('addCandidate', $hugeOrder->id)
            ->call('attemptSchedule')
            ->assertHasErrors('capacidad');
    }

    public function test_underload_and_same_day_molding_require_confirmation_with_reason_and_audit(): void
    {
        $operator = $this->user('produccion');
        $material = Material::firstOrFail();
        $furnace = Furnace::create(['nombre' => 'Horno 1000', 'capacidad_kg' => 1000, 'estado' => 'disponible']);
        $order = $this->makeOrder($material, 5, 100); // 500 kg => 50% subcarga

        $meltDate = CarbonImmutable::today()->startOfWeek()->toDateString();

        $this->actingAs($operator);
        $component = Livewire::test(MeltingPlanner::class)
            ->set('meltDate', $meltDate)
            ->set('startTime', '10:00')
            ->set('endTime', '13:00')
            ->call('toggleFurnace', $furnace->id)
            ->call('addCandidate', $order->id)
            ->set("selectedItems.{$order->id}.fecha_moldeo", $meltDate)
            ->call('attemptSchedule')
            ->assertDispatched('open-modal');

        $this->assertSame(0, Melt::count());

        // Sin motivo debe rechazar
        $component->call('confirmAndSchedule', '')
            ->assertHasErrors('excepcion');

        // Con motivo guarda, marca banderas y registra bitácora
        $component->call('confirmAndSchedule', 'Urgencia autorizada por Gerencia de Planta')
            ->assertHasNoErrors();

        $melt = Melt::with('items')->firstOrFail();
        $this->assertTrue($melt->alerta_subcarga);
        $this->assertSame('Urgencia autorizada por Gerencia de Planta', $melt->motivo_excepcion);
        $this->assertTrue($melt->items->first()->alerta_mismo_dia);

        $this->assertDatabaseHas('bitacora_sistema', [
            'accion' => 'fusion.excepcion_confirmada',
            'entidad' => 'fusiones',
            'entidad_id' => $melt->id,
        ]);

        // Transición de estados desde Livewire
        $component->call('changeMeltStatus', $melt->id, 'en_proceso');
        $this->assertSame('en_proceso', $melt->fresh()->estado);

        $component->call('changeMeltStatus', $melt->id, 'completada');
        $this->assertSame('completada', $melt->fresh()->estado);
        $this->assertGreaterThanOrEqual(2, AuditLog::where('entidad', 'fusiones')->count());
    }
}
