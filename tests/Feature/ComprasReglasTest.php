<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprasReglasTest extends TestCase
{
    use RefreshDatabase;

    private function base(string $companyCode = 'SSMF'): array
    {
        $empresa = Company::firstOrCreate(['codigo' => $companyCode], ['nombre' => $companyCode === 'SFS' ? 'Steel Fused Solutions' : 'SS Metal Foundry']);
        $cliente = Client::create(['nombre' => uniqid('Cliente ')]);

        return ['empresa_id' => $empresa->id, 'cliente_id' => $cliente->id];
    }

    private function admin(): User
    {
        return User::create([
            'nombre' => 'Admin',
            'usuario' => 'admin',
            'contrasena' => 'Clave-de-prueba-123',
            'perfil' => 'administrador',
            'activo' => true,
        ]);
    }

    public function test_oc_interna_es_obligatoria_y_rechaza_solo_externo(): void
    {
        $this->actingAs($this->admin())
            ->post('/catalogos/purchases', $this->base() + ['numero_externo' => 'EXT-1'])
            ->assertSessionHasErrors('numero_interno');
        $this->assertSame(0, PurchaseOrder::count());
    }

    public function test_oc_interna_valida_se_guarda_y_rechaza_duplicado_global_entre_empresas(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/catalogos/purchases', $this->base('SSMF') + ['numero_interno' => 'OCI-GLOBAL-1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, PurchaseOrder::count());

        // Misma OC Interna en otra empresa (SFS) debe ser rechazada
        $this->actingAs($admin)
            ->post('/catalogos/purchases', $this->base('SFS') + ['numero_interno' => 'OCI-GLOBAL-1'])
            ->assertSessionHasErrors('numero_interno');
        $this->assertSame(1, PurchaseOrder::count());
    }

    public function test_oc_externa_si_puede_repetirse_entre_clientes_distintos(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/catalogos/purchases', $this->base('SSMF') + ['numero_interno' => 'OCI-A1', 'numero_externo' => 'PO-COMUN-99'])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post('/catalogos/purchases', $this->base('SFS') + ['numero_interno' => 'OCI-B2', 'numero_externo' => 'PO-COMUN-99'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, PurchaseOrder::where('numero_externo', 'PO-COMUN-99')->count());
    }

    public function test_sin_ningun_numero_de_compra_se_rechaza(): void
    {
        $this->actingAs($this->admin())
            ->post('/catalogos/purchases', $this->base())
            ->assertSessionHasErrors('numero_interno');
    }

    public function test_el_compromiso_no_puede_ser_anterior_a_la_compra(): void
    {
        $this->actingAs($this->admin())
            ->post('/catalogos/purchases', $this->base() + [
                'numero_interno' => 'OCI-DATE-1',
                'numero_externo' => 'EXT-2',
                'fecha_compra' => '2026-11-20',
                'fecha_compromiso' => '2026-11-10',
            ])
            ->assertSessionHasErrors('fecha_compromiso');
    }
}
