@php
    use App\Support\Format;
    use App\Support\Modules;
    use App\Support\Ui\Presets;

    $isModelTab = $backlogType === 'modelo';
    $activeFiltersBadge = $advancedFilterCount + ($quickView !== '' ? 1 : 0);
    $filterTargets = 'setBacklogType,setQuickView,search,companyId,materialId,statusId,assignment,from,to,entryFlow,clearFilters';
@endphp

<div
    wire:poll.visible.15s
    x-data="{ showFilters: {{ $activeFiltersBadge > 0 ? 'true' : 'false' }} }"
    class="min-w-0 w-full lg:h-full flex flex-col"
>
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Backlog de pedidos"
            eyebrow="01 · Comercial y Planeación"
            icon="view.orders"
            subtitle="Backlogs separados por tipo de trabajo (Fundición vs. Modelos) y por empresa (SS Metal y Steel), con respaldos PDF en Archivos"
            :help-steps="[
                'Cambia entre Fundición y Modelos para no mezclar piezas con herramentales.',
                'Cada empresa (SS Metal Foundry y Steel Fused Solutions) tiene su propia tabla hasta llegar a Planeación.',
                'La programación semanal solo se habilita en Fundición cuando Ingeniería aprueba la Hoja de Proceso.',
                'En la columna Archivos puedes abrir o imprimir el PDF de Orden de Compra Interna en cualquier momento.',
            ]"
        >
            <div class="flex flex-wrap items-center justify-end gap-2">
            {{-- Selector compacto: Fundición vs Modelos --}}
            <div
                class="inline-flex items-center gap-1 rounded-xl border border-white/10 bg-ink-900/70 p-1 shrink-0"
                role="tablist"
                aria-label="Separación de backlog por tipo"
            >
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $backlogType === 'fundicion' ? 'true' : 'false' }}"
                    wire:click="setBacklogType('fundicion')"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400 {{ $backlogType === 'fundicion' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                >
                    <x-ui.icon name="state.casting" size="sm" />
                    <span>Fundición</span>
                    <span class="{{ Presets::get('chip.count') }} ml-0.5">{{ Format::number($castingCount) }}</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $backlogType === 'modelo' ? 'true' : 'false' }}"
                    wire:click="setBacklogType('modelo')"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400 {{ $backlogType === 'modelo' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                >
                    <x-ui.icon name="state.model" size="sm" />
                    <span>Modelos</span>
                    <span class="{{ Presets::get('chip.count') }} ml-0.5">{{ Format::number($modelCount) }}</span>
                </button>
            </div>

            {{-- Búsqueda rápida --}}
            <div class="w-full sm:w-52 xl:w-60">
                <input
                    type="search"
                    wire:model.live.debounce.350ms="search"
                    placeholder="Buscar folio, OCI, cliente o pieza…"
                    aria-label="Buscar folio, producto, cliente u OC"
                    class="{{ Presets::cls('field.control') }} py-2 text-xs"
                />
            </div>

            {{-- Filtro por empresa --}}
            <div class="w-full sm:w-44 shrink-0">
                <select
                    wire:model.live="companyId"
                    aria-label="Filtrar por empresa"
                    class="{{ Presets::cls('field.control') }} py-2 text-xs"
                >
                    <option value="">Todas las empresas</option>
                    @foreach ($companies as $cId => $cName)
                        <option wire:key="bl-comp-{{ $cId }}" value="{{ $cId }}">{{ $cName }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Toggle de filtros rápidos y avanzados --}}
            <button
                type="button"
                x-on:click="showFilters = ! showFilters"
                x-bind:aria-expanded="showFilters.toString()"
                class="{{ Presets::get('chip.base') }} gap-1.5 px-3 text-xs shrink-0"
                :class="showFilters || {{ $activeFiltersBadge > 0 ? 'true' : 'false' }} ? '{{ Presets::get('chip.active') }}' : '{{ Presets::get('chip.inactive') }}'"
            >
                <x-ui.icon name="action.filter" size="sm" />
                <span>Filtros</span>
                @if ($activeFiltersBadge > 0)
                    <span class="{{ Presets::get('chip.count') }} ml-0.5">{{ $activeFiltersBadge }}</span>
                @endif
            </button>

            @if ($hasFilters)
                <x-ui.btn size="sm" variant="ghost" icon="action.filter_clear" wire:click="clearFilters" class="px-2.5 text-xs shrink-0">
                    Limpiar
                </x-ui.btn>
            @endif

            @if ($canOperate && Modules::enabled('melting_planner'))
                <x-ui.btn variant="ghost" icon="nav.melting_planner" :href="route('melts.planner')" class="shrink-0">
                    Armador de fusiones
                </x-ui.btn>
            @endif

            @if ($canManage && Modules::enabled('sales_intake'))
                <x-ui.btn variant="primary" icon="action.add" :href="route('sales.intake')" class="shrink-0">
                    Nuevo pedido
                </x-ui.btn>
            @endif
            </div>
        </x-ui.page-header>

        {{-- Panel desplegable de vistas rápidas y filtros avanzados --}}
        @include('livewire.planning.partials.backlog-filters')

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-4 pb-4">
            {{-- Esqueleto fiel 1:1 del backlog (KPIs + cabecera empresa + tabla 6 columnas) --}}
            <x-ui.skeleton variant="backlog-board" :count="4" class="w-full" wire:loading.block wire:target="{{ $filterTargets }}" />

            <div wire:loading.remove wire:target="{{ $filterTargets }}" class="space-y-4">
                {{-- KPIs compactos del backlog filtrado --}}
                <section class="grid gap-3 grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))]">
                    <x-ui.kpi
                        class="p-4 sm:p-4 gap-1.5"
                        :label="$isModelTab ? 'Modelos en filtro' : 'Pedidos en filtro'"
                        icon="nav.orders"
                        :value="Format::number($kpis['count'])"
                        :hint="$isModelTab ? 'Total de pedidos de modelo' : 'Total de pedidos de fundición'"
                    />
                    @if ($isModelTab)
                        <x-ui.kpi
                            class="p-4 sm:p-4 gap-1.5"
                            label="Modelos pendientes"
                            icon="kpi.pieces"
                            :value="Format::number($kpis['pending_pieces'])"
                            hint="Piezas de modelo por liberar"
                        />
                    @else
                        <x-ui.kpi
                            class="p-4 sm:p-4 gap-1.5"
                            label="Kilos por fundir"
                            icon="kpi.pending_kg"
                            :value="Format::kg($kpis['pending_kg'], 0)"
                            hint="Saldo pendiente por vaciar"
                        />
                    @endif
                    <x-ui.kpi
                        class="p-4 sm:p-4 gap-1.5"
                        label="Sin programar"
                        icon="kpi.unscheduled"
                        :value="Format::number($kpis['unassigned'])"
                        hint="Falta asignar semana ISO"
                    />
                    <x-ui.kpi
                        class="p-4 sm:p-4 gap-1.5"
                        label="Sin liberar por Calidad"
                        icon="kpi.missing_models"
                        :value="Format::number($kpis['missing_models'])"
                        hint="Pendientes en flujo de modelos"
                    />
                </section>

                {{-- Tablas separadas por empresa: SS Metal Foundry y Steel Fused Solutions --}}
                <div class="space-y-6">
                    @foreach ($companyTables as $tableBlock)
                        @include('livewire.planning.partials.backlog-company-table', [
                            'company' => $tableBlock['company'],
                            'orders' => $tableBlock['orders'],
                            'companyCount' => $tableBlock['count'],
                            'companyPendingKg' => $tableBlock['pending_kg'],
                            'companyPendingPieces' => $tableBlock['pending_pieces'],
                            'isModelTab' => $isModelTab,
                        ])
                    @endforeach
                </div>
            </div>
        </div>
    </x-ui.page>

    <x-ui.drawer-skeleton wire:loading.flex wire:target="openChecklist" label="Cargando checklist de 13 etapas…" />

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-bl-' . $checklistOrderId" />
    @endif
</div>
