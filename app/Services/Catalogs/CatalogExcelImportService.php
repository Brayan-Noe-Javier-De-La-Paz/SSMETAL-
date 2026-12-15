<?php

namespace App\Services\Catalogs;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use App\Support\InputRules;
use App\Support\Ui\FiscalAlerts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Importación masiva validada desde plantillas Excel (.xlsx) para Clientes, Materiales y Productos.
 */
class CatalogExcelImportService
{
    public const MAX_ROWS = 2000;

    /**
     * @return array{created: int, updated: int, errors: list<string>}
     */
    public function import(string $catalog, UploadedFile $file, User $user): array
    {
        abort_unless($user->canManage(), 403);

        if (! CatalogExcelTemplateService::supports($catalog)) {
            throw ValidationException::withMessages([
                'archivo_excel' => 'Este catálogo no admite carga masiva por Excel.',
            ]);
        }

        $ext = strtolower((string) (pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension()));
        if ($ext !== 'xlsx') {
            throw ValidationException::withMessages([
                'archivo_excel' => 'Sube un archivo Excel válido en formato .xlsx (usa la plantilla descargable).',
            ]);
        }

        $rows = $this->readSheetRows($file->getRealPath() ?: $file->pathname());
        if ($rows === []) {
            throw ValidationException::withMessages([
                'archivo_excel' => 'El archivo Excel está vacío o no contiene filas con datos.',
            ]);
        }

        $result = DB::transaction(fn (): array => match ($catalog) {
            'clientes' => $this->importClients($rows),
            'materiales' => $this->importMaterials($rows),
            'productos' => $this->importProducts($rows),
        }, 3);

        if ($catalog === 'clientes' && ($result['created'] > 0 || $result['updated'] > 0)) {
            FiscalAlerts::forget();
        }

        AuditLog::create([
            'usuario_id' => $user->id,
            'accion' => 'catalogo.importacion_excel',
            'entidad' => $catalog,
            'entidad_id' => 0,
            'detalles' => [
                'archivo' => $file->getClientOriginalName(),
                'creados' => $result['created'],
                'actualizados' => $result['updated'],
                'errores' => count($result['errors']),
            ],
        ]);

        return $result;
    }

    /**
     * @return list<array{line: int, data: array<string, string>}>
     */
    private function readSheetRows(string $filePath): array
    {
        $reader = new Reader;
        $parsed = [];

        try {
            $reader->open($filePath);
            foreach ($reader->getSheetIterator() as $sheet) {
                $headers = null;
                $lineNumber = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    $lineNumber++;
                    if ($row->isEmpty()) {
                        continue;
                    }

                    $cells = $row->toArray();
                    if ($headers === null) {
                        $headers = [];
                        foreach ($cells as $idx => $val) {
                            $headers[$idx] = $this->normalizeHeader($this->stringifyCell($val));
                        }

                        continue;
                    }

                    $mapped = [];
                    $hasValue = false;
                    foreach ($headers as $idx => $headerName) {
                        if ($headerName === '') {
                            continue;
                        }
                        $cellVal = trim($this->stringifyCell($cells[$idx] ?? null));
                        if ($cellVal !== '') {
                            $hasValue = true;
                        }
                        $mapped[$headerName] = $cellVal;
                    }

                    if ($hasValue) {
                        $parsed[] = ['line' => $lineNumber, 'data' => $mapped];
                    }

                    if (count($parsed) > self::MAX_ROWS) {
                        throw ValidationException::withMessages([
                            'archivo_excel' => 'El archivo supera el máximo de '.self::MAX_ROWS.' filas por carga.',
                        ]);
                    }
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return $parsed;
    }

    /**
     * @param  list<array{line: int, data: array<string, string>}>  $rows
     * @return array{created: int, updated: int, errors: list<string>}
     */
    private function importClients(array $rows): array
    {
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($rows as $entry) {
            $line = $entry['line'];
            $d = $entry['data'];
            $name = trim($d['nombre_comercial'] ?? $d['nombre'] ?? '');

            if ($name === '') {
                $errors[] = "Fila {$line}: falta «nombre_comercial».";

                continue;
            }

            $existing = Client::query()->whereRaw('LOWER(nombre) = ?', [mb_strtolower($name)])->first();
            $fiscalAddr = [
                'calle' => $d['calle'] ?? '',
                'numero' => $d['numero'] ?? '',
                'colonia' => $d['colonia'] ?? '',
                'codigo_postal' => $d['codigo_postal'] ?? '',
                'ciudad' => $d['ciudad'] ?? '',
                'estado' => $d['estado'] ?? '',
            ];

            $payload = [
                'nombre' => $name,
                'razon_social' => ($d['razon_social'] ?? '') ?: null,
                'rfc' => InputRules::normalizeRfc($d['rfc'] ?? null),
                'correo_empresa' => InputRules::normalizeEmail($d['correo_empresa'] ?? null),
                'telefono' => InputRules::normalizePhone($d['telefono'] ?? null),
                'correo' => InputRules::normalizeEmail($d['correo_contacto'] ?? $d['correo'] ?? null),
                'contacto_titulo' => ($d['contacto_cargo'] ?? '') ?: null,
                'contacto_nombre' => ($d['contacto_nombre'] ?? '') ?: null,
                'contacto_puesto' => ($d['contacto_puesto'] ?? '') ?: null,
                'direccion_fiscal_datos' => $fiscalAddr,
                'misma_direccion_entrega' => true,
                'notas' => ($d['notas'] ?? '') ?: null,
            ];

            $validator = Validator::make($payload, InputRules::clientRules($existing?->id), InputRules::clientMessages());
            if ($validator->fails()) {
                $errors[] = "Fila {$line} ({$name}): ".$validator->errors()->first();

                continue;
            }

            $validated = $validator->validated();
            $addresses = Client::resolveAddressesForSave($validated + ['misma_direccion_entrega' => true], true);
            unset($validated['misma_direccion_entrega']);

            if ($existing) {
                $existing->update(array_merge($validated, $addresses));
                $updated++;
            } else {
                Client::create(array_merge($validated, $addresses));
                $created++;
            }
        }

        return ['created' => $created, 'updated' => $updated, 'errors' => $errors];
    }

    /**
     * @param  list<array{line: int, data: array<string, string>}>  $rows
     * @return array{created: int, updated: int, errors: list<string>}
     */
    private function importMaterials(array $rows): array
    {
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($rows as $entry) {
            $line = $entry['line'];
            $d = $entry['data'];
            $name = trim($d['nombre'] ?? '');

            if ($name === '') {
                $errors[] = "Fila {$line}: falta «nombre» del material.";

                continue;
            }

            $rawKind = mb_strtolower(trim($d['tipo'] ?? 'fundicion'));
            $kind = in_array($rawKind, ['modelo', 'modelos'], true) ? 'modelo' : 'fundicion';
            $loadGroup = $kind === 'fundicion'
                ? Material::normalizeLoadGroup($d['grupo_carga'] ?? $d['familia_carga'] ?? null)
                : null;
            $desc = trim($d['descripcion'] ?? '') ?: null;

            $existing = Material::query()->whereRaw('LOWER(nombre) = ?', [mb_strtolower($name)])->first();
            if ($existing) {
                $existing->update([
                    'tipo' => $kind,
                    'familia_carga' => $loadGroup,
                    'descripcion' => $desc,
                ]);
                $updated++;
            } else {
                Material::create([
                    'nombre' => $name,
                    'tipo' => $kind,
                    'familia_carga' => $loadGroup,
                    'descripcion' => $desc,
                ]);
                $created++;
            }
        }

        return ['created' => $created, 'updated' => $updated, 'errors' => $errors];
    }

    /**
     * @param  list<array{line: int, data: array<string, string>}>  $rows
     * @return array{created: int, updated: int, errors: list<string>}
     */
    private function importProducts(array $rows): array
    {
        $created = 0;
        $updated = 0;
        $errors = [];

        $materialsByLower = Material::query()
            ->get(['id', 'nombre'])
            ->keyBy(static fn (Material $m): string => mb_strtolower(trim($m->nombre)));

        foreach ($rows as $entry) {
            $line = $entry['line'];
            $d = $entry['data'];
            $internalCode = mb_strtoupper(trim($d['codigo_interno'] ?? ''));
            $name = trim($d['nombre'] ?? '');
            $materialName = trim($d['material'] ?? '');
            $weightRaw = str_replace(',', '.', trim($d['peso_unitario_kg'] ?? '0'));

            if ($internalCode === '' || $name === '') {
                $errors[] = "Fila {$line}: «codigo_interno» y «nombre» son obligatorios.";

                continue;
            }

            $material = $materialsByLower->get(mb_strtolower($materialName));
            if (! $material instanceof Material) {
                $errors[] = "Fila {$line} ({$internalCode}): no existe el material «{$materialName}» en el catálogo.";

                continue;
            }

            if (! is_numeric($weightRaw) || (float) $weightRaw < 0) {
                $errors[] = "Fila {$line} ({$internalCode}): «peso_unitario_kg» debe ser un número mayor o igual a 0.";

                continue;
            }

            $machiningRaw = mb_strtolower(trim($d['requiere_maquinado'] ?? 'no'));
            $requiresMachining = in_array($machiningRaw, ['si', 'sí', '1', 'true', 'yes', 's'], true);
            $clientCode = trim($d['codigo_cliente'] ?? '') ?: null;

            $existing = Product::query()->whereRaw('UPPER(codigo_interno) = ?', [$internalCode])->first();
            $attrs = [
                'codigo_interno' => $internalCode,
                'codigo_cliente' => $clientCode,
                'nombre' => $name,
                'material_id' => $material->id,
                'peso_unitario_kg' => round((float) $weightRaw, 3),
                'requiere_maquinado' => $requiresMachining,
            ];

            if ($existing) {
                $existing->update($attrs);
                $updated++;
            } else {
                Product::create($attrs);
                $created++;
            }
        }

        return ['created' => $created, 'updated' => $updated, 'errors' => $errors];
    }

    private function normalizeHeader(string $header): string
    {
        return Str::snake(Str::ascii(mb_strtolower(trim($header))));
    }

    private function stringifyCell(mixed $val): string
    {
        if ($val === null) {
            return '';
        }
        if ($val instanceof \DateTimeInterface) {
            return $val->format('Y-m-d');
        }
        if (is_bool($val)) {
            return $val ? '1' : '0';
        }
        if (is_scalar($val)) {
            return (string) $val;
        }

        return '';
    }
}

