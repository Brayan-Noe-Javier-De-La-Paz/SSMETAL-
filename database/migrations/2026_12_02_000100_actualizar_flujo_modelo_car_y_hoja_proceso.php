<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_car', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $table->unsignedTinyInteger('numero_ciclo')->default(1);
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

            $table->index(['pedido_id', 'estado']);
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->text('medidas_bosquejo')->nullable();
            $table->text('acreditacion_visual_notas')->nullable();
            $table->text('excepcion_evidencia_motivo')->nullable();
            $table->json('hoja_proceso_datos')->nullable();
            $table->timestamp('hoja_proceso_generada_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn([
                'medidas_bosquejo',
                'acreditacion_visual_notas',
                'excepcion_evidencia_motivo',
                'hoja_proceso_datos',
                'hoja_proceso_generada_en',
            ]);
        });

        Schema::dropIfExists('solicitudes_car');
    }
};

