<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clientes')) {
            Schema::create('clientes', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('clientes_uuid_unico');
                $table->string('nombre')->unique('clientes_nombre_unico');
                $table->string('razon_social', 255)->nullable();
                $table->string('rfc')->nullable();
                $table->string('correo')->nullable();
                $table->string('telefono', 40)->nullable();
                $table->string('contacto_nombre', 180)->nullable();
                $table->string('contacto_puesto', 120)->nullable();
                $table->string('direccion_fiscal', 500)->nullable();
                $table->string('direccion_entrega', 500)->nullable();
                $table->string('ciudad_estado', 160)->nullable();
                $table->string('condiciones_pago', 120)->nullable();
                $table->text('notas')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index('rfc', 'clientes_rfc_indice');
                $table->index('razon_social', 'clientes_razon_social_indice');
                $table->index('ciudad_estado', 'clientes_ciudad_estado_indice');
            });
        }

        if (! Schema::hasTable('materiales')) {
            Schema::create('materiales', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('materiales_uuid_unico');
                $table->string('nombre')->unique('materiales_nombre_unico');
                $table->text('descripcion')->nullable();
                $table->string('tipo', 20)->default('fundicion')->index();
                $table->string('familia_carga', 60)->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['tipo', 'familia_carga'], 'materiales_tipo_familia_indice');
            });
        }

        if (! Schema::hasTable('niveles_fundicion')) {
            Schema::create('niveles_fundicion', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('niveles_fundicion_uuid_unico');
                $table->unsignedTinyInteger('nivel');
                $table->string('nombre');
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->unique(['nivel', 'nombre'], 'niveles_fundicion_nivel_nombre_unico');
            });
        }

        if (! Schema::hasTable('estados_proceso')) {
            Schema::create('estados_proceso', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('estados_proceso_uuid_unico');
                $table->string('codigo')->unique('estados_proceso_codigo_unico');
                $table->string('nombre');
                $table->unsignedSmallInteger('posicion')->default(0);
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index('posicion', 'estados_proceso_posicion_indice');
            });
        }

        if (! Schema::hasTable('productos')) {
            Schema::create('productos', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('productos_uuid_unico');
                $table->string('codigo_interno')->index('productos_codigo_interno_indice');
                $table->string('codigo_cliente', 120)->nullable();
                $table->string('nombre', 500);
                $table->foreignId('material_id')->constrained('materiales')->restrictOnDelete();
                $table->decimal('peso_unitario_kg', 12, 3)->default(0);
                $table->boolean('requiere_maquinado')->default(false);
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->unique(['codigo_interno', 'nombre', 'material_id'], 'productos_codigo_interno_nombre_material_id_unico');
                $table->index('codigo_cliente', 'productos_codigo_cliente_indice');
                $table->index('nombre', 'productos_nombre_indice');
            });
        }

        if (! Schema::hasTable('hornos')) {
            Schema::create('hornos', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('hornos_uuid_unico');
                $table->string('nombre')->unique('hornos_nombre_unico');
                $table->decimal('capacidad_kg', 12, 3);
                $table->string('estado', 30)->default('disponible');
                $table->unsignedInteger('temperatura_actual')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index('estado', 'hornos_estado_indice');
            });
        }

        if (! Schema::hasTable('modelos_almacen')) {
            Schema::create('modelos_almacen', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('modelos_almacen_uuid_unico');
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
                $table->index('nombre', 'modelos_almacen_nombre_indice');
                $table->index('estado', 'modelos_almacen_estado_indice');
                $table->index(['zona', 'estante', 'repisa'], 'modelos_almacen_ubicacion_indice');
            });
        }

        if (! Schema::hasTable('movimientos_modelos')) {
            Schema::create('movimientos_modelos', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('movimientos_modelos_uuid_unico');
                $table->foreignId('modelo_id')->constrained('modelos_almacen')->restrictOnDelete();
                $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
                $table->string('tipo', 30);
                $table->string('ubicacion_anterior', 160)->nullable();
                $table->string('ubicacion_nueva', 160)->nullable();
                $table->text('notas')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['modelo_id', 'creado_en'], 'movimientos_modelos_modelo_creado_indice');
                $table->index('tipo', 'movimientos_modelos_tipo_indice');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS clientes_nombre_trgm_gin ON clientes USING GIN (nombre gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS productos_nombre_trgm_gin ON productos USING GIN (nombre gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS materiales_nombre_trgm_gin ON materiales USING GIN (nombre gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS modelos_almacen_nombre_trgm_gin ON modelos_almacen USING GIN (nombre gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_modelos');
        Schema::dropIfExists('modelos_almacen');
        Schema::dropIfExists('hornos');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('estados_proceso');
        Schema::dropIfExists('niveles_fundicion');
        Schema::dropIfExists('materiales');
        Schema::dropIfExists('clientes');
    }
};

