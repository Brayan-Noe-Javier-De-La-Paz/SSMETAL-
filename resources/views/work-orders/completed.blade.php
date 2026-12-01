@extends('layouts.app')

@section('title', 'Órdenes de trabajo terminadas · SSMF · SFS')

@section('content')
    <x-ui.page-header
        eyebrow="Resultados de producción"
        title="Órdenes de trabajo terminadas"
        subtitle="Historial de coladas y modelos concluidos con tiempos de ejecución."
        icon="view.completed"
    >
        <x-ui.btn variant="ghost" icon="view.quality" :href="route('reports.index')">
            Calidad e historial
        </x-ui.btn>
    </x-ui.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-ui.kpi
            label="OTs terminadas"
            :value="\App\Support\Format::number($total, 0)"
            icon="view.completed"
        />
        <x-ui.kpi
            label="Terminadas dentro del compromiso"
            :value="$rate === null ? 'Sin datos' : \App\Support\Format::percent($rate, 1)"
            icon="kpi.on_time"
        />
    </div>

    <x-ui.card variant="flat">
        <form method="get" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6 lg:col-span-4">
                <x-ui.field
                    name="tipo"
                    label="Tipo de OT"
                    :value="request('tipo')"
                    :options="['interna' => 'Internas', 'externa' => 'Externas']"
                />
            </div>
            <div class="sm:col-span-6 lg:col-span-4 flex flex-wrap gap-2">
                <x-ui.btn type="submit" variant="primary" icon="action.filter">
                    Filtrar
                </x-ui.btn>
                @if (request('tipo'))
                    <x-ui.btn variant="ghost" icon="action.filter_clear" :href="route('terminado')">
                        Limpiar
                    </x-ui.btn>
                @endif
            </div>
        </form>
    </x-ui.card>

    @if ($ots->isEmpty())
        <x-ui.card variant="flat">
            <x-ui.empty title="Todavía no hay órdenes terminadas" hint="Las OTs concluidas aparecerán aquí con sus tiempos reales e inspecciones." />
        </x-ui.card>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($ots as $ot)
                <x-ui.card variant="raised" class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="font-mono text-base text-slate-50">{{ $ot->codigo }}</strong>
                        <x-ui.badge variant="ok" icon="state.done">Terminada</x-ui.badge>
                    </div>

                    <div class="space-y-1">
                        <p class="font-medium text-slate-100">{{ $ot->order->product->nombre }}</p>
                        <p class="text-sm text-slate-300">
                            {{ $ot->order->purchaseOrder->company->nombre }} · {{ $ot->order->purchaseOrder->client->nombre }}
                        </p>
                        <p class="text-meta">
                            {{ \App\Support\Format::kg($ot->peso_kg) }} ·
                            {{ $ot->furnace?->nombre ?? 'Modelo' }} ·
                            {{ \App\Support\Labels::get('work_order_kind', $ot->tipo) }}
                        </p>
                    </div>

                    <dl class="grid grid-cols-2 gap-2 rounded-xl border border-white/10 bg-white/5 p-3 text-xs">
                        <div>
                            <dt class="text-meta">Tiempo estimado</dt>
                            <dd class="font-semibold text-slate-100 num">{{ \App\Support\Format::minutes($ot->minutos_estimados) }}</dd>
                        </div>
                        <div>
                            <dt class="text-meta">Tiempo transcurrido</dt>
                            <dd class="font-semibold text-slate-100 num">
                                {{ $ot->iniciado_en && $ot->terminado_en
                                    ? \App\Support\Format::minutes((int) round($ot->iniciado_en->diffInMinutes($ot->terminado_en)))
                                    : \App\Support\Format::EMPTY }}
                            </dd>
                        </div>
                    </dl>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-meta">{{ \App\Support\Format::dateTime($ot->terminado_en) }}</span>
                        <x-ui.badge :variant="$ot->terminado_a_tiempo === null ? 'neutral' : ($ot->terminado_a_tiempo ? 'ok' : 'bad')">
                            {{ $ot->terminado_a_tiempo === null ? 'Sin fecha de compromiso' : ($ot->terminado_a_tiempo ? 'A tiempo' : 'Fuera del compromiso') }}
                        </x-ui.badge>
                    </div>

                    <p class="text-meta">{{ $ot->inspections->count() }} inspecciones registradas</p>
                </x-ui.card>
            @endforeach
        </div>

        <div class="glass-1 px-4 py-3">
            {{ $ots->links() }}
        </div>
    @endif
@endsection
