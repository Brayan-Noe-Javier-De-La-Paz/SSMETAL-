<?php

namespace App\Services\Catalogs;

use Illuminate\Support\Str;

/**
 * Extrae datos estructurados de una hoja de Especificación Técnica de Material en formato Markdown (F-CCL-EST).
 */
class MaterialSpecParser
{
    /**
     * @return array{
     *     material: string,
     *     grupo: string|null,
     *     norma: string|null,
     *     grado: string|null,
     *     familia_carga: string,
     *     codigo_documento: string,
     *     version_documento: string,
     *     fecha_revision: string|null,
     *     composicion_quimica: array<string, array{nombre: string, min: string|null, max: string|null, optimo: string|null, residual: bool}>,
     *     propiedades_mecanicas: array<string, array{nombre: string, min: string|null, max: string|null}>,
     *     tratamiento_termico: string|null,
     *     soldadura: string|null,
     *     pruebas_ndt: string|null,
     *     identificacion: string|null
     * }
     */
    public function parse(string $markdown, ?string $fallbackName = null): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $markdown);
        $lines = explode("\n", $text);

        $material = $this->extractMaterialName($lines) ?: ($fallbackName ? trim($fallbackName) : 'Material sin nombre');
        $grupo = $this->matchHeaderValue($text, 'GRUPO');
        $norma = $this->matchHeaderValue($text, 'NORMA');
        $grado = $this->matchHeaderValue($text, 'GRADO');

        $docCode = $this->matchLast($text, '/C[oó]digo:\s*([A-Z0-9\-]+)/iu') ?: 'F-CCL-EST';
        $docVersion = $this->matchLast($text, '/Versi[oó]n:\s*([A-Z0-9]+)/iu') ?: 'B';
        $revDate = $this->matchLast($text, '/Fecha de Revisi[oó]n:\s*([^\|\n]+)/iu');

        return [
            'material' => $material,
            'grupo' => $grupo,
            'norma' => $norma,
            'grado' => $grado,
            'familia_carga' => $this->inferLoadFamily($grupo, $material),
            'codigo_documento' => trim($docCode),
            'version_documento' => mb_strtoupper(trim($docVersion)),
            'fecha_revision' => $revDate !== null ? trim($revDate) : null,
            'composicion_quimica' => $this->parseChemistry($lines),
            'propiedades_mecanicas' => $this->parseMechanical($lines),
            'tratamiento_termico' => $this->extractSection($lines, '/^(?:3\.?\s*)?Tratamiento\s+T[eé]rmico/iu'),
            'soldadura' => $this->extractSection($lines, '/^(?:4\.?\s*)?Reparaci[oó]n(?:es)?\s+por\s+Soldadura/iu'),
            'pruebas_ndt' => $this->extractSection($lines, '/^(?:5\.?\s*)?Pruebas\s+No\s+Destructivas/iu'),
            'identificacion' => $this->extractSection($lines, '/^(?:6\.?\s*)?Identificaci[oó]n/iu'),
        ];
    }

    /** @param list<string> $lines */
    private function extractMaterialName(array $lines): ?string
    {
        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            $line = trim($lines[$i]);
            if (preg_match('/^MATERIAL\s*:\s*(.+)$/iu', $line, $m) === 1) {
                return $this->cleanValue($m[1]);
            }
            if (mb_strtoupper($line) === 'MATERIAL') {
                for ($j = $i + 1; $j < min($count, $i + 5); $j++) {
                    $next = trim($lines[$j]);
                    if ($next !== '' && ! preg_match('/^(GRUPO|NORMA|GRADO|#)/iu', $next)) {
                        return $this->cleanValue($next);
                    }
                }
            }
        }

        return null;
    }

    private function matchHeaderValue(string $text, string $label): ?string
    {
        if (preg_match('/^'.$label.'\s*:\s*([^\n]+)$/imu', $text, $m) === 1) {
            return $this->cleanValue($m[1]);
        }

        return null;
    }

    private function matchLast(string $text, string $pattern): ?string
    {
        if (preg_match_all($pattern, $text, $matches) > 0) {
            $last = end($matches[1]);

            return is_string($last) ? $this->cleanValue($last) : null;
        }

        return null;
    }

    /**
     * @param  list<string>  $lines
     * @return array<string, array{nombre: string, min: string|null, max: string|null, optimo: string|null, residual: bool}>
     */
    private function parseChemistry(array $lines): array
    {
        $elements = [];
        $inTable = false;

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if (! str_starts_with($line, '|')) {
                if ($inTable && $line !== '') {
                    break;
                }

                continue;
            }

            $cells = $this->splitRow($line);
            if ($this->isSeparatorRow($cells)) {
                continue;
            }

            if (count($cells) >= 4 && preg_match('/^Elemento/iu', $cells[0]) === 1) {
                $inTable = true;

                continue;
            }

            if (! $inTable) {
                continue;
            }

            if (count($cells) >= 4) {
                $this->appendElement($elements, $cells[0], $cells[1], $cells[2], $cells[3], false);
            }
            if (count($cells) >= 8) {
                $this->appendElement($elements, $cells[4], $cells[5], $cells[6], $cells[7], true);
            }
        }

        return $elements;
    }

    /**
     * @param  array<string, array{nombre: string, min: string|null, max: string|null, optimo: string|null, residual: bool}>  $elements
     */
    private function appendElement(array &$elements, string $rawName, string $min, string $max, string $opt, bool $residual): void
    {
        $name = trim($rawName);
        if ($name === '') {
            return;
        }

        $symbol = null;
        if (preg_match('/\(\s*([A-Za-z]{1,3})\s*\)/u', $name, $m) === 1) {
            $symbol = $m[1];
        }
        $key = $symbol ?: Str::slug($name, '_');
        if ($key === '') {
            return;
        }

        $elements[$key] = [
            'nombre' => $name,
            'min' => $this->cleanNumeric($min),
            'max' => $this->cleanNumeric($max),
            'optimo' => $this->cleanNumeric($opt),
            'residual' => $residual,
        ];
    }

    /**
     * @param  list<string>  $lines
     * @return array<string, array{nombre: string, min: string|null, max: string|null}>
     */
    private function parseMechanical(array $lines): array
    {
        $props = [];
        $inTable = false;

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if (! str_starts_with($line, '|')) {
                if ($inTable && $line !== '') {
                    break;
                }

                continue;
            }

            $cells = $this->splitRow($line);
            if ($this->isSeparatorRow($cells)) {
                continue;
            }

            if (count($cells) >= 3 && preg_match('/^Propiedades/iu', $cells[0]) === 1) {
                $inTable = true;

                continue;
            }

            if (! $inTable || count($cells) < 3) {
                continue;
            }

            $name = trim($cells[0]);
            if ($name === '') {
                continue;
            }

            $key = Str::slug($name, '_');
            $props[$key] = [
                'nombre' => $name,
                'min' => $this->cleanNumeric($cells[1]),
                'max' => $this->cleanNumeric($cells[2]),
            ];
        }

        return $props;
    }

    /** @param list<string> $lines */
    private function extractSection(array $lines, string $headingRegex): ?string
    {
        $stopRegex = '/^(?:(?:3|4|5|6)\.?\s*)?(?:Tratamiento\s+T[eé]rmico|Reparaci[oó]n(?:es)?\s+por\s+Soldadura|Pruebas\s+No\s+Destructivas|Identificaci[oó]n|Elabor[oó]|---|\|\s*C[oó]digo:)/iu';
        $capturing = false;
        $buffer = [];

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if (! $capturing) {
                if (preg_match($headingRegex, $line) === 1) {
                    $capturing = true;
                }

                continue;
            }

            if ($line !== '' && preg_match($stopRegex, $line) === 1) {
                break;
            }

            if ($line !== '') {
                $buffer[] = $line;
            }
        }

        return $buffer !== [] ? implode("\n", $buffer) : null;
    }

    /** @return list<string> */
    private function splitRow(string $line): array
    {
        $trimmed = trim($line, " \t|");

        return array_map(static fn (string $c): string => trim($c), explode('|', $trimmed));
    }

    /** @param list<string> $cells */
    private function isSeparatorRow(array $cells): bool
    {
        foreach ($cells as $c) {
            if ($c !== '' && preg_match('/^[:\-]+$/', $c) !== 1) {
                return false;
            }
        }

        return true;
    }

    private function cleanValue(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $t = trim(preg_replace('/\s+/', ' ', $raw) ?? '');

        return $t !== '' ? $t : null;
    }

    private function cleanNumeric(?string $raw): ?string
    {
        $val = $this->cleanValue($raw);
        if ($val === null || in_array(mb_strtoupper($val), ['-', '--', 'NA', 'N/A'], true)) {
            return null;
        }

        return $val;
    }

    private function inferLoadFamily(?string $grupo, string $material): string
    {
        $haystack = mb_strtolower(($grupo ?? '').' '.$material);
        if (str_contains($haystack, 'hierro') || str_contains($haystack, 'ni hard') || str_contains($haystack, 'hg-')) {
            return 'hierro_gris';
        }

        return 'acero';
    }
}

