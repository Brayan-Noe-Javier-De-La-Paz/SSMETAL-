<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Engineering\AttachmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserDigitalSignatureTest extends TestCase
{
    use RefreshDatabase;

    private function tinyValidPngDataUri(): string
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true,
        );

        return 'data:image/png;base64,'.base64_encode((string) $png);
    }

    public function test_admin_can_save_serve_and_remove_user_digital_signature(): void
    {
        Storage::fake(AttachmentService::DISK);

        $admin = User::create([
            'nombre' => 'Admin Firmas',
            'usuario' => 'admin_sig',
            'contrasena' => 'Clave-segura-2026',
            'perfil' => 'master',
            'activo' => true,
        ]);

        $this->actingAs($admin);

        $this->post(route('users.save'), [
            'nombre' => 'Ing. Firmante',
            'usuario' => 'ing.firmante',
            'perfil' => 'ingenieria',
            'contrasena' => 'Clave-segura-2026',
            'contrasena_confirmation' => 'Clave-segura-2026',
            'activo' => '1',
            'firma_procesada' => $this->tinyValidPngDataUri(),
        ])->assertRedirect(route('users.index'));

        $created = User::where('usuario', 'ing.firmante')->firstOrFail();
        $this->assertTrue($created->hasSignature());
        $this->assertNotNull($created->signatureDataUri());
        $this->assertStringStartsWith('data:image/png;base64,', (string) $created->signatureDataUri());

        $this->get(route('users.signature', $created))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        // Eliminar firma al editar
        $this->post(route('users.save', $created->id), [
            'nombre' => 'Ing. Firmante',
            'usuario' => 'ing.firmante',
            'perfil' => 'ingenieria',
            'activo' => '1',
            'eliminar_firma' => '1',
        ])->assertRedirect(route('users.index'));

        $created->refresh();
        $this->assertFalse($created->hasSignature());
        $this->assertNull($created->firma_ruta);
    }

    public function test_invalid_signature_payload_is_rejected(): void
    {
        Storage::fake(AttachmentService::DISK);

        $admin = User::create([
            'nombre' => 'Admin Firmas',
            'usuario' => 'admin_sig_bad',
            'contrasena' => 'Clave-segura-2026',
            'perfil' => 'master',
            'activo' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('users.save'), [
                'nombre' => 'Usuario Malo',
                'usuario' => 'user.malo',
                'perfil' => 'ventas',
                'contrasena' => 'Clave-segura-2026',
                'contrasena_confirmation' => 'Clave-segura-2026',
                'activo' => '1',
                'firma_procesada' => 'data:image/png;base64,'.base64_encode('esto-no-es-un-png-valido-12345678901234567890123456789012345678901234567890'),
            ])
            ->assertSessionHasErrors('firma_procesada');
    }
}

