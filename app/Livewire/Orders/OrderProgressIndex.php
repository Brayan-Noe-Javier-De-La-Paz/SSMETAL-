<?php

namespace App\Livewire\Orders;

use App\Models\User;
use App\Services\Orders\OrderProgressListQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.glass')]
#[Title('Progreso de pedidos')]
class OrderProgressIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'estado', except: 'all')]
    public string $statusFilter = 'all';

    #[Url(as: 'empresa_id', except: '')]
    public string $companyId = '';

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function setStatusFilter(string $filter): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = ['all', 'active', 'blocked', 'unscheduled', 'completed'];
        $this->statusFilter = in_array($filter, $allowed, true) ? $filter : 'all';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->reset(['search', 'statusFilter', 'companyId']);
        $this->resetPage();
    }

    public function render(OrderProgressListQuery $query): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $data = $query->paginate([
            'search' => $this->search,
            'statusFilter' => $this->statusFilter,
            'companyId' => $this->companyId,
        ], $user);

        return view('livewire.orders.order-progress-index', $data + [
            'canManage' => $user->canManage(),
            'hasFilters' => trim($this->search) !== '' || $this->statusFilter !== 'all' || $this->companyId !== '',
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

