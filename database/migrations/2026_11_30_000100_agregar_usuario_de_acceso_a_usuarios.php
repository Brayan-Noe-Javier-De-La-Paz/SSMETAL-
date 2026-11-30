<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', fn (Blueprint $t) => $t->string('usuario', 50)->nullable()->after('nombre'));

        // Los usuarios existentes conservan su acceso: el nombre de usuario sale de la parte local del correo.
        $usados = [];
        foreach (
            DB::table('usuarios')
                ->orderBy('id')
                ->get(['id', 'correo']) as $fila
        ) {
            $base = Str::slug(Str::before((string) $fila->correo, '@'), '.') ?: 'usuario';
            $base = mb_substr($base, 0, 44);
            $nombre = $base;
            for ($n = 2; in_array($nombre, $usados, true); $n++) {
                $nombre = $base.$n;
            }
            $usados[] = $nombre;
            DB::table('usuarios')
                ->where('id', $fila->id)
                ->update(['usuario' => $nombre]);
        }

        Schema::table('usuarios', function (Blueprint $t) {
            $t->string('usuario', 50)->nullable(false)->change();
            $t->unique('usuario', 'usuarios_usuario_unico');
            $t->string('correo')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('usuarios')
            ->whereNull('correo')
            ->update(['correo' => DB::raw("CONCAT(usuario, '@ssmetal.local')")]);
        Schema::table('usuarios', function (Blueprint $t) {
            $t->string('correo')->nullable(false)->change();
            $t->dropUnique('usuarios_usuario_unico');
            $t->dropColumn('usuario');
        });
    }
};
