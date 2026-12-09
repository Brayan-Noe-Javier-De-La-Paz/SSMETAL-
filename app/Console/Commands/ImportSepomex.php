<?php

namespace App\Console\Commands;

use App\Models\PostalCode;
use App\Services\Catalogs\PostalCodeLookupService;
use Illuminate\Console\Command;

/**
 * Importa el archivo oficial de Correos de México (SEPOMEX, formato TXT separado por `|`)
 * a la tabla local `codigos_postales` para autocompletar direcciones sin conexión a internet.
 */
class ImportSepomex extends Command
{
    protected $signature = 'sepomex:importar {archivo : Ruta al archivo TXT oficial de SEPOMEX (separado por |)}';

    protected $description = 'Importa el catálogo oficial de códigos postales SEPOMEX (TXT con |) a la base local.';

    public function handle(PostalCodeLookupService $service): int
    {
        $path = (string) $this->argument('archivo');
        if (!is_file($path) || !is_readable($path)) {
            $this->error("No se pudo leer el archivo: {$path}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            $this->error("No se pudo abrir el archivo: {$path}");

            return self::FAILURE;
        }

        $batch = [];
        $imported = 0;

        try {
            while (($line = fgets($handle)) !== false) {
                $utf8 = $this->toUtf8(trim($line));
                if ($utf8 === '' || !str_contains($utf8, '|')) {
                    continue;
                }

                $cols = explode('|', $utf8);
                $cp = preg_replace('/\D+/', '', $cols[0] ?? '') ?? '';
                if (strlen($cp) !== 5) {
                    continue;
                }

                $colonia = trim($cols[1] ?? '');
                $tipo = trim($cols[2] ?? '');
                $municipio = trim($cols[3] ?? '');
                $estado = trim($cols[4] ?? '');
                $ciudad = trim($cols[5] ?? '');

                if ($colonia === '' || $municipio === '' || $estado === '') {
                    continue;
                }

                $batch[] = [
                    'codigo_postal' => $cp,
                    'colonia' => $colonia,
                    'tipo_asentamiento' => $tipo !== '' ? $tipo : null,
                    'municipio' => $municipio,
                    'ciudad' => $ciudad !== '' ? $ciudad : null,
                    'estado' => $estado,
                ];

                if (count($batch) >= 500) {
                    $imported += $service->store($batch, PostalCode::ORIGIN_SEPOMEX);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $imported += $service->store($batch, PostalCode::ORIGIN_SEPOMEX);
            }
        } finally {
            fclose($handle);
        }

        if ($imported === 0) {
            $this->warn('No se encontraron registros válidos de SEPOMEX en el archivo.');

            return self::FAILURE;
        }

        $this->info("Catálogo SEPOMEX importado correctamente: {$imported} asentamientos procesados.");

        return self::SUCCESS;
    }

    private function toUtf8(string $value): string
    {
        if (mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        $converted = @mb_convert_encoding($value, 'UTF-8', 'Windows-1252,ISO-8859-1');

        return is_string($converted) ? $converted : $value;
    }
}
