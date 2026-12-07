<?php

namespace App\Livewire\Planning;

use App\Models\Company;
use App\Models\Material;
use App\Models\MeltItem;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\User;
use App\Services\Planning\OrderIntakeService;
use App\Support\Labels;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.glass')]
#[Title('Backlog de pedidos')]
class BacklogBoard extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'empresa_id', except: '')]
    public string $companyId = '';

    #[Url(as: 'tipo_pedido', except: '')]
    public string $orderType = '';

    #[Url(as: 'material_id', except: '')]
    public string $materialId = '';

    #[Url(as: 'status_id', except: '')]
    public string $statusId = '';

    #[Url(as: 'assignment', except: '')]
    public string $assignment = '';

    #[Url(as: 'from', except: '')]
    public string $from = '';

    #[Url(as: 'to', except: '')]
    public string $to = '';

    #[Url(as: 'flujo', except: '')]
    public string $entryFlow = '';

    #[Url(as: 'vista', except: '')]
    public string $quickView = '';

    public ?int $checklistOrderId = null;

    /** @var array<int, string> */
    public array $weekDateByOrder = [];

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'weekDateByOrder')) {
            return;
        }

        $this->resetPage();
    }

    public function setQuickView(string $view): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = ['', 'ready_ot', 'unscheduled', 'missing_model', 'urgent'];
        $this->quickView = in_array($view, $allowed, true) ? $view : '';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'companyId', 'orderType', 'materialId', 'statusId', 'assignment', 'from', 'to', 'entryFlow', 'quickView']);
        $this->resetPage();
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
    #[On('order-360-updated')]
    public function refreshBacklog(): void {}

    public function assignOrderWeek(int $orderId, OrderIntakeService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManage(), 403);

        $date = $this->weekDateByOrder[$orderId] ?? null;
        $service->assignWeek($orderId, $date, $user);
        $this->dispatch('toast', type: 'success', message: 'Programación semanal actualizada.');
    }

    public function render(): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $query = $this->filteredQuery();

        $kpis = [
            'count' => (clone $query)->count(),
            'pending_kg' => (float) (clone $query)->sum('peso_por_fundir_kg'),
            'unassigned' => (clone $query)->whereNull('inicio_programacion')->count(),
            'missing_models' => (clone $query)->where('tipo_pedido', 'fundicion')->where('modelo_recibido', false)->count(),
        ];

        $orders = (clone $query)
            ->with([
                'purchaseOrder.company:id,codigo,nombre',
                'purchaseOrder.client:id,nombre',
                'product:id,codigo_interno,nombre',
                'material:id,nombre',
                'castingLevel:id,nivel,nombre',
                'processStatus:id,codigo,nombre',
                'warehouseModel:id,codigo_interno,zona,estante,repisa',
                'workOrders:id,pedido_id,codigo,estado,avance',
            ])
            ->orderByRaw('inicio_programacion IS NOT NULL')
            ->orderBy('inicio_programacion')
            ->orderByDesc('id')
            ->paginate(25);

        foreach ($orders as $order) {
            $this->weekDateByOrder[$order->id] ??= $order->inicio_programacion?->format('Y-m-d') ?? '';
        }

        $orderIds = $orders->getCollection()->pluck('id')->all();
        $meltProgressByOrder = $this->meltProgressForOrders($orderIds);

        return view('livewire.planning.backlog-board', [
            'orders' => $orders,
            'kpis' => $kpis,
            'meltProgressByOrder' => $meltProgressByOrder,
            'companies' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
            'materials' => Material::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'statuses' => ProcessStatus::query()->orderBy('posicion')->pluck('nombre', 'id')->all(),
            'orderTypes' => Labels::options('order_type'),
            'entryFlows' => Labels::options('entry_flow'),
            'canManage' => $user->canManage(),
            'canOperate' => $user->canOperate(),
            'hasFilters' => $this->hasActiveFilters(),
            'quickCounts' => $this->quickViewCounts(),
            'advancedFilterCount' => $this->advancedFilterCount(),
        ]);
    }

    private function filteredQuery(): Builder
    {
        $query = Order::query();

        if ($this->quickView === 'ready_ot') {
            $query->where('cantidad_pendiente', '>', 0)
                ->where(fn (Builder $q) => $q->where('tipo_pedido', 'modelo')->orWhere('modelo_recibido', true))
                ->whereDoesntHave('workOrders', fn (Builder $q) => $q->where('estado', 'en_proceso'));
        } elseif ($this->quickView === 'unscheduled') {
            $query->whereNull('inicio_programacion');
        } elseif ($this->quickView === 'missing_model') {
            $query->where('tipo_pedido', 'fundicion')->where('modelo_recibido', false);
        } elseif ($this->quickView === 'urgent') {
            $limit = today()->addDays(7)->toDateString();
            $query->where('cantidad_pendiente', '>', 0)
                ->whereHas('purchaseOrder', fn (Builder $q) => $q->whereDate('fecha_compromiso', '<=', $limit));
        }

        if ($this->orderType !== '') {
            $query->where('tipo_pedido', $this->orderType);
        }
        if ($this->entryFlow !== '') {
            $query->where('flujo_entrada', $this->entryFlow);
        }
        if (is_numeric($this->companyId)) {
            $query->whereHas('purchaseOrder', fn ($q) => $q->where('empresa_id', (int) $this->companyId));
        }
        if (is_numeric($this->statusId)) {
            $query->where('estado_proceso_id', (int) $this->statusId);
        }
        if (is_numeric($this->materialId)) {
            $query->where('material_id', (int) $this->materialId);
        }
        if ($this->assignment === 'unassigned') {
            $query->whereNull('inicio_programacion');
        } elseif ($this->assignment === 'assigned') {
            $query->whereNotNull('inicio_programacion');
        }
        if ($this->from !== '' && strtotime($this->from)) {
            $query->whereDate('fin_programacion', '>=', $this->from);
        }
        if ($this->to !== '' && strtotime($this->to)) {
            $query->whereDate('inicio_programacion', '<=', $this->to);
        }
        if (trim($this->search) !== '') {
            $raw = trim($this->search);
            if (Str::isUuid($raw)) {
                $query->where('uuid', $raw);
            } else {
                $term = '%'.$raw.'%';
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('codigo', 'like', $term)
                        ->orWhereHas('product', fn ($p) => $p->where('nombre', 'like', $term)->orWhere('codigo_interno', 'like', $term))
                        ->orWhereHas('purchaseOrder', fn ($p) => $p->where('numero_interno', 'like', $term)
                            ->orWhere('numero_externo', 'like', $term)
                            ->orWhereHas('client', fn ($c) => $c->where('nombre', 'like', $term)));
                });
            }
        }

        return $query;
    }

    /**
     * @param  array<int, int>  $orderIds
     * @return array<int, array{programmed: int, molded: int, poured: int, melts: int}>
     */
    private function meltProgressForOrders(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        $rows = MeltItem::query()
            ->join('fusiones', 'fusiones.id', '=', 'fusion_partidas.fusion_id')
            ->whereIn('fusion_partidas.pedido_id', $orderIds)
            ->whereIn('fusiones.estado', ['programada', 'en_proceso'])
            ->selectRaw('fusion_partidas.pedido_id, SUM(fusion_partidas.piezas_programadas) as programmed, SUM(fusion_partidas.piezas_moldeadas) as molded, SUM(fusion_partidas.piezas_vaciadas) as poured, COUNT(DISTINCT fusion_partidas.fusion_id) as melts')
            ->groupBy('fusion_partidas.pedido_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->pedido_id] = [
                'programmed' => (int) $row->programmed,
                'molded' => (int) $row->molded,
                'poured' => (int) $row->poured,
                'melts' => (int) $row->melts,
            ];
        }

        return $map;
    }

    /** @return array<string, int> */
    private function quickViewCounts(): array
    {
        $limit = today()->addDays(7)->toDateString();

        return [
            'all' => Order::query()->count(),
            'ready_ot' => Order::query()
                ->where('cantidad_pendiente', '>', 0)
                ->where(fn (Builder $q) => $q->where('tipo_pedido', 'modelo')->orWhere('modelo_recibido', true))
                ->whereDoesntHave('workOrders', fn (Builder $q) => $q->where('estado', 'en_proceso'))
                ->count(),
            'unscheduled' => Order::query()->whereNull('inicio_programacion')->count(),
            'missing_model' => Order::query()->where('tipo_pedido', 'fundicion')->where('modelo_recibido', false)->count(),
            'urgent' => Order::query()
                ->where('cantidad_pendiente', '>', 0)
                ->whereHas('purchaseOrder', fn (Builder $q) => $q->whereDate('fecha_compromiso', '<=', $limit))
                ->count(),
        ];
    }

    private function advancedFilterCount(): int
    {
        return count(array_filter([
            $this->orderType,
            $this->entryFlow,
            $this->materialId,
            $this->statusId,
            $this->assignment,
            $this->from,
            $this->to,
        ], fn (string $v): bool => $v !== ''));
    }

    private function hasActiveFilters(): bool
    {
        return $this->search !== ''
            || $this->companyId !== ''
            || $this->quickView !== ''
            || $this->advancedFilterCount() > 0;
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
