<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->string('uso_cfdi', 10)->nullable()->after('rfc');
            $table->date('fecha_constancia_fiscal')->nullable()->after('uso_cfdi');
            $table->index('fecha_constancia_fiscal', 'clientes_fecha_constancia_fiscal_indice');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->dropIndex('clientes_fecha_constancia_fiscal_indice');
            $table->dropColumn(['uso_cfdi', 'fecha_constancia_fiscal']);
        });
    }
};

