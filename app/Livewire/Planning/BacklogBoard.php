<?php

namespace App\Livewire\Planning;

use App\Models\Attachment;
use App\Models\Company;
use App\Models\Material;
use App\Models\MeltItem;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\User;
use App\Services\Planning\OrderIntakeService;
use App\Support\DbSearch;
use App\Support\Labels;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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

    #[Url(as: 'tipo', except: 'fundicion')]
    public string $backlogType = 'fundicion';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'empresa_id', except: '')]
    public string $companyId = '';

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
        if (! in_array($this->backlogType, ['fundicion', 'modelo'], true)) {
            $this->backlogType = 'fundicion';
        }
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'weekDateByOrder')) {
            return;
        }

        $this->resetAllPages();
    }

    public function setBacklogType(string $type): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! in_array($type, ['fundicion', 'modelo'], true)) {
            return;
        }

        $this->backlogType = $type;
        $this->resetAllPages();
    }

    public function setQuickView(string $view): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = ['', 'ready_ot', 'unscheduled', 'missing_model', 'urgent'];
        $this->quickView = in_array($view, $allowed, true) ? $view : '';
        $this->resetAllPages();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'companyId', 'materialId', 'statusId', 'assignment', 'from', 'to', 'entryFlow', 'quickView']);
        $this->resetAllPages();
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
        try {
            $service->assignWeek($orderId, $date, $user);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'warn', message: $e->validator->errors()->first());

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Programación semanal actualizada.');
    }

    public function render(): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $query = $this->filteredQuery();
        $kpis = $this->backlogKpis($query);

        $companiesAll = Company::query()
            ->orderByRaw("CASE WHEN codigo = 'SSMF' THEN 0 WHEN codigo = 'SFS' THEN 1 ELSE 2 END")
            ->orderBy('codigo')
            ->get();

        $visibleCompanies = is_numeric($this->companyId)
            ? $companiesAll->where('id', (int) $this->companyId)->values()
            : $companiesAll;

        $built = $this->buildCompanyTables($query, $visibleCompanies);

        $typeCounts = Order::query()
            ->selectRaw('tipo_pedido, COUNT(*) as total')
            ->whereIn('tipo_pedido', ['fundicion', 'modelo'])
            ->groupBy('tipo_pedido')
            ->pluck('total', 'tipo_pedido');

        $filterOptions = $this->availableFilterOptions($companiesAll);

        return view('livewire.planning.backlog-board', [
            'companyTables' => $built['tables'],
            'attachmentsByOrder' => $this->loadAttachmentsByOrder($built['order_ids']),
            'kpis' => $kpis,
            'castingCount' => (int) ($typeCounts['fundicion'] ?? 0),
            'modelCount' => (int) ($typeCounts['modelo'] ?? 0),
            'meltProgressByOrder' => $this->meltProgressForOrders($built['order_ids']),
            'companies' => $filterOptions['companies'],
            'materials' => $filterOptions['materials'],
            'statuses' => $filterOptions['statuses'],
            'entryFlows' => $filterOptions['entryFlows'],
            'assignmentOptions' => $filterOptions['assignments'],
            'canManage' => $user->canManage(),
            'canOperate' => $user->canOperate(),
            'hasFilters' => $this->hasActiveFilters(),
            'quickCounts' => $this->quickViewCounts(),
            'advancedFilterCount' => $this->advancedFilterCount(),
        ]);
    }

    /**
     * Opciones dinámicas limitadas a valores realmente registrados en el backlog activo.
     *
     * @param  Collection<int, Company>  $companiesAll
     * @return array{companies: array<int, string>, materials: array<int, string>, statuses: array<int, string>, entryFlows: array<string, string>, assignments: array<string, string>}
     */
    private function availableFilterOptions(Collection $companiesAll): array
    {
        $base = Order::query()->where('tipo_pedido', $this->backlogType);

        $companyIds = (clone $base)->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->distinct()->pluck('ordenes_compra.empresa_id')->filter()->map(intval(...))->all();
        $materialIds = (clone $base)->whereNotNull('material_id')->distinct()->pluck('material_id')->map(intval(...))->all();
        $statusIds = (clone $base)->whereNotNull('estado_proceso_id')->distinct()->pluck('estado_proceso_id')->map(intval(...))->all();
        $flowKeys = (clone $base)->whereNotNull('flujo_entrada')->where('flujo_entrada', '!=', '')->distinct()->pluck('flujo_entrada')->all();

        if (is_numeric($this->companyId)) {
            $companyIds[] = (int) $this->companyId;
        }
        if (is_numeric($this->materialId)) {
            $materialIds[] = (int) $this->materialId;
        }
        if (is_numeric($this->statusId)) {
            $statusIds[] = (int) $this->statusId;
        }
        if ($this->entryFlow !== '') {
            $flowKeys[] = $this->entryFlow;
        }

        $stats = (clone $base)
            ->selectRaw('SUM(CASE WHEN inicio_programacion IS NULL THEN 1 ELSE 0 END) as unassigned_count, SUM(CASE WHEN inicio_programacion IS NOT NULL THEN 1 ELSE 0 END) as assigned_count')
            ->first();

        $assignments = array_filter([
            'unassigned' => ((int) ($stats->unassigned_count ?? 0) > 0 || $this->assignment === 'unassigned') ? 'Sin asignar' : null,
            'assigned' => ((int) ($stats->assigned_count ?? 0) > 0 || $this->assignment === 'assigned') ? 'Programadas' : null,
        ]);

        return [
            'companies' => $companiesAll->whereIn('id', array_unique($companyIds))->pluck('nombre', 'id')->all(),
            'materials' => $materialIds !== [] ? Material::query()->whereIn('id', array_unique($materialIds))->orderBy('nombre')->pluck('nombre', 'id')->all() : [],
            'statuses' => $statusIds !== [] ? ProcessStatus::query()->whereIn('id', array_unique($statusIds))->orderBy('posicion')->pluck('nombre', 'id')->all() : [],
            'entryFlows' => array_intersect_key(Labels::options('entry_flow'), array_flip(array_unique($flowKeys))),
            'assignments' => $assignments,
        ];
    }

    /**
     * @param  Builder<Order>  $query
     * @return array{count: int, pending_kg: float, pending_pieces: int, unassigned: int, missing_models: int}
     */
    private function backlogKpis(Builder $query): array
    {
        $row = (clone $query)
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('COALESCE(SUM(peso_por_fundir_kg), 0) as total_kg')
            ->selectRaw('COALESCE(SUM(cantidad_pendiente), 0) as total_pieces')
            ->selectRaw('SUM(CASE WHEN inicio_programacion IS NULL THEN 1 ELSE 0 END) as total_unassigned')
            ->selectRaw('SUM(CASE WHEN modelo_recibido IS FALSE THEN 1 ELSE 0 END) as total_missing_models')
            ->first();

        return [
            'count' => (int) ($row->total_count ?? 0),
            'pending_kg' => (float) ($row->total_kg ?? 0),
            'pending_pieces' => (int) ($row->total_pieces ?? 0),
            'unassigned' => (int) ($row->total_unassigned ?? 0),
            'missing_models' => (int) ($row->total_missing_models ?? 0),
        ];
    }

    /**
     * @param  Builder<Order>  $query
     * @param  Collection<int, Company>  $visibleCompanies
     * @return array{tables: array<int, array<string, mixed>>, order_ids: array<int, int>}
     */
    private function buildCompanyTables(Builder $query, Collection $visibleCompanies): array
    {
        $companyTables = [];
        $allOrderIds = [];

        foreach ($visibleCompanies as $company) {
            /** @var Company $company */
            $companyQuery = (clone $query)->whereHas(
                'purchaseOrder',
                fn (Builder $q) => $q->where('empresa_id', $company->id),
            );
            $paginator = (clone $companyQuery)
                ->with([
                    'purchaseOrder.company:id,codigo,nombre',
                    'purchaseOrder.client:id,nombre',
                    'product:id,codigo_interno,nombre',
                    'material:id,nombre,familia_carga',
                    'castingLevel:id,nivel,nombre',
                    'processStatus:id,codigo,nombre',
                    'warehouseModel:id,codigo_interno,zona,estante,repisa',
                    'workOrders:id,pedido_id,codigo,estado,avance',
                    'checklistSteps:id,pedido_id,numero,estado',
                    'parentOrder:id,codigo',
                    'carRequests:id,pedido_id,codigo,tipo,estado',
                ])
                ->orderByRaw('inicio_programacion IS NOT NULL')
                ->orderBy('inicio_programacion')
                ->orderByDesc('id')
                ->paginate(15, ['*'], $this->pageNameFor($company->codigo));

            foreach ($paginator as $order) {
                $this->weekDateByOrder[$order->id] ??= $order->inicio_programacion?->format('Y-m-d') ?? '';
                $allOrderIds[] = $order->id;
            }

            $totals = (clone $companyQuery)
                ->selectRaw('COALESCE(SUM(peso_por_fundir_kg), 0) as total_kg, COALESCE(SUM(cantidad_pendiente), 0) as total_pieces')
                ->first();

            $companyTables[] = [
                'company' => $company,
                'orders' => $paginator,
                'count' => $paginator->total(),
                'pending_kg' => (float) ($totals->total_kg ?? 0),
                'pending_pieces' => (int) ($totals->total_pieces ?? 0),
            ];
        }

        return ['tables' => $companyTables, 'order_ids' => $allOrderIds];
    }

    /**
     * @param  array<int, int>  $orderIds
     * @return Collection<int, Collection<int, Attachment>>
     */
    private function loadAttachmentsByOrder(array $orderIds): Collection
    {
        if ($orderIds === []) {
            return collect();
        }

        return Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->whereIn('entidad_id', $orderIds)
            ->orderByDesc('creado_en')
            ->get()
            ->groupBy('entidad_id');
    }

    private function filteredQuery(): Builder
    {
        $query = Order::query()->where('tipo_pedido', $this->backlogType);

        if ($this->quickView === 'ready_ot') {
            $query->where('cantidad_pendiente', '>', 0)
                ->where(fn (Builder $q) => $q->where('tipo_pedido', 'modelo')->orWhere('modelo_recibido', true))
                ->whereDoesntHave('workOrders', fn (Builder $q) => $q->where('estado', 'en_proceso'));
        } elseif ($this->quickView === 'unscheduled') {
            $query->whereNull('inicio_programacion');
        } elseif ($this->quickView === 'missing_model') {
            $query->where('modelo_recibido', false);
        } elseif ($this->quickView === 'urgent') {
            $limit = today()->addDays(7)->toDateString();
            $query->where('cantidad_pendiente', '>', 0)
                ->whereHas('purchaseOrder', fn (Builder $q) => $q->whereDate('fecha_compromiso', '<=', $limit));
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
            DbSearch::applyOrderSearch($query, $this->search);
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
        $base = fn (): Builder => Order::query()->where('tipo_pedido', $this->backlogType);

        $simple = $base()
            ->selectRaw('COUNT(*) as total_all')
            ->selectRaw('SUM(CASE WHEN inicio_programacion IS NULL THEN 1 ELSE 0 END) as total_unscheduled')
            ->selectRaw('SUM(CASE WHEN modelo_recibido IS FALSE THEN 1 ELSE 0 END) as total_missing_model')
            ->first();

        return [
            'all' => (int) ($simple->total_all ?? 0),
            'ready_ot' => $base()
                ->where('cantidad_pendiente', '>', 0)
                ->where(fn (Builder $q) => $q->where('tipo_pedido', 'modelo')->orWhere('modelo_recibido', true))
                ->whereDoesntHave('workOrders', fn (Builder $q) => $q->where('estado', 'en_proceso'))
                ->count(),
            'unscheduled' => (int) ($simple->total_unscheduled ?? 0),
            'missing_model' => (int) ($simple->total_missing_model ?? 0),
            'urgent' => $base()
                ->where('cantidad_pendiente', '>', 0)
                ->whereHas('purchaseOrder', fn (Builder $q) => $q->whereDate('fecha_compromiso', '<=', $limit))
                ->count(),
        ];
    }

    private function advancedFilterCount(): int
    {
        return count(array_filter([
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

    private function pageNameFor(string $companyCode): string
    {
        $slug = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $companyCode));

        return ($slug ?: 'company').'Page';
    }

    private function resetAllPages(): void
    {
        foreach (Company::query()->pluck('codigo') as $code) {
            $this->resetPage($this->pageNameFor((string) $code));
        }
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
