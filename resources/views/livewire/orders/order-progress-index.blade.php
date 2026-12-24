@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $filterChips = [
        'all' => ['label' => 'Todos', 'count' => $counts['all'] ?? 0],
        'active' => ['label' => 'Activos', 'count' => $counts['active'] ?? 0],
        'blocked' => ['label' => 'Detenidos', 'count' => $counts['blocked'] ?? 0],
        'unscheduled' => ['label' => 'Sin programar', 'count' => $counts['unscheduled'] ?? 0],
        'completed' => ['label' => 'Completados', 'count' => $counts['completed'] ?? 0],
    ];
@endphp

<div class="min-w-0 w-full lg:h-full flex flex-col">
<x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
    <x-ui.page-header
        eyebrow="Tableros"
        title="Progreso de pedidos"
        subtitle="Seguimiento editable de las 6 etapas macro, checklist de 13 pasos, bloqueos y entregas."
        icon="view.order_progress"
    >
        <x-ui.btn variant="ghost" icon="nav.orders" :href="route('backlog')">
            Backlog
        </x-ui.btn>
        @if ($canManage)
            <x-ui.btn variant="primary" icon="view.order_new" :href="route('sales.intake')">
                Nuevo pedido
            </x-ui.btn>
        @endif
    </x-ui.page-header>

    {{-- Filtros y búsqueda --}}
    <x-ui.card variant="solid" class="space-y-4 shrink-0">
        <div class="flex flex-wrap gap-2">
            @foreach ($filterChips as $key => $chip)
                <button
                    type="button"
                    wire:key="prog-chip-{{ $key }}"
                    wire:click="setStatusFilter('{{ $key }}')"
                    class="{{ Presets::get('chip.base') }} {{ $statusFilter === $key ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                >
                    <span>{{ $chip['label'] }}</span>
                    <span class="{{ Presets::get('chip.count') }}">{{ $chip['count'] }}</span>
                </button>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,2fr)_minmax(14rem,1fr)] items-end">
            <x-ui.field
                name="search"
                label="Buscar pedido, cliente, producto u OC"
                wire:model.live.debounce.350ms="search"
                placeholder="Folio SSMF-PF, cliente, pieza o número de OC…"
            />
            <x-ui.field
                name="companyId"
                label="Empresa"
                :options="$companies"
                wire:model.live="companyId"
            />
        </div>
    </x-ui.card>

    <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-3 pb-4">
    {{-- Skeleton fiel al listado al filtrar o paginar --}}
    <x-ui.skeleton variant="cards" :count="4" wire:loading.block wire:target="setStatusFilter,search,statusFilter,companyId,clearFilters,gotoPage,nextPage,previousPage" />

    {{-- Listado de pedidos con barra de progreso en 6 bloques --}}
    <div wire:loading.remove wire:target="setStatusFilter,search,statusFilter,companyId,clearFilters,gotoPage,nextPage,previousPage" class="space-y-3">
        @if ($orders->isEmpty())
            <x-ui.card variant="solid">
                <x-ui.empty
                    icon="view.order_progress"
                    :title="$hasFilters ? 'Ningún pedido coincide con estos filtros' : 'Aún no hay pedidos registrados'"
                    :hint="$hasFilters ? 'Prueba limpiando la búsqueda o seleccionando otro filtro de estado.' : 'Da de alta un pedido desde Nuevo pedido para iniciar su seguimiento.'"
                >
                    @if ($hasFilters)
                        <x-ui.btn variant="ghost" icon="action.filter_clear" wire:click="clearFilters">Limpiar filtros</x-ui.btn>
                    @elseif ($canManage)
                        <x-ui.btn variant="primary" icon="view.order_new" :href="route('sales.intake')">Nuevo pedido</x-ui.btn>
                    @endif
                </x-ui.empty>
            </x-ui.card>
        @else
            @foreach ($orders as $order)
                @php
                    $summary = $summariesByOrder[$order->id] ?? [];
                    $blocks = $summary['blocks'] ?? [];
                    $currentBlock = $summary['current_block'] ?? null;
                    $manualBlock = $summary['manual_block'] ?? null;
                    $autoBlock = $summary['auto_block'] ?? null;
                    $doneSteps = (int) ($summary['done_steps'] ?? 0);
                    $commitment = $order->purchaseOrder?->fecha_compromiso;
                    $isOverdue = $commitment && $commitment->lt(today()) && $order->cantidad_pendiente > 0;
                    $clientName = $order->purchaseOrder?->client?->nombre ?? Format::EMPTY;
                    $productName = $order->product?->nombre ?? Format::EMPTY;
                    $weekLabel = $order->inicio_programacion
                        ? Format::isoWeek($order->anio_programacion, $order->semana_programacion)
                        : 'Sin asignar';
                @endphp

                <x-ui.card wire:key="prog-order-{{ $order->id }}" variant="solid" class="space-y-3.5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a
                                    href="{{ route('orders.progress', $order) }}"
                                    class="text-base sm:text-lg font-bold text-slate-50 hover:text-ember-400 num underline-offset-2 hover:underline transition-colors"
                                >
                                    {{ $order->codigo }}
                                </a>
                                <x-ui.badge variant="neutral">{{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }}</x-ui.badge>
                                <x-ui.badge group="order_type" :value="$order->tipo_pedido" />
                                @if ($commitment)
                                    <x-ui.badge :variant="$isOverdue ? 'bad' : 'info'" icon="field.date">
                                        {{ Format::date($commitment) }}
                                    </x-ui.badge>
                                @endif
                                @if ($manualBlock)
                                    <x-ui.badge variant="bad" icon="action.block">Detenido: {{ $manualBlock }}</x-ui.badge>
                                @elseif ($autoBlock)
                                    <x-ui.badge variant="warn" icon="state.warn">{{ $autoBlock }}</x-ui.badge>
                                @endif
                            </div>

                            <p class="text-sm text-slate-200 truncate" title="{{ $clientName }} · {{ $productName }}">
                                <strong>{{ $clientName }}</strong> · {{ $productName }}
                                @if ($order->material?->nombre)
                                    <span class="text-meta">· {{ $order->material->nombre }}</span>
                                @endif
                            </p>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-meta num">
                                <span>{{ $order->cantidad_pendiente }} / {{ $order->cantidad }} pzas pendientes</span>
                                <span>{{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : 'Solo modelo' }}</span>
                                <span>Semana: {{ $weekLabel }}</span>
                                <span>Etapas: <strong class="text-slate-100">{{ $doneSteps }} / 13</strong></span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <x-ui.btn size="sm" variant="secondary" icon="action.arrow_right" :href="route('orders.progress', $order)">
                                Ver progreso
                            </x-ui.btn>
                        </div>
                    </div>

                    {{-- Barra de los 6 bloques --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-1.5">
                        @foreach ($blocks as $block)
                            @php
                                $pillClass = match ($block['status']) {
                                    'completed' => 'border-ok/35 bg-ok/10 text-ok',
                                    'blocked' => 'border-bad/55 bg-bad/15 text-bad',
                                    'current' => 'border-ember-400/55 bg-ember-500/15 text-slate-50',
                                    default => 'border-white/10 bg-white/3 text-slate-400',
                                };
                            @endphp
                            <div
                                wire:key="prog-order-{{ $order->id }}-blk-{{ $block['key'] }}"
                                class="rounded-lg border px-2.5 py-1.5 text-xs flex items-center justify-between gap-1.5 min-w-0 {{ $pillClass }}"
                            >
                                <span class="truncate font-medium">{{ $block['number'] }}. {{ $block['label'] }}</span>
                                @if ($block['status'] === 'completed')
                                    <x-ui.icon name="state.done" size="sm" class="size-3.5 text-ok shrink-0" />
                                @elseif ($block['status'] === 'blocked')
                                    <x-ui.icon name="action.block" size="sm" class="size-3.5 text-bad shrink-0" />
                                @elseif ($block['status'] === 'current')
                                    <span class="text-xs font-bold num shrink-0">{{ $block['time_label'] }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endforeach

            <div class="pt-2">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
    </div>
</x-ui.page>
</div>

