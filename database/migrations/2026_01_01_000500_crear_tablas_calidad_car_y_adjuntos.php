<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inspecciones_calidad')) {
            Schema::create('inspecciones_calidad', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('inspecciones_calidad_uuid_unico');
                $table->foreignId('orden_trabajo_id')->constrained('ordenes_trabajo')->restrictOnDelete();
                $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
                $table->decimal('carbono', 7, 4)->nullable();
                $table->decimal('silicio', 7, 4)->nullable();
                $table->decimal('manganeso', 7, 4)->nullable();
                $table->decimal('fosforo', 7, 4)->nullable();
                $table->decimal('azufre', 7, 4)->nullable();
                $table->boolean('porosidad')->default(false);
                $table->string('dictamen', 30);
                $table->text('observaciones')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['orden_trabajo_id', 'dictamen'], 'inspecciones_calidad_ot_dictamen_indice');
                $table->index(['dictamen', 'creado_en'], 'inspecciones_calidad_dictamen_creado_indice');
            });
        }

        if (! Schema::hasTable('solicitudes_car')) {
            Schema::create('solicitudes_car', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('solicitudes_car_uuid_unico');
                $table->string('codigo', 40)->unique();
                $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
                $table->unsignedTinyInteger('numero_ciclo')->default(1);
                $table->string('tipo', 10)->default('CAR');
                $table->string('categoria_origen', 30)->default('fabricacion_interna');
                $table->string('proveedor_externo', 160)->nullable();
                $table->string('origen', 30)->default('liberacion_modelo');
                $table->string('estado', 20)->default('abierto');
                $table->text('motivo');
                $table->text('accion_requerida')->nullable();
                $table->text('solucion_aplicada')->nullable();
                $table->foreignId('creado_por')->constrained('usuarios')->restrictOnDelete();
                $table->foreignId('atendido_por')->nullable()->constrained('usuarios')->restrictOnDelete();
                $table->foreignId('cerrado_por')->nullable()->constrained('usuarios')->restrictOnDelete();
                $table->timestamp('atendido_en')->nullable();
                $table->timestamp('cerrado_en')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['pedido_id', 'estado']);
                $table->index(['tipo', 'estado'], 'solicitudes_car_tipo_estado_indice');
                $table->index(['estado', 'origen'], 'solicitudes_car_estado_origen_indice');
            });

            if (DB::getDriverName() === 'pgsql') {
                DB::statement("ALTER TABLE solicitudes_car ADD CONSTRAINT solicitudes_car_scar_requiere_proveedor CHECK (tipo <> 'SCAR' OR (proveedor_externo IS NOT NULL AND length(trim(proveedor_externo)) > 0))");
            }
        }

        if (! Schema::hasTable('archivos_adjuntos')) {
            Schema::create('archivos_adjuntos', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('archivos_adjuntos_uuid_unico');
                $table->string('entidad_tipo', 60);
                $table->unsignedBigInteger('entidad_id');
                $table->foreignId('subido_por')->constrained('usuarios')->restrictOnDelete();
                $table->string('categoria', 30)->default('plano');
                $table->string('nombre_original', 255);
                $table->string('ruta_storage', 255);
                $table->string('extension', 15);
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('tamano_bytes')->default(0);
                $table->text('notas')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['entidad_tipo', 'entidad_id']);
                $table->index(['entidad_tipo', 'entidad_id', 'categoria'], 'archivos_adjuntos_entidad_categoria_indice');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS solicitudes_car_un_abierto_por_pedido ON solicitudes_car (pedido_id) WHERE estado = 'abierto'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_adjuntos');
        Schema::dropIfExists('solicitudes_car');
        Schema::dropIfExists('inspecciones_calidad');
    }
};

