@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $kpis = $data['kpis'];
    $today = today();
@endphp

<div wire:poll.visible.60s class="min-w-0 w-full">
    <x-ui.page>
        <x-ui.page-header
            title="Dashboard ejecutivo"
            eyebrow="Dirección"
            icon="view.executive"
            subtitle="Panorama consolidado de SS Metal Foundry y Steel Fused Solutions"
        >
            <x-ui.btn variant="ghost" icon="action.print" class="no-print" x-on:click="window.print()">
                Imprimir
            </x-ui.btn>
            <x-ui.btn variant="primary" icon="nav.reports" class="no-print" :href="route('reports.index')">
                Ver reportes
            </x-ui.btn>
        </x-ui.page-header>

        {{-- Filtros globales --}}
        <x-ui.card variant="flat" class="no-print">
            <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))] items-end">
                <x-ui.field
                    name="companyId"
                    label="Empresa"
                    :options="$companiesOptions"
                    wire:model.live="companyId"
                />

                <div class="min-w-0">
                    <label for="f-period" class="{{ Presets::get('field.label') }}">Periodo de cumplimiento</label>
                    <select id="f-period" wire:model.live="period" class="{{ Presets::cls('field.control') }}">
                        @foreach ($periodOptions as $days => $label)
                            <option wire:key="period-{{ $days }}" value="{{ $days }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($hasFilters)
                    <div class="sm:col-span-2 lg:col-span-2 flex justify-start lg:justify-end">
                        <x-ui.btn variant="ghost" icon="action.filter_clear" wire:click="resetFilters">
                            Limpiar filtros
                        </x-ui.btn>
                    </div>
                @endif
            </div>
        </x-ui.card>

        {{-- Fila de 4 KPIs principales --}}
        <section class="grid gap-5 grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]" wire:loading.class="opacity-70">
            <x-ui.kpi
                label="Kg pendientes por fundir"
                icon="kpi.pending_kg"
                :value="Format::kg($kpis['pending_kg'], 0)"
                :hint="Format::number($kpis['pending_orders']) . ' partidas pendientes'"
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
                :value="$kpis['on_time_rate'] !== null ? Format::percent($kpis['on_time_rate'], 1) : Format::EMPTY"
                :hint="$kpis['completed_count'] > 0
                    ? Format::number($kpis['on_time_count']) . ' de ' . Format::number($kpis['completed_count']) . ' OTs'
                    : 'Sin OTs terminadas en el periodo'"
            />
            <x-ui.kpi
                label="Compromisos en riesgo"
                icon="kpi.at_risk"
                :value="Format::number($kpis['at_risk_count'])"
                :hint="Format::number($kpis['overdue_count']) . ' vencidos · próximos 7 días'"
            />
        </section>

        {{-- Comparativo SSMF vs SFS --}}
        <section class="grid gap-5 grid-cols-[repeat(auto-fit,minmax(min(100%,28rem),1fr))]">
            @foreach ($data['companies'] as $co)
                <x-ui.card wire:key="cmp-{{ $co['id'] }}" :title="$co['nombre']" icon="kpi.company" variant="raised" class="space-y-4">
                    <div class="grid gap-3.5 grid-cols-[repeat(auto-fit,minmax(min(100%,9.5rem),1fr))]">
                        <div class="rounded-xl bg-white/3 border border-white/5 p-3.5 space-y-1">
                            <div class="text-label">Pendiente</div>
                            <div class="text-h3 num">{{ Format::kg($co['pending_kg'], 0) }}</div>
                            <div class="text-meta num">{{ Format::number($co['pending_orders']) }} partidas</div>
                        </div>
                        <div class="rounded-xl bg-white/3 border border-white/5 p-3.5 space-y-1">
                            <div class="text-label">OTs activas</div>
                            <div class="text-h3 num">{{ Format::number($co['active_wos']) }}</div>
                            <div class="text-meta">En piso</div>
                        </div>
                        <div class="rounded-xl bg-white/3 border border-white/5 p-3.5 space-y-1">
                            <div class="text-label">Cumplimiento</div>
                            <div class="text-h3 num">
                                {{ $co['on_time_rate'] !== null ? Format::percent($co['on_time_rate'], 1) : Format::EMPTY }}
                            </div>
                            <div class="text-meta num">{{ Format::number($co['completed_count']) }} cerradas</div>
                        </div>
                        <div class="rounded-xl bg-white/3 border border-white/5 p-3.5 space-y-1">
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

        {{-- Carga semanal ISO --}}
        @include('livewire.dashboard.partials.weekly-load-chart', ['weeklyLoad' => $data['weekly_load']])

        {{-- Hornos en vivo --}}
        @include('livewire.dashboard.partials.furnaces-grid', ['furnaces' => $data['furnaces']])

        {{-- Compromisos en riesgo --}}
        <x-ui.card title="Compromisos próximos y vencidos" icon="state.late" variant="solid" class="space-y-4">
            @if ($data['risk_orders']->isEmpty())
                <x-ui.empty
                    icon="state.done"
                    title="Sin compromisos en riesgo"
                    hint="No hay partidas con saldo pendiente próximas a vencer en los siguientes 7 días."
                />
            @else
                <x-ui.table>
                    <table>
                        <thead>
                            <tr>
                                <th>Pedido</th>
                                <th>Empresa</th>
                                <th>Cliente / Producto</th>
                                <th>Compromiso</th>
                                <th>Proceso</th>
                                <th class="text-right">Pendiente</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['risk_orders'] as $order)
                                @php
                                    $commitment = $order->purchaseOrder?->fecha_compromiso;
                                    $isOverdue = $commitment && $commitment->lt($today);
                                @endphp
                                <tr wire:key="risk-row-{{ $order->id }}" class="{{ $isOverdue ? 'row-accent-bad' : 'row-accent-warn' }}">
                                    <td class="num font-semibold whitespace-nowrap">{{ $order->codigo }}</td>
                                    <td><x-ui.badge icon="state.company">{{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }}</x-ui.badge></td>
                                    <td>
                                        <div class="font-medium text-slate-100 truncate max-w-64" title="{{ $order->purchaseOrder?->client?->nombre }}">
                                            {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                                        </div>
                                        <div class="text-meta truncate max-w-64" title="{{ $order->product?->nombre }}">
                                            {{ $order->product?->nombre ?? Format::EMPTY }}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <x-ui.badge :variant="$isOverdue ? 'bad' : 'warn'" icon="field.date">
                                            {{ Format::date($commitment) }}
                                        </x-ui.badge>
                                    </td>
                                    <td>{{ $order->processStatus?->nombre ?? Format::EMPTY }}</td>
                                    <td class="text-right num font-semibold whitespace-nowrap">
                                        {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : Format::pieces($order->cantidad_pendiente) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <x-slot:cards>
                        @foreach ($data['risk_orders'] as $order)
                            @php
                                $commitment = $order->purchaseOrder?->fecha_compromiso;
                                $isOverdue = $commitment && $commitment->lt($today);
                            @endphp
                            <x-ui.card wire:key="risk-card-{{ $order->id }}" variant="solid" class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-100 num">{{ $order->codigo }}</span>
                                    <x-ui.badge :variant="$isOverdue ? 'bad' : 'warn'" icon="field.date">
                                        {{ Format::date($commitment) }}
                                    </x-ui.badge>
                                </div>
                                <div class="text-body truncate">{{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}</div>
                                <div class="flex items-center justify-between text-meta">
                                    <span class="truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</span>
                                    <span class="num font-semibold text-slate-100">
                                        {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : Format::pieces($order->cantidad_pendiente) }}
                                    </span>
                                </div>
                            </x-ui.card>
                        @endforeach
                    </x-slot:cards>
                </x-ui.table>
            @endif
        </x-ui.card>
    </x-ui.page>
</div>

