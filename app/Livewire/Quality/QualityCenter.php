<?php

namespace App\Livewire\Quality;

use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\QualityGateService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Calidad · Doble Compuerta')]
class QualityCenter extends Component
{
    #[Url(as: 'compuerta', except: 'modelos')]
    public string $tab = 'modelos';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @var array<int, string> */
    public array $notesByOrder = [];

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
        if (! in_array($this->tab, ['modelos', 'inspecciones'], true)) {
            $this->tab = 'modelos';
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
        $this->resetErrorBag('notas');

        try {
            $service->releaseModel($orderId, $approved, $user, $this->notesByOrder[$orderId] ?? null);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->dispatch('toast', type: $approved ? 'success' : 'warning', message: $approved
            ? 'Compuerta 1: modelo liberado para producción.'
            : 'Modelo marcado como observado / rechazado.');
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
        $this->dispatch('toast', type: 'success', message: 'Compuerta 2: inspección de Calidad registrada.');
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
    public function refreshQuality(): void {}

    public function render(ChecklistService $checklist): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $like = trim($this->search) !== '' ? '%'.trim($this->search).'%' : null;

        $orders = Order::query()
            ->with(['purchaseOrder.company:id,codigo', 'purchaseOrder.client:id,nombre', 'product:id,nombre', 'warehouseModel:id,codigo_interno,zona,estante,repisa', 'checklistSteps'])
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->where('codigo', 'like', $like)
                        ->orWhereHas('product', fn ($p) => $p->where('nombre', 'like', $like));
                });
            })
            ->orderByDesc('actualizado_en')
            ->limit(35)
            ->get();

        $gate1Rows = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $steps = $order->checklistSteps->count() >= 13
                ? $order->checklistSteps
                : $checklist->ensureForOrder($order);

            /** @var ProcessChecklistStep|null $gate1Step */
            $gate1Step = $steps->firstWhere('numero', 5);
            $gate1Rows[] = ['order' => $order, 'step' => $gate1Step];
        }

        $workOrders = WorkOrder::query()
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
                    $sub->where('codigo', 'like', $like)
                        ->orWhereHas('order', fn ($o) => $o->where('codigo', 'like', $like));
                });
            })
            ->orderByDesc('terminado_en')
            ->limit(30)
            ->get();

        return view('livewire.quality.quality-center', [
            'gate1Rows' => $gate1Rows,
            'workOrders' => $workOrders,
            'canInspect' => $user->canInspect(),
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
