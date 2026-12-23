@php
    use App\Support\Format;
    use App\Support\Modules;
    use App\Support\Ui\Presets;

    $kpis = $data['kpis'];
    $trends = $data['trends'];
    $today = today();

    $onTimeHint = $kpis['completed_count'] > 0
        ? Format::number($kpis['on_time_count']).' de '.Format::number($kpis['completed_count']).' OTs'
            .($trends['on_time_delta'] ? ' · '.$trends['on_time_delta'] : '')
        : 'Sin OTs terminadas en el periodo';

    $producedHint = Format::number($kpis['completed_count']).' OTs cerradas'
        .($trends['produced_kg_delta'] ? ' · '.$trends['produced_kg_delta'] : '');

    $qualityHint = $kpis['quality_total'] > 0
        ? Format::number($kpis['quality_approved']).' aprob. · '.Format::number($kpis['quality_rejected']).' rech.'
            .($trends['quality_delta'] ? ' · '.$trends['quality_delta'] : '')
        : 'Sin inspecciones en el periodo';
@endphp

<div wire:poll.visible.30s class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Panel general"
            eyebrow="Tablero general"
            icon="view.executive"
            subtitle="Estado integral de pedidos, cuellos de botella, fusiones, calidad y hornos en SS Metal Foundry y Steel Fused Solutions"
            :help-steps="[
                'Filtra por empresa o periodo para acotar producción, calidad y cumplimiento.',
                'Revisa el flujo por área y los bloqueos o CARs abiertos para destrabar el avance.',
                'Haz clic en cualquier pedido o en Progreso para editar sus 13 etapas, planos e historial.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="action.print" class="no-print" x-on:click="window.print()">
                Imprimir
            </x-ui.btn>
            @if (Modules::enabled('melting_planner'))
                <x-ui.btn variant="ghost" icon="nav.melting_planner" class="no-print" :href="route('melts.planner')">
                    Armador de fusiones
                </x-ui.btn>
            @endif
            @if (Modules::enabled('reports'))
                <x-ui.btn variant="primary" icon="nav.reports" class="no-print" :href="route('reports.index')">
                    Ver reportes
                </x-ui.btn>
            @endif
        </x-ui.page-header>

        {{-- Filtros globales --}}
        <x-ui.card variant="flat" class="no-print shrink-0">
            <div class="grid gap-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 items-end">
                <div class="min-w-0">
                    <label for="f-company" class="{{ Presets::get('field.label') }}">Empresa</label>
                    <select id="f-company" wire:model.live="companyId" class="{{ Presets::cls('field.control') }}">
                        <option value="">Todas las empresas</option>
                        @foreach ($companiesOptions as $id => $label)
                            <option wire:key="co-{{ $id }}" value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label for="f-period" class="{{ Presets::get('field.label') }}">Periodo de análisis</label>
                    <select id="f-period" wire:model.live="period" class="{{ Presets::cls('field.control') }}">
                        @foreach ($periodOptions as $days => $label)
                            <option wire:key="period-{{ $days }}" value="{{ $days }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($hasFilters)
                    <div class="flex flex-wrap items-center justify-start lg:justify-end gap-2">
                        <x-ui.btn variant="ghost" icon="action.filter_clear" wire:click="resetFilters">
                            Limpiar filtros
                        </x-ui.btn>
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-start lg:justify-end gap-3">
                        <span class="text-meta num">Actualizado {{ Format::dateTime($refreshedAt) }}</span>
                        <x-ui.btn size="sm" variant="ghost" icon="action.refresh" wire:click="$refresh">
                            Actualizar
                        </x-ui.btn>
                    </div>
                @endif
            </div>
        </x-ui.card>

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-5 pb-4">
        {{-- Indicadores principales (2 filas de 4) --}}
        <x-ui.skeleton variant="kpi" :count="8" wire:loading.block />
        <section class="grid gap-5 grid-cols-1 sm:grid-cols-2 xl:grid-cols-4" wire:loading.remove>
            <x-ui.kpi
                label="Kg pendientes por fundir"
                icon="kpi.pending_kg"
                :value="Format::kg($kpis['pending_kg'], 0)"
                :hint="Format::number($kpis['pending_orders']) . ' pedidos pendientes'"
            />
            <x-ui.kpi
                label="OTs en proceso"
                icon="kpi.in_progress"
                :value="Format::number($kpis['active_work_orders'])"
                :hint="Format::kg($kpis['active_kg'], 0) . ' en curso'"
            />
            <x-ui.kpi
                label="Cumplimiento a tiempo"
                icon="kpi.on_time"
                :trend="$trends['on_time_trend']"
                :value="$kpis['on_time_rate'] !== null ? Format::percent($kpis['on_time_rate'], 1) : Format::EMPTY"
                :hint="$onTimeHint"
            />
            <x-ui.kpi
                label="Compromisos en riesgo"
                icon="kpi.at_risk"
                :value="Format::number($kpis['at_risk_count'])"
                :hint="Format::number($kpis['overdue_count']) . ' vencidos · próximos 7 días'"
            />

            <x-ui.kpi
                label="Kg fundidos (periodo)"
                icon="phase.melting"
                :trend="$trends['produced_kg_trend']"
                :value="Format::kg($kpis['produced_kg'], 0)"
                :hint="$producedHint"
            />
            <x-ui.kpi
                label="Aprobación de calidad"
                icon="nav.quality"
                :trend="$trends['quality_trend']"
                :value="$kpis['quality_pass_rate'] !== null ? Format::percent($kpis['quality_pass_rate'], 1) : Format::EMPTY"
                :hint="$qualityHint"
            />
            <x-ui.kpi
                label="Bloqueos y CARs activos"
                icon="state.car"
                :value="Format::number($kpis['blocked_and_cars_count'])"
                :hint="Format::number($kpis['blocked_count']) . ' detenidos · ' . Format::number($kpis['open_cars_count']) . ' CARs'"
            />
            <x-ui.kpi
                label="Fusiones esta semana"
                icon="nav.melting_planner"
                :value="Format::number($kpis['week_melts_count'])"
                :hint="Format::kg($kpis['week_melts_kg'], 0) . ' programados'"
            />
        </section>

        {{-- Gráficas dinámicas: tendencia de producción cerrada e indicadores radiales --}}
        @include('livewire.dashboard.partials.charts-trend-and-gauges', ['charts' => $data['charts']])

        {{-- Flujo por área de las 13 etapas --}}
        @include('livewire.dashboard.partials.pipeline-overview', ['pipeline' => $data['pipeline']])

        {{-- Bloqueos/CARs y compuertas pendientes + almacén --}}
        @include('livewire.dashboard.partials.attention-panel', [
            'attention' => $data['attention'],
            'gates' => $data['gates'],
        ])

        {{-- Comparativo SSMF vs SFS --}}
        <section class="grid gap-5 grid-cols-1 lg:grid-cols-2">
            @foreach ($data['companies'] as $co)
                <x-ui.card wire:key="cmp-{{ $co['id'] }}" variant="raised" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="flex min-w-0 items-center gap-2.5 text-h3">
                            <x-ui.icon name="kpi.company" size="md" class="text-ember-400" />
                            <span class="min-w-0 truncate">{{ $co['nombre'] }}</span>
                        </h2>
                        @if (($co['produced_kg'] ?? 0) > 0)
                            <x-ui.badge variant="info">{{ Format::kg($co['produced_kg'], 0) }} cerrados</x-ui.badge>
                        @endif
                    </div>

                    <div class="grid gap-3.5 grid-cols-2 2xl:grid-cols-4">
                        <div class="rounded-xl bg-white/3 border border-white/5 p-3.5 space-y-1 min-w-0">
                            <div class="text-label">Pendiente</div>
                            <div class="text-h3 num">{{ Format::kg($co['pending_kg'], 0) }}</div>
                            <div class="text-meta num">{{ Format::number($co['pending_orders']) }} pedidos</div>
                        </div>
                        <div class="rounded-xl bg-white/3 border border-white/5 p-3.5 space-y-1 min-w-0">
                            <div class="text-label">OTs activas</div>
                            <div class="text-h3 num">{{ Format::number($co['active_wos']) }}</div>
                            <div class="text-meta">En piso</div>
                        </div>
                        <div class="rounded-xl bg-white/3 border border-white/5 p-3.5 space-y-1 min-w-0">
                            <div class="text-label">Cumplimiento</div>
                            <div class="text-h3 num">
                                {{ $co['on_time_rate'] !== null ? Format::percent($co['on_time_rate'], 1) : Format::EMPTY }}
                            </div>
                            <div class="text-meta num">{{ Format::number($co['completed_count']) }} cerradas</div>
                        </div>
                        <div class="rounded-xl bg-white/3 border border-white/5 p-3.5 space-y-1 min-w-0">
                            <div class="text-label">En riesgo</div>
                            <div class="text-h3 num {{ $co['at_risk_count'] > 0 ? 'text-warn' : '' }}">
                                {{ Format::number($co['at_risk_count']) }}
                            </div>
                            <div class="text-meta">≤ 7 días</div>
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </section>

        {{-- Analítica de carga semanal y concentración por material / cliente --}}
        <section class="grid gap-5 grid-cols-1 xl:grid-cols-2">
            @include('livewire.dashboard.partials.weekly-load-chart', ['weeklyLoad' => $data['weekly_load']])
            @include('livewire.dashboard.partials.backlog-breakdown', ['breakdown' => $data['breakdown']])
        </section>

        {{-- Pulso de piso semanal (Moldeo vs Vaciado) y OTs por fase --}}
        @include('livewire.dashboard.partials.floor-pulse-chart', ['floorPulse' => $data['charts']['floor_pulse']])

        {{-- Agenda de fusiones de la semana --}}
        @include('livewire.dashboard.partials.weekly-melts-strip', ['weeklyMelts' => $data['weekly_melts']])

        {{-- Hornos en vivo --}}
        @include('livewire.dashboard.partials.furnaces-grid', ['furnaces' => $data['furnaces']])

        {{-- Compromisos en riesgo --}}
        @include('livewire.dashboard.partials.risk-orders-card', [
            'riskOrders' => $data['risk_orders'],
            'today' => $today,
        ])

        {{-- Actividad reciente en planta --}}
        @include('livewire.dashboard.partials.recent-activity', ['recentActivity' => $data['recent_activity']])
        </div>
    </x-ui.page>
</div>
