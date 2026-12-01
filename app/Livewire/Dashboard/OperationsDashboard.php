<?php

namespace App\Livewire\Dashboard;

use App\Models\Company;
use App\Models\User;
use App\Services\Dashboard\ProductionSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Producción hoy')]
class OperationsDashboard extends Component
{
    #[Url(as: 'empresa', except: '')]
    public string $companyId = '';

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
    }

    public function resetFilters(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->reset('companyId');
    }

    #[On('order-360-updated')]
    public function refreshDashboard(): void {}

    public function render(ProductionSummary $summary): View
    {
        abort_unless($this->currentUser()?->activo, 403);

        $selectedCompany = is_numeric($this->companyId) ? (int) $this->companyId : null;

        return view('livewire.dashboard.operations-dashboard', [
            'companiesOptions' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
            'data' => $summary->snapshot($selectedCompany),
            'hasFilters' => $selectedCompany !== null,
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
