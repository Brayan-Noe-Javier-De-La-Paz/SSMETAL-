<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ordenes_trabajo')) {
            Schema::create('ordenes_trabajo', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('ordenes_trabajo_uuid_unico');
                $table->string('codigo')->unique('ordenes_trabajo_codigo_unico');
                $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
                $table->foreignId('horno_id')->nullable()->constrained('hornos')->restrictOnDelete();
                $table->foreignId('creado_por')->constrained('usuarios')->restrictOnDelete();
                $table->string('tipo', 20);
                $table->string('estado', 30)->default('en_proceso');
                $table->unsignedTinyInteger('avance')->default(0);
                $table->string('fase')->default('Carga inicial');
                $table->decimal('peso_kg', 14, 3);
                $table->unsignedInteger('cantidad')->nullable();
                $table->unsignedInteger('minutos_estimados')->default(180);
                $table->timestamp('iniciado_en')->nullable();
                $table->timestamp('terminado_en')->nullable();
                $table->boolean('terminado_a_tiempo')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['estado', 'tipo'], 'ordenes_trabajo_estado_tipo_indice');
                $table->index(['estado', 'terminado_en'], 'ordenes_trabajo_estado_terminado_indice');
                $table->index(['pedido_id', 'estado'], 'ordenes_trabajo_pedido_estado_indice');
                $table->index('terminado_en', 'ordenes_trabajo_terminado_en_indice');
            });

            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE ordenes_trabajo ADD CONSTRAINT ordenes_trabajo_avance_valido CHECK (avance BETWEEN 0 AND 100)');
            }
        }

        if (! Schema::hasTable('historial_ordenes_trabajo')) {
            Schema::create('historial_ordenes_trabajo', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('historial_ordenes_trabajo_uuid_unico');
                $table->foreignId('orden_trabajo_id')->constrained('ordenes_trabajo')->restrictOnDelete();
                $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
                $table->unsignedTinyInteger('avance');
                $table->string('fase');
                $table->text('observaciones')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['orden_trabajo_id', 'creado_en'], 'historial_ot_orden_creado_indice');
            });
        }

        if (! Schema::hasTable('fusiones')) {
            Schema::create('fusiones', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('fusiones_uuid_unico');
                $table->string('codigo', 40)->unique();
                $table->foreignId('material_id')->constrained('materiales')->restrictOnDelete();
                $table->foreignId('creado_por')->constrained('usuarios')->restrictOnDelete();
                $table->date('fecha');
                $table->string('hora_inicio', 5);
                $table->string('hora_fin', 5);
                $table->string('franja', 15)->default('verde');
                $table->string('estado', 20)->default('programada');
                $table->decimal('capacidad_total_kg', 14, 3)->default(0);
                $table->decimal('peso_asignado_kg', 14, 3)->default(0);
                $table->boolean('alerta_subcarga')->default(false);
                $table->text('motivo_excepcion')->nullable();
                $table->text('notas')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['fecha', 'estado']);
                $table->index(['fecha', 'franja'], 'fusiones_fecha_franja_indice');
            });
        }

        if (! Schema::hasTable('fusion_hornos')) {
            Schema::create('fusion_hornos', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('fusion_id')->constrained('fusiones')->cascadeOnDelete();
                $table->foreignId('horno_id')->constrained('hornos')->restrictOnDelete();
                $table->decimal('capacidad_kg', 12, 3);
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->unique(['fusion_id', 'horno_id']);
            });
        }

        if (! Schema::hasTable('fusion_partidas')) {
            Schema::create('fusion_partidas', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('fusion_partidas_uuid_unico');
                $table->foreignId('fusion_id')->constrained('fusiones')->cascadeOnDelete();
                $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
                $table->foreignId('orden_trabajo_id')->nullable()->constrained('ordenes_trabajo')->restrictOnDelete();
                $table->unsignedInteger('piezas_programadas')->default(1);
                $table->unsignedInteger('piezas_moldeadas')->default(0);
                $table->unsignedInteger('piezas_vaciadas')->default(0);
                $table->decimal('peso_unitario_kg', 12, 3)->default(0);
                $table->decimal('peso_total_kg', 14, 3)->default(0);
                $table->date('fecha_moldeo')->nullable();
                $table->boolean('alerta_mismo_dia')->default(false);
                $table->text('motivo_mismo_dia')->nullable();
                $table->timestamp('moldeado_en')->nullable();
                $table->timestamp('vaciado_en')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['pedido_id', 'fusion_id'], 'fusion_partidas_pedido_fusion_indice');
                $table->index('fecha_moldeo', 'fusion_partidas_fecha_moldeo_indice');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS ordenes_trabajo_una_activa_por_pedido_horno ON ordenes_trabajo (pedido_id, horno_id) WHERE estado = 'en_proceso' AND horno_id IS NOT NULL");
            DB::statement('CREATE INDEX IF NOT EXISTS ordenes_trabajo_codigo_trgm_gin ON ordenes_trabajo USING GIN (codigo gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS fusiones_codigo_trgm_gin ON fusiones USING GIN (codigo gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fusion_partidas');
        Schema::dropIfExists('fusion_hornos');
        Schema::dropIfExists('fusiones');
        Schema::dropIfExists('historial_ordenes_trabajo');
        Schema::dropIfExists('ordenes_trabajo');
    }
};

