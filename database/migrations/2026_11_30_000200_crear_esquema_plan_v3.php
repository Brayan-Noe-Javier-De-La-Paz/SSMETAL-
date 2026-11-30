<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->boolean('modo_piso')->default(false);
        });

        Schema::create('modelos_almacen', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_interno', 60)->unique();
            $table->string('nombre', 180);
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->restrictOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained('productos')->restrictOnDelete();
            $table->string('propiedad', 20)->default('cliente');
            $table->string('estado', 30)->default('en_resguardo');
            $table->string('estante', 40)->nullable();
            $table->string('repisa', 40)->nullable();
            $table->string('zona', 60)->nullable();
            $table->text('descripcion_ubicacion')->nullable();
            $table->text('notas')->nullable();
            $table->timestamp('creado_en')->nullable();
            $table->timestamp('actualizado_en')->nullable();
        });

        Schema::create('movimientos_modelos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modelo_id')->constrained('modelos_almacen')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $table->string('tipo', 30);
            $table->string('ubicacion_anterior', 160)->nullable();
            $table->string('ubicacion_nueva', 160)->nullable();
            $table->text('notas')->nullable();
            $table->timestamp('creado_en')->nullable();
            $table->timestamp('actualizado_en')->nullable();
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreignId('modelo_almacen_id')->nullable()->constrained('modelos_almacen')->restrictOnDelete();
            $table->string('flujo_entrada', 20)->default('con_modelo');
            $table->boolean('maquinado_confirmado')->nullable();
        });

        Schema::create('fusiones', function (Blueprint $table) {
            $table->id();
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
        });

        Schema::create('fusion_hornos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fusion_id')->constrained('fusiones')->cascadeOnDelete();
            $table->foreignId('horno_id')->constrained('hornos')->restrictOnDelete();
            $table->decimal('capacidad_kg', 12, 3);
            $table->timestamp('creado_en')->nullable();
            $table->timestamp('actualizado_en')->nullable();

            $table->unique(['fusion_id', 'horno_id']);
        });

        Schema::create('fusion_partidas', function (Blueprint $table) {
            $table->id();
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
        });

        Schema::create('checklist_procesos', function (Blueprint $table) {
            $table->id();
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

            $table->unique(['pedido_id', 'numero']);
        });

        Schema::create('archivos_adjuntos', function (Blueprint $table) {
            $table->id();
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
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_adjuntos');
        Schema::dropIfExists('checklist_procesos');
        Schema::dropIfExists('fusion_partidas');
        Schema::dropIfExists('fusion_hornos');
        Schema::dropIfExists('fusiones');

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('modelo_almacen_id');
            $table->dropColumn(['flujo_entrada', 'maquinado_confirmado']);
        });

        Schema::dropIfExists('movimientos_modelos');
        Schema::dropIfExists('modelos_almacen');

        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('modo_piso');
        });
    }
};
