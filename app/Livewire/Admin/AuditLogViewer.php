<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditLogPresenter;
use App\Support\DbSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    #[Url(as: 'por_pagina', except: 25)]
    public int $perPage = 25;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->canManageUsers(), 403);
    }

    public function updated(string $property): void
    {
        if (! str_starts_with($property, 'paginators')) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'entity', 'from', 'to']);
        $this->resetPage();
    }

    public function render(): View
    {
        abort_unless($this->currentUser()?->canManageUsers(), 403);

        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 25;

        $logs = AuditLog::query()
            ->with('user:id,nombre,usuario,perfil')
            ->when($this->entity !== '', fn (Builder $q) => $q->where('entidad', $this->entity))
            ->when($this->from !== '' && strtotime($this->from), fn (Builder $q) => $q->whereDate('creado_en', '>=', $this->from))
            ->when($this->to !== '' && strtotime($this->to), fn (Builder $q) => $q->whereDate('creado_en', '<=', $this->to))
            ->when(trim($this->search) !== '', function (Builder $q): void {
                $term = trim($this->search);
                $like = '%'.$term.'%';
                $driver = DB::getDriverName();
                $q->where(function (Builder $sub) use ($term, $like, $driver): void {
                    DbSearch::whereCode($sub, 'accion', $term);
                    DbSearch::orWhereCode($sub, 'entidad', $term);
                    $sub->orWhereHas('user', function (Builder $u) use ($term): void {
                        DbSearch::whereText($u, 'nombre', $term);
                        DbSearch::orWhereCode($u, 'usuario', $term);
                    });

                    if ($driver === 'pgsql') {
                        $sub->orWhereRaw('ssmf_unaccent(CAST(detalles AS TEXT)) ILIKE ssmf_unaccent(?)', [$like]);
                    } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                        $sub->orWhereRaw('CAST(detalles AS CHAR) LIKE ?', [$like]);
                    } else {
                        $sub->orWhere('detalles', 'like', $like);
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate($perPage);

        $entities = AuditLog::query()
            ->select('entidad')
            ->distinct()
            ->orderBy('entidad')
            ->pluck('entidad')
            ->mapWithKeys(static fn (string $entity): array => [$entity => AuditLogPresenter::entityLabel($entity)])
            ->all();

        return view('livewire.admin.audit-log-viewer', [
            'logs' => $logs,
            'entities' => $entities,
            'perPageOptions' => [10 => '10 por página', 25 => '25 por página', 50 => '50 por página', 100 => '100 por página'],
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
