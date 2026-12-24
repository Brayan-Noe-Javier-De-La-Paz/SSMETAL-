<?php

namespace App\Support;

/**
 * Descompone los campos estructurados de un CAR / SCAR (motivo, acción y solución)
 * para mostrarlos ordenados y legibles tanto en vistas Blade como en reportes PDF.
 */
final class CarDetailFormatter
{
    /**
     * @return array{
     *     severidad: string,
     *     detectado_en: string,
     *     disposicion: string,
     *     ref_ccl_rdm: string,
     *     ref_ing_rdm: string,
     *     motivo: string,
     *     contencion: string,
     *     causa_raiz: string,
     *     accion: string,
     *     fecha_compromiso: string
     * }
     */
    public static function parse(?string $rawReason, ?string $rawAction = null): array
    {
        $result = [
            'severidad' => '',
            'detectado_en' => '',
            'disposicion' => '',
            'ref_ccl_rdm' => '',
            'ref_ing_rdm' => '',
            'motivo' => '',
            'contencion' => '',
            'causa_raiz' => '',
            'accion' => '',
            'fecha_compromiso' => '',
        ];

        $reason = trim((string) $rawReason);
        if ($reason !== '') {
            $segments = array_map('trim', explode(' | ', $reason));
            $first = $segments[0] ?? '';

            if (preg_match('/^\[([^\]]+)\]\s*(.*)$/s', $first, $match) === 1) {
                $header = trim($match[1]);
                $result['motivo'] = trim($match[2]);

                $keyMap = [
                    'Severidad' => 'severidad',
                    'Detectado en' => 'detectado_en',
                    'Disposición' => 'disposicion',
                    'Ref. F-CCL-RDM' => 'ref_ccl_rdm',
                    'Ref. F-ING-RDM' => 'ref_ing_rdm',
                ];

                $pattern = '/(Severidad|Detectado en|Disposición|Ref\. F-CCL-RDM|Ref\. F-ING-RDM):\s*(.*?)(?=\s*·\s*(?:Severidad|Detectado en|Disposición|Ref\. F-CCL-RDM|Ref\. F-ING-RDM):|$)/u';
                if (preg_match_all($pattern, $header, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $pair) {
                        $field = $keyMap[$pair[1]] ?? null;
                        if ($field !== null) {
                            $result[$field] = trim($pair[2]);
                        }
                    }
                }
            } else {
                $result['motivo'] = $first;
            }

            foreach (array_slice($segments, 1) as $segment) {
                if (str_starts_with($segment, 'Contención inmediata:')) {
                    $result['contencion'] = trim(substr($segment, strlen('Contención inmediata:')));
                } elseif (str_starts_with($segment, 'Causa raíz preliminar:')) {
                    $result['causa_raiz'] = trim(substr($segment, strlen('Causa raíz preliminar:')));
                } elseif ($segment !== '') {
                    $result['motivo'] = trim($result['motivo'] . ' ' . $segment);
                }
            }
        }

        $action = trim((string) $rawAction);
        if ($action !== '') {
            $actionSegments = array_map('trim', explode(' | ', $action));
            $result['accion'] = $actionSegments[0] ?? $action;

            foreach (array_slice($actionSegments, 1) as $segment) {
                if (str_starts_with($segment, 'Fecha compromiso sugerida:')) {
                    $result['fecha_compromiso'] = trim(substr($segment, strlen('Fecha compromiso sugerida:')));
                } elseif ($segment !== '') {
                    $result['accion'] = trim($result['accion'] . ' ' . $segment);
                }
            }
        }

        return $result;
    }

    /**
     * @return array{ejecucion: string, tipos: string, responsable: string, proveedor: string, fecha: string, texto_limpio: string}
     */
    public static function parseSolution(?string $rawSolution): array
    {
        $meta = [
            'ejecucion' => '',
            'tipos' => '',
            'responsable' => '',
            'proveedor' => '',
            'fecha' => '',
            'texto_limpio' => trim((string) $rawSolution),
        ];

        $raw = trim((string) $rawSolution);
        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/s', $raw, $match) === 1) {
            $keyMap = [
                'Ejecución' => 'ejecucion',
                'Tipo' => 'tipos',
                'Responsable' => 'responsable',
                'Proveedor' => 'proveedor',
                'Fecha' => 'fecha',
            ];
            $pattern = '/(Ejecución|Tipo|Responsable|Proveedor|Fecha):\s*(.*?)(?=\s*·\s*(?:Ejecución|Tipo|Responsable|Proveedor|Fecha):|$)/u';
            if (preg_match_all($pattern, trim($match[1]), $pairs, PREG_SET_ORDER)) {
                foreach ($pairs as $pair) {
                    $field = $keyMap[$pair[1]] ?? null;
                    if ($field !== null) {
                        $meta[$field] = trim($pair[2]);
                    }
                }
            }
            $meta['texto_limpio'] = trim($match[2]);
        }

        return $meta;
    }

    public static function shortReason(?string $rawReason): string
    {
        $parsed = self::parse($rawReason);

        return $parsed['motivo'] !== '' ? $parsed['motivo'] : trim((string) $rawReason);
    }
}