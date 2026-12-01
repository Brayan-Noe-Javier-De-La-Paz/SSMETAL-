<?php

namespace App\Livewire\Production;

use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Services\Floor\ChecklistService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Bandeja de Maquinados')]
class MachiningQueue extends Component
{
    #[Url(as: 'estado', except: 'open')]
    public string $statusFilter = 'open';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $checklistOrderId = null;

    /** @var array<int, string> */
    public array $notesByOrder = [];

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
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
    public function refreshQueue(): void {}

    public function startMachining(int $orderId, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canMachine(), 403);

        $service->updateStep($orderId, 11, 'en_curso', $user, $this->notesByOrder[$orderId] ?? null);
        $this->dispatch('toast', type: 'info', message: 'Maquinado iniciado.');
    }

    public function completeMachining(int $orderId, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canMachine(), 403);

        $service->updateStep($orderId, 11, 'completado', $user, $this->notesByOrder[$orderId] ?? null);
        $this->dispatch('toast', type: 'success', message: 'Maquinado completado; pedido listo para Calidad.');
    }

    public function render(ChecklistService $service): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $like = trim($this->search) !== '' ? '%'.trim($this->search).'%' : null;

        $orders = Order::query()
            ->with([
                'purchaseOrder.company:id,codigo',
                'purchaseOrder.client:id,nombre',
                'product:id,nombre',
                'material:id,nombre',
                'processStatus:id,codigo,nombre',
                'checklistSteps',
            ])
            ->where(function ($q): void {
                $q->where('maquinado_confirmado', true)
                    ->orWhere(fn ($sub) => $sub->whereNull('maquinado_confirmado')->where('requiere_maquinado', true));
            })
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->where('codigo', 'like', $like)
                        ->orWhereHas('product', fn ($p) => $p->where('nombre', 'like', $like))
                        ->orWhereHas('purchaseOrder.client', fn ($c) => $c->where('nombre', 'like', $like));
                });
            })
            ->orderByDesc('actualizado_en')
            ->limit(40)
            ->get();

        $rows = [];
        $openCount = 0;
        $doneCount = 0;

        foreach ($orders as $order) {
            /** @var Order $order */
            $steps = $order->checklistSteps->count() >= 13
                ? $order->checklistSteps
                : $service->ensureForOrder($order);

            /** @var ProcessChecklistStep|null $step */
            $step = $steps->firstWhere('numero', 11);
            $stepStatus = $step?->estado ?? 'pendiente';

            if ($stepStatus === 'completado') {
                $doneCount++;
            } elseif ($stepStatus !== 'omitido') {
                $openCount++;
            }

            if ($this->statusFilter === 'open' && in_array($stepStatus, ['completado', 'omitido'], true)) {
                continue;
            }
            if ($this->statusFilter === 'done' && $stepStatus !== 'completado') {
                continue;
            }

            $rows[] = [
                'order' => $order,
                'step' => $step,
                'status' => $stepStatus,
            ];
        }

        return view('livewire.production.machining-queue', [
            'rows' => $rows,
            'openCount' => $openCount,
            'doneCount' => $doneCount,
            'canMachine' => $user->canMachine(),
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
