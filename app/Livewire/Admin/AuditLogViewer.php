<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.glass')]
#[Title('Bitácora del sistema')]
class AuditLogViewer extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'entidad', except: '')]
    public string $entity = '';

    #[Url(as: 'from', except: '')]
    public string $from = '';

    #[Url(as: 'to', except: '')]
    public string $to = '';

    public function mount(): void
    {
        abort_unless($this->currentUser()?->canManageUsers(), 403);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'entity', 'from', 'to']);
        $this->resetPage();
    }

    public function render(): View
    {
        abort_unless($this->currentUser()?->canManageUsers(), 403);

        $logs = AuditLog::query()
            ->with('user:id,nombre,usuario')
            ->when($this->entity !== '', fn (Builder $q) => $q->where('entidad', $this->entity))
            ->when($this->from !== '' && strtotime($this->from), fn (Builder $q) => $q->whereDate('creado_en', '>=', $this->from))
            ->when($this->to !== '' && strtotime($this->to), fn (Builder $q) => $q->whereDate('creado_en', '<=', $this->to))
            ->when(trim($this->search) !== '', function (Builder $q): void {
                $like = '%'.trim($this->search).'%';
                $q->where(function (Builder $sub) use ($like): void {
                    $sub->where('accion', 'like', $like)
                        ->orWhere('entidad', 'like', $like)
                        ->orWhereHas('user', fn (Builder $u) => $u->where('nombre', 'like', $like)->orWhere('usuario', 'like', $like));
                });
            })
            ->orderByDesc('id')
            ->paginate(30);

        $entities = AuditLog::query()
            ->select('entidad')
            ->distinct()
            ->orderBy('entidad')
            ->pluck('entidad', 'entidad')
            ->all();

        return view('livewire.admin.audit-log-viewer', [
            'logs' => $logs,
            'entities' => $entities,
            'hasFilters' => $this->search !== '' || $this->entity !== '' || $this->from !== '' || $this->to !== '',
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
