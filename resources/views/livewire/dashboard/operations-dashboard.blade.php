@php
    use App\Support\Format;
    use App\Support\Modules;

    $counters = $data['counters'];
    $canOperate = auth()->user()?->canOperate() ?? false;
@endphp

<div wire:poll.visible.30s class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Producción hoy"
            eyebrow="Tablero operativo"
            icon="view.operations"
            subtitle="Ve de un vistazo los hornos encendidos, fusiones de hoy y lo que urge destrabar en piso"
            :help-steps="[
                'Revisa arriba qué hornos están libres u ocupados ahora mismo.',
                'Consulta las fusiones programadas para hoy y su porcentaje de carga.',
                'Atiende primero la sección inferior de colas accionables (sin programar, sin modelo o con retraso).',
            ]"
        >
            @if (Modules::enabled('casting_process'))
                <x-ui.btn variant="ghost" icon="nav.furnaces" :href="route('process')">
                    Proceso de fundición
                </x-ui.btn>
            @endif
            @if ($canOperate && Modules::enabled('production_ots'))
                <x-ui.btn variant="primary" icon="view.work_order_new" :href="route('work-orders.create')">
                    Nueva orden de trabajo
                </x-ui.btn>
            @endif
        </x-ui.page-header>

        {{-- Filtro por empresa --}}
        <x-ui.card variant="flat" class="shrink-0">
            <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))] items-end">
                <x-ui.field
                    name="companyId"
                    label="Filtrar por empresa"
                    :options="$companiesOptions"
                    wire:model.live="companyId"
                />
                @if ($hasFilters)
                    <div class="flex items-center">
                        <x-ui.btn variant="ghost" icon="action.filter_clear" wire:click="resetFilters">
                            Limpiar filtro
                        </x-ui.btn>
                    </div>
                @endif
            </div>
        </x-ui.card>

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-5 pb-4">
        {{-- Indicadores operativos del día --}}
        <x-ui.skeleton variant="kpi" :count="4" wire:loading.block />
        <section class="grid gap-5 grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]" wire:loading.remove>
            <x-ui.kpi
                label="Hornos activos"
                icon="kpi.furnaces"
                :value="Format::number($counters['furnaces_active']) . ' / ' . Format::number($counters['furnaces_total'])"
                :hint="Format::number($counters['furnaces_available']) . ' disponibles'"
            />
            <x-ui.kpi
                label="OTs en proceso"
                icon="kpi.in_progress"
                :value="Format::number($counters['active_wos'])"
                hint="En tablero operativo"
            />
            <x-ui.kpi
                label="Fusiones hoy"
                icon="nav.melting_planner"
                :value="Format::number($counters['today_melts'])"
                hint="Programadas en agenda"
            />
            <x-ui.kpi
                label="Alertas abiertas"
                icon="kpi.at_risk"
                :value="Format::number($counters['open_alerts'])"
                :hint="Format::number($counters['missing_models_count']) . ' sin modelo · ' . Format::number($counters['delayed_wos_count']) . ' con retraso'"
            />
        </section>

        {{-- Hornos en vivo --}}
        @include('livewire.dashboard.partials.furnaces-grid', ['furnaces' => $data['furnaces']])

        {{-- Fusiones programadas del día --}}
        <x-ui.card title="Fusiones programadas hoy" icon="nav.melting_planner" variant="raised" class="space-y-4">
            @if ($data['today_melts']->isEmpty())
                <x-ui.empty
                    icon="nav.melting_planner"
                    title="Sin fusiones programadas hoy"
                    hint="Las fusiones creadas para la fecha actual aparecerán aquí con su franja horaria."
                />
            @else
                <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,22rem),1fr))]">
                    @foreach ($data['today_melts'] as $melt)
                        @php
                            $cap = (float) $melt->capacidad_total_kg;
                            $load = (float) $melt->peso_asignado_kg;
                            $pct = $cap > 0 ? (int) min(100, round(($load / $cap) * 100)) : 0;
                            $meltAccent = $melt->franja === 'roja' ? 'row-accent-bad' : 'row-accent-ember';
                        @endphp
                        <div wire:key="melt-{{ $melt->id }}" class="rounded-xl bg-white/3 border border-white/10 p-4 space-y-3 {{ $meltAccent }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-body font-semibold text-slate-100 num">{{ $melt->codigo }}</div>
                                    <div class="text-meta num flex items-center gap-1.5">
                                        <x-ui.icon name="field.time_slot" size="sm" />
                                        <span>{{ $melt->hora_inicio }} – {{ $melt->hora_fin }}</span>
                                        <span>·</span>
                                        <span>{{ $melt->material?->nombre ?? Format::EMPTY }}</span>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <x-ui.badge group="melt_slot" :value="$melt->franja" />
                                    <x-ui.badge group="melt_status" :value="$melt->estado" />
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-meta">
                                <span class="truncate">
                                    Hornos: {{ $melt->furnaces->pluck('nombre')->implode(' + ') ?: Format::EMPTY }}
                                </span>
                                <span class="num font-semibold text-slate-200">
                                    {{ Format::kg($load, 0) }} / {{ Format::kg($cap, 0) }}
                                </span>
                            </div>

                            <x-ui.progress :value="$pct" :label="'Carga de fusión ' . $melt->codigo" />
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        {{-- Resumen de OTs por fase --}}
        <x-ui.card title="OTs activas por fase" icon="nav.board" variant="flat" class="space-y-3">
            @if ($data['phase_summary'] === [])
                <p class="text-meta">No hay órdenes de trabajo activas en este momento.</p>
            @else
                <div class="flex flex-wrap gap-2">
                    @foreach ($data['phase_summary'] as $phase)
                        <div wire:key="phase-{{ md5($phase['fase']) }}" class="inline-flex items-center gap-2 rounded-xl bg-white/5 border border-white/10 px-3 py-2 text-sm">
                            <span class="text-slate-200 font-medium">{{ $phase['fase'] }}</span>
                            <x-ui.badge variant="info">{{ Format::number($phase['total']) }}</x-ui.badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        {{-- Colas accionables --}}
        @include('livewire.dashboard.partials.actionable-queues', [
            'unscheduledOrders' => $data['unscheduled_orders'],
            'missingModelOrders' => $data['missing_model_orders'],
            'delayedWos' => $data['delayed_wos'],
        ])
        </div>
    </x-ui.page>
</div>

