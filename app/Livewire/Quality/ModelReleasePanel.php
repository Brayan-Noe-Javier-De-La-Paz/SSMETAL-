<?php

namespace App\Livewire\Quality;

use App\Models\Attachment;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Models\ValidationForm;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\QualityGateService;
use App\Services\Quality\ValidationFormService;
use App\Services\Reports\ModelReleasePdfService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class ModelReleasePanel extends Component
{
    use WithFileUploads;
    /** @var array<string, string> */
    public const SEVERITY_OPTIONS = [
        'critica' => 'Crítica · Detiene liberación',
        'mayor' => 'Mayor · Requiere retrabajo',
        'menor' => 'Menor · Ajuste de modelo',
    ];

    /** @var array<string, string> */
    public const DETECTED_AT_OPTIONS = [
        'Verificación dimensional de modelo' => 'Verificación dimensional de modelo',
        'Cajas de corazones y partición' => 'Cajas de corazones y partición',
        'Ángulos de salida y contracción' => 'Ángulos de salida y contracción',
        'Acabado superficial y geometría' => 'Acabado superficial y geometría',
        'Acreditación visual' => 'Acreditación visual',
    ];

    /** @var array<string, string> */
    public const DISPOSITION_OPTIONS = [
        'Reparación en taller' => 'Reparación en taller',
        'Ajuste dimensional' => 'Ajuste dimensional',
        'Rehacer modelo' => 'Rehacer modelo',
        'Devolver a proveedor externo' => 'Devolver a proveedor externo',
    ];

    /** @var array<string, string> */
    public const FOLLOW_UP_TYPES = [
        'contencion' => 'Contención inmediata',
        'causa_raiz' => 'Causa raíz preliminar',
    ];

    #[Locked]
    public int $orderId;

    public string $mode = '';

    public string $notes = '';

    public string $carAction = '';

    public string $carType = '';

    public string $carOrigin = '';

    public string $carSupplier = '';

    public string $carSeverity = '';

    public string $carDetectedAt = '';

    public string $carDisposition = '';

    public string $carContainment = '';

    public string $carRootCause = '';

    public bool $replacingReleaseSigned = false;

    public bool $replacingRejectionSigned = false;

    public string $carTargetDate = '';

    public bool $masterOverride = false;

    /** @var UploadedFile|null */
    public mixed $releaseSignedFile = null;

    public string $releaseSignedNotes = '';

    /** @var UploadedFile|null */
    public mixed $rejectionSignedFile = null;

    public string $rejectionSignedNotes = '';

    public function mount(int $orderId, ModelReleasePdfService $releasePdf, ValidationFormService $forms): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->orderId = $orderId;
        $this->hydrateSavedDraft($releasePdf, $forms);
    }

    private function hydrateSavedDraft(ModelReleasePdfService $releasePdf, ValidationFormService $forms): void
    {
        $cycle = $forms->activeCycleNumber($this->orderId);
        $hasRejDraft = $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_REJECTION_GENERATED, $cycle) !== null
            || $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_REJECTION_SIGNED, $cycle) !== null;
        $hasRelDraft = $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_RELEASE_GENERATED, $cycle) !== null
            || $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_RELEASE_SIGNED, $cycle) !== null;

        $cclForm = $this->latestCclRdmForm();
        $draft = is_array($cclForm?->datos_json['dictamen_borrador'] ?? null)
            ? $cclForm->datos_json['dictamen_borrador']
            : [];

        if ($hasRejDraft) {
            $this->mode = 'reject';
            $this->carType = (string) ($draft['carType'] ?? '');
            $this->carOrigin = (string) ($draft['carOrigin'] ?? '');
            $this->carSupplier = (string) ($draft['carSupplier'] ?? '');
            $this->carSeverity = (string) ($draft['carSeverity'] ?? '');
            $this->carDetectedAt = (string) ($draft['carDetectedAt'] ?? '');
            $this->carDisposition = (string) ($draft['carDisposition'] ?? '');
            $this->carTargetDate = (string) ($draft['carTargetDate'] ?? '');
            $this->notes = (string) ($draft['notes'] ?? '');
            $legacyType = (string) ($draft['carFollowUpType'] ?? 'contencion');
            $legacyText = (string) ($draft['carFollowUpText'] ?? '');
            $this->carContainment = (string) ($draft['carContainment'] ?? ($legacyType === 'contencion' ? $legacyText : ''));
            $this->carRootCause = (string) ($draft['carRootCause'] ?? ($legacyType === 'causa_raiz' ? $legacyText : ''));
            $this->carAction = (string) ($draft['carAction'] ?? '');

            return;
        }

        if ($hasRelDraft) {
            $this->mode = 'approve';
            if (isset($draft['notes'])) {
                $this->notes = (string) $draft['notes'];
            }

            return;
        }

        $this->mode = '';
    }

    /** @param array<string, mixed> $payload */
    private function persistDraftToCclForm(array $payload): void
    {
        $cclForm = $this->latestCclRdmForm();
        if (! $cclForm) {
            return;
        }

        $datos = is_array($cclForm->datos_json) ? $cclForm->datos_json : [];
        $datos['dictamen_borrador'] = $payload;
        $cclForm->update(['datos_json' => $datos]);
    }

    #[On('validation-form-updated')]
    #[On('order-360-updated')]
    public function refreshPanel(): void {}

    public function copyOutOfToleranceToReason(): void
    {
        abort_unless($this->currentUser()?->canInspect(), 403);

        $cclRdmForm = $this->latestCclRdmForm();
        $summary = trim((string) ($cclRdmForm?->datos_json['resumen_fuera'] ?? ''));
        if ($summary === '') {
            return;
        }

        $current = trim($this->notes);
        if (! str_contains($current, $summary)) {
            $this->notes = $current !== '' ? $current."\n".$summary : $summary;
        }
    }

    public function generateReleasePdf(ModelReleasePdfService $pdf): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);

        $order = Order::query()->findOrFail($this->orderId);
        $attachment = $pdf->syncReleaseGenerated($order, $user, $this->notes);
        $this->mode = 'approve';
        $this->persistDraftToCclForm([
            'modo' => 'approve',
            'notes' => $this->notes,
        ]);
        $this->reset(['rejectionSignedFile', 'rejectionSignedNotes', 'replacingRejectionSigned']);
        $this->dispatch('ssmf-download-pdf', url: route('attachments.download', $attachment));
        $this->dispatch('toast', type: 'success', message: 'Acta de liberación (PDF) generada. Descargando archivo para recabar firmas…');
    }

    public function uploadSignedRelease(ModelReleasePdfService $pdf): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag('releaseSignedFile');

        if (! $this->releaseSignedFile instanceof UploadedFile) {
            $this->addError('releaseSignedFile', 'Selecciona el archivo PDF o imagen del acta de liberación firmada.');

            return;
        }

        $order = Order::query()->findOrFail($this->orderId);
        $cycle = app(ValidationFormService::class)->activeCycleNumber($order->id);
        if (! $pdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_RELEASE_GENERATED, $cycle)) {
            $this->addError('releaseSignedFile', 'Genera primero el PDF de liberación antes de subir el documento firmado.');

            return;
        }

        $pdf->attachReleaseSigned(
            $order,
            $this->releaseSignedFile,
            $user,
            trim($this->releaseSignedNotes) !== '' ? trim($this->releaseSignedNotes) : null,
        );

        $this->mode = 'approve';
        $this->persistDraftToCclForm([
            'modo' => 'approve',
            'notes' => $this->notes,
        ]);
        $this->reset(['releaseSignedFile', 'releaseSignedNotes', 'replacingReleaseSigned']);
        $this->dispatch('toast', type: 'success', message: 'Acta de liberación firmada cargada. Ya puedes liberar el modelo.');
    }

    public function deleteSignedRelease(int $attachmentId, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $this->orderId)
            ->where('categoria', ModelReleasePdfService::CATEGORY_RELEASE_SIGNED)
            ->firstOrFail();

        $attachments->delete($attachment, $user);
        $this->replacingReleaseSigned = false;
        $this->dispatch('toast', type: 'info', message: 'Acta de liberación firmada eliminada.');
    }

    public function generateRejectionPdf(ModelReleasePdfService $pdf): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag([
            'notas',
            'accion_requerida',
            'proveedor_externo',
            'carType',
            'carOrigin',
            'carSeverity',
            'carDetectedAt',
            'carDisposition',
            'carTargetDate',
            'carContainment',
            'carRootCause',
        ]);

        if (! $this->validateRejectionAuditFields()) {
            return;
        }

        $order = Order::query()->findOrFail($this->orderId);
        $attachment = $pdf->syncRejectionDraftPdf($order, [
            'tipo' => $this->carType,
            'categoria_origen' => $this->carOrigin,
            'proveedor_externo' => trim($this->carSupplier) !== '' ? trim($this->carSupplier) : null,
            'motivo' => $this->buildStructuredReason(),
            'accion_requerida' => $this->buildStructuredAction(),
        ], $user);

        $this->mode = 'reject';
        $this->persistDraftToCclForm([
            'modo' => 'reject',
            'carType' => $this->carType,
            'carOrigin' => $this->carOrigin,
            'carSupplier' => $this->carSupplier,
            'carSeverity' => $this->carSeverity,
            'carDetectedAt' => $this->carDetectedAt,
            'carDisposition' => $this->carDisposition,
            'carTargetDate' => $this->carTargetDate,
            'notes' => $this->notes,
            'carContainment' => $this->carContainment,
            'carRootCause' => $this->carRootCause,
            'carAction' => $this->carAction,
        ]);
        $this->reset(['releaseSignedFile', 'releaseSignedNotes', 'replacingReleaseSigned']);
        $this->dispatch('ssmf-download-pdf', url: route('attachments.download', $attachment));
        $this->dispatch('toast', type: 'success', message: "PDF oficial de apertura {$this->carType} generado. Descargando archivo para recabar firmas…");
    }

    private function validateRejectionAuditFields(): bool
    {
        $valid = true;

        if (! in_array($this->carType, ['CAR', 'SCAR'], true)) {
            $this->addError('carType', 'Selecciona el tipo de incidencia (CAR o SCAR).');
            $valid = false;
        }
        if ($this->carType === 'CAR' && trim($this->carOrigin) === '') {
            $this->addError('carOrigin', 'Selecciona el origen de la no conformidad.');
            $valid = false;
        }
        if ($this->carType === 'SCAR' && trim($this->carSupplier) === '') {
            $this->addError('proveedor_externo', 'Indica el proveedor externo responsable para el SCAR.');
            $valid = false;
        }
        if (trim($this->carSeverity) === '') {
            $this->addError('carSeverity', 'Selecciona la severidad de la incidencia.');
            $valid = false;
        }
        if (trim($this->carDetectedAt) === '') {
            $this->addError('carDetectedAt', 'Selecciona dónde fue detectada la incidencia.');
            $valid = false;
        }
        if (trim($this->carDisposition) === '') {
            $this->addError('carDisposition', 'Selecciona la disposición del modelo.');
            $valid = false;
        }
        if (trim($this->carTargetDate) === '' || strtotime($this->carTargetDate) === false) {
            $this->addError('carTargetDate', 'Captura la fecha compromiso de corrección (obligatoria para auditoría).');
            $valid = false;
        }
        if (mb_strlen(trim($this->notes)) < 5) {
            $this->addError('notas', 'Indica el motivo técnico del rechazo (mínimo 5 caracteres).');
            $valid = false;
        }
        if (mb_strlen(trim($this->carContainment)) < 5) {
            $this->addError('carContainment', 'Indica la contención inmediata (mínimo 5 caracteres, obligatorio para auditoría).');
            $valid = false;
        }
        if (mb_strlen(trim($this->carRootCause)) < 5) {
            $this->addError('carRootCause', 'Indica la causa raíz preliminar (mínimo 5 caracteres, obligatorio para auditoría).');
            $valid = false;
        }
        if (mb_strlen(trim($this->carAction)) < 5) {
            $this->addError('accion_requerida', 'Indica la acción correctiva requerida (mínimo 5 caracteres).');
            $valid = false;
        }

        return $valid;
    }

    public function uploadSignedRejection(ModelReleasePdfService $pdf): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag('rejectionSignedFile');

        if (! $this->rejectionSignedFile instanceof UploadedFile) {
            $this->addError('rejectionSignedFile', 'Selecciona el archivo PDF o imagen del formato de rechazo firmado.');

            return;
        }

        $order = Order::query()->findOrFail($this->orderId);
        $cycle = app(ValidationFormService::class)->activeCycleNumber($order->id);
        if (! $pdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_REJECTION_GENERATED, $cycle)) {
            $this->addError('rejectionSignedFile', "Genera primero el PDF de apertura {$this->carType} antes de subir el documento firmado.");

            return;
        }
        $pdf->attachRejectionSigned(
            $order,
            $this->carType,
            $this->rejectionSignedFile,
            $user,
            trim($this->rejectionSignedNotes) !== '' ? trim($this->rejectionSignedNotes) : null,
        );

        $this->mode = 'reject';
        $this->reset(['rejectionSignedFile', 'rejectionSignedNotes', 'replacingRejectionSigned']);
        $this->dispatch('toast', type: 'success', message: "Formato de apertura {$this->carType} firmado cargado. Ya puedes confirmar el rechazo.");
    }

    public function deleteSignedRejection(int $attachmentId, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $this->orderId)
            ->where('categoria', ModelReleasePdfService::CATEGORY_REJECTION_SIGNED)
            ->firstOrFail();

        $attachments->delete($attachment, $user);
        $this->replacingRejectionSigned = false;
        $this->dispatch('toast', type: 'info', message: "Formato de apertura {$this->carType} firmado eliminado.");
    }

    public function releaseModel(bool $approved, QualityGateService $service, ModelReleasePdfService $releasePdf, ValidationFormService $forms): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);

        $this->resetErrorBag([
            'notas',
            'accion_requerida',
            'quality_checks',
            'proveedor_externo',
            'tipo_car',
            'master_override',
            'formato_firmado',
        ]);

        $isMasterBypass = $user->isMaster() && $this->masterOverride;
        $cycle = $forms->activeCycleNumber($this->orderId);

        if (! $this->latestCclRdmForm()?->isSigned() && ! $isMasterBypass) {
            $this->addError('formato_firmado', 'Debes subir primero el formato F-CCL-RDM firmado para habilitar el dictamen.');

            return;
        }

        if ($approved && ! $isMasterBypass) {
            $hasReleaseSigned = $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_RELEASE_SIGNED, $cycle) !== null;
            if (! $hasReleaseSigned) {
                $this->addError('releaseSignedFile', 'Genera el PDF de liberación, recaba firmas y súbelo escaneado para poder liberar el modelo.');

                return;
            }
        }

        if (! $approved && ! $this->validateRejectionAuditFields()) {
            return;
        }

        if (! $approved && ! $isMasterBypass) {
            $hasRejSigned = $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_REJECTION_SIGNED, $cycle) !== null;
            if (! $hasRejSigned) {
                $this->addError('rejectionSignedFile', "Genera el PDF de apertura {$this->carType}, recaba firmas y súbelo escaneado para confirmar el rechazo.");

                return;
            }
        }

        $finalNotes = $approved ? (trim($this->notes) !== '' ? $this->notes : null) : $this->buildStructuredReason();
        $finalAction = $approved ? null : $this->buildStructuredAction();

        try {
            $order = $service->releaseModel(
                $this->orderId,
                $approved,
                $user,
                $finalNotes,
                $finalAction,
                $this->carType,
                $this->carOrigin,
                trim($this->carSupplier) !== '' ? $this->carSupplier : null,
                [],
                $user->isMaster() && $this->masterOverride,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset([
            'notes',
            'carAction',
            'carSupplier',
            'carContainment',
            'carRootCause',
            'carTargetDate',
            'masterOverride',
        ]);
        $this->carType = 'CAR';
        $this->carOrigin = 'fabricacion_interna';
        $this->carSeverity = 'mayor';
        $this->carDetectedAt = 'Verificación dimensional de modelo';
        $this->carDisposition = 'Reparación en taller';

        $carCode = $order->activeCar?->codigo;
        $carKind = $order->activeCar?->tipo ?: 'CAR';
        $message = match (true) {
            $approved && $order->isModelOnlyRoute() => 'Modelo liberado. Pedido Solo Modelo finalizado.',
            $approved => 'Modelo liberado. El pedido fue enviado a Producción.',
            $carCode !== null => "{$carKind} {$carCode} generado. El pedido regresó al taller de modelos para corrección.",
            default => 'Modelo rechazado. Se generó incidencia y regresó a Fabricación.',
        };

        $this->dispatch('order-360-updated');
        $this->dispatch('validation-form-updated');
        $this->dispatch('toast', type: $approved ? 'success' : 'warning', message: $message);
        $this->dispatch('close-validation-form-modal');
    }

    public function render(ChecklistService $checklist, ValidationFormService $validationForms): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $order = Order::query()
            ->with([
                'purchaseOrder.client:id,nombre',
                'product:id,nombre',
                'material:id,nombre',
                'engineeringModelReleasedBy:id,nombre',
                'checklistSteps',
                'carRequests',
            ])
            ->findOrFail($this->orderId);

        $steps = $order->checklistSteps->count() >= 13
            ? $order->checklistSteps
            : $checklist->ensureForOrder($order);

        /** @var ProcessChecklistStep|null $step */
        $step = $steps->firstWhere('numero', 4);
        $openCar = $order->carRequests->firstWhere('estado', 'abierto');
        $released = $step?->estado === 'completado' || $order->modelo_estado === 'liberado';

        $hasModelDrawing = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->whereIn('categoria', Order::TECHNICAL_DRAWING_CATEGORIES)
            ->exists();

        $cclRdmForm = $this->latestCclRdmForm();
        $hasSignedCclRdm = (bool) $cclRdmForm?->isSigned();
        $outOfToleranceSummary = $cclRdmForm?->fuera_de_tolerancia
            ? trim((string) ($cclRdmForm->datos_json['resumen_fuera'] ?? ''))
            : '';

        $isReadyForQuality = ! $released
            && $step?->estado === 'en_curso'
            && $openCar === null
            && $order->hasEngineeringModelRelease();

        $waitingEngValidation = ! $released
            && $step?->estado === 'en_curso'
            && $openCar === null
            && ! $order->hasEngineeringModelRelease();

        $canInspect = $user->canInspect();
        $isMaster = $user->isMaster();
        $masterOverrideChecked = $isMaster && $this->masterOverride;
        $canShowQualityForm = $canInspect
            && ! $released
            && ($isReadyForQuality || $masterOverrideChecked)
            && ($hasSignedCclRdm || $masterOverrideChecked);
        $waitingSignedForm = $canInspect
            && ! $released
            && ($isReadyForQuality || $masterOverrideChecked)
            && ! $hasSignedCclRdm
            && ! $masterOverrideChecked;

        $doubleReleaseBlocked = ! $masterOverrideChecked && (
            ! $order->hasEngineeringModelRelease()
            || ($order->requiresDoubleModelRelease() && ! $hasModelDrawing)
        );

        $releasePdf = app(ModelReleasePdfService::class);
        $cycleNumber = $validationForms->activeCycleNumberForOrder($order);
        $releaseGeneratedAtt = $releasePdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_RELEASE_GENERATED, $cycleNumber);
        $releaseSignedAtt = $releasePdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_RELEASE_SIGNED, $cycleNumber);
        $rejectionGeneratedAtt = $releasePdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_REJECTION_GENERATED, $cycleNumber);
        $rejectionSignedAtt = $releasePdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_REJECTION_SIGNED, $cycleNumber);

        $canApproveQuality = ! $doubleReleaseBlocked
            && ($hasSignedCclRdm || $masterOverrideChecked)
            && ($releaseSignedAtt !== null || $masterOverrideChecked);
        $canRejectQuality = $rejectionSignedAtt !== null || $masterOverrideChecked;

        $pendingPrevLabel = $openCar !== null
            ? 'la corrección de incidencia CAR/SCAR en Flujo de modelos'
            : ($waitingEngValidation
                ? 'la 1ª validación de Ingeniería'
                : 'el paso previo en Flujo de modelos');

        return view('livewire.quality.model-release-panel', [
            'order' => $order,
            'step' => $step,
            'openCar' => $openCar,
            'released' => $released,
            'hasModelDrawing' => $hasModelDrawing,
            'cclRdmForm' => $cclRdmForm,
            'hasSignedCclRdm' => $hasSignedCclRdm,
            'outOfToleranceSummary' => $outOfToleranceSummary,
            'inspectorName' => (string) $user->nombre,
            'nextCycle' => $cycleNumber,
            'isReadyForQuality' => $isReadyForQuality,
            'waitingEngValidation' => $waitingEngValidation,
            'isMaster' => $isMaster,
            'canShowQualityForm' => $canShowQualityForm,
            'waitingSignedForm' => $waitingSignedForm,
            'canApproveQuality' => $canApproveQuality,
            'canRejectQuality' => $canRejectQuality,
            'releaseGeneratedAtt' => $releaseGeneratedAtt,
            'releaseSignedAtt' => $releaseSignedAtt,
            'rejectionGeneratedAtt' => $rejectionGeneratedAtt,
            'rejectionSignedAtt' => $rejectionSignedAtt,
            'pendingPrevLabel' => $pendingPrevLabel,
            'severityOptions' => self::SEVERITY_OPTIONS,
            'detectedAtOptions' => self::DETECTED_AT_OPTIONS,
            'dispositionOptions' => self::DISPOSITION_OPTIONS,
            'followUpTypes' => self::FOLLOW_UP_TYPES,
        ]);
    }

    private function buildStructuredReason(): string
    {
        $base = trim($this->notes);
        if (mb_strlen($base) < 5) {
            return $base;
        }

        $severityLabel = self::SEVERITY_OPTIONS[$this->carSeverity] ?? self::SEVERITY_OPTIONS['mayor'];
        $detected = self::DETECTED_AT_OPTIONS[$this->carDetectedAt] ?? 'Verificación dimensional de modelo';
        $disposition = self::DISPOSITION_OPTIONS[$this->carDisposition] ?? 'Reparación en taller';
        $cclFolio = $this->latestCclRdmForm()?->folio;

        $meta = [
            "Severidad: {$severityLabel}",
            "Detectado en: {$detected}",
            "Disposición: {$disposition}",
        ];
        if ($cclFolio) {
            $meta[] = "Ref. F-CCL-RDM: {$cclFolio}";
        }

        $parts = ['['.implode(' · ', $meta).'] '.$base];
        $containment = trim($this->carContainment);
        if ($containment !== '') {
            $parts[] = "Contención inmediata: {$containment}";
        }
        $rootCause = trim($this->carRootCause);
        if ($rootCause !== '') {
            $parts[] = "Causa raíz preliminar: {$rootCause}";
        }

        return implode(' | ', $parts);
    }

    private function buildStructuredAction(): string
    {
        $base = trim($this->carAction);
        if (mb_strlen($base) < 5) {
            return $base;
        }

        $targetDate = trim($this->carTargetDate);
        if ($targetDate !== '') {
            try {
                $formatted = Carbon::parse($targetDate)->format('d/m/Y');

                return "{$base} | Fecha compromiso sugerida: {$formatted}";
            } catch (\Throwable) {
                return $base;
            }
        }

        return $base;
    }

    private function latestCclRdmForm(): ?ValidationForm
    {
        return app(ValidationFormService::class)->latestFor($this->orderId, ValidationForm::TYPE_CCL_RDM);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
