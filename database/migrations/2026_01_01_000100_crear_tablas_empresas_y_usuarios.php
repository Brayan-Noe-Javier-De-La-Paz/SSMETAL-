<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('empresas')) {
            Schema::create('empresas', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('empresas_uuid_unico');
                $table->string('codigo', 10)->unique('empresas_codigo_unico');
                $table->string('nombre');
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
            });
        }

        if (! Schema::hasTable('usuarios')) {
            Schema::create('usuarios', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('usuarios_uuid_unico');
                $table->string('titulo', 15)->nullable();
                $table->string('nombres', 120)->nullable();
                $table->string('apellido_paterno', 80)->nullable();
                $table->string('apellido_materno', 80)->nullable();
                $table->string('puesto', 120)->nullable();
                $table->string('nombre');
                $table->string('usuario', 50)->unique('usuarios_usuario_unico');
                $table->string('correo')->nullable()->unique('usuarios_correo_unico');
                $table->timestamp('correo_verificado_en')->nullable();
                $table->string('contrasena');
                $table->string('token_recordar', 100)->nullable();
                $table->foreignId('empresa_id')->nullable()->constrained('empresas')->restrictOnDelete();
                $table->string('perfil', 20)->default('consulta');
                $table->boolean('activo')->default(true);
                $table->string('firma_ruta', 255)->nullable();
                $table->boolean('modo_piso')->default(false);
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['perfil', 'activo'], 'usuarios_perfil_activo_indice');
                $table->index('nombre', 'usuarios_nombre_indice');
            });
        }

        if (! Schema::hasTable('consecutivos_documentos')) {
            Schema::create('consecutivos_documentos', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
                $table->string('serie', 20);
                $table->unsignedSmallInteger('anio');
                $table->unsignedBigInteger('ultimo_numero')->default(0);
                $table->unique(['empresa_id', 'serie', 'anio'], 'consecutivos_documentos_empresa_id_serie_anio_unico');
            });
        }

        if (! Schema::hasTable('bitacora_sistema')) {
            Schema::create('bitacora_sistema', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique('bitacora_sistema_uuid_unico');
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->restrictOnDelete();
                $table->string('accion');
                $table->string('entidad');
                $table->unsignedBigInteger('entidad_id')->nullable();
                $table->jsonb('detalles')->nullable();
                $table->timestamp('creado_en')->nullable();
                $table->timestamp('actualizado_en')->nullable();
                $table->index(['entidad', 'entidad_id'], 'bitacora_sistema_entidad_id_indice');
                $table->index(['entidad', 'creado_en'], 'bitacora_sistema_entidad_creado_en_indice');
                $table->index('accion', 'bitacora_sistema_accion_indice');
                $table->index('creado_en', 'bitacora_sistema_creado_en_indice');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS bitacora_sistema_detalles_gin ON bitacora_sistema USING GIN (detalles)');
            DB::statement('CREATE INDEX IF NOT EXISTS bitacora_sistema_accion_trgm_gin ON bitacora_sistema USING GIN (accion gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS bitacora_sistema_entidad_trgm_gin ON bitacora_sistema USING GIN (entidad gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS usuarios_nombre_trgm_gin ON usuarios USING GIN (ssmf_unaccent(nombre) gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS usuarios_usuario_trgm_gin ON usuarios USING GIN (usuario gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora_sistema');
        Schema::dropIfExists('consecutivos_documentos');
        Schema::dropIfExists('usuarios');
        Schema::dropIfExists('empresas');
    }
};
