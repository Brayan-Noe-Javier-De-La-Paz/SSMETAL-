<?php

namespace App\Livewire\Quality;

use App\Models\Attachment;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Models\ValidationForm;
use App\Models\WorkOrder;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\QualityGateService;
use App\Services\Quality\ValidationFormService;
use App\Support\DbSearch;
use App\Support\Modules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.glass')]
#[Title('Control de calidad')]
class QualityCenter extends Component
{
    use WithFileUploads;
    #[Url(as: 'compuerta', except: 'modelos')]
    public string $tab = 'modelos';

    #[Url(as: 'filtro', except: 'ready')]
    public string $gate1Filter = 'ready';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @var array<int, string> */
    public array $notesByOrder = [];

    /** @var array<int, string> */
    public array $carActionByOrder = [];

    /** @var array<int, string> */
    public array $carTypeByOrder = [];

    /** @var array<int, string> */
    public array $carOriginByOrder = [];

    /** @var array<int, string> */
    public array $carSupplierByOrder = [];

    /** @var array<int, array<string, bool>> */
    public array $modelChecksByOrder = [];

    /** @var array<int, bool> */
    public array $masterOverrideByOrder = [];

    public ?int $inspectingWorkOrderId = null;

    public string $dictamen = 'aprobado';

    public bool $porosidad = false;

    public string $carbono = '';

    public string $silicio = '';

    public string $manganeso = '';

    public string $fosforo = '';

    public string $azufre = '';

    public string $observaciones = '';

    public bool $releaseFinalOrder = true;

    public ?int $checklistOrderId = null;

    public ?int $modalOrderId = null;

    public ?int $modalWorkOrderId = null;

    public ?int $modalFormId = null;

    public ?string $modalFormType = null;

    public string $modalFocusSection = 'form';

    #[Url(as: 'tipo', except: 'all')]
    public string $formatTypeFilter = 'all';

    public ?int $newFormatOrderId = null;

    public ?int $signedUploadFormId = null;

    /** @var UploadedFile|null */
    public mixed $signedFormFile = null;

    public string $signedFormNotes = '';

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! in_array($this->tab, $this->allowedTabs(), true)) {
            $this->tab = 'modelos';
        }
        $allowed = ['ready', 'car', 'engineering', 'active', 'all', 'released'];
        if (! request()->query->has('filtro') || ! in_array($this->gate1Filter, $allowed, true)) {
            $this->gate1Filter = $this->resolveDefaultGate1Filter();
        }
    }

    private function resolveDefaultGate1Filter(): string
    {
        $orders = $this->loadGate1Orders('');
        $hasReady = false;
        $hasCar = false;
        $hasEng = false;

        foreach ($orders as $order) {
            /** @var Order $order */
            $stepStatus = $order->checklistSteps->firstWhere('numero', 4)?->estado ?? 'pendiente';
            $hasOpenCar = $order->carRequests->contains(static fn ($c): bool => $c->estado === 'abierto');
            $isReleased = $stepStatus === 'completado' || $order->modelo_estado === 'liberado';
            $hasEngVal = $order->hasEngineeringModelRelease();

            if (! $isReleased && ! $hasOpenCar && $stepStatus === 'en_curso' && $hasEngVal) {
                $hasReady = true;
                break;
            }
            if ($hasOpenCar) {
                $hasCar = true;
            }
            if (! $isReleased && ! $hasOpenCar && $stepStatus === 'en_curso' && ! $hasEngVal) {
                $hasEng = true;
            }
        }

        return match (true) {
            $hasReady => 'ready',
            $hasCar => 'car',
            $hasEng => 'engineering',
            default => 'all',
        };
    }

    public function setTab(string $tab): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (in_array($tab, $this->allowedTabs(), true)) {
            $this->tab = $tab;
            $this->closeValidationForm();
        }
    }

    /** @return list<string> */
    private function allowedTabs(): array
    {
        $tabs = ['modelos'];
        if (Modules::enabled('quality_gate2')) {
            $tabs[] = 'inspecciones';
        }
        if (Modules::enabled('quality_formats')) {
            $tabs[] = 'formatos';
        }

        return $tabs;
    }

    public function openValidationForm(
        int $orderId,
        string $formType,
        ?int $workOrderId = null,
        ?int $formId = null,
        string $focusSection = 'form',
    ): void {
        abort_unless($this->currentUser()?->canInspect(), 403);
        if ($formType === ValidationForm::TYPE_CCL_RDM) {
            $order = Order::query()->findOrFail($orderId);
            if (! $order->hasEngineeringModelRelease() && $order->modelo_estado !== 'liberado') {
                $this->dispatch('toast', type: 'warning', message: 'Ingeniería debe aprobar primero la 1ª validación del modelo antes de llenar F-CCL-RDM.');

                return;
            }
        }
        $this->modalOrderId = $orderId;
        $this->modalFormType = $formType;
        $this->modalWorkOrderId = $workOrderId;
        $this->modalFormId = $formId;
        $this->modalFocusSection = in_array($focusSection, ['form', 'signed'], true) ? $focusSection : 'form';
    }

    public function createFormatForSelectedOrder(string $formType): void
    {
        abort_unless($this->currentUser()?->canInspect(), 403);
        if ($this->newFormatOrderId === null) {
            $this->addError('newFormatOrderId', 'Selecciona un pedido antes de crear el formato.');

            return;
        }
        $this->resetErrorBag('newFormatOrderId');
        $this->openValidationForm($this->newFormatOrderId, $formType);
    }

    #[On('close-validation-form-modal')]
    public function closeValidationForm(): void
    {
        $this->reset(['modalOrderId', 'modalWorkOrderId', 'modalFormId', 'modalFormType']);
        $this->modalFocusSection = 'form';
    }

    public function toggleSignedUpload(int $formId): void
    {
        abort_unless($this->currentUser()?->canInspect(), 403);
        if ($this->signedUploadFormId === $formId) {
            $this->reset(['signedUploadFormId', 'signedFormFile', 'signedFormNotes']);
            $this->resetErrorBag('signedFormFile');

            return;
        }
        $this->reset(['signedFormFile', 'signedFormNotes']);
        $this->resetErrorBag('signedFormFile');
        $this->signedUploadFormId = $formId;
    }

    public function uploadSignedFormDirect(ValidationFormService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag('signedFormFile');

        if ($this->signedUploadFormId === null) {
            return;
        }

        if (! $this->signedFormFile instanceof UploadedFile) {
            $this->addError('signedFormFile', 'Selecciona el archivo PDF o imagen del formato firmado.');

            return;
        }

        try {
            $service->attachSignedFile(
                $this->signedUploadFormId,
                $this->signedFormFile,
                $user,
                trim($this->signedFormNotes) !== '' ? $this->signedFormNotes : null,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['signedUploadFormId', 'signedFormFile', 'signedFormNotes']);
        $this->dispatch('validation-form-updated');
        $this->dispatch('toast', type: 'success', message: 'Formato F-CCL-RDM firmado cargado correctamente. Ya puedes dictaminar el modelo.');
    }

    public function releaseModel(int $orderId, bool $approved, QualityGateService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag(['notas', 'accion_requerida', 'quality_checks', 'proveedor_externo', 'tipo_car', 'master_override', 'formato_firmado']);

        try {
            $order = $service->releaseModel(
                $orderId,
                $approved,
                $user,
                $this->notesByOrder[$orderId] ?? null,
                $this->carActionByOrder[$orderId] ?? null,
                $this->carTypeByOrder[$orderId] ?? 'CAR',
                $this->carOriginByOrder[$orderId] ?? 'fabricacion_interna',
                $this->carSupplierByOrder[$orderId] ?? null,
                $this->modelChecksByOrder[$orderId] ?? [],
                $user->isMaster() && ! empty($this->masterOverrideByOrder[$orderId]),
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        unset(
            $this->notesByOrder[$orderId],
            $this->carActionByOrder[$orderId],
            $this->carTypeByOrder[$orderId],
            $this->carOriginByOrder[$orderId],
            $this->carSupplierByOrder[$orderId],
            $this->modelChecksByOrder[$orderId],
            $this->masterOverrideByOrder[$orderId],
        );

        $carCode = $order->activeCar?->codigo;
        $carKind = $order->activeCar?->tipo ?: 'CAR';
        $message = match (true) {
            $approved && $order->isModelOnlyRoute() => 'Modelo liberado. Pedido Solo Modelo finalizado.',
            $approved => 'Modelo liberado. El pedido pasó a Hoja de Proceso.',
            $carCode !== null => "{$carKind} {$carCode} generado. El pedido regresó al taller de modelos para corrección.",
            default => 'Modelo rechazado. Se generó incidencia y regresó a Fabricación.',
        };

        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: $approved ? 'success' : 'warning', message: $message);
    }

    public function openInspection(int $workOrderId): void
    {
        abort_unless($this->currentUser()?->canInspect(), 403);

        $this->inspectingWorkOrderId = $workOrderId;
        $this->dictamen = 'aprobado';
        $this->porosidad = false;
        $this->releaseFinalOrder = true;
        $this->reset(['carbono', 'silicio', 'manganeso', 'fosforo', 'azufre', 'observaciones']);
        $this->resetErrorBag();
    }

    public function submitInspection(QualityGateService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        if ($this->inspectingWorkOrderId === null) {
            return;
        }

        try {
            $service->inspectAndRelease($this->inspectingWorkOrderId, [
                'dictamen' => $this->dictamen,
                'porosidad' => $this->porosidad,
                'carbono' => $this->carbono !== '' ? $this->carbono : null,
                'silicio' => $this->silicio !== '' ? $this->silicio : null,
                'manganeso' => $this->manganeso !== '' ? $this->manganeso : null,
                'fosforo' => $this->fosforo !== '' ? $this->fosforo : null,
                'azufre' => $this->azufre !== '' ? $this->azufre : null,
                'observaciones' => trim($this->observaciones) ?: null,
            ], $user, $this->releaseFinalOrder);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->inspectingWorkOrderId = null;
        $this->dispatch('toast', type: 'success', message: 'Inspección final de Calidad registrada.');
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
    #[On('validation-form-updated')]
    public function refreshQuality(): void
    {
    }

    public function render(ChecklistService $checklist, ValidationFormService $validationForms): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $searchTerm = trim($this->search);
        $gate1 = $this->buildGate1Data($searchTerm, $checklist, $validationForms);
        $workOrders = $this->tab === 'inspecciones' ? $this->loadGate2WorkOrders($searchTerm) : collect();

        $mtlByOrder = $workOrders->isEmpty()
            ? collect()
            : ValidationForm::query()
                ->with('signedAttachment')
                ->whereIn('pedido_id', $workOrders->pluck('pedido_id')->unique()->all())
                ->where('tipo_formato', ValidationForm::TYPE_CCL_MTL)
                ->orderByDesc('id')
                ->get()
                ->groupBy('pedido_id')
                ->map(static fn ($g) => $g->first());

        $qualityForms = $this->tab === 'formatos' ? $this->loadQualityForms($searchTerm) : collect();
        $orderOptions = $this->tab === 'formatos'
            ? Order::query()
                ->with(['product:id,nombre', 'purchaseOrder.client:id,nombre'])
                ->whereNull('pedido_padre_id')
                ->orderByDesc('id')
                ->limit(80)
                ->get()
            : collect();

        return view('livewire.quality.quality-center', [
            'gate1Rows' => $this->tab === 'modelos' ? $gate1['rows'] : [],
            'gate1Counts' => $gate1['counts'],
            'workOrders' => $workOrders,
            'mtlByOrder' => $mtlByOrder,
            'qualityForms' => $qualityForms,
            'orderOptions' => $orderOptions,
            'canInspect' => $user->canInspect(),
            'isMaster' => $user->isMaster(),
        ]);
    }

    /** @return array{rows: array<int, array<string, mixed>>, counts: array<string, int>} */
    private function buildGate1Data(string $searchTerm, ChecklistService $checklist, ValidationFormService $validationForms): array
    {
        $orders = $this->loadGate1Orders($searchTerm);
        $orderIds = $orders->pluck('id')->all();
        $attachmentsByOrder = $this->loadGate1Attachments($orderIds);
        $dimensionalFormsByOrder = $this->loadGate1DimensionalForms($orderIds);

        $counts = [
            'active' => 0,
            'all' => $orders->count(),
            'ready' => 0,
            'engineering' => 0,
            'car' => 0,
            'released' => 0,
        ];

        $gate1Rows = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $row = $this->buildGate1Row(
                $order,
                $attachmentsByOrder[$order->id] ?? collect(),
                $dimensionalFormsByOrder[$order->id] ?? collect(),
                $checklist,
                $validationForms,
                $counts,
            );
            if ($row !== null) {
                $gate1Rows[] = $row;
            }
        }

        usort($gate1Rows, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        return [
            'rows' => $gate1Rows,
            'counts' => $counts,
        ];
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Order> */
    private function loadGate1Orders(string $searchTerm): \Illuminate\Database\Eloquent\Collection
    {
        return Order::query()
            ->with([
                'purchaseOrder.company:id,codigo',
                'purchaseOrder.client:id,nombre',
                'product:id,nombre',
                'warehouseModel:id,codigo_interno,zona,estante,repisa',
                'engineeringModelReleasedBy:id,nombre',
                'checklistSteps',
                'carRequests.creator:id,nombre',
                'carRequests.handler:id,nombre',
            ])
            ->whereNull('pedido_padre_id')
            ->when($searchTerm !== '', fn ($q) => DbSearch::applyOrderSearch($q, $searchTerm))
            ->orderByDesc('actualizado_en')
            ->limit(40)
            ->get();
    }

    /**
     * @param  array<int, int>  $orderIds
     * @return Collection<int, Collection<int, Attachment>>
     */
    private function loadGate1Attachments(array $orderIds): Collection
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
     * @param  array<int, int>  $orderIds
     * @return Collection<int, Collection<int, ValidationForm>>
     */
    private function loadGate1DimensionalForms(array $orderIds): Collection
    {
        if ($orderIds === []) {
            return collect();
        }

        return ValidationForm::query()
            ->with('signedAttachment')
            ->whereIn('pedido_id', $orderIds)
            ->whereIn('tipo_formato', ValidationFormService::CYCLE_SCOPED_TYPES)
            ->orderByDesc('id')
            ->get()
            ->groupBy('pedido_id');
    }

    /**
     * @param  Collection<int, Attachment>  $orderAttachments
     * @param  Collection<int, ValidationForm>  $orderForms
     * @param  array<string, int>  $counts
     * @return array<string, mixed>|null
     */
    private function buildGate1Row(
        Order $order,
        Collection $orderAttachments,
        Collection $orderForms,
        ChecklistService $checklist,
        ValidationFormService $validationForms,
        array &$counts,
    ): ?array {
        $steps = $order->checklistSteps->count() >= 13
            ? $order->checklistSteps
            : $checklist->ensureForOrder($order);

        /** @var ProcessChecklistStep|null $gate1Step */
        $gate1Step = $steps->firstWhere('numero', 4);
        $stepStatus = $gate1Step?->estado ?? 'pendiente';
        $hasOpenCar = $order->carRequests->contains(static fn ($c): bool => $c->estado === 'abierto');
        $hasEngValidation = $order->hasEngineeringModelRelease();
        $isReleased = $stepStatus === 'completado' || $order->modelo_estado === 'liberado';
        $readyForQuality = ! $isReleased && ! $hasOpenCar && $stepStatus === 'en_curso' && $hasEngValidation;
        $waitingEngValidation = ! $isReleased && ! $hasOpenCar && $stepStatus === 'en_curso' && ! $hasEngValidation;

        if ($readyForQuality) {
            $counts['ready']++;
        }
        if ($waitingEngValidation) {
            $counts['engineering']++;
        }
        if ($hasOpenCar) {
            $counts['car']++;
        }
        if ($isReleased) {
            $counts['released']++;
        } else {
            $counts['active']++;
        }

        $matchesFilter = match ($this->gate1Filter) {
            'active' => ! $isReleased,
            'ready' => $readyForQuality,
            'engineering' => $waitingEngValidation,
            'car' => $hasOpenCar,
            'released' => $isReleased,
            default => true,
        };
        if (! $matchesFilter) {
            return null;
        }

        $priority = match (true) {
            $readyForQuality => 1,
            $waitingEngValidation => 2,
            $hasOpenCar => 3,
            $stepStatus === 'pendiente' => 4,
            default => 5,
        };

        $partition = $validationForms->partitionAttachmentsForCycle($order, $orderAttachments, $orderForms);
        $cycleNumber = $partition['cycle'];
        $cclRdmForm = $orderForms->first(
            static fn (ValidationForm $f): bool => $f->tipo_formato === ValidationForm::TYPE_CCL_RDM
                && $validationForms->formCycleNumber($f) === $cycleNumber,
        );

        $activeAtts = $partition['active'];
        $hasPreRejection = ! $isReleased && $activeAtts->contains(static fn (Attachment $a): bool => in_array(
            (string) $a->categoria,
            ['formato_car_apertura_generado', 'formato_car_apertura_firmado'],
            true,
        ));
        $hasPreRelease = ! $isReleased && ! $hasPreRejection && $activeAtts->contains(static fn (Attachment $a): bool => in_array(
            (string) $a->categoria,
            ['formato_liberacion_generado', 'formato_liberacion_firmado'],
            true,
        ));

        return [
            'order' => $order,
            'step' => $gate1Step,
            'cycleNumber' => $cycleNumber,
            'attachments' => $activeAtts,
            'previousAttachments' => $partition['previous'],
            'previousByCycle' => $partition['previousByCycle'],
            'cclRdmForm' => $cclRdmForm,
            'hasSignedCclRdm' => (bool) $cclRdmForm?->isSigned(),
            'preVerdict' => $hasPreRejection ? 'reject' : ($hasPreRelease ? 'approve' : null),
            'readyForQuality' => $readyForQuality,
            'waitingEngValidation' => $waitingEngValidation,
            'priority' => $priority,
        ];
    }

    /** @return Collection<int, WorkOrder> */
    private function loadGate2WorkOrders(string $searchTerm): Collection
    {
        return WorkOrder::query()
            ->with([
                'order.purchaseOrder.company:id,codigo',
                'order.purchaseOrder.client:id,nombre',
                'order.product:id,nombre',
                'order.checklistSteps:id,pedido_id,numero,estado',
                'inspections.user:id,nombre',
            ])
            ->where('estado', 'terminado')
            ->when($searchTerm !== '', function ($q) use ($searchTerm): void {
                $q->where(function ($sub) use ($searchTerm): void {
                    DbSearch::whereCode($sub, 'codigo', $searchTerm);
                    $sub->orWhereHas('order', fn ($o) => DbSearch::applyOrderSearch($o, $searchTerm));
                });
            })
            ->orderByDesc('terminado_en')
            ->limit(30)
            ->get();
    }

    /** @return Collection<int, ValidationForm> */
    private function loadQualityForms(string $searchTerm): Collection
    {
        return ValidationForm::query()
            ->with(['order.product:id,nombre', 'order.purchaseOrder.client:id,nombre', 'workOrder:id,codigo', 'signedAttachment'])
            ->whereIn('tipo_formato', [
                ValidationForm::TYPE_CCL_LDM,
                ValidationForm::TYPE_CCL_MTL,
                ValidationForm::TYPE_CCL_RRI,
                ValidationForm::TYPE_CCL_RDM,
            ])
            ->when($this->formatTypeFilter !== 'all', fn ($q) => $q->where('tipo_formato', $this->formatTypeFilter))
            ->when($searchTerm !== '', function ($q) use ($searchTerm): void {
                $q->where(function ($sub) use ($searchTerm): void {
                    DbSearch::whereCode($sub, 'folio', $searchTerm);
                    $sub->orWhereHas('order', fn ($o) => DbSearch::applyOrderSearch($o, $searchTerm));
                });
            })
            ->orderByDesc('id')
            ->limit(60)
            ->get();
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
