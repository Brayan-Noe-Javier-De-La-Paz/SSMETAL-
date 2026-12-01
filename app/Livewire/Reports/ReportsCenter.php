<?php

namespace App\Livewire\Reports;

use App\Models\Company;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.glass')]
#[Title('Reportes y Exportaciones')]
class ReportsCenter extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'empresa_id', except: '')]
    public string $companyId = '';

    #[Url(as: 'from', except: '')]
    public string $from = '';

    #[Url(as: 'to', except: '')]
    public string $to = '';

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'companyId', 'from', 'to']);
        $this->resetPage();
    }

    #[On('order-360-updated')]
    public function refreshReports(): void {}

    public function render(): View
    {
        abort_unless($this->currentUser()?->activo, 403);

        $query = WorkOrder::query()
            ->with([
                'order.purchaseOrder.company:id,codigo,nombre',
                'order.purchaseOrder.client:id,nombre',
                'order.product:id,nombre',
                'order.material:id,nombre',
                'inspections.user:id,nombre',
            ])
            ->where('estado', 'terminado')
            ->when(is_numeric($this->companyId), fn (Builder $q) => $q->whereHas(
                'order.purchaseOrder',
                fn (Builder $po) => $po->where('empresa_id', (int) $this->companyId),
            ))
            ->when($this->from !== '' && strtotime($this->from), fn (Builder $q) => $q->whereDate('terminado_en', '>=', $this->from))
            ->when($this->to !== '' && strtotime($this->to), fn (Builder $q) => $q->whereDate('terminado_en', '<=', $this->to))
            ->when(trim($this->search) !== '', function (Builder $q): void {
                $like = '%'.trim($this->search).'%';
                $q->where(function (Builder $sub) use ($like): void {
                    $sub->where('codigo', 'like', $like)
                        ->orWhereHas('order', fn (Builder $o) => $o->where('codigo', 'like', $like)
                            ->orWhereHas('product', fn (Builder $p) => $p->where('nombre', 'like', $like))
                            ->orWhereHas('purchaseOrder.client', fn (Builder $c) => $c->where('nombre', 'like', $like)));
                });
            })
            ->orderByDesc('terminado_en');

        return view('livewire.reports.reports-center', [
            'workOrders' => $query->paginate(25),
            'companies' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
            'weekStart' => CarbonImmutable::today()->startOfWeek()->format('Y-m-d'),
            'hasFilters' => $this->search !== '' || $this->companyId !== '' || $this->from !== '' || $this->to !== '',
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
