<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (Schema::getIndexes('niveles_fundicion') as $index) {
            if (
                !($index['primary'] ?? false)
                && ($index['unique'] ?? false)
                && ($index['columns'] ?? []) === ['nivel']
            ) {
                Schema::table('niveles_fundicion', function (Blueprint $table) use ($index): void {
                    $table->dropUnique($index['name']);
                });
            }
        }

        Schema::table('niveles_fundicion', function (Blueprint $table): void {
            $table->unique(['nivel', 'nombre'], 'niveles_fundicion_nivel_nombre_unico');
        });
    }

    public function down(): void
    {
        Schema::table('niveles_fundicion', function (Blueprint $table): void {
            $table->dropUnique('niveles_fundicion_nivel_nombre_unico');
            $table->unique(['nivel'], 'niveles_fundicion_nivel_unico');
        });
    }
};

