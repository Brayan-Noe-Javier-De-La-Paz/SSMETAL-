<?php

namespace App\Livewire\Engineering;

use App\Models\Attachment;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Models\ValidationForm;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\QualityGateService;
use App\Services\Quality\ValidationFormService;
use App\Support\DbSearch;
use App\Support\Labels;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.glass')]
#[Title('Validación de Ingeniería')]
class EngineeringModelValidation extends Component
{
    use WithFileUploads;

    public const OWN_ATTACHMENT_CATEGORIES = ['dibujo_modelo', 'plano'];

    private const ALLOWED_FILTERS = ['pending', 'waiting_model', 'validated', 'all'];

    #[Url(as: 'filtro', except: 'pending')]
    public string $filter = 'pending';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $uploadOrderId = null;

    public ?int $replaceAttachmentId = null;

    /** @var UploadedFile|null */
    public mixed $archivo = null;

    /** @var array<int, UploadedFile> */
    public array $planosFiles = [];

    /** @var array<int, UploadedFile> */
    public array $dibujosFiles = [];

    public string $categoria = 'dibujo_modelo';

    public string $archivoNotas = '';

    /** @var array<int, string> */
    public array $notesByOrder = [];

    /** @var array<int, array<string, bool>> */
    public array $checksByOrder = [];

    /** @var array<int, bool> */
    public array $masterOverrideByOrder = [];

    public ?int $checklistOrderId = null;

    public ?int $dimensionalOrderId = null;

    public string $dimensionalFocus = 'form';

    public ?int $signedUploadFormId = null;

    /** @var UploadedFile|null */
    public mixed $signedFormFile = null;

    public string $signedFormNotes = '';

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! request()->query->has('filtro') || ! in_array($this->filter, self::ALLOWED_FILTERS, true)) {
            $this->filter = $this->resolveDefaultFilter();
        }
    }

    private function resolveDefaultFilter(): string
    {
        $orders = $this->loadOrders();
        $hasPending = false;
        $hasWaiting = false;

        foreach ($orders as $order) {
            /** @var Order $order */
            $stepStatus = $order->checklistSteps->firstWhere('numero', 4)?->estado ?? 'pendiente';
            $hasOpenCar = $order->carRequests->contains(static fn ($c): bool => $c->estado === 'abierto');
            $qualityReleased = $stepStatus === 'completado' || $order->modelo_estado === 'liberado';
            $engValidated = $order->hasEngineeringModelRelease() || $qualityReleased;
            $readyForEng = ! $engValidated && ! $hasOpenCar && $stepStatus === 'en_curso';

            if ($readyForEng) {
                $hasPending = true;
                break;
            }
            if (! $engValidated) {
                $hasWaiting = true;
            }
        }

        return match (true) {
            $hasPending => 'pending',
            $hasWaiting => 'waiting_model',
            default => 'all',
        };
    }

    public function setFilter(string $filter): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->filter = in_array($filter, self::ALLOWED_FILTERS, true) ? $filter : 'pending';
    }

    public function selectForUpload(int $orderId, string $defaultCategory = 'dibujo_modelo'): void
    {
        abort_unless($this->currentUser()?->canValidateEngineering(), 403);

        $this->uploadOrderId = ($this->uploadOrderId === $orderId && $this->replaceAttachmentId === null) ? null : $orderId;
        $this->replaceAttachmentId = null;
        $this->reset(['archivo', 'planosFiles', 'dibujosFiles', 'archivoNotas']);
        $this->categoria = in_array($defaultCategory, self::OWN_ATTACHMENT_CATEGORIES, true)
            ? $defaultCategory
            : 'dibujo_modelo';
        $this->resetErrorBag('archivo');
    }

    public function selectForReplace(int $orderId, int $attachmentId): void
    {
        abort_unless($this->currentUser()?->canValidateEngineering(), 403);

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $orderId)
            ->firstOrFail();

        if (! in_array($attachment->categoria, self::OWN_ATTACHMENT_CATEGORIES, true)) {
            $this->addError('archivo', 'Este documento pertenece a otra etapa del proceso y solo puede reemplazarse desde su propia vista.');

            return;
        }

        $this->uploadOrderId = $orderId;
        $this->replaceAttachmentId = $attachment->id;
        $this->categoria = (string) $attachment->categoria;
        $this->reset(['archivo', 'planosFiles', 'dibujosFiles', 'archivoNotas']);
        $this->resetErrorBag('archivo');
    }

    public function uploadAttachment(AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('archivo');

        $wasReplace = $this->replaceAttachmentId !== null;
        $planos = array_values(array_filter($this->planosFiles, static fn ($f): bool => $f instanceof UploadedFile));
        $dibujos = array_values(array_filter($this->dibujosFiles, static fn ($f): bool => $f instanceof UploadedFile));

        if ($this->uploadOrderId === null) {
            return;
        }

        if ($wasReplace && ! $this->archivo instanceof UploadedFile) {
            $this->addError('archivo', 'Selecciona un archivo PDF, DWG o imagen válida antes de reemplazar.');

            return;
        }

        if (! $wasReplace && ! $this->archivo instanceof UploadedFile && $planos === [] && $dibujos === []) {
            $this->addError('archivo', 'Selecciona al menos un archivo PDF, DWG o imagen válida antes de subir.');

            return;
        }

        $notes = $this->archivoNotas !== '' ? $this->archivoNotas : null;
        $uploadedCount = 0;

        try {
            if ($wasReplace) {
                $attachment = Attachment::query()
                    ->where('id', $this->replaceAttachmentId)
                    ->where('entidad_tipo', Order::class)
                    ->where('entidad_id', $this->uploadOrderId)
                    ->firstOrFail();

                $attachments->replace(
                    $attachment,
                    $this->archivo,
                    $user,
                    $notes,
                    self::OWN_ATTACHMENT_CATEGORIES,
                );
                $uploadedCount = 1;
            } else {
                foreach ($planos as $file) {
                    $attachments->store($file, Order::class, $this->uploadOrderId, 'plano', $user, $notes);
                    $uploadedCount++;
                }
                foreach ($dibujos as $file) {
                    $attachments->store($file, Order::class, $this->uploadOrderId, 'dibujo_modelo', $user, $notes);
                    $uploadedCount++;
                }
                if ($this->archivo instanceof UploadedFile) {
                    $attachments->store($this->archivo, Order::class, $this->uploadOrderId, $this->categoria, $user, $notes);
                    $uploadedCount++;
                }
            }
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['uploadOrderId', 'replaceAttachmentId', 'archivo', 'planosFiles', 'dibujosFiles', 'archivoNotas']);
        $this->categoria = 'dibujo_modelo';
        $message = $wasReplace
            ? 'Documento técnico reemplazado.'
            : ($uploadedCount > 1 ? "{$uploadedCount} documentos técnicos adjuntados." : 'Documento técnico adjuntado.');
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function deleteAttachment(int $orderId, int $attachmentId, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('archivo');

        $order = Order::query()->findOrFail($orderId);
        if ($order->hasEngineeringModelRelease() || $order->modelo_estado === 'liberado') {
            $this->addError('archivo', 'No puedes eliminar documentos después de aprobar la validación de Ingeniería.');

            return;
        }

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $orderId)
            ->firstOrFail();

        if (! in_array($attachment->categoria, self::OWN_ATTACHMENT_CATEGORIES, true)) {
            $this->addError('archivo', 'Este documento pertenece a una etapa anterior y no puede eliminarse desde esta vista.');

            return;
        }

        $attachments->delete($attachment, $user);

        if ($this->replaceAttachmentId === $attachmentId) {
            $this->reset(['uploadOrderId', 'replaceAttachmentId', 'archivo', 'archivoNotas']);
        }

        $this->dispatch('toast', type: 'success', message: 'Documento técnico eliminado.');
    }

    public function validateAndSendToQuality(int $orderId, QualityGateService $quality): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag(['liberacion_ingenieria', 'engineering_checks', 'master_override', 'formato_firmado']);

        try {
            $quality->releaseModelByEngineering(
                $orderId,
                $user,
                $this->notesByOrder[$orderId] ?? null,
                $this->checksByOrder[$orderId] ?? [],
                $user->isMaster() && ! empty($this->masterOverrideByOrder[$orderId]),
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        unset($this->notesByOrder[$orderId], $this->checksByOrder[$orderId], $this->masterOverrideByOrder[$orderId]);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: '1ª validación de Ingeniería aprobada. Pedido enviado a Control de calidad para 2ª validación.');
    }

    public function toggleSignedUpload(int $formId): void
    {
        abort_unless($this->currentUser()?->canValidateEngineering(), 403);

        $this->signedUploadFormId = $this->signedUploadFormId === $formId ? null : $formId;
        $this->reset(['signedFormFile', 'signedFormNotes']);
        $this->resetErrorBag('signedFormFile');
    }

    public function uploadSignedFormDirect(ValidationFormService $forms): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('signedFormFile');

        if ($this->signedUploadFormId === null) {
            return;
        }

        if (! $this->signedFormFile instanceof UploadedFile) {
            $this->addError('signedFormFile', 'Selecciona el archivo PDF o imagen del formato firmado.');

            return;
        }

        try {
            $forms->attachSignedFile(
                $this->signedUploadFormId,
                $this->signedFormFile,
                $user,
                trim($this->signedFormNotes) !== '' ? trim($this->signedFormNotes) : null,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['signedUploadFormId', 'signedFormFile', 'signedFormNotes']);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Formato F-ING-RDM firmado cargado correctamente. Ya puedes aprobar.');
    }

    public function openDimensionalForm(int $orderId, string $focus = 'form'): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->dimensionalOrderId = $orderId;
        $this->dimensionalFocus = in_array($focus, ['form', 'signed'], true) ? $focus : 'form';
    }

    #[On('close-validation-form-modal')]
    public function closeDimensionalForm(): void
    {
        $this->dimensionalOrderId = null;
        $this->dimensionalFocus = 'form';
    }

    public function openChecklist(int $orderId): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->checklistOrderId = $orderId;
    }

    #[On('close-checklist-drawer')]
    public function closeChecklist(): void
    {
        $this->checklistOrderId = null;
    }

    #[On('checklist-updated')]
    #[On('order-360-updated')]
    #[On('validation-form-updated')]
    public function refreshBoard(): void {}

    public function render(ChecklistService $checklist, ValidationFormService $validationForms): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $orders = $this->loadOrders();
        $orderIds = $orders->pluck('id')->all();
        $attachmentsByOrder = $this->loadAttachmentsByOrder($orderIds);
        $dimensionalFormsByOrder = $orderIds === []
            ? collect()
            : ValidationForm::query()
                ->with('signedAttachment')
                ->whereIn('pedido_id', $orderIds)
                ->whereIn('tipo_formato', ValidationFormService::CYCLE_SCOPED_TYPES)
                ->orderByDesc('id')
                ->get()
                ->groupBy('pedido_id');
        [$rows, $counts] = $this->buildBoardRows($orders, $attachmentsByOrder, $dimensionalFormsByOrder, $checklist, $validationForms);

        $foundryRows = array_values(array_filter(
            $rows,
            static fn (array $row): bool => ! $row['order']->isModelOnlyRoute(),
        ));
        $modelOnlyRows = array_values(array_filter(
            $rows,
            static fn (array $row): bool => $row['order']->isModelOnlyRoute(),
        ));

        return view('livewire.engineering.engineering-model-validation', [
            'rows' => $rows,
            'foundryRows' => $foundryRows,
            'modelOnlyRows' => $modelOnlyRows,
            'counts' => $counts,
            'categoryOptions' => array_intersect_key(
                Labels::options('attachment_category'),
                array_flip(self::OWN_ATTACHMENT_CATEGORIES),
            ),
            'canValidate' => $user->canValidateEngineering(),
            'isMaster' => $user->isMaster(),
        ]);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Order> */
    private function loadOrders(): \Illuminate\Database\Eloquent\Collection
    {
        $term = trim($this->search);

        return Order::query()
            ->with([
                'purchaseOrder.company:id,codigo',
                'purchaseOrder.client:id,nombre',
                'product:id,nombre',
                'material:id,nombre',
                'warehouseModel:id,codigo_interno,zona,estante,repisa',
                'engineeringModelReleasedBy:id,nombre',
                'checklistSteps',
                'carRequests.creator:id,nombre',
            ])
            ->whereNull('pedido_padre_id')
            ->when($term !== '', fn ($q) => DbSearch::applyOrderSearch($q, $term))
            ->orderByDesc('actualizado_en')
            ->limit(60)
            ->get();
    }

    /**
     * @param  array<int, int>  $orderIds
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, Attachment>>
     */
    private function loadAttachmentsByOrder(array $orderIds): \Illuminate\Support\Collection
    {
        if ($orderIds === []) {
            return collect();
        }

        return Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->whereIn('entidad_id', $orderIds)
            ->orderByDesc('creado_en')
            ->get()
            ->groupBy('entidad_id');
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, Order>  $orders
     * @param  \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, Attachment>>  $attachmentsByOrder
     * @param  \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, ValidationForm>>  $dimensionalFormsByOrder
     * @return array{0: array<int, array<string, mixed>>, 1: array{pending: int, waiting_model: int, validated: int, all: int}}
     */
    private function buildBoardRows(
        \Illuminate\Database\Eloquent\Collection $orders,
        \Illuminate\Support\Collection $attachmentsByOrder,
        \Illuminate\Support\Collection $dimensionalFormsByOrder,
        ChecklistService $checklist,
        ValidationFormService $validationForms,
    ): array {
        $counts = [
            'pending' => 0,
            'waiting_model' => 0,
            'validated' => 0,
            'all' => $orders->count(),
        ];

        $rows = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $steps = $order->checklistSteps->count() >= 13
                ? $order->checklistSteps
                : $checklist->ensureForOrder($order);

            /** @var ProcessChecklistStep|null $gateStep */
            $gateStep = $steps->firstWhere('numero', 4);
            $stepStatus = $gateStep?->estado ?? 'pendiente';
            $hasOpenCar = $order->carRequests->contains(static fn ($c): bool => $c->estado === 'abierto');
            $qualityReleased = $stepStatus === 'completado' || $order->modelo_estado === 'liberado';
            $engValidated = $order->hasEngineeringModelRelease() || $qualityReleased;
            $readyForEng = ! $engValidated && ! $hasOpenCar && $stepStatus === 'en_curso';

            if ($readyForEng) {
                $counts['pending']++;
            } elseif ($engValidated) {
                $counts['validated']++;
            } else {
                $counts['waiting_model']++;
            }

            if ($this->filter === 'pending' && ! $readyForEng) {
                continue;
            }
            if ($this->filter === 'waiting_model' && ($readyForEng || $engValidated)) {
                continue;
            }
            if ($this->filter === 'validated' && ! $engValidated) {
                continue;
            }

            $orderAttachments = $attachmentsByOrder[$order->id] ?? collect();
            $priority = match (true) {
                $readyForEng => 1,
                $hasOpenCar => 2,
                ! $engValidated => 3,
                default => 4,
            };

            $orderForms = $dimensionalFormsByOrder[$order->id] ?? collect();
            $partition = $validationForms->partitionAttachmentsForCycle($order, $orderAttachments, $orderForms);
            $cycleNumber = $partition['cycle'];
            $ingForm = $orderForms->first(
                static fn (ValidationForm $f): bool => $f->tipo_formato === ValidationForm::TYPE_ING_RDM
                    && $validationForms->formCycleNumber($f) === $cycleNumber,
            );

            $activeAtts = $partition['active'];
            $hasPreRejection = ! $engValidated && $activeAtts->contains(static fn (Attachment $a): bool => in_array(
                (string) $a->categoria,
                ['formato_car_apertura_ing_generado', 'formato_car_apertura_ing_firmado'],
                true,
            ));
            $hasPreRelease = ! $engValidated && ! $hasPreRejection && $activeAtts->contains(static fn (Attachment $a): bool => in_array(
                (string) $a->categoria,
                ['formato_liberacion_ing_generado', 'formato_liberacion_ing_firmado'],
                true,
            ));

            $rows[] = [
                'order' => $order,
                'step' => $gateStep,
                'readyForEng' => $readyForEng,
                'engValidated' => $engValidated,
                'qualityReleased' => $qualityReleased,
                'hasOpenCar' => $hasOpenCar,
                'preVerdict' => $hasPreRejection ? 'reject' : ($hasPreRelease ? 'approve' : null),
                'hasModelDrawing' => $orderAttachments->contains(static fn (Attachment $a): bool => in_array($a->categoria, Order::TECHNICAL_DRAWING_CATEGORIES, true)),
                'hasTechnicalDrawing' => $orderAttachments->contains(static fn (Attachment $a): bool => in_array($a->categoria, Order::TECHNICAL_DRAWING_CATEGORIES, true)),
                'cycleNumber' => $cycleNumber,
                'attachments' => $activeAtts,
                'previousAttachments' => $partition['previous'],
                'previousByCycle' => $partition['previousByCycle'],
                'ingRdmForm' => $ingForm,
                'hasSignedIngRdm' => (bool) $ingForm?->isSigned(),
                'priority' => $priority,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        return [$rows, $counts];
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

