@php
    use App\Support\Format;
    use App\Support\Modules;
@endphp

<div class="space-y-5 min-w-0 w-full">
    <x-ui.page>
        <x-ui.page-header
            title="Backlog de pedidos"
            eyebrow="01 · Comercial y Planeación"
            icon="view.orders"
            subtitle="Revisa los pedidos pendientes, asigna su semana de programación y consulta o edita su progreso"
            :help-steps="[
                'Usa los chips rápidos de abajo para ver al instante lo urgente, sin programar o sin modelo.',
                'Haz clic en la semana de cualquier pedido para programarla directamente sin salir de la tabla.',
                'Presiona «Ver progreso» en la última columna para avanzar o editar sus etapas.',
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

        {{-- KPIs del backlog filtrado --}}
        <section class="grid gap-5 grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]" wire:loading.class="opacity-70">
            <x-ui.kpi
                label="Pedidos en filtro"
                icon="nav.orders"
                :value="Format::number($kpis['count'])"
                hint="Total de pedidos mostrados"
            />
            <x-ui.kpi
                label="Kilos por fundir"
                icon="kpi.pending_kg"
                :value="Format::kg($kpis['pending_kg'], 0)"
                hint="Saldo pendiente por vaciar"
            />
            <x-ui.kpi
                label="Sin programar"
                icon="kpi.unscheduled"
                :value="Format::number($kpis['unassigned'])"
                hint="Falta asignar semana ISO"
            />
            <x-ui.kpi
                label="Modelos faltantes"
                icon="kpi.missing_models"
                :value="Format::number($kpis['missing_models'])"
                hint="Bloqueados hasta recibir modelo"
            />
        </section>

        {{-- Filtros en vivo con chips rápidos --}}
        @include('livewire.planning.partials.backlog-filters')

        {{-- Tabla responsiva + tarjetas móviles --}}
        @include('livewire.planning.partials.backlog-table')
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-bl-' . $checklistOrderId" />
    @endif
</div>
