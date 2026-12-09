<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('niveles_fundicion')) {
            return;
        }

        if (! Schema::hasColumn('niveles_fundicion', 'caracteristicas')) {
            Schema::table('niveles_fundicion', function (Blueprint $table): void {
                $table->json('caracteristicas')->nullable()->after('nombre');
            });
        }

        if (! Schema::hasColumn('niveles_fundicion', 'es_predeterminado')) {
            Schema::table('niveles_fundicion', function (Blueprint $table): void {
                $table->boolean('es_predeterminado')->default(false)->after('caracteristicas');
            });
        }

        $defaults = [
            1 => [
                'Análisis químico',
                'Inspección visual',
                'Dureza',
                'Reporte dimensional',
                'Líquidos penetrantes',
                'Partículas magnéticas',
                'Ultrasonido',
                'Rayos X',
            ],
            2 => [
                'Análisis químico',
                'Inspección visual',
                'Dureza',
                'Reporte dimensional',
                'Líquidos penetrantes',
                'Partículas magnéticas',
                'Ultrasonido',
            ],
            3 => [
                'Análisis químico',
                'Inspección visual',
                'Dureza',
                'Reporte dimensional',
                'Líquidos penetrantes',
                'Partículas magnéticas',
            ],
            4 => [
                'Análisis químico',
                'Inspección visual',
                'Dureza',
                'Reporte dimensional',
            ],
            5 => [
                'Análisis químico',
                'Inspección visual',
                'Dureza',
            ],
        ];

        $rows = DB::table('niveles_fundicion')->orderBy('id')->get(['id', 'nivel', 'caracteristicas']);
        foreach ($rows as $row) {
            $nivel = (int) $row->nivel;
            if ($row->caracteristicas === null && isset($defaults[$nivel])) {
                DB::table('niveles_fundicion')
                    ->where('id', $row->id)
                    ->update([
                        'caracteristicas' => json_encode($defaults[$nivel], JSON_UNESCAPED_UNICODE),
                    ]);
            }
        }

        $hasDefault = DB::table('niveles_fundicion')->where('es_predeterminado', true)->exists();
        if (! $hasDefault) {
            $level3Id = DB::table('niveles_fundicion')
                ->where('nivel', 3)
                ->orderBy('id')
                ->value('id');

            if ($level3Id !== null) {
                DB::table('niveles_fundicion')
                    ->where('id', $level3Id)
                    ->update(['es_predeterminado' => true]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('niveles_fundicion')) {
            return;
        }

        Schema::table('niveles_fundicion', function (Blueprint $table): void {
            if (Schema::hasColumn('niveles_fundicion', 'es_predeterminado')) {
                $table->dropColumn('es_predeterminado');
            }
            if (Schema::hasColumn('niveles_fundicion', 'caracteristicas')) {
                $table->dropColumn('caracteristicas');
            }
        });
    }
};

