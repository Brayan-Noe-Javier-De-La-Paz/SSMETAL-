<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ordenes_compra')) {
            Schema::create('ordenes_compra', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('ordenes_compra_uuid_unico');
                $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
                $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
                $table->string('numero_interno')->nullable();
                $table->string('numero_externo')->nullable();
                $table->date('fecha_compra')->nullable();
                $table->date('fecha_compromiso')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->unique('numero_interno', 'ordenes_compra_numero_interno_unico');
                $table->index(['empresa_id', 'numero_externo'], 'ordenes_compra_empresa_id_numero_externo_indice');
                $table->index(['empresa_id', 'fecha_compromiso'], 'ordenes_compra_empresa_compromiso_indice');
                $table->index('fecha_compromiso', 'ordenes_compra_fecha_compromiso_indice');
                $table->index('numero_externo', 'ordenes_compra_numero_externo_indice');
            });
        }

        if (! Schema::hasTable('pedidos')) {
            Schema::create('pedidos', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('pedidos_uuid_unico');
                $table->string('codigo')->unique('pedidos_codigo_unico');
                $table->string('clave_origen')->nullable()->unique('pedidos_clave_origen_unico');
                $table->foreignId('orden_compra_id')->constrained('ordenes_compra')->restrictOnDelete();
                $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
                $table->foreignId('material_id')->constrained('materiales')->restrictOnDelete();
                $table->foreignId('nivel_fundicion_id')->nullable()->constrained('niveles_fundicion')->restrictOnDelete();
                $table->foreignId('estado_proceso_id')->constrained('estados_proceso')->restrictOnDelete();
                $table->foreignId('modelo_almacen_id')->nullable()->constrained('modelos_almacen')->restrictOnDelete();
                $table->foreignId('pedido_padre_id')->nullable()->constrained('pedidos')->restrictOnDelete();
                $table->string('tipo_pedido', 20)->default('fundicion');
                $table->string('flujo_entrada', 20)->default('con_modelo');
                $table->string('ruta_flujo', 30)->default('completa');
                $table->boolean('es_proyecto_nuevo')->default(false);
                $table->unsignedInteger('cantidad');
                $table->unsignedInteger('cantidad_pendiente')->default(0);
                $table->decimal('peso_unitario_kg', 12, 3);
                $table->decimal('peso_por_fundir_kg', 14, 3);
                $table->boolean('requiere_maquinado')->default(false);
                $table->boolean('maquinado_confirmado')->nullable();
                $table->boolean('modelo_recibido')->default(true);
                $table->string('dibujo_estado', 30)->default('pendiente');
                $table->timestamp('dibujo_acreditado_en')->nullable();
                $table->foreignId('dibujo_acreditado_por')->nullable()->constrained('usuarios')->restrictOnDelete();
                $table->string('modelo_estado', 30)->default('pendiente');
                $table->string('modelo_origen', 20)->nullable();
                $table->timestamp('modelo_acreditado_en')->nullable();
                $table->timestamp('modelo_ingenieria_liberado_en')->nullable();
                $table->foreignId('modelo_ingenieria_liberado_por')->nullable()->constrained('usuarios')->restrictOnDelete();
                $table->string('modelo_ingenieria_notas', 500)->nullable();
                $table->unsignedSmallInteger('anio_programacion')->nullable();
                $table->unsignedTinyInteger('semana_programacion')->nullable();
                $table->date('inicio_programacion')->nullable();
                $table->date('fin_programacion')->nullable();
                $table->text('observaciones')->nullable();
                $table->string('tipo_pago', 40)->nullable();
                $table->decimal('monto_total', 12, 2)->nullable();
                $table->decimal('monto_anticipo', 12, 2)->nullable();
                $table->decimal('saldo_pendiente', 12, 2)->nullable();
                $table->date('fecha_proximo_pago')->nullable();
                $table->string('bloqueo_motivo', 140)->nullable();
                $table->timestamp('bloqueo_desde')->nullable();
                $table->text('medidas_bosquejo')->nullable();
                $table->text('acreditacion_visual_notas')->nullable();
                $table->text('excepcion_evidencia_motivo')->nullable();
                $table->foreignId('excepcion_evidencia_usuario_id')->nullable()->constrained('usuarios')->restrictOnDelete();
                $table->timestamp('excepcion_evidencia_en')->nullable();
                $table->jsonb('hoja_proceso_datos')->nullable();
                $table->timestamp('hoja_proceso_generada_en')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['tipo_pedido', 'inicio_programacion'], 'pedidos_tipo_pedido_inicio_programacion_indice');
                $table->index(['estado_proceso_id', 'fin_programacion'], 'pedidos_estado_proceso_id_fin_programacion_indice');
                $table->index(['tipo_pedido', 'modelo_recibido'], 'pedidos_tipo_modelo_recibido_indice');
                $table->index(['flujo_entrada', 'ruta_flujo'], 'pedidos_flujo_ruta_indice');
                $table->index(['dibujo_estado', 'modelo_estado'], 'pedidos_flujo_modelo_indice');
                $table->index('cantidad_pendiente', 'pedidos_cantidad_pendiente_indice');
                $table->index(['cantidad_pendiente', 'inicio_programacion'], 'pedidos_pendiente_inicio_indice');
                $table->index(['pedido_padre_id', 'actualizado_en'], 'pedidos_padre_actualizado_indice');
                $table->index(['pedido_padre_id', 'modelo_estado', 'actualizado_en'], 'pedidos_padre_modelo_actualizado_indice');
                $table->index(['anio_programacion', 'semana_programacion'], 'pedidos_anio_semana_indice');
                $table->index(['requiere_maquinado', 'maquinado_confirmado'], 'pedidos_maquinado_indice');
                $table->index('fecha_proximo_pago', 'pedidos_fecha_proximo_pago_indice');
                $table->index('creado_en', 'pedidos_creado_en_indice');
            });

            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE pedidos ADD CONSTRAINT pedidos_cantidades_pesos_no_negativos CHECK (cantidad > 0 AND cantidad_pendiente >= 0 AND peso_unitario_kg >= 0 AND peso_por_fundir_kg >= 0)');
            }
        }

        if (! Schema::hasTable('checklist_procesos')) {
            Schema::create('checklist_procesos', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('checklist_procesos_uuid_unico');
                $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
                $table->unsignedTinyInteger('numero');
                $table->string('codigo_etapa', 40);
                $table->string('nombre', 120);
                $table->string('area', 30);
                $table->string('estado', 20)->default('pendiente');
                $table->foreignId('responsable_id')->nullable()->constrained('usuarios')->restrictOnDelete();
                $table->timestamp('completado_en')->nullable();
                $table->text('notas')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->unique(['pedido_id', 'numero'], 'checklist_procesos_pedido_numero_unico');
                $table->index(['area', 'estado'], 'checklist_procesos_area_estado_indice');
                $table->index(['codigo_etapa', 'estado'], 'checklist_procesos_etapa_estado_indice');
                $table->index(['numero', 'estado', 'pedido_id'], 'checklist_procesos_numero_estado_pedido_indice');
                $table->index(['pedido_id', 'numero', 'estado'], 'checklist_procesos_pedido_numero_estado_indice');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS pedidos_hoja_proceso_gin ON pedidos USING GIN (hoja_proceso_datos)');
            DB::statement('CREATE INDEX IF NOT EXISTS ordenes_compra_interno_trgm_gin ON ordenes_compra USING GIN (numero_interno gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS ordenes_compra_externo_trgm_gin ON ordenes_compra USING GIN (numero_externo gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS pedidos_codigo_trgm_gin ON pedidos USING GIN (codigo gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_procesos');
        Schema::dropIfExists('pedidos');
        Schema::dropIfExists('ordenes_compra');
    }
};
