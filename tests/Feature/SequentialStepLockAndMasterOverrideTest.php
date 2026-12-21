<?php

namespace Tests\Feature;

use App\Livewire\Engineering\EngineeringModelValidation;
use App\Livewire\Engineering\TechnicalValidation;
use App\Livewire\Orders\OrderProgress;
use App\Livewire\Quality\QualityCenter;
use App\Models\Client;
use App\Models\Company;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use App\Models\ValidationForm;
use Tests\Concerns\SignsValidationForms;
use App\Services\Floor\ChecklistService;
use App\Services\Planning\OrderIntakeService;
use App\Services\Quality\QualityGateService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SequentialStepLockAndMasterOverrideTest extends TestCase
{
    use RefreshDatabase;
    use SignsValidationForms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function makeUser(string $perfil): User
    {
        return User::create([
            'nombre' => 'Usuario '.ucfirst($perfil),
            'usuario' => 'lock_'.$perfil.'_'.uniqid(),
            'correo' => null,
            'contrasena' => 'Clave-segura-2026',
            'perfil' => $perfil,
            'activo' => true,
        ]);
    }

    public function test_pending_previous_steps_block_other_processes_and_only_master_with_mandatory_check_can_override(): void
    {
        Storage::fake('local');

        $sales = $this->makeUser('ventas');
        $admin = $this->makeUser('administrador');
        $supervisor = $this->makeUser('supervisor');
        $engineer = $this->makeUser('ingenieria');
        $quality = $this->makeUser('calidad');
        $master = $this->makeUser('master');

        $company = Company::where('codigo', 'SFS')->firstOrFail();
        $client = Client::create(['nombre' => 'Cliente Secuencia Estricta SA']);
        $material = Material::where('tipo', 'fundicion')->firstOrFail();
        $product = Product::create([
            'codigo_interno' => 'SEC-100',
            'nombre' => 'Carcasa Secuencial',
            'material_id' => $material->id,
            'peso_unitario_kg' => 55,
        ]);

        // Pedido sin foto de acreditación aún (etapa 4 sigue 'pendiente')
        $order = app(OrderIntakeService::class)->createOrderWithFlow([
            'modo_compra' => 'nueva',
            'po_empresa_id' => $company->id,
            'po_cliente_id' => $client->id,
            'po_numero_interno' => 'OCI-LOCK-100',
            'po_fecha_compromiso' => today()->addDays(14)->toDateString(),
            'tipo_pedido' => 'fundicion',
            'flujo_entrada' => 'con_modelo',
            'requiere_maquinado' => false,
            'producto_id' => $product->id,
            'material_id' => $material->id,
            'cantidad' => 4,
            'peso_unitario_kg' => 55,
        ], $sales);

        $engChecks = array_fill_keys(array_keys(QualityGateService::REQUIRED_ENGINEERING_CHECKS), true);
        $qualChecks = array_fill_keys(array_keys(QualityGateService::REQUIRED_MODEL_CHECKS), true);

        // 1) Ingeniería, Administrador y Supervisor NO pueden validar 1ª validación si Flujo de modelos sigue pendiente
        foreach ([$engineer, $admin, $supervisor] as $nonMaster) {
            $this->actingAs($nonMaster);
            Livewire::test(EngineeringModelValidation::class, ['filter' => 'all'])
                ->set("checksByOrder.{$order->id}", $engChecks)
                ->set("masterOverrideByOrder.{$order->id}", true)
                ->call('validateAndSendToQuality', $order->id)
                ->assertHasErrors('liberacion_ingenieria');
        }
        $this->assertFalse($order->fresh()->hasEngineeringModelRelease());

        // 2) Master TAMPOCO puede validar si NO marca primero el check obligatorio de Master
        $this->actingAs($master);
        Livewire::test(EngineeringModelValidation::class, ['filter' => 'all'])
            ->set("checksByOrder.{$order->id}", $engChecks)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasErrors('master_override')
            ->set("masterOverrideByOrder.{$order->id}", true)
            ->call('validateAndSendToQuality', $order->id)
            ->assertHasNoErrors();

        $this->assertTrue($order->fresh()->hasEngineeringModelRelease());

        // 3) Antes de que Calidad libere, Ingeniería/Admin NO pueden guardar ni aprobar Hoja de Proceso
        foreach ([$engineer, $admin] as $nonMaster) {
            $this->actingAs($nonMaster);
            Livewire::test(TechnicalValidation::class, ['statusFilter' => 'all'])
                ->set("sheetByOrder.{$order->id}.alimentacion", 'Intento anticipado')
                ->set("masterOverrideByOrder.{$order->id}", true)
                ->call('saveProcessSheet', $order->id, false)
                ->assertHasErrors('hoja_proceso');
        }

        // 4) En Progreso del pedido, un perfil no-Master no puede completar etapa 8 (Vaciado) si etapas 5..7 siguen pendientes
        $this->actingAs($this->makeUser('produccion'));
        Livewire::test(OrderProgress::class, ['order' => $order])
            ->call('setStepStatus', 8, 'completado');
        $this->assertSame('pendiente', $order->checklistSteps()->where('numero', 8)->value('estado'));

        // Master sin check obligatorio tampoco la completa; con check obligatorio sí la autoriza y queda en bitácora
        $this->actingAs($master);
        Livewire::test(OrderProgress::class, ['order' => $order])
            ->call('setStepStatus', 8, 'completado');
        $this->assertSame('pendiente', $order->checklistSteps()->where('numero', 8)->value('estado'));

        Livewire::test(OrderProgress::class, ['order' => $order])
            ->set('masterOverrideByStep.8', true)
            ->call('setStepStatus', 8, 'completado')
            ->assertHasNoErrors();
        $this->assertSame('completado', $order->checklistSteps()->where('numero', 8)->value('estado'));
        $this->assertDatabaseHas('bitacora_sistema', [
            'accion' => 'checklist.etapa_validada_master',
            'usuario_id' => $master->id,
        ]);

        // 5) Calidad libera normalmente ahora que 1ª validación de Ingeniería ya está completada
        $this->signValidationForm($order, ValidationForm::TYPE_CCL_RDM, $quality);
        $this->actingAs($quality);
        Livewire::test(QualityCenter::class)
            ->set("modelChecksByOrder.{$order->id}", $qualChecks)
            ->call('releaseModel', $order->id, true)
            ->assertHasNoErrors();

        $this->assertSame('completado', $order->checklistSteps()->where('numero', 4)->value('estado'));
    }
}

