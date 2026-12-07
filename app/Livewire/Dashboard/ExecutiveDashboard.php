<?php

namespace App\Livewire\Dashboard;

use App\Models\Company;
use App\Models\User;
use App\Services\Dashboard\ExecutiveMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Panel general')]
class ExecutiveDashboard extends Component
{
    #[Url(as: 'empresa', except: '')]
    public string $companyId = '';

    #[Url(as: 'periodo', except: 30)]
    public int $period = 30;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->canViewExecutive(), 403);
    }

    public function resetFilters(): void
    {
        abort_unless($this->currentUser()?->canViewExecutive(), 403);
        $this->reset(['companyId', 'period']);
    }

    #[On('order-360-updated')]
    #[On('checklist-updated')]
    public function refreshDashboard(): void {}

    public function render(ExecutiveMetrics $metrics): View
    {
        abort_unless($this->currentUser()?->canViewExecutive(), 403);

        $selectedCompany = is_numeric($this->companyId) ? (int) $this->companyId : null;
        $daysWindow = in_array($this->period, [0, 7, 30, 90], true) ? $this->period : 30;

        return view('livewire.dashboard.executive-dashboard', [
            'companiesOptions' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
            'periodOptions' => [
                7 => 'Últimos 7 días',
                30 => 'Últimos 30 días',
                90 => 'Últimos 90 días',
                0 => 'Todo el histórico',
            ],
            'data' => $metrics->snapshot($selectedCompany, $daysWindow),
            'hasFilters' => $selectedCompany !== null || $daysWindow !== 30,
            'refreshedAt' => now(),
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
