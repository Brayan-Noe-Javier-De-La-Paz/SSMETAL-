<?php

namespace App\Services\Quality;

/**
 * Evaluador dimensional para reportes (F-ING-RDM y F-CCL-RDM).
 *
 * Soporta cotas dinámicas con etiquetas libres (A, B, C1, Ø1, Largo...)
 * y tolerancias simétricas o asimétricas (+ / -) por cada cota,
 * sin bloquear el guardado cuando existen cotas fuera de tolerancia.
 */
class DimensionalEvaluator
{
    /** @var list<string> */
    public const LETTERS = [
        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I',
        'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R',
        'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z',
    ];

    /** Tolerancia por defecto según precisión decimal del plano (F-ING-FDD). */
    public const DEFAULT_TOLERANCE = 0.070;

    /**
     * Evalúa una lista dinámica de cotas con códigos libres.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{
     *     cotas_lista: list<array<string, mixed>>,
     *     cotas: array<string, array<string, mixed>>,
     *     out_of_tolerance: list<array{cota: string, nominal: float, medido: float, desviacion: float, tol_mas: float, tol_menos: float, tolerancia: float, descripcion: string}>,
     *     has_out_of_tolerance: bool,
     *     summary: string
     * }
     */
    public function evaluateDynamic(array $rows, float $defaultTolerance = self::DEFAULT_TOLERANCE): array
    {
        $baseTol = $defaultTolerance > 0 ? $defaultTolerance : self::DEFAULT_TOLERANCE;
        $evaluatedList = [];
        $evaluatedMap = [];
        $out = [];

        foreach (array_values($rows) as $idx => $row) {
            $code = trim((string) ($row['codigo'] ?? $row['cota'] ?? ''));
            if ($code === '') {
                $code = self::LETTERS[$idx] ?? 'C'.($idx + 1);
            }

            $item = $this->evaluateSingle($code, $row, $baseTol);
            $evaluatedList[] = $item;
            $evaluatedMap[$code] = $item;

            if ($item['estado'] === 'FUERA') {
                $out[] = [
                    'cota' => $code,
                    'nominal' => (float) $item['nominal'],
                    'medido' => (float) $item['medido'],
                    'desviacion' => (float) $item['desviacion'],
                    'tol_mas' => (float) $item['tol_mas_efectiva'],
                    'tol_menos' => (float) $item['tol_menos_efectiva'],
                    'tolerancia' => (float) $item['tolerancia'],
                    'descripcion' => (string) $item['descripcion'],
                ];
            }
        }

        return [
            'cotas_lista' => $evaluatedList,
            'cotas' => $evaluatedMap,
            'out_of_tolerance' => $out,
            'has_out_of_tolerance' => $out !== [],
            'summary' => $this->formatSummary($out),
        ];
    }

    /**
     * Evalúa una matriz asociativa clásica por letras A–Z (compatibilidad).
     *
     * @param  array<string, array<string, mixed>>  $rawCotas
     * @return array{
     *     cotas: array<string, array<string, mixed>>,
     *     out_of_tolerance: list<array{cota: string, nominal: float, medido: float, desviacion: float, tol_mas: float, tol_menos: float, tolerancia: float, descripcion: string}>,
     *     has_out_of_tolerance: bool,
     *     summary: string
     * }
     */
    public function evaluate(array $rawCotas, float $defaultTolerance = self::DEFAULT_TOLERANCE): array
    {
        $rows = [];
        foreach (self::LETTERS as $letter) {
            $rows[] = array_merge(['codigo' => $letter], $rawCotas[$letter] ?? []);
        }
        $res = $this->evaluateDynamic($rows, $defaultTolerance);

        return [
            'cotas' => $res['cotas'],
            'out_of_tolerance' => $res['out_of_tolerance'],
            'has_out_of_tolerance' => $res['has_out_of_tolerance'],
            'summary' => $res['summary'],
        ];
    }

    /**
     * Sugiere el siguiente código libre (A, B, C... o C27) a partir de los códigos ya usados.
     *
     * @param  list<string>  $existingCodes
     */
    public static function nextSuggestedCode(array $existingCodes): string
    {
        $used = array_map(static fn (string $c): string => strtoupper(trim($c)), $existingCodes);
        foreach (self::LETTERS as $letter) {
            if (! in_array($letter, $used, true)) {
                return $letter;
            }
        }

        $n = count($existingCodes) + 1;
        while (in_array('C'.$n, $used, true)) {
            $n++;
        }

        return 'C'.$n;
    }

    /**
     * @param  list<array{cota: string, nominal: float, medido: float, desviacion: float, tol_mas: float, tol_menos: float, tolerancia: float, descripcion: string}>  $out
     */
    public function formatSummary(array $out): string
    {
        if ($out === []) {
            return '';
        }

        $parts = array_map(static function (array $item): string {
            $sign = $item['desviacion'] >= 0 ? '+' : '';
            $dev = $sign.number_format($item['desviacion'], 3, '.', '');
            $tMas = number_format($item['tol_mas'], 3, '.', '');
            $tMen = number_format($item['tol_menos'], 3, '.', '');
            $tolText = $tMas === $tMen ? "±{$tMas}" : "+{$tMas}/-{$tMen}";

            return "Cota {$item['cota']} ({$dev}, tol {$tolText})";
        }, $out);

        return 'Cotas fuera de tolerancia: '.implode(', ', $parts).'.';
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function evaluateSingle(string $code, array $row, float $baseTol): array
    {
        $nominal = $this->parseNumeric($row['nominal'] ?? null);
        $medido = $this->parseNumeric($row['medido'] ?? null);
        $customTol = $this->parseNumeric($row['tolerancia'] ?? null);
        $fallbackTol = ($customTol !== null && $customTol > 0)
            ? $customTol
            : $this->inferToleranceFromNominal($row['nominal'] ?? null, $baseTol);

        $rawTolMas = $this->parseNumeric($row['tol_mas'] ?? null);
        $rawTolMenos = $this->parseNumeric($row['tol_menos'] ?? null);
        $tolMas = $rawTolMas !== null ? abs($rawTolMas) : null;
        $tolMenos = $rawTolMenos !== null ? abs($rawTolMenos) : null;

        $effMas = $tolMas ?? $fallbackTol;
        $effMenos = $tolMenos ?? $fallbackTol;
        $description = trim((string) ($row['descripcion'] ?? ''));

        $deviation = null;
        $status = 'vacio';

        if ($nominal !== null && $medido !== null) {
            $deviation = round($medido - $nominal, 4);
            $isOut = ($deviation > ($effMas + 0.00001)) || ($deviation < -($effMenos + 0.00001));
            $status = $isOut ? 'FUERA' : 'OK';
        } elseif ($nominal !== null || $medido !== null || $tolMas !== null || $tolMenos !== null) {
            $status = 'parcial';
        }

        return [
            'codigo' => $code,
            'nominal' => $nominal,
            'tol_mas' => $tolMas,
            'tol_menos' => $tolMenos,
            'tol_mas_efectiva' => $effMas,
            'tol_menos_efectiva' => $effMenos,
            'medido' => $medido,
            'tolerancia' => max($effMas, $effMenos),
            'desviacion' => $deviation,
            'estado' => $status,
            'descripcion' => $description,
        ];
    }

    private function parseNumeric(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        $normalized = str_replace(',', '.', trim((string) $value));
        if ($normalized === '' || ! is_numeric($normalized)) {
            return null;
        }

        return round((float) $normalized, 4);
    }

    private function inferToleranceFromNominal(mixed $rawNominal, float $fallback): float
    {
        if ($fallback !== self::DEFAULT_TOLERANCE) {
            return $fallback;
        }

        $text = trim((string) $rawNominal);
        if ($text === '' || ! str_contains($text, '.')) {
            return $fallback;
        }

        $decimals = strlen(explode('.', $text, 2)[1]);

        return match ($decimals) {
            1 => 0.200,
            2 => 0.100,
            default => 0.070,
        };
    }
}
