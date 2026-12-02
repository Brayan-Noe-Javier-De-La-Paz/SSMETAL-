<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('materiales', function (Blueprint $table) {
            $table->string('tipo', 20)->default('fundicion')->index();
        });

        $modelMaterials = [
            'Madera' => 'Material para fabricación de modelos en madera',
            'Aluminio (Modelo)' => 'Modelo metálico en aluminio',
            'Resina / Poliuretano' => 'Modelo en resina o poliuretano de alta durabilidad',
        ];
        $now = now();
        foreach ($modelMaterials as $name => $desc) {
            $exists = DB::table('materiales')->where('nombre', $name)->exists();
            if (!$exists) {
                DB::table('materiales')->insert([
                    'nombre' => $name,
                    'descripcion' => $desc,
                    'tipo' => 'modelo',
                    'creado_en' => $now,
                    'actualizado_en' => $now,
                ]);
            } else {
                DB::table('materiales')->where('nombre', $name)->update([
                    'tipo' => 'modelo',
                    'actualizado_en' => $now,
                ]);
            }
        }

        Schema::table('productos', function (Blueprint $table) {
            $table->string('codigo_cliente', 120)->nullable();
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('ruta_flujo', 30)->default('completa');
            $table->foreignId('pedido_padre_id')->nullable()->constrained('pedidos')->restrictOnDelete();
            $table->foreignId('excepcion_evidencia_usuario_id')->nullable()->constrained('usuarios')->restrictOnDelete();
            $table->timestamp('excepcion_evidencia_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('excepcion_evidencia_usuario_id');
            $table->dropConstrainedForeignId('pedido_padre_id');
            $table->dropColumn(['ruta_flujo', 'excepcion_evidencia_en']);
        });

        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('codigo_cliente');
        });

        Schema::table('materiales', function (Blueprint $table) {
            $table->dropIndex(['tipo']);
            $table->dropColumn('tipo');
        });
    }
};

