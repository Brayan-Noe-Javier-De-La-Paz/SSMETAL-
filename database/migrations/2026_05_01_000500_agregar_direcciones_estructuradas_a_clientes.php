<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->json('direccion_fiscal_datos')->nullable()->after('direccion_fiscal');
            $table->json('direccion_entrega_datos')->nullable()->after('direccion_entrega');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->dropColumn(['direccion_fiscal_datos', 'direccion_entrega_datos']);
        });
    }
};

