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

        $foundryMaterials = [
            'Acero al Carbón ASTM A216 WCB' => ['familia' => 'acero', 'desc' => 'Acero al carbono soldable para válvulas y recipientes a presión'],
            'Acero al Carbón' => ['familia' => 'acero', 'desc' => 'Acero estructural de uso general para piezas industriales'],
            'Acero Baja Aleación ASTM A487 4C' => ['familia' => 'acero', 'desc' => 'Acero de alta resistencia mecánica para servicio severo'],
            'Acero Inoxidable 304 (CF8)' => ['familia' => 'acero', 'desc' => 'Acero inoxidable austenítico resistente a corrosión general'],
            'Acero Inoxidable 316 (CF8M)' => ['familia' => 'acero', 'desc' => 'Acero inoxidable con molibdeno para ambientes corrosivos'],
            'Acero Inoxidable 316' => ['familia' => 'acero', 'desc' => 'Acero inoxidable serie 316 de grado fundición'],
            'Acero al Manganeso ASTM A128' => ['familia' => 'acero', 'desc' => 'Acero austenítico resistente al impacto y abrasión minera'],
            'Aleación Especial' => ['familia' => 'acero', 'desc' => 'Aleación formulada bajo especificación técnica del cliente'],
            'Chatarra de Retorno' => ['familia' => 'acero', 'desc' => 'Retorno interno clasificado para balance de carga'],
            'Ferroaleaciones' => ['familia' => 'acero', 'desc' => 'Adición metalúrgica para ajuste fino de composición química'],
            'Hierro Gris Clase 30 (ASTM A48)' => ['familia' => 'hierro_gris', 'desc' => 'Hierro gris perlítico con excelente amortiguación y maquinabilidad'],
            'Hierro Gris' => ['familia' => 'hierro_gris', 'desc' => 'Hierro fundido gris para carcasas, tapas y bases industriales'],
            'Hierro Nodular 65-45-12' => ['familia' => 'hierro_gris', 'desc' => 'Hierro dúctil ferrítico de alta elongación y tenacidad'],
            'Hierro Nodular 80-55-06' => ['familia' => 'hierro_gris', 'desc' => 'Hierro dúctil perlítico-ferrítico para alta resistencia al desgaste'],
            'Hierro Nodular' => ['familia' => 'hierro_gris', 'desc' => 'Hierro fundido nodular de uso estructural'],
            'Hierro Blanco Alto Cromo (ASTM A532)' => ['familia' => 'hierro_gris', 'desc' => 'Hierro blanco aleado para bombas de lodos y alta abrasión'],
        ];
        foreach ($foundryMaterials as $nombre => $meta) {
            Material::firstOrCreate(
                ['nombre' => $nombre],
                [
                    'tipo' => 'fundicion',
                    'familia_carga' => $meta['familia'],
                    'descripcion' => $meta['desc'],
                ],
            );
        }

        $modelMaterials = [
            'Madera' => 'Material para fabricación de modelos en madera de pino o cedro estufado',
            'Madera Caoba / Cedro' => 'Madera fina estable para modelos de alta precisión dimensional',
            'Aluminio (Modelo)' => 'Modelo metálico en aluminio para series repetitivas de producción',
            'Resina / Poliuretano' => 'Modelo en resina o poliuretano maquinable de alta durabilidad',
            'Placa RenShape / Epóxica' => 'Tabla técnica de alta densidad para CNC y cajas de corazones',
            'Poliestireno Expandido (Lost Foam)' => 'Espuma técnica para prototipos únicos o piezas de gran formato',
        ];
        foreach ($modelMaterials as $nombre => $descripcion) {
            Material::firstOrCreate(
                ['nombre' => $nombre],
                ['tipo' => 'modelo', 'descripcion' => $descripcion],
            );
        }

        $furnaces = [
            'HORNO A' => ['kg' => 1500, 'estado' => 'disponible'],
            'HORNO B' => ['kg' => 1800, 'estado' => 'disponible'],
            'HORNO C' => ['kg' => 2000, 'estado' => 'mantenimiento'],
            'HORNO D' => ['kg' => 1200, 'estado' => 'disponible'],
        ];
        foreach ($furnaces as $nombre => $meta) {
            Furnace::firstOrCreate(
                ['nombre' => $nombre],
                [
                    'capacidad_kg' => $meta['kg'],
                    'estado' => $meta['estado'],
                    'observaciones' => 'Temperatura pendiente de captura manual. Sin conexión a sensores.',
                ],
            );
        }

        if (! app()->runningUnitTests()) {
            $this->call(DevWorkspaceSeeder::class);
        }
    }
}
