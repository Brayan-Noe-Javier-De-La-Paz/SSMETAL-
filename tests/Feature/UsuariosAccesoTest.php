<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class UsuariosAccesoTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_admin_crea_usuario_sin_correo_y_este_inicia_sesion_con_su_usuario(): void
    {
        $this->actingAs($this->admin())
            ->post('/usuarios', [
                'nombre' => 'Juan PÃ©rez',
                'usuario' => 'JPerez',
                'correo' => '',
                'perfil' => 'operador',
                'contrasena' => 'Otra-clave-segura-1',
                'contrasena_confirmation' => 'Otra-clave-segura-1',
                'activo' => '1',
            ])
            ->assertSessionHasNoErrors();

        $u = User::where('usuario', 'jperez')->firstOrFail();
        $this->assertNull($u->correo);
        Auth::logout();

        $this->post('/login', ['usuario' => 'JPerez', 'contrasena' => 'Otra-clave-segura-1'])->assertRedirect(
            '/backlog',
        );
        $this->assertAuthenticatedAs($u);
    }

    public function test_varios_usuarios_sin_correo_conviven_y_el_usuario_es_unico(): void
    {
        $admin = $this->admin();
        foreach (['ana', 'luis'] as $nombre) {
            $this->actingAs($admin)
                ->post('/usuarios', [
                    'nombre' => $nombre,
                    'usuario' => $nombre,
                    'perfil' => 'consulta',
                    'contrasena' => 'Clave-larga-segura-1',
                    'contrasena_confirmation' => 'Clave-larga-segura-1',
                    'activo' => '1',
                ])
                ->assertSessionHasNoErrors();
        }
        $this->assertSame(3, User::whereNull('correo')->count());
        $this->actingAs($admin)
            ->post('/usuarios', [
                'nombre' => 'X',
                'usuario' => 'ANA',
                'perfil' => 'consulta',
                'contrasena' => 'Clave-larga-segura-1',
                'contrasena_confirmation' => 'Clave-larga-segura-1',
            ])
            ->assertSessionHasErrors('usuario');
    }

    public function test_usuario_con_espacios_o_caracteres_invalidos_se_rechaza(): void
    {
        $this->actingAs($this->admin())
            ->post('/usuarios', [
                'nombre' => 'X',
                'usuario' => 'juan perez',
                'perfil' => 'consulta',
                'contrasena' => 'Clave-larga-segura-1',
                'contrasena_confirmation' => 'Clave-larga-segura-1',
            ])
            ->assertSessionHasErrors('usuario');
    }

    public function test_usuario_inactivo_o_contrasena_incorrecta_no_entran(): void
    {
        User::create([
            'nombre' => 'Baja',
            'usuario' => 'baja',
            'contrasena' => 'Clave-larga-segura-1',
            'perfil' => 'consulta',
            'activo' => false,
        ]);
        $this->post('/login', ['usuario' => 'baja', 'contrasena' => 'Clave-larga-segura-1'])->assertSessionHasErrors(
            'usuario',
        );
        $this->assertGuest();
    }

    public function test_tambien_se_acepta_el_correo_registrado_al_iniciar_sesion(): void
    {
        User::create([
            'nombre' => 'Con correo',
            'usuario' => 'concorreo',
            'correo' => 'c@ssmetal.local',
            'contrasena' => 'Clave-larga-segura-1',
            'perfil' => 'consulta',
            'activo' => true,
        ]);
        $this->post('/login', ['usuario' => 'c@ssmetal.local', 'contrasena' => 'Clave-larga-segura-1'])->assertRedirect(
            '/backlog',
        );
    }
}
