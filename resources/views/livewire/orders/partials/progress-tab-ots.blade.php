@php
    use App\Support\Format;
@endphp

<div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
    {{-- Órdenes de trabajo --}}
    <x-ui.card variant="solid" title="Órdenes de trabajo ({{ $workOrders->count() }})" icon="nav.furnaces" class="space-y-3">
        @if ($canOperate)
            <div class="flex justify-end">
                <x-ui.btn size="sm" variant="secondary" icon="action.create_work_order" :href="route('work-orders.create', ['pedido' => $order->id])">
                    Levantar OT
                </x-ui.btn>
            </div>
        @endif

        @if ($workOrders->isEmpty())
            <x-ui.empty
                icon="nav.furnaces"
                title="Este pedido todavía no tiene órdenes de trabajo"
                hint="Cuando se asigne una colada o trabajo de modelo aparecerá aquí con su avance."
            >
                @if ($canOperate)
                    <x-ui.btn size="sm" variant="secondary" icon="action.create_work_order" :href="route('work-orders.create', ['pedido' => $order->id])">
                        Levantar OT ahora
                    </x-ui.btn>
                @endif
            </x-ui.empty>
        @else
            <div class="space-y-2.5">
                @foreach ($workOrders as $wo)
                    <div wire:key="op-wo-{{ $wo->id }}" class="rounded-xl border border-white/10 bg-white/4 p-3.5 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <strong class="font-mono text-sm text-slate-50">{{ $wo->codigo }}</strong>
                                <x-ui.badge group="work_order_kind" :value="$wo->tipo" />
                                <x-ui.badge group="work_order_status" :value="$wo->estado" />
                            </div>
                            <span class="text-meta num">
                                {{ $order->tipo_pedido === 'modelo' ? Format::pieces($wo->cantidad) : Format::kg($wo->peso_kg, 0) }}
                                · {{ $wo->furnace?->nombre ?? ($order->tipo_pedido === 'modelo' ? 'Sin horno' : 'Horno por programar en Fusiones') }}
                            </span>
                        </div>
                        <x-ui.progress :value="$wo->avance" :label="'Avance de ' . $wo->codigo" />
                        <div class="flex items-center justify-between text-xs text-meta">
                            <span>{{ $wo->fase ?: 'En proceso' }}</span>
                            <div class="flex items-center gap-3">
                                <strong class="text-ember-400 num">{{ $wo->avance }}%</strong>
                                @if ($wo->estado === 'en_proceso')
                                    <x-ui.btn size="sm" variant="secondary" icon="action.arrow_right" :href="route('process')" class="min-h-8 px-2.5 text-xs">
                                        Ir a Proceso
                                    </x-ui.btn>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    {{-- Fusiones programadas --}}
    <x-ui.card variant="solid" title="Fusiones programadas ({{ $meltItems->count() }})" icon="nav.melting_planner" class="space-y-3">
        <div class="flex justify-end">
            <x-ui.btn size="sm" variant="ghost" icon="nav.melting_planner" :href="route('melts.planner')">
                Abrir Armador
            </x-ui.btn>
        </div>

        @if ($meltItems->isEmpty())
            <x-ui.empty
                icon="nav.melting_planner"
                title="Sin fusiones programadas"
                hint="Aún no hay fusiones multi-horno programadas para este pedido."
            />
        @else
            <div class="space-y-2">
                @foreach ($meltItems as $item)
                    @php $melt = $item->melt; @endphp
                    <div wire:key="op-melt-{{ $item->id }}" class="rounded-xl border border-white/10 bg-white/3 p-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <div class="font-semibold text-slate-100 num">{{ $melt?->codigo ?? Format::EMPTY }}</div>
                            <div class="text-meta num">
                                {{ Format::date($melt?->fecha) }} · {{ $melt?->hora_inicio }}–{{ $melt?->hora_fin }} ·
                                {{ $melt?->furnaces->pluck('nombre')->implode(' + ') ?: 'Sin horno' }}
                            </div>
                        </div>
                        <div class="text-right num">
                            <div class="text-slate-100 font-semibold">
                                Moldeo {{ $item->piezas_moldeadas }}/{{ $item->piezas_programadas }} · Vaciado {{ $item->piezas_vaciadas }}/{{ $item->piezas_programadas }}
                            </div>
                            @if ($melt)
                                <x-ui.badge group="melt_status" :value="$melt->estado" />
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>
</div>

