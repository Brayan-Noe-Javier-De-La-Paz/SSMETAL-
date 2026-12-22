@php
    use App\Support\Format;
    use App\Support\Modules;
    use App\Support\Ui\Presets;

    $isModelTab = $backlogType === 'modelo';
@endphp

<div wire:poll.visible.15s class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Backlog de pedidos"
            eyebrow="01 · Comercial y Planeación"
            icon="view.orders"
            subtitle="Backlogs separados por tipo de trabajo (Fundición vs. Modelos) y por empresa (SS Metal y Steel), con respaldos PDF en Archivos"
            :help-steps="[
                'Cambia entre Backlog de Fundición y Backlog de Modelos para no mezclar piezas con herramentales.',
                'Cada empresa (SS Metal Foundry y Steel Fused Solutions) tiene su propia tabla hasta llegar a Planeación.',
                'La programación semanal solo se habilita en Fundición cuando Ingeniería aprueba la Hoja de Proceso.',
                'En la columna Archivos puedes abrir o imprimir el PDF de Orden de Compra Interna en cualquier momento.',
            ]"
        >
            @if ($canOperate && Modules::enabled('melting_planner'))
                <x-ui.btn variant="ghost" icon="nav.melting_planner" :href="route('melts.planner')">
                    Armador de fusiones
                </x-ui.btn>
            @endif
            @if ($canManage && Modules::enabled('sales_intake'))
                <x-ui.btn variant="primary" icon="action.add" :href="route('sales.intake')">
                    Nuevo pedido
                </x-ui.btn>
            @endif
        </x-ui.page-header>

        {{-- Selector principal: Fundición vs Modelos --}}
        <x-ui.card variant="flat" class="shrink-0">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="{{ Presets::get('tabs.list') }}" role="tablist" aria-label="Separación de backlog por tipo">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $backlogType === 'fundicion' ? 'true' : 'false' }}"
                        wire:click="setBacklogType('fundicion')"
                        class="{{ Presets::get('tabs.tab') }} {{ $backlogType === 'fundicion' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                    >
                        <x-ui.icon name="state.casting" size="sm" />
                        <span>Backlog de Fundición ({{ Format::number($castingCount) }})</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $backlogType === 'modelo' ? 'true' : 'false' }}"
                        wire:click="setBacklogType('modelo')"
                        class="{{ Presets::get('tabs.tab') }} {{ $backlogType === 'modelo' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                    >
                        <x-ui.icon name="state.model" size="sm" />
                        <span>Backlog de Modelos ({{ Format::number($modelCount) }})</span>
                    </button>
                </div>

                <span class="text-meta">
                    {{ $isModelTab ? 'Órdenes exclusivas o subórdenes de fabricación de modelo' : 'Pedidos de piezas a fundir separados por empresa' }}
                </span>
            </div>
        </x-ui.card>

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-5 pb-4">
        {{-- KPIs del backlog filtrado --}}
        <x-ui.skeleton variant="kpi" :count="4" wire:loading />
        <section class="grid gap-5 grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]" wire:loading.remove>
            <x-ui.kpi
                :label="$isModelTab ? 'Modelos en filtro' : 'Pedidos en filtro'"
                icon="nav.orders"
                :value="Format::number($kpis['count'])"
                :hint="$isModelTab ? 'Total de pedidos de modelo' : 'Total de pedidos de fundición'"
            />
            @if ($isModelTab)
                <x-ui.kpi
                    label="Modelos pendientes"
                    icon="kpi.pieces"
                    :value="Format::number($kpis['pending_pieces'])"
                    hint="Piezas de modelo por liberar"
                />
            @else
                <x-ui.kpi
                    label="Kilos por fundir"
                    icon="kpi.pending_kg"
                    :value="Format::kg($kpis['pending_kg'], 0)"
                    hint="Saldo pendiente por vaciar"
                />
            @endif
            <x-ui.kpi
                label="Sin programar"
                icon="kpi.unscheduled"
                :value="Format::number($kpis['unassigned'])"
                hint="Falta asignar semana ISO"
            />
            <x-ui.kpi
                label="Sin liberar por Calidad"
                icon="kpi.missing_models"
                :value="Format::number($kpis['missing_models'])"
                hint="Pendientes en flujo de modelos"
            />
        </section>

        {{-- Filtros en vivo con chips rápidos --}}
        @include('livewire.planning.partials.backlog-filters')

        {{-- Tablas separadas por empresa: SS Metal Foundry y Steel Fused Solutions --}}
        <x-ui.skeleton variant="table" :count="6" :columns="6" wire:loading wire:target="tab,search,companyId,statusFilter,weekFilter,clearFilters" />

        <div wire:loading.remove wire:target="tab,search,companyId,statusFilter,weekFilter,clearFilters" class="space-y-6">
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
    </x-ui.page>

    <x-ui.drawer-skeleton wire:loading.flex wire:target="openChecklist" label="Cargando checklist de 13 etapas…" />

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-bl-' . $checklistOrderId" />
    @endif
</div>
