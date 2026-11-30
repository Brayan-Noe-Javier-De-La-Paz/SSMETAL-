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

    private function base(): array
    {
        $empresa = Company::firstOrCreate(['codigo' => 'SSMF'], ['nombre' => 'SS Metal Foundry']);
        $cliente = Client::create(['nombre' => 'Cliente de prueba']);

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

    public function test_basta_con_el_numero_externo(): void
    {
        $this->actingAs($this->admin())
            ->post('/catalogos/purchases', $this->base() + ['numero_externo' => 'EXT-1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, PurchaseOrder::count());
    }

    public function test_basta_con_el_numero_interno(): void
    {
        $this->actingAs($this->admin())
            ->post('/catalogos/purchases', $this->base() + ['numero_interno' => 'INT-1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, PurchaseOrder::count());
    }

    public function test_sin_ningun_numero_de_compra_se_rechaza(): void
    {
        $this->actingAs($this->admin())
            ->post('/catalogos/purchases', $this->base())
            ->assertSessionHasErrors(['numero_interno', 'numero_externo']);
    }

    public function test_el_compromiso_no_puede_ser_anterior_a_la_compra(): void
    {
        $this->actingAs($this->admin())
            ->post('/catalogos/purchases', $this->base() + [
                'numero_externo' => 'EXT-2',
                'fecha_compra' => '2026-11-20',
                'fecha_compromiso' => '2026-11-10',
            ])
            ->assertSessionHasErrors('fecha_compromiso');
    }
}
