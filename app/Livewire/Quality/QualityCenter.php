<?php

namespace App\Livewire\Quality;

use App\Models\Attachment;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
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

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (!in_array($this->tab, ['modelos', 'inspecciones'], true)) {
            $this->tab = 'modelos';
        }
        if (! in_array($this->gate1Filter, ['all', 'ready', 'engineering', 'car', 'released'], true)) {
            $this->gate1Filter = 'all';
        }
    }

    public function setTab(string $tab): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (in_array($tab, ['modelos', 'inspecciones'], true)) {
            $this->tab = $tab;
        }
    }

    public function releaseModel(int $orderId, bool $approved, QualityGateService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag(['notas', 'accion_requerida', 'quality_checks', 'proveedor_externo', 'tipo_car', 'master_override']);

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
    public function refreshQuality(): void
    {
    }

    public function render(ChecklistService $checklist): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $like = trim($this->search) !== '' ? '%'.trim($this->search).'%' : null;
        $gate1 = $this->buildGate1Data($like, $checklist);

        return view('livewire.quality.quality-center', [
            'gate1Rows' => $this->tab === 'modelos' ? $gate1['rows'] : [],
            'gate1Counts' => $gate1['counts'],
            'workOrders' => $this->tab === 'inspecciones' ? $this->loadGate2WorkOrders($like) : collect(),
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

            $gate1Rows[] = [
                'order' => $order,
                'step' => $gate1Step,
                'attachments' => $attachmentsByOrder[$order->id] ?? collect(),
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

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
