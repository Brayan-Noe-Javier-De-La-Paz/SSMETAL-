<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->string('correo_empresa', 255)->nullable()->after('uso_cfdi');
            $table->string('contacto_titulo', 15)->nullable()->after('telefono');
            $table->string('contacto_nombres', 120)->nullable()->after('contacto_titulo');
            $table->string('contacto_apellido_paterno', 80)->nullable()->after('contacto_nombres');
            $table->string('contacto_apellido_materno', 80)->nullable()->after('contacto_apellido_paterno');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->dropColumn([
                'correo_empresa',
                'contacto_titulo',
                'contacto_nombres',
                'contacto_apellido_paterno',
                'contacto_apellido_materno',
            ]);
        });
    }
};

