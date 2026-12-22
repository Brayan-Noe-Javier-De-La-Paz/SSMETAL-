<?php

namespace App\Services\Engineering;

use App\Enums\DocumentCategory;
use App\Models\Client;
use App\Models\Material;
use App\Models\Order;
use App\Models\WarehouseModel;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Resuelve rutas relativas y nombres de archivo legibles para auditoría bajo
 * `storage/app/DOCUMENTACION_SSMF_AND_SFM/` (disco `documents`).
 *
 * Garantiza creación perezosa (no crea directorios vacíos), sanitización estricta
 * contra path traversal y compatibilidad Windows/Linux.
 */
final class DocumentPathResolver
{
    /**
     * Resuelve el directorio relativo (sin slash inicial ni final) para la entidad y categoría.
     */
    public function resolveDirectory(
        string $entityType,
        int $entityId,
        string $category,
        ?string $contextHint = null,
    ): string {
        $docCategory = DocumentCategory::tryFrom($category) ?? DocumentCategory::OTRO;
        $subDir = $docCategory->relativeDirectoryFor($entityType);

        if ($entityType === Order::class && $docCategory->isCarScoped()) {
            $carFolio = $this->extractCarFolio($contextHint);
            if ($carFolio !== null) {
                $subDir .= '/'.$carFolio;
            }
        }

        $root = match ($entityType) {
            Client::class => $this->clientRoot($entityId),
            Order::class => $this->orderRoot($entityId),
            Material::class => $this->materialRoot($entityId),
            WarehouseModel::class => $this->warehouseModelRoot($entityId),
            'proveedor' => $this->supplierRoot($entityId, $contextHint),
            default => '99_OTROS/'.$entityId,
        };

        return $this->normalizeRelativePath("{$root}/{$subDir}");
    }

    /**
     * Genera el nombre de archivo legible para auditoría:
     * `{YYYY-MM-DD}_{TIPO_DOC}_{REFERENCIA}_{short_uuid}.{ext}`
     */
    public function buildFilename(
        string $entityType,
        int $entityId,
        string $category,
        string $extension,
        ?CarbonInterface $date = null,
        ?string $contextHint = null,
    ): string {
        $docCategory = DocumentCategory::tryFrom($category) ?? DocumentCategory::OTRO;
        $datePrefix = ($date ?? now())->format('Y-m-d');
        $docType = $this->sanitizeSegment($docCategory->shortCode(), 'DOC', 24);
        $reference = $this->resolveReference($entityType, $entityId, $docCategory, $contextHint);
        $shortUuid = substr(str_replace('-', '', Str::uuid()->toString()), 0, 8);
        $safeExt = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $extension)) ?: 'bin';

        return "{$datePrefix}_{$docType}_{$reference}_{$shortUuid}.{$safeExt}";
    }

    /**
     * Nombre de descarga estándar para cualquier formato oficial ligado a un pedido:
     * `{FORMATO}_{FOLIO_PEDIDO}_{OC_INTERNA}.{ext}` (o sin OC si no existe).
     */
    public function buildOrderDocumentFilename(
        string $formatCode,
        Order $order,
        string $extension = 'pdf',
        ?string $suffix = null,
    ): string {
        $order->loadMissing('purchaseOrder:id,numero_interno');

        $safeFormat = $this->sanitizeSegment($formatCode, 'FORMATO', 40);
        $safeOrder = $this->sanitizeSegment((string) $order->codigo, 'PED-'.$order->id, 40);
        $rawPo = (string) ($order->purchaseOrder?->numero_interno ?? '');
        $safePo = $rawPo !== '' ? $this->sanitizeSegment($rawPo, '', 40) : '';

        $parts = [$safeFormat, $safeOrder];
        if ($safePo !== '') {
            $parts[] = $safePo;
        }
        if ($suffix !== null && trim($suffix) !== '') {
            $parts[] = $this->sanitizeSegment($suffix, '', 30);
        }

        $base = implode('_', $parts);
        $safeExt = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $extension));

        return $safeExt !== '' ? "{$base}.{$safeExt}" : $base;
    }

    /**
     * Sanitiza un segmento individual de ruta (ASCII, sin acentos, espacios ni caracteres peligrosos).
     */
    public function sanitizeSegment(string $value, string $fallback = 'ITEM', int $maxLength = 50): string
    {
        $ascii = Str::ascii($value);
        $ascii = str_replace(['..', '/', '\\'], '-', $ascii);
        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9\-]+/', '-', $ascii));
        $clean = trim((string) preg_replace('/-+/', '-', $clean), '-');

        if ($maxLength > 0 && strlen($clean) > $maxLength) {
            $clean = rtrim(substr($clean, 0, $maxLength), '-');
        }

        return $clean !== '' ? $clean : $fallback;
    }

    private function clientRoot(int $clientId): string
    {
        $name = (string) (Client::query()->whereKey($clientId)->value('nombre') ?? '');
        $slug = $this->sanitizeSegment($name, 'CLIENTE', 50);

        return "01_CLIENTES/{$clientId}-{$slug}";
    }

    private function orderRoot(int $orderId): string
    {
        /** @var Order|null $order */
        $order = Order::query()
            ->select(['id', 'codigo', 'orden_compra_id', 'creado_en'])
            ->with('purchaseOrder.company:id,codigo')
            ->find($orderId);

        $folio = $this->sanitizeSegment((string) ($order?->codigo ?? "PED-{$orderId}"), "PED-{$orderId}", 40);
        $year = $this->extractOrderYear($order, $folio);
        $company = $this->extractOrderCompany($order, $folio);

        return "02_PEDIDOS/{$year}/{$company}/{$folio}";
    }

    private function materialRoot(int $materialId): string
    {
        $name = (string) (Material::query()->whereKey($materialId)->value('nombre') ?? '');
        $slug = $this->sanitizeSegment($name, 'MATERIAL', 50);

        return "03_CATALOGOS/MATERIALES/{$materialId}-{$slug}";
    }

    private function warehouseModelRoot(int $modelId): string
    {
        $code = (string) (WarehouseModel::query()->whereKey($modelId)->value('codigo_interno') ?? '');
        $safeCode = $this->sanitizeSegment($code, "MOD-{$modelId}", 40);

        return "03_CATALOGOS/MODELOS/{$safeCode}";
    }

    private function supplierRoot(int $supplierId, ?string $name): string
    {
        $slug = $this->sanitizeSegment((string) $name, 'PROVEEDOR', 50);

        return "04_PROVEEDORES/{$supplierId}-{$slug}";
    }

    private function resolveReference(
        string $entityType,
        int $entityId,
        DocumentCategory $docCategory,
        ?string $contextHint,
    ): string {
        if ($entityType === Order::class) {
            if ($docCategory->isCarScoped()) {
                $carFolio = $this->extractCarFolio($contextHint);
                if ($carFolio !== null) {
                    return $carFolio;
                }
            }

            $code = (string) (Order::query()->whereKey($entityId)->value('codigo') ?? '');

            return $this->sanitizeSegment($code, sprintf('PED-%03d', $entityId), 40);
        }

        if ($entityType === Client::class) {
            return sprintf('CLI-%03d', $entityId);
        }

        if ($entityType === Material::class) {
            return sprintf('MAT-%03d', $entityId);
        }

        if ($entityType === WarehouseModel::class) {
            $code = (string) (WarehouseModel::query()->whereKey($entityId)->value('codigo_interno') ?? '');

            return $this->sanitizeSegment($code, sprintf('MOD-%03d', $entityId), 40);
        }

        if ($entityType === 'proveedor') {
            return sprintf('PROV-%03d', $entityId);
        }

        return sprintf('ENT-%03d', $entityId);
    }

    private function extractOrderYear(?Order $order, string $folio): string
    {
        if (preg_match('/-(20\d{2})-/', $folio, $m) === 1) {
            return $m[1];
        }

        $createdAt = $order?->creado_en;
        if ($createdAt instanceof CarbonInterface) {
            return $createdAt->format('Y');
        }

        return now()->format('Y');
    }

    private function extractOrderCompany(?Order $order, string $folio): string
    {
        $companyCode = (string) ($order?->purchaseOrder?->company?->codigo ?? '');
        if ($companyCode !== '') {
            return $this->sanitizeSegment($companyCode, 'GEN', 16);
        }

        if (preg_match('/^([A-Z0-9]{2,10})-/', $folio, $m) === 1) {
            return $m[1];
        }

        return 'GEN';
    }

    private function extractCarFolio(?string $hint): ?string
    {
        if ($hint === null || trim($hint) === '') {
            return null;
        }

        if (preg_match('/\b([A-Z0-9]{2,10}-S?CAR-20\d{2}-\d{3,6})\b/i', $hint, $m) === 1) {
            return $this->sanitizeSegment($m[1], '', 40) ?: null;
        }

        return null;
    }

    private function normalizeRelativePath(string $path): string
    {
        $segments = array_values(array_filter(
            explode('/', str_replace('\\', '/', $path)),
            static fn (string $s): bool => $s !== '' && $s !== '.' && $s !== '..',
        ));

        return implode('/', $segments);
    }
}

