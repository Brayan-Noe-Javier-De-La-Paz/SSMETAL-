<?php

namespace App\Services\Quality;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\CarRequest;
use App\Models\Order;
use App\Models\User;
use App\Models\ValidationForm;
use App\Services\DocumentCode;
use App\Services\Engineering\AttachmentService;
use App\Services\Reports\ValidationFormPdfService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Gestión integral de los 5 formatos oficiales de validación (Ingeniería y Control de Calidad).
 */
class ValidationFormService
{
    /** @var list<string> */
    public const MOLD_MODEL_KEYS = ['A', 'A1', 'B', 'C', 'D1', 'D2', 'E1', 'E2', 'G1', 'G2'];

    /** @var list<string> */
    public const MOLD_TEMPLATE_KEYS = ['V', 'W', 'x1', 'x2', 'y1', 'y2', 'y3', 'z1', 'z2'];

    /** @var list<string> */
    public const CYCLE_SCOPED_TYPES = [
        ValidationForm::TYPE_ING_RDM,
        ValidationForm::TYPE_CCL_RDM,
    ];

    /** @var list<string> */
    public const VALIDATION_ATTACHMENT_CATEGORIES = [
        'formato_f_ing_rdm_generado',
        'formato_f_ing_rdm_firmado',
        'formato_f_ccl_rdm_generado',
        'formato_f_ccl_rdm_firmado',
    ];

    /** @var list<string> */
    public const VERDICT_ATTACHMENT_CATEGORIES = [
        'formato_liberacion_generado',
        'formato_liberacion_firmado',
        'formato_car_apertura_generado',
        'formato_car_apertura_firmado',
        'formato_liberacion_ing_generado',
        'formato_liberacion_ing_firmado',
        'formato_car_apertura_ing_generado',
        'formato_car_apertura_ing_firmado',
    ];

    /** @var list<string> */
    public const CAR_ATTACHMENT_CATEGORIES = [
        'evidencia_car',
        'formato_car_generado',
        'formato_car_firmado',
    ];

    public function __construct(
        private readonly DimensionalEvaluator $evaluator,
        private readonly AttachmentService $attachments,
    ) {}

    /**
     * Guarda o actualiza un formato dimensional (F-ING-RDM o F-CCL-RDM).
     * Nunca bloquea por cotas fuera de tolerancia; calcula y almacena el aviso.
     *
     * @param  array<string, mixed>  $payload
     */
    public function saveDimensional(
        int $orderId,
        string $type,
        array $payload,
        User $user,
        ?int $formId = null,
    ): ValidationForm {
        $this->authorizeType($type, $user);
        if (! in_array($type, [ValidationForm::TYPE_ING_RDM, ValidationForm::TYPE_CCL_RDM], true)) {
            throw ValidationException::withMessages(['tipo_formato' => 'Tipo de formato dimensional inválido.']);
        }

        $defaultTol = is_numeric($payload['tolerancia_default'] ?? null)
            ? max(0.001, (float) $payload['tolerancia_default'])
            : DimensionalEvaluator::DEFAULT_TOLERANCE;

        if (is_array($payload['cotas_lista'] ?? null)) {
            $eval = $this->evaluator->evaluateDynamic($payload['cotas_lista'], $defaultTol);
            $cotasLista = $eval['cotas_lista'];
        } else {
            $eval = $this->evaluator->evaluate(is_array($payload['cotas'] ?? null) ? $payload['cotas'] : [], $defaultTol);
            $cotasLista = array_values(array_filter(
                $eval['cotas'],
                static fn (array $c): bool => $c['estado'] !== 'vacio',
            ));
        }

        $datos = [
            'ciclo' => $this->activeCycleNumber($orderId),
            'descripcion' => trim((string) ($payload['descripcion'] ?? '')),
            'codigo' => trim((string) ($payload['codigo'] ?? '')),
            'rev_dibujo' => trim((string) ($payload['rev_dibujo'] ?? '00')),
            'prototipo' => (bool) ($payload['prototipo'] ?? false),
            'no_colada' => trim((string) ($payload['no_colada'] ?? '')),
            'tolerancia_default' => $defaultTol,
            'operador' => trim((string) ($payload['operador'] ?? '')),
            'linea' => trim((string) ($payload['linea'] ?? '')),
            'inspecciono' => trim((string) ($payload['inspecciono'] ?? '')),
            'cotas_lista' => $cotasLista,
            'cotas' => $eval['cotas'],
            'resumen_fuera' => $eval['summary'],
        ];

        $observaciones = trim((string) ($payload['observaciones'] ?? ''));
        $fechaInspeccion = trim((string) ($payload['fecha_inspeccion'] ?? ''));
        if ($fechaInspeccion === '' || strtotime($fechaInspeccion) === false) {
            throw ValidationException::withMessages([
                'fechaInspeccion' => 'Captura una fecha válida antes de guardar el formato.',
            ]);
        }

        return $this->upsertForm(
            orderId: $orderId,
            workOrderId: null,
            type: $type,
            fechaInspeccion: $fechaInspeccion,
            datos: $datos,
            observaciones: $observaciones !== '' ? $observaciones : null,
            outOfTolerance: $eval['has_out_of_tolerance'],
            outCotas: $eval['out_of_tolerance'],
            user: $user,
            formId: $formId,
        );
    }

    /**
     * Guarda o actualiza Liberación de Molde (F-CCL-LDM).
     *
     * @param  array<string, mixed>  $payload
     */
    public function saveMoldRelease(
        int $orderId,
        array $payload,
        User $user,
        ?int $workOrderId = null,
        ?int $formId = null,
    ): ValidationForm {
        $this->authorizeType(ValidationForm::TYPE_CCL_LDM, $user);

        $macho = [];
        $hembra = [];
        foreach (self::MOLD_MODEL_KEYS as $key) {
            $macho[$key] = trim((string) ($payload['macho'][$key] ?? ''));
            $hembra[$key] = trim((string) ($payload['hembra'][$key] ?? ''));
        }

        $plantilla = [];
        foreach (self::MOLD_TEMPLATE_KEYS as $key) {
            $plantilla[$key] = trim((string) ($payload['plantilla'][$key] ?? ''));
        }

        $datos = [
            'moldura' => trim((string) ($payload['moldura'] ?? '')),
            'ot_codigo' => trim((string) ($payload['ot_codigo'] ?? '')),
            'inspecciono' => trim((string) ($payload['inspecciono'] ?? $user->nombre)),
            'macho' => $macho,
            'hembra' => $hembra,
            'plantilla' => $plantilla,
        ];

        return $this->upsertForm(
            orderId: $orderId,
            workOrderId: $workOrderId,
            type: ValidationForm::TYPE_CCL_LDM,
            fechaInspeccion: (string) ($payload['fecha_inspeccion'] ?? now()->toDateString()),
            datos: $datos,
            observaciones: trim((string) ($payload['observaciones'] ?? '')) ?: null,
            outOfTolerance: false,
            outCotas: [],
            user: $user,
            formId: $formId,
        );
    }

    /**
     * Guarda o actualiza Material Liberado (F-CCL-MTL).
     *
     * @param  array<string, mixed>  $payload
     */
    public function saveMaterialRelease(
        int $orderId,
        array $payload,
        User $user,
        ?int $workOrderId = null,
        ?int $formId = null,
    ): ValidationForm {
        $this->authorizeType(ValidationForm::TYPE_CCL_MTL, $user);

        $rawItems = is_array($payload['partidas'] ?? null) ? $payload['partidas'] : [];
        $partidas = [];
        foreach ($rawItems as $item) {
            $desc = trim((string) ($item['descripcion'] ?? ''));
            $pzas = trim((string) ($item['pzas'] ?? ''));
            if ($desc === '' && $pzas === '') {
                continue;
            }
            $docs = is_array($item['documentos'] ?? null) ? $item['documentos'] : [];
            $partidas[] = [
                'pzas' => $pzas,
                'descripcion' => $desc,
                'oc' => trim((string) ($item['oc'] ?? '')),
                'material' => trim((string) ($item['material'] ?? '')),
                'peso' => trim((string) ($item['peso'] ?? '')),
                'documentos' => [
                    'CMTR' => ! empty($docs['CMTR']),
                    'VT' => ! empty($docs['VT']),
                    'MT' => ! empty($docs['MT']),
                    'PT' => ! empty($docs['PT']),
                    'RD' => ! empty($docs['RD']),
                ],
            ];
        }

        if ($partidas === []) {
            throw ValidationException::withMessages([
                'partidas' => 'Agrega al menos una partida de material liberado.',
            ]);
        }

        $datos = [
            'cliente' => trim((string) ($payload['cliente'] ?? '')),
            'inspecciono' => trim((string) ($payload['inspecciono'] ?? $user->nombre)),
            'recibio_ventas' => trim((string) ($payload['recibio_ventas'] ?? '')),
            'partidas' => $partidas,
        ];

        return $this->upsertForm(
            orderId: $orderId,
            workOrderId: $workOrderId,
            type: ValidationForm::TYPE_CCL_MTL,
            fechaInspeccion: (string) ($payload['fecha_inspeccion'] ?? now()->toDateString()),
            datos: $datos,
            observaciones: trim((string) ($payload['observaciones'] ?? '')) ?: null,
            outOfTolerance: false,
            outCotas: [],
            user: $user,
            formId: $formId,
        );
    }

    /**
     * Guarda o actualiza Reporte de Rechazo Interno (F-CCL-RRI).
     *
     * @param  array<string, mixed>  $payload
     */
    public function saveInternalRejection(
        int $orderId,
        array $payload,
        User $user,
        ?int $workOrderId = null,
        ?int $formId = null,
    ): ValidationForm {
        $this->authorizeType(ValidationForm::TYPE_CCL_RRI, $user);

        $causa = trim((string) ($payload['causa'] ?? ''));
        if (mb_strlen($causa) < 5) {
            throw ValidationException::withMessages([
                'causa' => 'Describe la causa del rechazo interno (mínimo 5 caracteres).',
            ]);
        }

        $datos = [
            'cliente' => trim((string) ($payload['cliente'] ?? '')),
            'detectado_en' => trim((string) ($payload['detectado_en'] ?? 'Laboratorio')),
            'nombre_inspector' => trim((string) ($payload['nombre_inspector'] ?? $user->nombre)),
            'descripcion' => trim((string) ($payload['descripcion'] ?? '')),
            'material' => trim((string) ($payload['material'] ?? '')),
            'cantidad' => trim((string) ($payload['cantidad'] ?? '')),
            'causa' => $causa,
            'desviacion' => (bool) ($payload['desviacion'] ?? false),
            'reparacion' => (bool) ($payload['reparacion'] ?? false),
            'autorizo' => trim((string) ($payload['autorizo'] ?? '')),
        ];

        return $this->upsertForm(
            orderId: $orderId,
            workOrderId: $workOrderId,
            type: ValidationForm::TYPE_CCL_RRI,
            fechaInspeccion: (string) ($payload['fecha_inspeccion'] ?? now()->toDateString()),
            datos: $datos,
            observaciones: trim((string) ($payload['observaciones'] ?? '')) ?: null,
            outOfTolerance: false,
            outCotas: [],
            user: $user,
            formId: $formId,
        );
    }

    /**
     * Sube y vincula el archivo PDF/imagen firmado al formato, marcándolo como "firmado".
     */
    public function attachSignedFile(
        int $formId,
        UploadedFile $file,
        User $user,
        ?string $notes = null,
    ): ValidationForm {
        $form = ValidationForm::query()->with('order:id,codigo')->findOrFail($formId);
        $this->authorizeType($form->tipo_formato, $user);

        if ($form->isSigned() && ! $user->isMaster()) {
            throw ValidationException::withMessages([
                'signedFile' => 'Este formato ya tiene un documento firmado cargado y no admite cambios.',
            ]);
        }

        $safeType = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $form->tipo_formato) ?: 'FORMATO';
        $safeFolio = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $form->folio) ?: (string) $form->id;
        $safeOrder = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($form->order?->codigo ?? '')) ?: '';
        $signedBaseName = $safeOrder !== ''
            ? "{$safeType}_{$safeFolio}_{$safeOrder}_FIRMADO"
            : "{$safeType}_{$safeFolio}_FIRMADO";

        $category = ValidationForm::attachmentCategoryFor($form->tipo_formato);
        $attachment = $this->attachments->store(
            $file,
            Order::class,
            $form->pedido_id,
            $category,
            $user,
            $notes ?: "Formato {$form->tipo_formato} ({$form->folio}) firmado",
            $signedBaseName,
        );

        return DB::transaction(function () use ($form, $attachment, $user): ValidationForm {
            $locked = ValidationForm::query()->lockForUpdate()->findOrFail($form->id);
            $wasSigned = $locked->isSigned();
            if ($wasSigned && ! $user->isMaster()) {
                throw ValidationException::withMessages([
                    'signedFile' => 'Este formato ya tiene un documento firmado cargado y no admite cambios.',
                ]);
            }
            $locked->update([
                'adjunto_firmado_id' => $attachment->id,
                'estatus' => ValidationForm::STATUS_SIGNED,
                'actualizado_por' => $user->id,
            ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => $wasSigned ? 'formato.firmado_reemplazado_master' : 'formato.firmado_subido',
                'entidad' => 'formatos_validacion',
                'entidad_id' => $locked->id,
                'detalles' => [
                    'tipo' => $locked->tipo_formato,
                    'folio' => $locked->folio,
                    'pedido_id' => $locked->pedido_id,
                    'adjunto_id' => $attachment->id,
                    'archivo' => $attachment->nombre_original,
                    'override_master' => $wasSigned,
                ],
            ]);

            return $locked->fresh(['signedAttachment']);
        }, 3);
    }

    /**
     * Ciclo de validación activo del pedido (Ciclo 1 sin CARs atendidos; cada CAR/SCAR reenviado abre un nuevo ciclo).
     */
    public function activeCycleNumber(int $orderId): int
    {
        return CarRequest::query()
            ->where('pedido_id', $orderId)
            ->where('estado', '!=', 'abierto')
            ->count() + 1;
    }

    public function activeCycleNumberForOrder(Order $order): int
    {
        if ($order->relationLoaded('carRequests')) {
            return $order->carRequests
                ->filter(static fn (CarRequest $car): bool => $car->estado !== 'abierto')
                ->count() + 1;
        }

        return $this->activeCycleNumber($order->id);
    }

    public function formCycleNumber(ValidationForm $form): int
    {
        return max(1, (int) ($form->datos_json['ciclo'] ?? 1));
    }

    /**
     * Separa los adjuntos del pedido en la carpeta del ciclo activo (documentos base del pedido + formatos del ciclo actual)
     * y los documentos de ciclos anteriores (formatos dimensionales, dictámenes y CAR/SCAR ya atendidos), agrupados por ciclo.
     *
     * @param  Collection<int, Attachment>  $attachments
     * @param  Collection<int, ValidationForm>  $dimensionalForms
     * @return array{
     *     cycle: int,
     *     active: Collection<int, Attachment>,
     *     previous: Collection<int, Attachment>,
     *     previousByCycle: array<int, Collection<int, Attachment>>
     * }
     */
    public function partitionAttachmentsForCycle(Order $order, Collection $attachments, Collection $dimensionalForms): array
    {
        $cycle = $this->activeCycleNumberForOrder($order);

        if ($cycle <= 1) {
            return [
                'cycle' => 1,
                'active' => $attachments,
                'previous' => collect(),
                'previousByCycle' => [],
            ];
        }

        $formCycleBySignedId = [];
        $formCycleByFolio = [];
        foreach ($dimensionalForms as $form) {
            $formCycle = $this->formCycleNumber($form);
            if ($form->adjunto_firmado_id !== null) {
                $formCycleBySignedId[(int) $form->adjunto_firmado_id] = $formCycle;
            }
            $folio = trim((string) $form->folio);
            if ($folio !== '') {
                $formCycleByFolio[$folio] = $formCycle;
            }
        }

        $carCyclesByCode = $this->carCyclesByCode($order);

        $active = collect();
        $previous = collect();
        /** @var array<int, Collection<int, Attachment>> $previousByCycle */
        $previousByCycle = [];

        $archiveToCycle = static function (Attachment $att, int $attCycle) use ($previous, &$previousByCycle): void {
            $safeCycle = max(1, $attCycle);
            $previous->push($att);
            if (! isset($previousByCycle[$safeCycle])) {
                $previousByCycle[$safeCycle] = collect();
            }
            $previousByCycle[$safeCycle]->push($att);
        };

        foreach ($attachments as $att) {
            $category = (string) $att->categoria;

            if (in_array($category, self::VALIDATION_ATTACHMENT_CATEGORIES, true)) {
                $attCycle = $this->resolveDimensionalAttachmentCycle($att, $formCycleBySignedId, $formCycleByFolio);
                if ($attCycle === $cycle) {
                    $active->push($att);
                } else {
                    $archiveToCycle($att, $attCycle ?? 1);
                }

                continue;
            }

            if (in_array($category, self::VERDICT_ATTACHMENT_CATEGORIES, true)) {
                $attCycle = $this->extractCycleFromAttachment($att);
                if ($attCycle === $cycle) {
                    $active->push($att);
                } else {
                    $archiveToCycle($att, $attCycle ?? 1);
                }

                continue;
            }

            if (in_array($category, self::CAR_ATTACHMENT_CATEGORIES, true)) {
                $attCycle = $this->resolveCarAttachmentCycle($att, $carCyclesByCode);
                if ($attCycle === $cycle) {
                    $active->push($att);
                } else {
                    $archiveToCycle($att, $attCycle ?? 1);
                }

                continue;
            }

            $active->push($att);
        }

        krsort($previousByCycle, SORT_NUMERIC);

        return [
            'cycle' => $cycle,
            'active' => $active,
            'previous' => $previous,
            'previousByCycle' => $previousByCycle,
        ];
    }

    /**
     * @param  array<int, int>  $formCycleBySignedId
     * @param  array<string, int>  $formCycleByFolio
     */
    private function resolveDimensionalAttachmentCycle(
        Attachment $att,
        array $formCycleBySignedId,
        array $formCycleByFolio,
    ): ?int {
        $id = (int) $att->id;
        if (isset($formCycleBySignedId[$id])) {
            return $formCycleBySignedId[$id];
        }

        $notes = (string) ($att->notas ?? '');
        foreach ($formCycleByFolio as $folio => $formCycle) {
            if (str_contains($notes, "({$folio})")) {
                return $formCycle;
            }
        }

        return $this->extractCycleFromAttachment($att);
    }

    /**
     * @return array<string, int>
     */
    private function carCyclesByCode(Order $order): array
    {
        $cars = $order->relationLoaded('carRequests')
            ? $order->carRequests
            : $order->carRequests()->get(['id', 'codigo', 'numero_ciclo']);

        $map = [];
        foreach ($cars as $car) {
            $code = trim((string) $car->codigo);
            if ($code !== '') {
                $map[$code] = max(1, (int) $car->numero_ciclo);
            }
        }

        return $map;
    }

    private function extractCycleFromAttachment(Attachment $att): ?int
    {
        $notes = (string) ($att->notas ?? '');
        if (preg_match('/Ciclo\s*#\s*(\d+)/i', $notes, $m) === 1) {
            return (int) $m[1];
        }

        $name = (string) ($att->nombre_original ?? '');
        if (preg_match('/_C(\d+)(?:[_.])/i', $name, $m) === 1) {
            return (int) $m[1];
        }

        return null;
    }

    /**
     * @param  array<string, int>  $carCyclesByCode
     */
    private function resolveCarAttachmentCycle(Attachment $att, array $carCyclesByCode): ?int
    {
        $haystack = implode(' ', [
            (string) ($att->notas ?? ''),
            (string) ($att->nombre_original ?? ''),
            (string) ($att->ruta_storage ?? ''),
        ]);

        foreach ($carCyclesByCode as $code => $carCycle) {
            if (str_contains($haystack, $code)) {
                return $carCycle;
            }
        }

        return $this->extractCycleFromAttachment($att);
    }

    /**
     * Verifica si existe un formato firmado subido para el pedido (en el ciclo activo para F-ING-RDM / F-CCL-RDM).
     */
    public function hasSignedForm(int $orderId, string $type, ?int $workOrderId = null): bool
    {
        $query = ValidationForm::query()
            ->where('pedido_id', $orderId)
            ->where('tipo_formato', $type)
            ->where('estatus', ValidationForm::STATUS_SIGNED)
            ->whereNotNull('adjunto_firmado_id')
            ->when($workOrderId !== null, static fn ($q) => $q->where(function ($sub) use ($workOrderId): void {
                $sub->where('orden_trabajo_id', $workOrderId)->orWhereNull('orden_trabajo_id');
            }));

        if (! in_array($type, self::CYCLE_SCOPED_TYPES, true)) {
            return $query->exists();
        }

        $activeCycle = $this->activeCycleNumber($orderId);

        return $query->get()->contains(fn (mixed $f): bool => $f instanceof ValidationForm && $this->formCycleNumber($f) === $activeCycle);
    }

    public function latestFor(int $orderId, string $type, ?int $workOrderId = null): ?ValidationForm
    {
        $query = ValidationForm::query()
            ->with('signedAttachment')
            ->where('pedido_id', $orderId)
            ->where('tipo_formato', $type)
            ->where('estatus', '!=', 'revertido')
            ->when($workOrderId !== null, static fn ($q) => $q->where('orden_trabajo_id', $workOrderId))
            ->latest('id');

        if (! in_array($type, self::CYCLE_SCOPED_TYPES, true)) {
            return $query->first();
        }

        $activeCycle = $this->activeCycleNumber($orderId);

        return $query->get()->first(fn (ValidationForm $f): bool => $this->formCycleNumber($f) === $activeCycle);
    }

    /**
     * Elimina un formato dimensional cuando el usuario decide vaciarlo y reiniciar el proceso.
     */
    public function deleteForm(int $formId, User $user): void
    {
        $form = ValidationForm::query()->findOrFail($formId);
        $this->authorizeType($form->tipo_formato, $user);

        DB::transaction(function () use ($form, $user): void {
            $locked = ValidationForm::query()->lockForUpdate()->findOrFail($form->id);
            if ($locked->isSigned() && ! $user->isMaster()) {
                throw ValidationException::withMessages([
                    'formato' => 'No se puede vaciar un formato que ya fue firmado y cargado.',
                ]);
            }
            $details = [
                'tipo' => $locked->tipo_formato,
                'folio' => $locked->folio,
                'pedido_id' => $locked->pedido_id,
                'estatus_previo' => $locked->estatus,
                'override_master' => $locked->isSigned(),
            ];

            $generatedFilename = $this->generatedFilename($locked);
            $generatedCategory = ValidationForm::generatedAttachmentCategoryFor($locked->tipo_formato);

            $locked->delete();

            $generatedAttachment = Attachment::query()
                ->where('entidad_tipo', Order::class)
                ->where('entidad_id', $locked->pedido_id)
                ->where('categoria', $generatedCategory)
                ->where('nombre_original', $generatedFilename)
                ->first();

            if ($generatedAttachment) {
                $disk = AttachmentService::resolveDiskForPath($generatedAttachment->ruta_storage);
                if ($disk && $disk->exists($generatedAttachment->ruta_storage)) {
                    $disk->delete($generatedAttachment->ruta_storage);
                }
                $generatedAttachment->delete();
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'formato.vaciado',
                'entidad' => 'formatos_validacion',
                'entidad_id' => $form->id,
                'detalles' => $details,
            ]);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<array<string, mixed>>  $outCotas
     */
    private function upsertForm(
        int $orderId,
        ?int $workOrderId,
        string $type,
        string $fechaInspeccion,
        array $datos,
        ?string $observaciones,
        bool $outOfTolerance,
        array $outCotas,
        User $user,
        ?int $formId,
    ): ValidationForm {
        return DB::transaction(function () use (
            $orderId,
            $workOrderId,
            $type,
            $fechaInspeccion,
            $datos,
            $observaciones,
            $outOfTolerance,
            $outCotas,
            $user,
            $formId,
        ): ValidationForm {
            $order = Order::query()->with('purchaseOrder')->findOrFail($orderId);
            $companyId = (int) ($order->purchaseOrder?->empresa_id ?? 1);
            $meta = ValidationForm::metaFor($type);

            /** @var ValidationForm|null $existing */
            $existing = $formId !== null
                ? ValidationForm::query()->lockForUpdate()->where('pedido_id', $order->id)->find($formId)
                : null;

            if ($existing) {
                if ($existing->isSigned() && ! $user->isMaster()) {
                    throw ValidationException::withMessages([
                        'formato' => 'Este formato ya fue firmado y cargado; no admite correcciones.',
                    ]);
                }
                $existing->update([
                    'orden_trabajo_id' => $workOrderId ?? $existing->orden_trabajo_id,
                    'fecha_inspeccion' => $fechaInspeccion ?: now()->toDateString(),
                    'fuera_de_tolerancia' => $outOfTolerance,
                    'cotas_fuera_json' => $outCotas,
                    'datos_json' => $datos,
                    'observaciones' => $observaciones,
                    'estatus' => $existing->isSigned() ? ValidationForm::STATUS_SIGNED : ValidationForm::STATUS_GENERATED,
                    'actualizado_por' => $user->id,
                ]);
                $form = $existing->refresh();
            } else {
                $folio = DocumentCode::next($companyId, $meta['series']);
                $form = ValidationForm::create([
                    'empresa_id' => $companyId,
                    'pedido_id' => $order->id,
                    'orden_trabajo_id' => $workOrderId,
                    'tipo_formato' => $type,
                    'version_formato' => $meta['version'],
                    'fecha_revision' => $meta['revision'],
                    'folio' => $folio,
                    'fecha_inspeccion' => $fechaInspeccion ?: now()->toDateString(),
                    'estatus' => ValidationForm::STATUS_GENERATED,
                    'fuera_de_tolerancia' => $outOfTolerance,
                    'cotas_fuera_json' => $outCotas,
                    'datos_json' => $datos,
                    'observaciones' => $observaciones,
                    'creado_por' => $user->id,
                    'actualizado_por' => $user->id,
                ]);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'formato.guardado',
                'entidad' => 'formatos_validacion',
                'entidad_id' => $form->id,
                'detalles' => [
                    'tipo' => $type,
                    'folio' => $form->folio,
                    'pedido' => $order->codigo,
                    'fuera_de_tolerancia' => $outOfTolerance,
                    'cotas_fuera' => count($outCotas),
                ],
            ]);

            $saved = $form->load(['signedAttachment', 'order:id,codigo']);
            $this->syncGeneratedAttachment($saved, $user);

            return $saved;
        }, 3);
    }

    private function syncGeneratedAttachment(ValidationForm $form, User $user): void
    {
        $filename = $this->generatedFilename($form);
        $category = ValidationForm::generatedAttachmentCategoryFor($form->tipo_formato);
        $pdfBytes = app(ValidationFormPdfService::class)->render($form)->output();

        $existing = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $form->pedido_id)
            ->where('categoria', $category)
            ->where('notas', 'like', "%({$form->folio})%")
            ->first();

        if ($existing) {
            Storage::disk(AttachmentService::DISK)->put($existing->ruta_storage, $pdfBytes);
            $existing->update([
                'nombre_original' => $filename,
                'subido_por' => $user->id,
                'tamano_bytes' => strlen($pdfBytes),
            ]);

            return;
        }

        $this->attachments->storeBinary(
            contents: $pdfBytes,
            originalName: $filename,
            extension: 'pdf',
            mimeType: 'application/pdf',
            entityType: Order::class,
            entityId: $form->pedido_id,
            category: $category,
            user: $user,
            notes: "Formato {$form->tipo_formato} ({$form->folio}) generado automáticamente",
        );
    }

    public function generatedFilename(ValidationForm $form): string
    {
        $form->loadMissing('order.purchaseOrder:id,numero_interno');

        if ($form->order !== null) {
            return $this->attachments->pathResolver()->buildOrderDocumentFilename(
                (string) $form->tipo_formato,
                $form->order,
            );
        }

        $safeType = $this->attachments->pathResolver()->sanitizeSegment((string) $form->tipo_formato, 'FORMATO', 40);
        $safeFolio = $this->attachments->pathResolver()->sanitizeSegment((string) $form->folio, (string) $form->id, 40);

        return "{$safeType}_{$safeFolio}.pdf";
    }

    private function authorizeType(string $type, User $user): void
    {
        if ($type === ValidationForm::TYPE_ING_RDM) {
            abort_unless($user->canValidateEngineering(), 403);

            return;
        }

        abort_unless($user->canInspect(), 403);
    }
}

