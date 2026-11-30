<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'foundry:admin {usuario?} {--nombre=Administrador}';

    protected $descripcion = 'Crea el primer administrador; solicita la contraseña sin mostrarla.';

    public function handle(): int
    {
        $usuario = mb_strtolower(
            trim((string) ($this->argument('usuario') ?: $this->ask('Usuario del administrador'))),
        );
        if (User::where('usuario', $usuario)->exists()) {
            $this->error('El usuario ya existe. No se modificó.');

            return self::FAILURE;
        }
        $contrasena = $this->secret('Contraseña (mínimo 12 caracteres)');
        $validator = Validator::make(compact('usuario', 'contrasena'), [
            'usuario' => ['required', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/'],
            'contrasena' => 'required|string|min:12',
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        User::create([
            'nombre' => $this->option('nombre'),
            'usuario' => $usuario,
            'contrasena' => $contrasena,
            'perfil' => 'administrador',
            'activo' => true,
        ]);
        $this->info('Administrador creado.');

        return self::SUCCESS;
    }
}
