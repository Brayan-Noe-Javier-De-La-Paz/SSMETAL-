<?php

namespace App\Services\Catalogs;

use App\Models\PostalCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Resolución de códigos postales en 3 capas:
 *  1. Catálogo local `codigos_postales` (sin internet).
 *  2. Consulta en línea opcional (config services.postal_codes.url); lo encontrado se guarda localmente.
 *  3. Sin resultado: el formulario permite captura manual sin bloquear.
 */
class PostalCodeLookupService
{
    public const SOURCE_LOCAL = 'local';

    public const SOURCE_REMOTE = 'remoto';

    public const SOURCE_NONE = 'ninguno';

    /**
     * @return array{found: bool, source: string, codigo_postal: string, estado: ?string, municipio: ?string, ciudad: ?string, colonias: array<int, string>}
     */
    public function lookup(?string $rawCode): array
    {
        $code = preg_replace('/\D+/', '', (string) $rawCode) ?? '';
        if (strlen($code) !== 5) {
            return $this->emptyResult($code);
        }

        $local = $this->fromLocal($code);
        if ($local !== null) {
            return $local;
        }

        $remote = $this->fromRemote($code);
        if ($remote !== null) {
            return $remote;
        }

        return $this->emptyResult($code);
    }

    /**
     * Inserta o actualiza filas del catálogo en bloques (usado por el importador y la capa remota).
     *
     * @param  array<int, array{codigo_postal: string, colonia: string, tipo_asentamiento?: ?string, municipio: string, ciudad?: ?string, estado: string}>  $rows
     */
    public function store(array $rows, string $origin): int
    {
        $now = now();
        $payload = [];
        foreach ($rows as $row) {
            $payload[] = [
                'codigo_postal' => $row['codigo_postal'],
                'colonia' => mb_substr($row['colonia'], 0, 160),
                'tipo_asentamiento' => isset($row['tipo_asentamiento']) ? mb_substr((string) $row['tipo_asentamiento'], 0, 60) : null,
                'municipio' => mb_substr($row['municipio'], 0, 120),
                'ciudad' => isset($row['ciudad']) && $row['ciudad'] !== '' ? mb_substr((string) $row['ciudad'], 0, 120) : null,
                'estado' => mb_substr($row['estado'], 0, 80),
                'origen' => $origin,
                'creado_en' => $now,
                'actualizado_en' => $now,
            ];
        }

        $total = 0;
        foreach (array_chunk($payload, 500) as $chunk) {
            DB::table('codigos_postales')->upsert(
                $chunk,
                ['codigo_postal', 'colonia', 'municipio'],
                ['tipo_asentamiento', 'ciudad', 'estado', 'origen', 'actualizado_en'],
            );
            $total += count($chunk);
        }

        return $total;
    }

    /** @return array{found: bool, source: string, codigo_postal: string, estado: ?string, municipio: ?string, ciudad: ?string, colonias: array<int, string>}|null */
    private function fromLocal(string $code): ?array
    {
        $rows = PostalCode::query()
            ->where('codigo_postal', $code)
            ->orderBy('colonia')
            ->get(['colonia', 'municipio', 'ciudad', 'estado']);

        if ($rows->isEmpty()) {
            return null;
        }

        $first = $rows->first();

        return [
            'found' => true,
            'source' => self::SOURCE_LOCAL,
            'codigo_postal' => $code,
            'estado' => $first->estado,
            'municipio' => $first->municipio,
            'ciudad' => $first->ciudad ?: $first->municipio,
            'colonias' => $rows->pluck('colonia')->unique()->values()->all(),
        ];
    }

    /** @return array{found: bool, source: string, codigo_postal: string, estado: ?string, municipio: ?string, ciudad: ?string, colonias: array<int, string>}|null */
    private function fromRemote(string $code): ?array
    {
        $primaryUrl = trim((string) config('services.postal_codes.url', ''));
        if ($primaryUrl === '') {
            return null;
        }

        $urls = [$primaryUrl];
        $fallbackUrl = trim((string) config('services.postal_codes.fallback_url', ''));
        if ($fallbackUrl !== '' && $fallbackUrl !== $primaryUrl) {
            $urls[] = $fallbackUrl;
        }

        $rows = [];
        foreach ($urls as $index => $url) {
            $rows = $this->fetchFromUrl($url, $code, $index === 0);
            if ($rows !== []) {
                break;
            }
        }

        if ($rows === []) {
            return null;
        }

        $this->store($rows, PostalCode::ORIGIN_REMOTE);
        $local = $this->fromLocal($code);

        return $local === null ? null : ['source' => self::SOURCE_REMOTE] + $local;
    }

    /** @return array<int, array{codigo_postal: string, colonia: string, tipo_asentamiento?: ?string, municipio: string, ciudad: ?string, estado: string}> */
    private function fetchFromUrl(string $url, string $code, bool $useToken): array
    {
        $resolvedUrl = str_replace('{cp}', $code, $url);

        try {
            $request = Http::timeout((float) config('services.postal_codes.timeout', 4.0))->acceptJson();

            $caBundle = $this->resolveCaBundle();
            if ($caBundle !== null) {
                $request = $request->withOptions(['verify' => $caBundle]);
            }

            if ($useToken) {
                $token = trim((string) config('services.postal_codes.token', ''));
                if ($token !== '') {
                    $request = $request->withToken($token);
                }
            }

            $response = $request->get($resolvedUrl);
            if (! $response->successful()) {
                return [];
            }

            return $this->parseRemotePayload($code, $response->json());
        } catch (Throwable $e) {
            Log::info('Consulta de código postal en línea no disponible.', [
                'cp' => $code,
                'url' => $resolvedUrl,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    private function resolveCaBundle(): ?string
    {
        $configured = trim((string) config('services.postal_codes.ca_bundle', ''));
        if ($configured !== '' && is_file($configured) && is_readable($configured)) {
            return $configured;
        }

        foreach (['curl.cainfo', 'openssl.cafile'] as $iniKey) {
            $iniPath = trim((string) ini_get($iniKey));
            if ($iniPath !== '' && is_file($iniPath) && is_readable($iniPath)) {
                return null;
            }
        }

        $candidates = [
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'cacert.pem',
            'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
            'C:\\Program Files (x86)\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Acepta respuestas JSON comunes:
     * - Zippopotam (`places` con `place name` y `state`)
     * - Listas/objetos estilo SEPOMEX (`d_asenta`, `D_mnpio`, `d_estado`, `d_ciudad` o nombres en español simples).
     *
     * @return array<int, array{codigo_postal: string, colonia: string, tipo_asentamiento?: ?string, municipio: string, ciudad: ?string, estado: string}>
     */
    private function parseRemotePayload(string $code, mixed $json): array
    {
        if (! is_array($json)) {
            return [];
        }

        if (isset($json['places']) && is_array($json['places'])) {
            return $this->parseZippopotamPlaces($code, $json['places']);
        }

        $items = $json;
        foreach (['data', 'results', 'response', 'zip_codes', 'codigos_postales'] as $wrapper) {
            if (isset($json[$wrapper]) && is_array($json[$wrapper])) {
                $items = $json[$wrapper];
                break;
            }
        }
        if (! array_is_list($items)) {
            $items = [$items];
        }

        $rows = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $colonia = $this->pick($item, ['colonia', 'asentamiento', 'd_asenta', 'settlement']);
            $municipio = $this->pick($item, ['municipio', 'D_mnpio', 'd_mnpio', 'municipality']);
            $estado = $this->pick($item, ['estado', 'd_estado', 'state']);
            if ($colonia === null || $municipio === null || $estado === null) {
                continue;
            }
            $rows[] = [
                'codigo_postal' => $code,
                'colonia' => $colonia,
                'tipo_asentamiento' => $this->pick($item, ['tipo_asentamiento', 'd_tipo_asenta', 'settlement_type']),
                'municipio' => $municipio,
                'ciudad' => $this->pick($item, ['ciudad', 'd_ciudad', 'city']),
                'estado' => $estado,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $places
     * @return array<int, array{codigo_postal: string, colonia: string, municipio: string, ciudad: ?string, estado: string}>
     */
    private function parseZippopotamPlaces(string $code, array $places): array
    {
        $rows = [];
        foreach ($places as $place) {
            if (! is_array($place)) {
                continue;
            }
            $colonia = $this->pick($place, ['place name', 'place_name', 'colonia']);
            $estado = $this->pick($place, ['state', 'estado']);
            if ($colonia === null || $estado === null) {
                continue;
            }
            $municipio = $this->pick($place, ['municipio', 'city', 'county']) ?? $estado;
            $rows[] = [
                'codigo_postal' => $code,
                'colonia' => $colonia,
                'municipio' => $municipio,
                'ciudad' => $this->pick($place, ['city', 'ciudad']) ?? $municipio,
                'estado' => $estado,
            ];
        }

        return $rows;
    }

    /** @param array<string, mixed> $item */
    private function pick(array $item, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($item[$key]) && is_scalar($item[$key]) && trim((string) $item[$key]) !== '') {
                return trim((string) $item[$key]);
            }
        }

        return null;
    }

    /** @return array{found: bool, source: string, codigo_postal: string, estado: ?string, municipio: ?string, ciudad: ?string, colonias: array<int, string>} */
    private function emptyResult(string $code): array
    {
        return [
            'found' => false,
            'source' => self::SOURCE_NONE,
            'codigo_postal' => $code,
            'estado' => null,
            'municipio' => null,
            'ciudad' => null,
            'colonias' => [],
        ];
    }
}

