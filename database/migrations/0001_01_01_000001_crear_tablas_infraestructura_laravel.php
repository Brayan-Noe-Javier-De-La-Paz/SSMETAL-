<?php

use App\Database\VistasLaravel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
            DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');
            DB::statement(<<<'SQL'
                CREATE OR REPLACE FUNCTION ssmf_unaccent(text)
                RETURNS text
                LANGUAGE sql
                IMMUTABLE PARALLEL SAFE STRICT
                AS $$ SELECT public.unaccent('public.unaccent', $1) $$
            SQL);
        }

        if (! Schema::hasTable('sesiones')) {
            Schema::create('sesiones', function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->foreignId('usuario_id')->nullable()->index('sesiones_usuario_id_indice');
                $table->string('direccion_ip', 45)->nullable();
                $table->text('agente_usuario')->nullable();
                $table->longText('contenido');
                $table->integer('ultima_actividad')->index('sesiones_ultima_actividad_indice');
            });
        }

        if (! Schema::hasTable('tokens_recuperacion_contrasena')) {
            Schema::create('tokens_recuperacion_contrasena', function (Blueprint $table): void {
                $table->string('correo')->primary();
                $table->string('token');
                $table->timestamp('creado_en')->nullable();
            });
        }

        if (! Schema::hasTable('datos_cache')) {
            Schema::create('datos_cache', function (Blueprint $table): void {
                $table->string('clave')->primary();
                $table->mediumText('valor');
                $table->bigInteger('expira_en')->index('datos_cache_expira_en_indice');
            });
        }

        if (! Schema::hasTable('bloqueos_cache')) {
            Schema::create('bloqueos_cache', function (Blueprint $table): void {
                $table->string('clave')->primary();
                $table->string('propietario');
                $table->bigInteger('expira_en')->index('bloqueos_cache_expira_en_indice');
            });
        }

        if (! Schema::hasTable('trabajos_cola')) {
            Schema::create('trabajos_cola', function (Blueprint $table): void {
                $table->id();
                $table->string('cola')->index('trabajos_cola_cola_indice');
                $table->longText('contenido');
                $table->unsignedTinyInteger('intentos');
                $table->unsignedInteger('reservado_en')->nullable();
                $table->unsignedInteger('disponible_en');
                $table->unsignedInteger('creado_en');
            });
        }

        if (! Schema::hasTable('lotes_trabajos')) {
            Schema::create('lotes_trabajos', function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->string('nombre');
                $table->integer('total_trabajos');
                $table->integer('trabajos_pendientes');
                $table->integer('trabajos_fallidos');
                $table->longText('ids_trabajos_fallidos');
                $table->mediumText('opciones')->nullable();
                $table->integer('cancelado_en')->nullable();
                $table->integer('creado_en');
                $table->integer('terminado_en')->nullable();
            });
        }

        if (! Schema::hasTable('trabajos_fallidos')) {
            Schema::create('trabajos_fallidos', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid')->unique('trabajos_fallidos_uuid_unico');
                $table->text('conexion');
                $table->text('cola');
                $table->longText('contenido');
                $table->longText('excepcion');
                $table->timestamp('fallido_en')->useCurrent();
            });
        }

        VistasLaravel::crear();
    }

    public function down(): void
    {
        $grammar = DB::getQueryGrammar();
        foreach (array_keys(VistasLaravel::definiciones()) as $vista) {
            DB::statement('DROP VIEW IF EXISTS '.$grammar->wrap($vista));
        }

        Schema::dropIfExists('trabajos_fallidos');
        Schema::dropIfExists('lotes_trabajos');
        Schema::dropIfExists('trabajos_cola');
        Schema::dropIfExists('bloqueos_cache');
        Schema::dropIfExists('datos_cache');
        Schema::dropIfExists('tokens_recuperacion_contrasena');
        Schema::dropIfExists('sesiones');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS ssmf_unaccent(text)');
        }
    }
};

