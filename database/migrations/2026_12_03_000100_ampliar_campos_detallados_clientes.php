<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->string('razon_social', 255)->nullable()->after('nombre');
            $table->string('telefono', 40)->nullable()->after('correo');
            $table->string('contacto_nombre', 180)->nullable()->after('telefono');
            $table->string('contacto_puesto', 120)->nullable()->after('contacto_nombre');
            $table->string('direccion_fiscal', 500)->nullable()->after('contacto_puesto');
            $table->string('direccion_entrega', 500)->nullable()->after('direccion_fiscal');
            $table->string('ciudad_estado', 160)->nullable()->after('direccion_entrega');
            $table->string('condiciones_pago', 120)->nullable()->after('ciudad_estado');
            $table->text('notas')->nullable()->after('condiciones_pago');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->dropColumn([
                'razon_social',
                'telefono',
                'contacto_nombre',
                'contacto_puesto',
                'direccion_fiscal',
                'direccion_entrega',
                'ciudad_estado',
                'condiciones_pago',
                'notas',
            ]);
        });
    }
};

