<?php

namespace App\Livewire\Engineering;

use App\Livewire\Quality\ModelReleasePanel;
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

class EngineeringModelReleasePanel extends Component
{
    use WithFileUploads;

    /** @var array<string, string> */
    public const DETECTED_AT_OPTIONS = [
        'Validación dimensional de Ingeniería' => 'Validación dimensional de Ingeniería',
        'Geometría y dibujo técnico' => 'Geometría y dibujo técnico',
        'Contracción y ángulos de salida' => 'Contracción y ángulos de salida',
        'Cajas de corazones y partición' => 'Cajas de corazones y partición',
        'Acreditación visual' => 'Acreditación visual',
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
        $hasRejDraft = $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_ING_REJECTION_GENERATED, $cycle) !== null
            || $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_ING_REJECTION_SIGNED, $cycle) !== null;
        $hasRelDraft = $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_ING_RELEASE_GENERATED, $cycle) !== null
            || $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_ING_RELEASE_SIGNED, $cycle) !== null;

        $ingForm = $this->latestIngRdmForm();
        $draft = is_array($ingForm?->datos_json['dictamen_borrador'] ?? null)
            ? $ingForm->datos_json['dictamen_borrador']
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
            $this->carContainment = (string) ($draft['carContainment'] ?? '');
            $this->carRootCause = (string) ($draft['carRootCause'] ?? '');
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
    private function persistDraftToIngForm(array $payload): void
    {
        $ingForm = $this->latestIngRdmForm();
        if (! $ingForm) {
            return;
        }

        $datos = is_array($ingForm->datos_json) ? $ingForm->datos_json : [];
        $datos['dictamen_borrador'] = $payload;
        $ingForm->update(['datos_json' => $datos]);
    }

    #[On('validation-form-updated')]
    #[On('order-360-updated')]
    public function refreshPanel(): void {}

    public function copyOutOfToleranceToReason(): void
    {
        abort_unless($this->currentUser()?->canValidateEngineering(), 403);

        $ingForm = $this->latestIngRdmForm();
        $summary = trim((string) ($ingForm?->datos_json['resumen_fuera'] ?? ''));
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
        abort_unless($user && $user->canValidateEngineering(), 403);

        $order = Order::query()->findOrFail($this->orderId);
        $attachment = $pdf->syncEngineeringReleaseGenerated($order, $user, $this->notes);
        $this->mode = 'approve';
        $this->persistDraftToIngForm([
            'modo' => 'approve',
            'notes' => $this->notes,
        ]);
        $this->reset(['rejectionSignedFile', 'rejectionSignedNotes', 'replacingRejectionSigned']);
        $this->dispatch('ssmf-download-pdf', url: route('attachments.download', $attachment));
        $this->dispatch('toast', type: 'success', message: 'Acta de liberación de Ingeniería (PDF) generada. Descargando archivo para recabar firmas…');
    }

    public function uploadSignedRelease(ModelReleasePdfService $pdf): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('releaseSignedFile');

        if (! $this->releaseSignedFile instanceof UploadedFile) {
            $this->addError('releaseSignedFile', 'Selecciona el archivo PDF o imagen del acta de liberación de Ingeniería firmada.');

            return;
        }

        $order = Order::query()->findOrFail($this->orderId);
        $cycle = app(ValidationFormService::class)->activeCycleNumber($order->id);
        if (! $pdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_ING_RELEASE_GENERATED, $cycle)) {
            $this->addError('releaseSignedFile', 'Genera primero el PDF de liberación de Ingeniería antes de subir el documento firmado.');

            return;
        }

        $pdf->attachEngineeringReleaseSigned(
            $order,
            $this->releaseSignedFile,
            $user,
            trim($this->releaseSignedNotes) !== '' ? trim($this->releaseSignedNotes) : null,
        );

        $this->mode = 'approve';
        $this->persistDraftToIngForm([
            'modo' => 'approve',
            'notes' => $this->notes,
        ]);
        $this->reset(['releaseSignedFile', 'releaseSignedNotes', 'replacingReleaseSigned']);
        $this->dispatch('toast', type: 'success', message: 'Acta de liberación de Ingeniería firmada cargada. Ya puedes aprobar y enviar a Calidad.');
    }

    public function deleteSignedRelease(int $attachmentId, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $this->orderId)
            ->where('categoria', ModelReleasePdfService::CATEGORY_ING_RELEASE_SIGNED)
            ->firstOrFail();

        $attachments->delete($attachment, $user);
        $this->replacingReleaseSigned = false;
        $this->dispatch('toast', type: 'info', message: 'Acta de liberación de Ingeniería firmada eliminada.');
    }

    public function generateRejectionPdf(ModelReleasePdfService $pdf): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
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
        $attachment = $pdf->syncEngineeringRejectionDraftPdf($order, [
            'tipo' => $this->carType,
            'categoria_origen' => $this->carOrigin,
            'proveedor_externo' => trim($this->carSupplier) !== '' ? trim($this->carSupplier) : null,
            'motivo' => $this->buildStructuredReason(),
            'accion_requerida' => $this->buildStructuredAction(),
        ], $user);

        $this->mode = 'reject';
        $this->persistDraftToIngForm([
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
        $this->dispatch('toast', type: 'success', message: "PDF oficial de apertura {$this->carType} generado por Ingeniería. Descargando archivo para recabar firmas…");
    }

    public function uploadSignedRejection(ModelReleasePdfService $pdf): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('rejectionSignedFile');

        if (! $this->rejectionSignedFile instanceof UploadedFile) {
            $this->addError('rejectionSignedFile', 'Selecciona el archivo PDF o imagen del formato de rechazo firmado.');

            return;
        }

        $order = Order::query()->findOrFail($this->orderId);
        $cycle = app(ValidationFormService::class)->activeCycleNumber($order->id);
        if (! $pdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_ING_REJECTION_GENERATED, $cycle)) {
            $this->addError('rejectionSignedFile', "Genera primero el PDF de apertura {$this->carType} antes de subir el documento firmado.");

            return;
        }

        $pdf->attachEngineeringRejectionSigned(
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
        abort_unless($user && $user->canValidateEngineering(), 403);

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $this->orderId)
            ->where('categoria', ModelReleasePdfService::CATEGORY_ING_REJECTION_SIGNED)
            ->firstOrFail();

        $attachments->delete($attachment, $user);
        $this->replacingRejectionSigned = false;
        $this->dispatch('toast', type: 'info', message: "Formato de apertura {$this->carType} firmado eliminado.");
    }

    public function submitVerdict(
        bool $approved,
        QualityGateService $service,
        ModelReleasePdfService $releasePdf,
        ValidationFormService $forms,
    ): void {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);

        $this->resetErrorBag([
            'liberacion_ingenieria',
            'notas',
            'accion_requerida',
            'proveedor_externo',
            'tipo_car',
            'master_override',
            'formato_firmado',
            'releaseSignedFile',
            'rejectionSignedFile',
        ]);

        $isMasterBypass = $user->isMaster() && $this->masterOverride;
        $cycle = $forms->activeCycleNumber($this->orderId);

        if (! $this->latestIngRdmForm()?->isSigned() && ! $isMasterBypass) {
            $this->addError('formato_firmado', 'Debes subir primero el formato F-ING-RDM firmado para habilitar el dictamen.');

            return;
        }

        if ($approved) {
            if (! $isMasterBypass) {
                $hasReleaseSigned = $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_ING_RELEASE_SIGNED, $cycle) !== null;
                if (! $hasReleaseSigned) {
                    $this->addError('releaseSignedFile', 'Genera el PDF de liberación de Ingeniería, recaba firmas y súbelo escaneado para aprobar.');

                    return;
                }
            }

            try {
                $service->releaseModelByEngineering(
                    $this->orderId,
                    $user,
                    trim($this->notes) !== '' ? $this->notes : null,
                    [],
                    $isMasterBypass,
                );
            } catch (ValidationException $e) {
                $this->setErrorBag($e->validator->errors());

                return;
            }

            $this->reset(['notes', 'masterOverride']);
            $this->dispatch('order-360-updated');
            $this->dispatch('validation-form-updated');
            $this->dispatch('toast', type: 'success', message: '1ª validación de Ingeniería aprobada. Pedido enviado a Control de calidad para 2ª validación.');
            $this->dispatch('close-validation-form-modal');

            return;
        }

        if (! $this->validateRejectionAuditFields()) {
            return;
        }

        if (! $isMasterBypass) {
            $hasRejSigned = $releasePdf->latestForCycle($this->orderId, ModelReleasePdfService::CATEGORY_ING_REJECTION_SIGNED, $cycle) !== null;
            if (! $hasRejSigned) {
                $this->addError('rejectionSignedFile', "Genera el PDF de apertura {$this->carType}, recaba firmas y súbelo escaneado para confirmar el rechazo.");

                return;
            }
        }

        try {
            $order = $service->rejectModelByEngineering(
                $this->orderId,
                $user,
                $this->buildStructuredReason(),
                $this->buildStructuredAction(),
                $this->carType,
                $this->carOrigin,
                trim($this->carSupplier) !== '' ? trim($this->carSupplier) : null,
                $isMasterBypass,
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
        $this->carDetectedAt = 'Validación dimensional de Ingeniería';
        $this->carDisposition = 'Reparación en taller';

        $carCode = $order->activeCar?->codigo;
        $carKind = $order->activeCar?->tipo ?: 'CAR';
        $message = $carCode !== null
            ? "{$carKind} {$carCode} generado por Ingeniería. El pedido regresó a Incidencias CAR y SCAR para repetir el ciclo desde Ingeniería."
            : 'Modelo rechazado por Ingeniería. Se generó incidencia CAR/SCAR.';

        $this->dispatch('order-360-updated');
        $this->dispatch('validation-form-updated');
        $this->dispatch('toast', type: 'warning', message: $message);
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
        $qualityReleased = $step?->estado === 'completado' || $order->modelo_estado === 'liberado';
        $engValidated = $order->hasEngineeringModelRelease() || $qualityReleased;

        $isModelOnly = $order->isModelOnlyRoute();
        $hasRequiredDrawing = $isModelOnly ? $order->hasModelDrawing() : $order->hasTechnicalDrawingOrPlan();

        $ingRdmForm = $this->latestIngRdmForm();
        $hasSignedIngRdm = (bool) $ingRdmForm?->isSigned();
        $outOfToleranceSummary = $ingRdmForm?->fuera_de_tolerancia
            ? trim((string) ($ingRdmForm->datos_json['resumen_fuera'] ?? ''))
            : '';

        $readyForEng = ! $engValidated && $openCar === null && $step?->estado === 'en_curso';

        $canValidate = $user->canValidateEngineering();
        $isMaster = $user->isMaster();
        $masterOverrideChecked = $isMaster && $this->masterOverride;

        $canShowEngForm = $canValidate
            && ! $engValidated
            && ($readyForEng || $masterOverrideChecked)
            && ($hasSignedIngRdm || $masterOverrideChecked);
        $waitingSignedForm = $canValidate
            && ! $engValidated
            && ($readyForEng || $masterOverrideChecked)
            && ! $hasSignedIngRdm
            && ! $masterOverrideChecked;

        $releasePdf = app(ModelReleasePdfService::class);
        $cycleNumber = $validationForms->activeCycleNumberForOrder($order);
        $releaseGeneratedAtt = $releasePdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_ING_RELEASE_GENERATED, $cycleNumber);
        $releaseSignedAtt = $releasePdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_ING_RELEASE_SIGNED, $cycleNumber);
        $rejectionGeneratedAtt = $releasePdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_ING_REJECTION_GENERATED, $cycleNumber);
        $rejectionSignedAtt = $releasePdf->latestForCycle($order->id, ModelReleasePdfService::CATEGORY_ING_REJECTION_SIGNED, $cycleNumber);

        $missingRequiredDrawing = ! $hasRequiredDrawing && ! $masterOverrideChecked;
        $canApproveEng = ! $missingRequiredDrawing
            && ($hasSignedIngRdm || $masterOverrideChecked)
            && ($releaseSignedAtt !== null || $masterOverrideChecked);
        $canRejectEng = $rejectionSignedAtt !== null || $masterOverrideChecked;

        $pendingPrevLabel = $openCar !== null
            ? 'la corrección de incidencia CAR/SCAR en Incidencias CAR y SCAR'
            : 'el paso previo en Flujo de modelos';

        return view('livewire.engineering.engineering-model-release-panel', [
            'order' => $order,
            'step' => $step,
            'openCar' => $openCar,
            'engValidated' => $engValidated,
            'qualityReleased' => $qualityReleased,
            'isModelOnly' => $isModelOnly,
            'missingRequiredDrawing' => $missingRequiredDrawing,
            'ingRdmForm' => $ingRdmForm,
            'hasSignedIngRdm' => $hasSignedIngRdm,
            'outOfToleranceSummary' => $outOfToleranceSummary,
            'engineerName' => (string) $user->nombre,
            'nextCycle' => $cycleNumber,
            'readyForEng' => $readyForEng,
            'isMaster' => $isMaster,
            'canShowEngForm' => $canShowEngForm,
            'waitingSignedForm' => $waitingSignedForm,
            'canApproveEng' => $canApproveEng,
            'canRejectEng' => $canRejectEng,
            'releaseGeneratedAtt' => $releaseGeneratedAtt,
            'releaseSignedAtt' => $releaseSignedAtt,
            'rejectionGeneratedAtt' => $rejectionGeneratedAtt,
            'rejectionSignedAtt' => $rejectionSignedAtt,
            'pendingPrevLabel' => $pendingPrevLabel,
            'severityOptions' => ModelReleasePanel::SEVERITY_OPTIONS,
            'detectedAtOptions' => self::DETECTED_AT_OPTIONS,
            'dispositionOptions' => ModelReleasePanel::DISPOSITION_OPTIONS,
        ]);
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

    private function buildStructuredReason(): string
    {
        $base = trim($this->notes);
        if (mb_strlen($base) < 5) {
            return $base;
        }

        $severityLabel = ModelReleasePanel::SEVERITY_OPTIONS[$this->carSeverity] ?? ModelReleasePanel::SEVERITY_OPTIONS['mayor'];
        $detected = self::DETECTED_AT_OPTIONS[$this->carDetectedAt] ?? 'Validación dimensional de Ingeniería';
        $disposition = ModelReleasePanel::DISPOSITION_OPTIONS[$this->carDisposition] ?? 'Reparación en taller';
        $ingFolio = $this->latestIngRdmForm()?->folio;

        $meta = [
            "Severidad: {$severityLabel}",
            "Detectado en: {$detected}",
            "Disposición: {$disposition}",
        ];
        if ($ingFolio) {
            $meta[] = "Ref. F-ING-RDM: {$ingFolio}";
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

    private function latestIngRdmForm(): ?ValidationForm
    {
        return app(ValidationFormService::class)->latestFor($this->orderId, ValidationForm::TYPE_ING_RDM);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

