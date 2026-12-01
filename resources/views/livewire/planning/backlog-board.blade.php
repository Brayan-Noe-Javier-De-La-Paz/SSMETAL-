@php
    use App\Support\Format;
@endphp

<div class="space-y-5 min-w-0 w-full">
    <x-ui.page>
        <x-ui.page-header
            title="Backlog general"
            eyebrow="Planeación multi-semana"
            icon="view.orders"
            subtitle="Visibilidad continua de piezas restantes, programación semanal y avance en fusiones"
        >
            @if ($canOperate)
                <x-ui.btn variant="ghost" icon="nav.melting_planner" :href="route('melts.planner')">
                    Armador de fusiones
                </x-ui.btn>
            @endif
            @if ($canManage)
                <x-ui.btn variant="primary" icon="action.add" :href="route('sales.intake')">
                    Nuevo pedido (Ventas)
                </x-ui.btn>
            @endif
        </x-ui.page-header>

        {{-- KPIs del backlog filtrado --}}
        <section class="grid gap-5 grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]" wire:loading.class="opacity-70">
            <x-ui.kpi
                label="Partidas en filtro"
                icon="nav.orders"
                :value="Format::number($kpis['count'])"
                hint="Total de pedidos"
            />
            <x-ui.kpi
                label="Kilos por fundir"
                icon="kpi.pending_kg"
                :value="Format::kg($kpis['pending_kg'], 0)"
                hint="Saldo pendiente"
            />
            <x-ui.kpi
                label="Sin programar"
                icon="kpi.unscheduled"
                :value="Format::number($kpis['unassigned'])"
                hint="Sin semana ISO asignada"
            />
            <x-ui.kpi
                label="Modelos faltantes"
                icon="kpi.missing_models"
                :value="Format::number($kpis['missing_models'])"
                hint="Fundición sin modelo listo"
            />
        </section>

        {{-- Filtros en vivo --}}
        @include('livewire.planning.partials.backlog-filters')

        {{-- Tabla responsiva + tarjetas móviles --}}
        @include('livewire.planning.partials.backlog-table')
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-bl-' . $checklistOrderId" />
    @endif
</div>

