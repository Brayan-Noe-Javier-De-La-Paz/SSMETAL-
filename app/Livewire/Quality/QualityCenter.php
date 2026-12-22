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
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Control de calidad')]
class QualityCenter extends Component
{
    #[Url(as: 'compuerta', except: 'modelos')]
    public string $tab = 'modelos';

    #[Url(as: 'filtro', except: 'all')]
    public string $gate1Filter = 'all';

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

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! in_array($this->tab, ['modelos', 'inspecciones', 'formatos'], true)) {
            $this->tab = 'modelos';
        }
        if (! in_array($this->gate1Filter, ['all', 'ready', 'engineering', 'car', 'released'], true)) {
            $this->gate1Filter = 'all';
        }
    }

    public function setTab(string $tab): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (in_array($tab, ['modelos', 'inspecciones', 'formatos'], true)) {
            $this->tab = $tab;
        }
    }

    public function openValidationForm(
        int $orderId,
        string $formType,
        ?int $workOrderId = null,
        ?int $formId = null,
        string $focusSection = 'form',
    ): void {
        abort_unless($this->currentUser()?->canInspect(), 403);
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

    public function render(ChecklistService $checklist): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $like = trim($this->search) !== '' ? '%'.trim($this->search).'%' : null;
        $gate1 = $this->buildGate1Data($like, $checklist);
        $workOrders = $this->tab === 'inspecciones' ? $this->loadGate2WorkOrders($like) : collect();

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

        $qualityForms = $this->tab === 'formatos' ? $this->loadQualityForms($like) : collect();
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
    private function buildGate1Data(?string $like, ChecklistService $checklist): array
    {
        $orders = Order::query()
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
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->whereLike('codigo', $like)
                        ->orWhereHas('product', fn ($p) => $p->whereLike('nombre', $like))
                        ->orWhereHas('purchaseOrder', fn ($po) => $po->whereLike('numero_interno', $like))
                        ->orWhereHas('purchaseOrder.client', fn ($c) => $c->whereLike('nombre', $like));
                });
            })
            ->orderByDesc('actualizado_en')
            ->limit(40)
            ->get();

        $orderIds = $orders->pluck('id')->all();
        $attachmentsByOrder = $orderIds === []
            ? collect()
            : Attachment::query()
                ->where('entidad_tipo', Order::class)
                ->whereIn('entidad_id', $orderIds)
                ->orderByDesc('creado_en')
                ->get()
                ->groupBy('entidad_id');

        $cclRdmByOrder = $orderIds === []
            ? collect()
            : ValidationForm::query()
                ->with('signedAttachment')
                ->whereIn('pedido_id', $orderIds)
                ->where('tipo_formato', ValidationForm::TYPE_CCL_RDM)
                ->orderByDesc('id')
                ->get()
                ->groupBy('pedido_id')
                ->map(static fn ($g) => $g->first());

        $counts = [
            'all' => $orders->count(),
            'ready' => 0,
            'engineering' => 0,
            'car' => 0,
            'released' => 0,
        ];

        $gate1Rows = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $steps = $order->checklistSteps->count() >= 13
                ? $order->checklistSteps
                : $checklist->ensureForOrder($order);

            /** @var ProcessChecklistStep|null $gate1Step */
            $gate1Step = $steps->firstWhere('numero', 4);
            $stepStatus = $gate1Step?->estado ?? 'pendiente';
            $hasOpenCar = $order->carRequests->contains(fn ($c): bool => $c->estado === 'abierto');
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
            }

            if ($this->gate1Filter === 'ready' && ! $readyForQuality) {
                continue;
            }
            if ($this->gate1Filter === 'engineering' && ! $waitingEngValidation) {
                continue;
            }
            if ($this->gate1Filter === 'car' && ! $hasOpenCar) {
                continue;
            }
            if ($this->gate1Filter === 'released' && ! $isReleased) {
                continue;
            }

            $priority = match (true) {
                $readyForQuality => 1,
                $waitingEngValidation => 2,
                $hasOpenCar => 3,
                $stepStatus === 'pendiente' => 4,
                default => 5,
            };

            $cclRdmForm = $cclRdmByOrder[$order->id] ?? null;

            $gate1Rows[] = [
                'order' => $order,
                'step' => $gate1Step,
                'attachments' => $attachmentsByOrder[$order->id] ?? collect(),
                'cclRdmForm' => $cclRdmForm,
                'hasSignedCclRdm' => (bool) $cclRdmForm?->isSigned(),
                'readyForQuality' => $readyForQuality,
                'waitingEngValidation' => $waitingEngValidation,
                'priority' => $priority,
            ];
        }

        usort($gate1Rows, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        return [
            'rows' => $gate1Rows,
            'counts' => $counts,
        ];
    }

    /** @return Collection<int, WorkOrder> */
    private function loadGate2WorkOrders(?string $like): Collection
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
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->whereLike('codigo', $like)
                        ->orWhereHas('order', fn($o) => $o->whereLike('codigo', $like));
                });
            })
            ->orderByDesc('terminado_en')
            ->limit(30)
            ->get();
    }

    /** @return Collection<int, ValidationForm> */
    private function loadQualityForms(?string $like): Collection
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
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->whereLike('folio', $like)
                        ->orWhereHas('order', fn ($o) => $o->whereLike('codigo', $like))
                        ->orWhereHas('order.product', fn ($p) => $p->whereLike('nombre', $like))
                        ->orWhereHas('order.purchaseOrder.client', fn ($c) => $c->whereLike('nombre', $like));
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
