<?php

namespace App\Services\Reports;

use App\Models\Attachment;
use App\Models\CarRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Genera y administra los documentos oficiales (PDF generado y archivo firmado) de cada CAR / SCAR.
 */
class CarPdfService
{
    public const CATEGORY_GENERATED = 'formato_car_generado';

    public const CATEGORY_SIGNED = 'formato_car_firmado';

    public function __construct(private readonly AttachmentService $attachments) {}

    public function render(CarRequest $car, ?string $handlerName = null): DomPdfDocument
    {
        $car->loadMissing([
            'order.purchaseOrder.client',
            'order.product',
            'order.material',
            'creator:id,nombre',
            'handler:id,nombre',
        ]);

        $ssmfPath = file_exists(public_path('Imagenes/logo-ssmf.png'))
            ? public_path('Imagenes/logo-ssmf.png')
            : (file_exists(public_path('Imagenes/Logo.png')) ? public_path('Imagenes/Logo.png') : null);
        $ssmfLogo = $ssmfPath ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($ssmfPath)) : null;

        return Pdf::loadView('pdf.formats.car-report', [
            'car' => $car,
            'handlerName' => $handlerName,
            'ssmfLogo' => $ssmfLogo,
            'rejectionSummary' => $this->cleanRejectionSummary((string) $car->motivo),
            'solutionMeta' => $this->parseSolutionMeta((string) ($car->solucion_aplicada ?? '')),
        ])->setPaper('letter', 'portrait');
    }

    private function cleanRejectionSummary(string $raw): string
    {
        $trimmed = trim($raw);
        if (preg_match('/^\[[^\]]+\]\s*(.*)$/s', $trimmed, $m) === 1) {
            return trim($m[1]);
        }

        return $trimmed;
    }

    /** @return array{ejecucion: string, tipos: string, responsable: string, proveedor: string, fecha: string, texto_limpio: string} */
    private function parseSolutionMeta(string $raw): array
    {
        $meta = [
            'ejecucion' => '',
            'tipos' => '',
            'responsable' => '',
            'proveedor' => '',
            'fecha' => '',
            'texto_limpio' => trim($raw),
        ];

        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/s', trim($raw), $m) === 1) {
            foreach (array_map('trim', explode('·', $m[1])) as $part) {
                if (str_starts_with($part, 'Ejecución:')) {
                    $meta['ejecucion'] = trim(substr($part, strlen('Ejecución:')));
                } elseif (str_starts_with($part, 'Tipo:')) {
                    $meta['tipos'] = trim(substr($part, strlen('Tipo:')));
                } elseif (str_starts_with($part, 'Responsable:')) {
                    $meta['responsable'] = trim(substr($part, strlen('Responsable:')));
                } elseif (str_starts_with($part, 'Proveedor:')) {
                    $meta['proveedor'] = trim(substr($part, strlen('Proveedor:')));
                } elseif (str_starts_with($part, 'Fecha:')) {
                    $meta['fecha'] = trim(substr($part, strlen('Fecha:')));
                }
            }
            $meta['texto_limpio'] = trim($m[2]);
        }

        return $meta;
    }

    public function generatedFilename(CarRequest $car): string
    {
        $car->loadMissing('order:id,codigo');
        $safeType = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($car->tipo ?: 'CAR')) ?: 'CAR';
        $safeCode = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $car->codigo) ?: (string) $car->id;
        $safeOrder = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($car->order?->codigo ?? '')) ?: '';

        return $safeOrder !== ''
            ? "{$safeType}_{$safeCode}_{$safeOrder}_GENERADO.pdf"
            : "{$safeType}_{$safeCode}_GENERADO.pdf";
    }

    public function signedBaseName(CarRequest $car): string
    {
        $car->loadMissing('order:id,codigo');
        $safeType = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($car->tipo ?: 'CAR')) ?: 'CAR';
        $safeCode = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $car->codigo) ?: (string) $car->id;
        $safeOrder = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($car->order?->codigo ?? '')) ?: '';

        return $safeOrder !== ''
            ? "{$safeType}_{$safeCode}_{$safeOrder}_FIRMADO"
            : "{$safeType}_{$safeCode}_FIRMADO";
    }

    public function syncGeneratedAttachment(CarRequest $car, User $user, ?string $handlerName = null): Attachment
    {
        $filename = $this->generatedFilename($car);
        $binary = $this->render($car, $handlerName)->output();
        $disk = Storage::disk(AttachmentService::DISK);

        $existing = $this->generatedAttachment($car);
        if ($existing) {
            $disk->put($existing->ruta_storage, $binary);
            $existing->update([
                'nombre_original' => $filename,
                'tamano_bytes' => strlen($binary),
                'notas' => "Formato {$car->tipo} ({$car->codigo} · Ciclo #{$car->numero_ciclo}) generado automáticamente",
            ]);

            return $existing->refresh();
        }

        $relativePath = 'order/'.now()->format('Y/m').'/'.$car->pedido_id.'/'.$filename;
        $disk->put($relativePath, $binary);

        return Attachment::create([
            'entidad_tipo' => Order::class,
            'entidad_id' => $car->pedido_id,
            'categoria' => self::CATEGORY_GENERATED,
            'nombre_original' => $filename,
            'ruta_storage' => $relativePath,
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'tamano_bytes' => strlen($binary),
            'notas' => "Formato {$car->tipo} ({$car->codigo} · Ciclo #{$car->numero_ciclo}) generado automáticamente",
            'subido_por' => $user->id,
        ]);
    }

    public function attachSignedFile(CarRequest $car, UploadedFile $file, User $user, ?string $notes = null): Attachment
    {
        return $this->attachments->store(
            $file,
            Order::class,
            $car->pedido_id,
            self::CATEGORY_SIGNED,
            $user,
            $notes ?: "Formato {$car->tipo} ({$car->codigo} · Ciclo #{$car->numero_ciclo}) firmado",
            $this->signedBaseName($car),
        );
    }

    public function generatedAttachment(CarRequest $car): ?Attachment
    {
        $filename = $this->generatedFilename($car);

        return Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $car->pedido_id)
            ->where('categoria', self::CATEGORY_GENERATED)
            ->where(function ($q) use ($filename, $car): void {
                $q->where('nombre_original', $filename)
                    ->orWhereLike('nombre_original', '%'.$car->codigo.'%');
            })
            ->latest('id')
            ->first();
    }

    public function signedAttachment(CarRequest $car): ?Attachment
    {
        return Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $car->pedido_id)
            ->where('categoria', self::CATEGORY_SIGNED)
            ->whereLike('nombre_original', '%'.$car->codigo.'%')
            ->latest('id')
            ->first();
    }

    public function hasGeneratedAttachment(CarRequest $car): bool
    {
        return $this->generatedAttachment($car) !== null;
    }

    public function hasSignedAttachment(CarRequest $car): bool
    {
        return $this->signedAttachment($car) !== null;
    }
}

