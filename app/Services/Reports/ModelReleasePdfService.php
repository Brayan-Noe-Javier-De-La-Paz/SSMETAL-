<?php

namespace App\Services\Reports;

use App\Models\Attachment;
use App\Models\CarRequest;
use App\Models\Order;
use App\Models\User;
use App\Models\ValidationForm;
use App\Services\Engineering\AttachmentService;
use App\Services\Quality\ValidationFormService;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Genera y resguarda los PDFs oficiales (y sus versiones firmadas) de Dictamen de Liberación
 * y de Apertura de Rechazo (CAR / SCAR) en Control de Calidad.
 */
class ModelReleasePdfService
{
    public const CATEGORY_RELEASE_GENERATED = 'formato_liberacion_generado';

    public const CATEGORY_RELEASE_SIGNED = 'formato_liberacion_firmado';

    public const CATEGORY_REJECTION_GENERATED = 'formato_car_apertura_generado';

    public const CATEGORY_REJECTION_SIGNED = 'formato_car_apertura_firmado';

    public const CATEGORY_ING_RELEASE_GENERATED = 'formato_liberacion_ing_generado';

    public const CATEGORY_ING_RELEASE_SIGNED = 'formato_liberacion_ing_firmado';

    public const CATEGORY_ING_REJECTION_GENERATED = 'formato_car_apertura_ing_generado';

    public const CATEGORY_ING_REJECTION_SIGNED = 'formato_car_apertura_ing_firmado';

    public function __construct(
        private readonly AttachmentService $attachments,
        private readonly ValidationFormService $validationForms,
        private readonly CarPdfService $carPdf,
    ) {}

    public function renderRelease(Order $order, string $inspectorName, string $notes = '', string $area = 'calidad', ?User $actor = null): DomPdfDocument
    {
        $order->loadMissing([
            'purchaseOrder.client',
            'product',
            'material',
            'engineeringModelReleasedBy',
        ]);

        $cycleNumber = $this->validationForms->activeCycleNumber($order->id);
        $ingForm = $this->validationForms->latestFor($order->id, ValidationForm::TYPE_ING_RDM);
        $cclForm = $area === 'calidad'
            ? $this->validationForms->latestFor($order->id, ValidationForm::TYPE_CCL_RDM)
            : null;

        $ssmfPath = file_exists(public_path('Imagenes/logo-ssmf.png'))
            ? public_path('Imagenes/logo-ssmf.png')
            : (file_exists(public_path('Imagenes/Logo.png')) ? public_path('Imagenes/Logo.png') : null);
        $ssmfLogo = $ssmfPath ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($ssmfPath)) : null;

        $measurements = $this->extractMeasurements($cclForm, $ingForm);
        $signatures = app(OrderSignatureResolver::class)->resolveForOrder($order, $actor, $area);

        return Pdf::loadView('pdf.formats.model-release', [
            'area' => $area,
            'order' => $order,
            'cycleNumber' => $cycleNumber,
            'ingFolio' => $ingForm?->folio,
            'cclFolio' => $cclForm?->folio,
            'measurements' => $measurements,
            'inspectorName' => $inspectorName,
            'notes' => trim($notes),
            'ssmfLogo' => $ssmfLogo,
            'signatures' => $signatures,
        ])->setPaper('letter', 'portrait');
    }

    /**
     * @return list<array{codigo: string, nominal: string, tol_mas: string, tol_menos: string, medido: string, desviacion: string, estado: string}>
     */
    private function extractMeasurements(?ValidationForm $cclForm, ?ValidationForm $ingForm): array
    {
        $source = $cclForm ?? $ingForm;
        $datos = is_array($source?->datos_json) ? $source->datos_json : [];
        $list = is_array($datos['cotas_lista'] ?? null) ? $datos['cotas_lista'] : [];

        if ($list === [] && is_array($datos['cotas'] ?? null)) {
            foreach ($datos['cotas'] as $letter => $row) {
                if (($row['estado'] ?? 'vacio') === 'vacio') {
                    continue;
                }
                $list[] = array_merge(['codigo' => (string) $letter], $row);
            }
        }

        $fmtNum = static fn ($v): string => ($v === null || $v === '') ? '—' : number_format((float) $v, 3, '.', '');
        $fmtDev = static function ($v): string {
            if ($v === null || $v === '') {
                return '—';
            }
            $f = (float) $v;

            return ($f >= 0 ? '+' : '').number_format($f, 3, '.', '');
        };

        $rows = [];
        foreach ($list as $item) {
            if (! is_array($item)) {
                continue;
            }
            $rows[] = [
                'codigo' => (string) ($item['codigo'] ?? '—'),
                'nominal' => $fmtNum($item['nominal'] ?? null),
                'tol_mas' => $fmtNum($item['tol_mas_efectiva'] ?? $item['tol_mas'] ?? null),
                'tol_menos' => $fmtNum($item['tol_menos_efectiva'] ?? $item['tol_menos'] ?? null),
                'medido' => $fmtNum($item['medido'] ?? null),
                'desviacion' => $fmtDev($item['desviacion'] ?? null),
                'estado' => strtoupper((string) ($item['estado'] ?? '')),
            ];
        }

        return $rows;
    }

    public function releaseFilename(Order $order, int $cycleNumber): string
    {
        return $this->attachments->pathResolver()->buildOrderDocumentFilename(
            'LIBERACION-MODELO',
            $order,
            'pdf',
            "C{$cycleNumber}",
        );
    }

    public function syncReleaseGenerated(Order $order, User $user, string $notes = ''): Attachment
    {
        $cycle = $this->validationForms->activeCycleNumber($order->id);
        $this->purgeCycleDrafts(
            $order,
            [self::CATEGORY_REJECTION_GENERATED, self::CATEGORY_REJECTION_SIGNED],
            $cycle,
            $user,
        );

        $filename = $this->releaseFilename($order, $cycle);
        $binary = $this->renderRelease($order, (string) $user->nombre, $notes, 'calidad', $user)->output();

        return $this->upsertGeneratedPdf(
            $order,
            self::CATEGORY_RELEASE_GENERATED,
            $filename,
            $binary,
            "Acta de liberación de modelo (Ciclo #{$cycle}) generada por Calidad",
            $user,
        );
    }

    public function attachReleaseSigned(Order $order, UploadedFile $file, User $user, ?string $notes = null): Attachment
    {
        $cycle = $this->validationForms->activeCycleNumber($order->id);
        $safeOrder = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $order->codigo) ?: (string) $order->id;

        return $this->attachments->store(
            $file,
            Order::class,
            $order->id,
            self::CATEGORY_RELEASE_SIGNED,
            $user,
            $notes ?: "Acta de liberación de modelo (Ciclo #{$cycle}) firmada",
            "LIBERACION_MODELO_C{$cycle}_{$safeOrder}_FIRMADO",
        );
    }

    /**
     * Genera el PDF oficial de Dictamen de Rechazo (distinto al Reporte de Corrección CAR/SCAR).
     *
     * @param  array{tipo: string, categoria_origen: string, proveedor_externo: ?string, motivo: string, accion_requerida: string}  $draft
     */
    public function syncRejectionDraftPdf(Order $order, array $draft, User $user): Attachment
    {
        $order->loadMissing(['purchaseOrder.client', 'product', 'material']);
        $cycle = $this->validationForms->activeCycleNumber($order->id);
        $this->purgeCycleDrafts(
            $order,
            [self::CATEGORY_RELEASE_GENERATED, self::CATEGORY_RELEASE_SIGNED],
            $cycle,
            $user,
        );

        $tipo = strtoupper($draft['tipo'] ?: 'CAR');
        $filename = $this->attachments->pathResolver()->buildOrderDocumentFilename(
            "RECHAZO-{$tipo}",
            $order,
            'pdf',
            "C{$cycle}",
        );

        $ingForm = $this->validationForms->latestFor($order->id, ValidationForm::TYPE_ING_RDM);
        $cclForm = $this->validationForms->latestFor($order->id, ValidationForm::TYPE_CCL_RDM);
        $outCotas = is_array($cclForm?->cotas_fuera_json) ? $cclForm->cotas_fuera_json : [];

        $ssmfPath = file_exists(public_path('Imagenes/logo-ssmf.png'))
            ? public_path('Imagenes/logo-ssmf.png')
            : (file_exists(public_path('Imagenes/Logo.png')) ? public_path('Imagenes/Logo.png') : null);
        $ssmfLogo = $ssmfPath ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($ssmfPath)) : null;

        $meta = $this->parseRejectionDraftMeta($draft['motivo'], $draft['accion_requerida']);
        $signatures = app(OrderSignatureResolver::class)->resolveForOrder($order, $user, 'calidad');

        $binary = Pdf::loadView('pdf.formats.model-rejection', [
            'order' => $order,
            'cycleNumber' => $cycle,
            'tipo' => $tipo,
            'categoriaOrigen' => $draft['categoria_origen'],
            'proveedorExterno' => $draft['proveedor_externo'],
            'inspectorName' => (string) $user->nombre,
            'ingFolio' => $ingForm?->folio,
            'cclFolio' => $cclForm?->folio,
            'outOfToleranceCotas' => $outCotas,
            'meta' => $meta,
            'ssmfLogo' => $ssmfLogo,
            'signatures' => $signatures,
        ])->setPaper('letter', 'portrait')->output();

        return $this->upsertGeneratedPdf(
            $order,
            self::CATEGORY_REJECTION_GENERATED,
            $filename,
            $binary,
            "Dictamen de rechazo {$tipo} (Ciclo #{$cycle}) generado por Calidad",
            $user,
        );
    }

    /**
     * @return array{severidad: string, detectado_en: string, disposicion: string, fecha_compromiso: string, contencion: string, causa_raiz: string, motivo_limpio: string, accion_limpia: string}
     */
    private function parseRejectionDraftMeta(string $rawReason, string $rawAction): array
    {
        $parsed = \App\Support\CarDetailFormatter::parse($rawReason, $rawAction);

        return [
            'severidad' => $parsed['severidad'],
            'detectado_en' => $parsed['detectado_en'],
            'disposicion' => $parsed['disposicion'],
            'fecha_compromiso' => $parsed['fecha_compromiso'],
            'contencion' => $parsed['contencion'],
            'causa_raiz' => $parsed['causa_raiz'],
            'motivo_limpio' => $parsed['motivo'],
            'accion_limpia' => $parsed['accion'],
        ];
    }

    public function attachRejectionSigned(Order $order, string $tipo, UploadedFile $file, User $user, ?string $notes = null): Attachment
    {
        $cycle = $this->validationForms->activeCycleNumber($order->id);
        $safeType = strtoupper($tipo ?: 'CAR');
        $safeOrder = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $order->codigo) ?: (string) $order->id;

        return $this->attachments->store(
            $file,
            Order::class,
            $order->id,
            self::CATEGORY_REJECTION_SIGNED,
            $user,
            $notes ?: "Formato de apertura {$safeType} (Ciclo #{$cycle}) firmado",
            "APERTURA_{$safeType}_C{$cycle}_{$safeOrder}_FIRMADO",
        );
    }

    public function syncEngineeringReleaseGenerated(Order $order, User $user, string $notes = ''): Attachment
    {
        $cycle = $this->validationForms->activeCycleNumber($order->id);
        $this->purgeCycleDrafts(
            $order,
            [self::CATEGORY_ING_REJECTION_GENERATED, self::CATEGORY_ING_REJECTION_SIGNED],
            $cycle,
            $user,
        );

        $filename = $this->attachments->pathResolver()->buildOrderDocumentFilename(
            'LIBERACION-INGENIERIA',
            $order,
            'pdf',
            "C{$cycle}",
        );
        $binary = $this->renderRelease($order, (string) $user->nombre, $notes, 'ingenieria', $user)->output();

        return $this->upsertGeneratedPdf(
            $order,
            self::CATEGORY_ING_RELEASE_GENERATED,
            $filename,
            $binary,
            "Acta de liberación técnica de modelo (Ciclo #{$cycle}) generada por Ingeniería",
            $user,
        );
    }

    public function attachEngineeringReleaseSigned(Order $order, UploadedFile $file, User $user, ?string $notes = null): Attachment
    {
        $cycle = $this->validationForms->activeCycleNumber($order->id);
        $safeOrder = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $order->codigo) ?: (string) $order->id;

        return $this->attachments->store(
            $file,
            Order::class,
            $order->id,
            self::CATEGORY_ING_RELEASE_SIGNED,
            $user,
            $notes ?: "Acta de liberación técnica de modelo (Ciclo #{$cycle}) firmada por Ingeniería",
            "LIBERACION_INGENIERIA_C{$cycle}_{$safeOrder}_FIRMADO",
        );
    }

    /**
     * Genera el PDF oficial de Dictamen de Rechazo desde Ingeniería.
     *
     * @param  array{tipo: string, categoria_origen: string, proveedor_externo: ?string, motivo: string, accion_requerida: string}  $draft
     */
    public function syncEngineeringRejectionDraftPdf(Order $order, array $draft, User $user): Attachment
    {
        $order->loadMissing(['purchaseOrder.client', 'product', 'material']);
        $cycle = $this->validationForms->activeCycleNumber($order->id);
        $this->purgeCycleDrafts(
            $order,
            [self::CATEGORY_ING_RELEASE_GENERATED, self::CATEGORY_ING_RELEASE_SIGNED],
            $cycle,
            $user,
        );

        $tipo = strtoupper($draft['tipo'] ?: 'CAR');
        $filename = $this->attachments->pathResolver()->buildOrderDocumentFilename(
            "RECHAZO-ING-{$tipo}",
            $order,
            'pdf',
            "C{$cycle}",
        );

        $ingForm = $this->validationForms->latestFor($order->id, ValidationForm::TYPE_ING_RDM);
        $outCotas = is_array($ingForm?->cotas_fuera_json) ? $ingForm->cotas_fuera_json : [];

        $ssmfPath = file_exists(public_path('Imagenes/logo-ssmf.png'))
            ? public_path('Imagenes/logo-ssmf.png')
            : (file_exists(public_path('Imagenes/Logo.png')) ? public_path('Imagenes/Logo.png') : null);
        $ssmfLogo = $ssmfPath ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($ssmfPath)) : null;

        $meta = $this->parseRejectionDraftMeta($draft['motivo'], $draft['accion_requerida']);
        $signatures = app(OrderSignatureResolver::class)->resolveForOrder($order, $user, 'ingenieria');

        $binary = Pdf::loadView('pdf.formats.model-rejection', [
            'area' => 'ingenieria',
            'order' => $order,
            'cycleNumber' => $cycle,
            'tipo' => $tipo,
            'categoriaOrigen' => $draft['categoria_origen'],
            'proveedorExterno' => $draft['proveedor_externo'],
            'inspectorName' => (string) $user->nombre,
            'ingFolio' => $ingForm?->folio,
            'cclFolio' => null,
            'outOfToleranceCotas' => $outCotas,
            'meta' => $meta,
            'ssmfLogo' => $ssmfLogo,
            'signatures' => $signatures,
        ])->setPaper('letter', 'portrait')->output();

        return $this->upsertGeneratedPdf(
            $order,
            self::CATEGORY_ING_REJECTION_GENERATED,
            $filename,
            $binary,
            "Dictamen de rechazo {$tipo} (Ciclo #{$cycle}) generado por Ingeniería",
            $user,
        );
    }

    public function attachEngineeringRejectionSigned(Order $order, string $tipo, UploadedFile $file, User $user, ?string $notes = null): Attachment
    {
        $cycle = $this->validationForms->activeCycleNumber($order->id);
        $safeType = strtoupper($tipo ?: 'CAR');
        $safeOrder = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $order->codigo) ?: (string) $order->id;

        return $this->attachments->store(
            $file,
            Order::class,
            $order->id,
            self::CATEGORY_ING_REJECTION_SIGNED,
            $user,
            $notes ?: "Formato de apertura {$safeType} (Ciclo #{$cycle}) firmado por Ingeniería",
            "APERTURA_ING_{$safeType}_C{$cycle}_{$safeOrder}_FIRMADO",
        );
    }

    public function latestForCycle(int $orderId, string $category, int $cycle): ?Attachment
    {
        return Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $orderId)
            ->where('categoria', $category)
            ->where(function ($q) use ($cycle): void {
                $q->whereLike('nombre_original', "%_C{$cycle}_%")
                    ->orWhereLike('nombre_original', "%_C{$cycle}.%");
            })
            ->latest('id')
            ->first();
    }

    /**
     * Elimina borradores (generados y firmados) del dictamen opuesto en el ciclo activo
     * para garantizar exclusión mutua entre Liberación de modelo y Rechazo CAR/SCAR.
     *
     * @param  list<string>  $categories
     */
    private function purgeCycleDrafts(Order $order, array $categories, int $cycle, User $user): int
    {
        $stale = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->whereIn('categoria', $categories)
            ->where(function ($q) use ($cycle): void {
                $q->whereLike('nombre_original', "%_C{$cycle}_%")
                    ->orWhereLike('nombre_original', "%_C{$cycle}.%");
            })
            ->get();

        foreach ($stale as $attachment) {
            $path = $attachment->ruta_storage;
            $attachment->delete();
            if ($path) {
                AttachmentService::resolveDiskForPath($path)?->delete($path);
            }
        }

        return $stale->count();
    }

    private function upsertGeneratedPdf(
        Order $order,
        string $category,
        string $filename,
        string $binary,
        string $note,
        User $user,
    ): Attachment {
        $disk = Storage::disk(AttachmentService::DISK);
        $existing = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->where('categoria', $category)
            ->where('nombre_original', $filename)
            ->latest('id')
            ->first();

        if ($existing) {
            $disk->put($existing->ruta_storage, $binary);
            $existing->update([
                'tamano_bytes' => strlen($binary),
                'notas' => $note,
            ]);

            return $existing->refresh();
        }

        $relativePath = 'order/'.now()->format('Y/m').'/'.$order->id.'/'.$filename;
        $disk->put($relativePath, $binary);

        return Attachment::create([
            'entidad_tipo' => Order::class,
            'entidad_id' => $order->id,
            'categoria' => $category,
            'nombre_original' => $filename,
            'ruta_storage' => $relativePath,
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'tamano_bytes' => strlen($binary),
            'notas' => $note,
            'subido_por' => $user->id,
        ]);
    }
}

