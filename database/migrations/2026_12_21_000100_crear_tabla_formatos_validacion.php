<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formatos_validacion', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
            $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $table->foreignId('orden_trabajo_id')->nullable()->constrained('ordenes_trabajo')->restrictOnDelete();
            $table->string('tipo_formato', 20); // F-ING-RDM | F-CCL-RDM | F-CCL-LDM | F-CCL-MTL | F-CCL-RRI
            $table->string('version_formato', 10)->default('C');
            $table->string('fecha_revision', 40)->nullable();
            $table->string('folio', 40);
            $table->date('fecha_inspeccion')->nullable();
            $table->string('estatus', 20)->default('borrador'); // borrador | generado | firmado
            $table->boolean('fuera_de_tolerancia')->default(false);
            $table->json('cotas_fuera_json')->nullable();
            $table->json('datos_json')->nullable();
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

    public function down(): void
    {
        Schema::dropIfExists('formatos_validacion');
    }
};

