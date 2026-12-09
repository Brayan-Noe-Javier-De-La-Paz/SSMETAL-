<?php

namespace Database\Seeders;

use App\Models\CastingLevel;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\ProcessStatus;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Company::firstOrCreate(['codigo' => 'SSMF'], ['nombre' => 'SS Metal Foundry']);
        Company::firstOrCreate(['codigo' => 'SFS'], ['nombre' => 'Steel Fused Solutions']);
        for ($n = 1; $n <= 5; $n++) {
            CastingLevel::firstOrCreate(
                ['nivel' => $n],
                [
                    'nombre' => 'Nivel '.$n,
                    'caracteristicas' => CastingLevel::defaultCharacteristicsForLevel($n),
                    'es_predeterminado' => $n === CastingLevel::DEFAULT_LEVEL_NUMBER,
                ],
            );
        }
        $statuses = [
            'pendiente' => 'Por fundir / pendiente',
            'modelo_pendiente' => 'Modelo faltante',
            'moldeo' => 'Modelado / moldeo',
            'programado' => 'Programado',
            'fusion' => 'Fundición en proceso',
            'tratamiento_termico' => 'Tratamiento térmico',
            'maquinado' => 'Maquinado',
            'acabados' => 'Acabados',
            'calidad' => 'Inspección de calidad',
            'terminado' => 'Terminado',
        ];
        foreach (array_keys($statuses) as $n => $codigo) {
            ProcessStatus::firstOrCreate(['codigo' => $codigo], ['nombre' => $statuses[$codigo], 'posicion' => $n]);
        }
        foreach (
            [
                'Acero al Carbón' => 'acero',
                'Chatarra de Retorno' => 'acero',
                'Ferroaleaciones' => 'acero',
                'Aleación Especial' => 'acero',
                'Hierro Gris' => 'hierro_gris',
                'Hierro Nodular' => 'hierro_gris',
                'Acero Inoxidable 316' => 'acero',
            ] as $nombre => $familia
        ) {
            Material::firstOrCreate(
                ['nombre' => $nombre],
                ['tipo' => 'fundicion', 'familia_carga' => $familia],
            );
        }
        foreach (
            [
                'Madera' => 'Material para fabricación de modelos en madera',
                'Aluminio (Modelo)' => 'Modelo metálico en aluminio',
                'Resina / Poliuretano' => 'Modelo en resina o poliuretano de alta durabilidad',
            ] as $nombre => $descripcion
        ) {
            Material::firstOrCreate(
                ['nombre' => $nombre],
                ['tipo' => 'modelo', 'descripcion' => $descripcion],
            );
        }
        foreach (['A' => 1500, 'B' => 1800, 'C' => 2000] as $letter => $kg) {
            Furnace::firstOrCreate(
                ['nombre' => 'HORNO '.$letter],
                [
                    'capacidad_kg' => $kg,
                    'estado' => $letter === 'C' ? 'mantenimiento' : 'disponible',
                    'observaciones' => 'Temperatura pendiente de captura manual. Sin conexión a sensores.',
                ],
            );
        }
    }
}
