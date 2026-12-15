<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('especificaciones_material', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('material_id')->constrained('materiales')->restrictOnDelete();
            $table->unsignedSmallInteger('numero_version')->default(1);
            $table->string('codigo_documento', 60)->default('F-CCL-EST');
            $table->string('version_documento', 20)->default('B');
            $table->string('fecha_revision', 80)->nullable();
            $table->string('grupo', 160)->nullable();
            $table->string('norma', 160)->nullable();
            $table->string('grado', 160)->nullable();
            $table->json('composicion_quimica')->nullable();
            $table->json('propiedades_mecanicas')->nullable();
            $table->text('tratamiento_termico')->nullable();
            $table->text('soldadura')->nullable();
            $table->text('pruebas_ndt')->nullable();
            $table->text('identificacion')->nullable();
            $table->string('estado', 20)->default('pendiente'); // pendiente | autorizada | obsoleta
            $table->string('motivo_cambio', 500)->nullable();
            $table->foreignId('creado_por')->nullable()->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('autorizado_por')->nullable()->constrained('usuarios')->restrictOnDelete();
            $table->timestamp('autorizado_en')->nullable();
            $table->timestamp('creado_en')->nullable();
            $table->timestamp('actualizado_en')->nullable();

            $table->unique(['material_id', 'numero_version'], 'especificaciones_material_version_unica');
            $table->index(['material_id', 'estado'], 'especificaciones_material_estado_indice');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('especificaciones_material');
    }
};

