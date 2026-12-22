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
                $table->string('codigo', 40)->unique('solicitudes_car_codigo_unico');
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
                $table->index(['pedido_id', 'estado'], 'solicitudes_car_pedido_estado_indice');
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
                $table->index(['entidad_tipo', 'entidad_id'], 'archivos_adjuntos_entidad_indice');
                $table->index(['entidad_tipo', 'entidad_id', 'categoria'], 'archivos_adjuntos_entidad_categoria_indice');
            });
        }

        if (! Schema::hasTable('formatos_validacion')) {
            Schema::create('formatos_validacion', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('formatos_validacion_uuid_unico');
                $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
                $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
                $table->foreignId('orden_trabajo_id')->nullable()->constrained('ordenes_trabajo')->restrictOnDelete();
                $table->string('tipo_formato', 20);
                $table->string('version_formato', 10)->default('C');
                $table->string('fecha_revision', 40)->nullable();
                $table->string('folio', 40);
                $table->date('fecha_inspeccion')->nullable();
                $table->string('estatus', 20)->default('borrador');
                $table->boolean('fuera_de_tolerancia')->default(false);
                $table->jsonb('cotas_fuera_json')->nullable();
                $table->jsonb('datos_json')->nullable();
                $table->text('observaciones')->nullable();
                $table->foreignId('adjunto_firmado_id')->nullable()->constrained('archivos_adjuntos')->nullOnDelete();
                $table->foreignId('creado_por')->nullable()->constrained('usuarios')->restrictOnDelete();
                $table->foreignId('actualizado_por')->nullable()->constrained('usuarios')->restrictOnDelete();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->unique(['empresa_id', 'tipo_formato', 'folio'], 'formatos_validacion_folio_unico');
                $table->index(['pedido_id', 'tipo_formato'], 'formatos_validacion_pedido_tipo_idx');
                $table->index(['orden_trabajo_id', 'tipo_formato'], 'formatos_validacion_ot_tipo_idx');
                $table->index(['tipo_formato', 'estatus'], 'formatos_validacion_tipo_estatus_idx');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS solicitudes_car_un_abierto_por_pedido ON solicitudes_car (pedido_id) WHERE estado = 'abierto'");
            DB::statement('CREATE INDEX IF NOT EXISTS solicitudes_car_codigo_trgm_gin ON solicitudes_car USING GIN (codigo gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS solicitudes_car_motivo_trgm_gin ON solicitudes_car USING GIN (ssmf_unaccent(motivo) gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS archivos_adjuntos_nombre_trgm_gin ON archivos_adjuntos USING GIN (ssmf_unaccent(nombre_original) gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS formatos_validacion_folio_trgm_gin ON formatos_validacion USING GIN (folio gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('formatos_validacion');
        Schema::dropIfExists('archivos_adjuntos');
        Schema::dropIfExists('solicitudes_car');
        Schema::dropIfExists('inspecciones_calidad');
    }
};
