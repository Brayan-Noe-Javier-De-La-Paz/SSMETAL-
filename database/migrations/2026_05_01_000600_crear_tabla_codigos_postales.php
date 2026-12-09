<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codigos_postales', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo_postal', 5);
            $table->string('colonia', 160);
            $table->string('tipo_asentamiento', 60)->nullable();
            $table->string('municipio', 120);
            $table->string('ciudad', 120)->nullable();
            $table->string('estado', 80);
            $table->string('origen', 20)->default('sepomex');
            $table->timestamp('creado_en')->nullable();
            $table->timestamp('actualizado_en')->nullable();

            $table->index('codigo_postal', 'codigos_postales_codigo_postal_indice');
            $table->unique(['codigo_postal', 'colonia', 'municipio'], 'codigos_postales_cp_colonia_municipio_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('codigos_postales');
    }
};

