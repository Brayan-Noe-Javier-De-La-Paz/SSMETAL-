<?php

namespace App\Livewire\Production;

use App\Models\MeltItem;
use App\Models\User;
use App\Services\Floor\FloorCheckoffService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Piso · Moldeo y Vaciado')]
class FloorBoard extends Component
{
    #[Url(as: 'vista', except: 'moldeo')]
    public string $tab = 'moldeo';

    #[Url(as: 'rango', except: 'week')]
    public string $scope = 'week';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $checklistOrderId = null;

    public ?int $pendingSameDayItemId = null;

    public int $pendingSameDayDelta = 1;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! in_array($this->tab, ['moldeo', 'vaciado'], true)) {
            $this->tab = 'moldeo';
        }
    }

    public function setTab(string $tab): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (in_array($tab, ['moldeo', 'vaciado'], true)) {
            $this->tab = $tab;
        }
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
    public function refreshBoard(): void {}

    public function tacharMoldeo(int $itemId, int $delta, FloorCheckoffService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canOperate(), 403);
        $this->resetErrorBag();

        $item = MeltItem::query()->with('melt')->findOrFail($itemId);
        if ($delta > 0 && $item->melt->fecha->isSameDay(today()) && ! $item->alerta_mismo_dia) {
            $this->pendingSameDayItemId = $itemId;
            $this->pendingSameDayDelta = $delta;
            $this->dispatch('open-modal', name: 'same-day-molding-warning');

            return;
        }

        try {
            $service->checkOffMolding($itemId, $delta, $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Moldeo actualizado.');
    }

    public function confirmSameDayMolding(string $reason, FloorCheckoffService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canOperate(), 403);

        if ($this->pendingSameDayItemId === null) {
            return;
        }

        try {
            $service->checkOffMolding(
                $this->pendingSameDayItemId,
                $this->pendingSameDayDelta,
                $user,
                true,
                $reason,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->pendingSameDayItemId = null;
        $this->pendingSameDayDelta = 1;
        $this->dispatch('toast', type: 'info', message: 'Moldeo del mismo día registrado bajo excepción.');
    }

    public function tacharVaciado(int $itemId, int $delta, FloorCheckoffService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canOperate(), 403);
        $this->resetErrorBag();

        try {
            $service->checkOffPouring($itemId, $delta, $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Vaciado tachado y backlog actualizado.');
    }

    public function render(): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $today = CarbonImmutable::today();
        $weekStart = $today->startOfWeek()->toDateString();
        $weekEnd = $today->endOfWeek()->toDateString();
        $like = trim($this->search) !== '' ? '%'.trim($this->search).'%' : null;

        $items = MeltItem::query()
            ->with([
                'melt.material:id,nombre',
                'melt.furnaces:id,nombre',
                'order.purchaseOrder.company:id,codigo',
                'order.purchaseOrder.client:id,nombre',
                'order.product:id,nombre',
                'order.checklistSteps:id,pedido_id,numero,estado',
            ])
            ->whereHas('melt', function ($q) use ($today, $weekStart, $weekEnd): void {
                $q->where('estado', '!=', 'cancelada');
                if ($this->scope === 'today') {
                    $q->whereDate('fecha', $today->toDateString());
                } elseif ($this->scope === 'week') {
                    $q->whereBetween('fecha', [$weekStart, $weekEnd]);
                }
            })
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->whereHas('melt', fn ($m) => $m->where('codigo', 'like', $like))
                        ->orWhereHas('order', fn ($o) => $o->where('codigo', 'like', $like))
                        ->orWhereHas('order.product', fn ($p) => $p->where('nombre', 'like', $like));
                });
            })
            ->get()
            ->sortBy(fn (MeltItem $item): string => $item->melt->fecha->toDateString().'|'.$item->melt->hora_inicio.'|'.$item->id)
            ->values();

        $totalProgrammed = 0;
        $totalMolded = 0;
        $totalPoured = 0;
        $readyToPour = 0;

        foreach ($items as $item) {
            /** @var MeltItem $item */
            $totalProgrammed += (int) $item->piezas_programadas;
            $totalMolded += (int) $item->piezas_moldeadas;
            $totalPoured += (int) $item->piezas_vaciadas;
            if ((int) $item->piezas_moldeadas > (int) $item->piezas_vaciadas) {
                $readyToPour += ((int) $item->piezas_moldeadas - (int) $item->piezas_vaciadas);
            }
        }

        return view('livewire.production.floor-board', [
            'items' => $items,
            'canOperate' => $user->canOperate(),
            'kpis' => [
                'active_items' => $items->count(),
                'molded' => $totalMolded,
                'poured' => $totalPoured,
                'programmed' => $totalProgrammed,
                'ready_to_pour' => $readyToPour,
            ],
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
