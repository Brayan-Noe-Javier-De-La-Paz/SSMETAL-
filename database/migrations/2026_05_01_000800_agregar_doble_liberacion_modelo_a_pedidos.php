<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table): void {
            $table->boolean('es_proyecto_nuevo')->default(false)->after('ruta_flujo');
            $table->timestamp('modelo_ingenieria_liberado_en')->nullable()->after('modelo_acreditado_en');
            $table->foreignId('modelo_ingenieria_liberado_por')
                ->nullable()
                ->after('modelo_ingenieria_liberado_en')
                ->constrained('usuarios')
                ->restrictOnDelete();
            $table->string('modelo_ingenieria_notas', 500)->nullable()->after('modelo_ingenieria_liberado_por');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('modelo_ingenieria_liberado_por');
            $table->dropColumn([
                'es_proyecto_nuevo',
                'modelo_ingenieria_liberado_en',
                'modelo_ingenieria_notas',
            ]);
        });
    }
};

