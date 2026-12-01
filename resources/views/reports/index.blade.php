@extends('layouts.app')

@section('title', 'Histórico y calidad · SSMF · SFS')

@section('content')
    <x-ui.page-header
        eyebrow="Steel Fused Solutions and SS Metal Foundry"
        title="Histórico y calidad"
        :subtitle="'Datos registrados de producción e inspección · ' . \App\Support\Format::dateTime(now())"
        icon="view.quality"
    >
        <x-ui.btn variant="ghost" icon="action.download_csv" :href="route('reports.csv', request()->query())">
            Descargar CSV
        </x-ui.btn>
        <x-ui.btn variant="primary" icon="action.print" :href="route('reports.print', request()->query())" target="_blank" rel="noopener">
            Imprimir / guardar PDF
        </x-ui.btn>
    </x-ui.page-header>

    @unless ($print)
        <x-ui.card variant="flat" class="no-print">
            <form method="get" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <x-ui.field
                    name="empresa_id"
                    label="Empresa"
                    :value="request('empresa_id')"
                    :options="$empresas->pluck('nombre', 'id')->all()"
                />
                <x-ui.field
                    name="from"
                    label="Terminadas desde"
                    type="date"
                    :value="request('from')"
                />
                <x-ui.field
                    name="to"
                    label="Terminadas hasta"
                    type="date"
                    :value="request('to')"
                />
                <div class="flex flex-wrap gap-2">
                    <x-ui.btn type="submit" variant="ghost" icon="action.filter">
                        Consultar
                    </x-ui.btn>
                    @if (request()->hasAny(['empresa_id', 'from', 'to']))
                        <x-ui.btn variant="ghost" icon="action.filter_clear" :href="route('reports.index')">
                            Limpiar
                        </x-ui.btn>
                    @endif
                </div>
            </form>
        </x-ui.card>
    @endunless

    <div class="space-y-5">
        @forelse ($ots as $ot)
            <x-ui.card variant="raised" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-mono text-lg font-bold text-slate-50">{{ $ot->codigo }}</h2>
                    <x-ui.badge variant="ok" icon="state.done">
                        {{ \App\Support\Format::dateTime($ot->terminado_en) }}
                    </x-ui.badge>
                </div>

                <div class="space-y-1 text-sm text-slate-200">
                    <p class="font-medium">{{ $ot->order->purchaseOrder->company->nombre }} · {{ $ot->order->purchaseOrder->client->nombre }}</p>
                    <p>
                        {{ $ot->order->product->nombre }} · {{ $ot->order->material->nombre }} ·
                        {{ \App\Support\Format::kg($ot->peso_kg, 3) }} · {{ $ot->furnace?->nombre ?? 'Modelo' }}
                    </p>
                    <p class="text-meta">
                        OC exterior: {{ $ot->order->purchaseOrder->numero_externo ?? \App\Support\Format::EMPTY }} ·
                        OC interior: {{ $ot->order->purchaseOrder->numero_interno ?? \App\Support\Format::EMPTY }}
                    </p>
                </div>

                <x-ui.table>
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha / responsable</th>
                                <th class="num">C %</th>
                                <th class="num">Si %</th>
                                <th class="num">Mn %</th>
                                <th class="num">P %</th>
                                <th class="num">S %</th>
                                <th>Porosidad</th>
                                <th>Dictamen</th>
                                <th>Notas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ot->inspections as $i)
                                <tr>
                                    <td>
                                        <div>{{ \App\Support\Format::dateTime($i->creado_en) }}</div>
                                        <small class="text-meta">{{ $i->user->nombre }}</small>
                                    </td>
                                    @foreach (['carbono', 'silicio', 'manganeso', 'fosforo', 'azufre'] as $e)
                                        <td class="num">{{ $i->$e ?? 'Sin medición' }}</td>
                                    @endforeach
                                    <td>{{ $i->porosidad ? 'Sí' : 'No' }}</td>
                                    <td>
                                        <x-ui.badge group="verdict" :value="$i->dictamen" />
                                    </td>
                                    <td class="text-slate-300">{{ $i->observaciones ?: \App\Support\Format::EMPTY }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-meta">Sin inspecciones registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <x-slot:cards>
                        @forelse ($ot->inspections as $i)
                            <x-ui.card variant="solid" class="space-y-2 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-medium text-slate-100">{{ \App\Support\Format::dateTime($i->creado_en) }}</span>
                                    <x-ui.badge group="verdict" :value="$i->dictamen" />
                                </div>
                                <p class="text-meta">Responsable: {{ $i->user->nombre }} · Porosidad: {{ $i->porosidad ? 'Sí' : 'No' }}</p>
                                <div class="grid grid-cols-3 gap-1.5 text-slate-200 num">
                                    <span>C: {{ $i->carbono ?? '—' }}</span>
                                    <span>Si: {{ $i->silicio ?? '—' }}</span>
                                    <span>Mn: {{ $i->manganeso ?? '—' }}</span>
                                    <span>P: {{ $i->fosforo ?? '—' }}</span>
                                    <span>S: {{ $i->azufre ?? '—' }}</span>
                                </div>
                                @if ($i->observaciones)
                                    <p class="text-slate-300">{{ $i->observaciones }}</p>
                                @endif
                            </x-ui.card>
                        @empty
                            <p class="text-meta px-1">Sin inspecciones registradas.</p>
                        @endforelse
                    </x-slot:cards>
                </x-ui.table>

                @if (!$print && auth()->user()->canInspect())
                    <details class="no-print rounded-xl border border-white/10 bg-white/5 p-3.5">
                        <summary class="cursor-pointer font-semibold text-sm text-slate-100 select-none">
                            Registrar inspección de calidad
                        </summary>
                        <form method="post" action="{{ route('quality.store', $ot) }}" class="mt-4 space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach (['carbono' => 'Carbono C %', 'silicio' => 'Silicio Si %', 'manganeso' => 'Manganeso Mn %', 'fosforo' => 'Fósforo P %', 'azufre' => 'Azufre S %'] as $nombre => $label)
                                    <x-ui.field
                                        :name="$nombre"
                                        :label="$label"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.0001"
                                    />
                                @endforeach
                                <x-ui.field
                                    name="dictamen"
                                    label="Dictamen"
                                    :options="\App\Support\Labels::options('verdict')"
                                    :required="true"
                                />
                            </div>

                            <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="porosidad"
                                    value="1"
                                    class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
                                >
                                <span>Se detectó porosidad</span>
                            </label>

                            <x-ui.field name="observaciones" label="Observaciones" type="textarea" />

                            <x-ui.btn type="submit" variant="ghost" icon="action.inspect">
                                Guardar inspección
                            </x-ui.btn>
                        </form>
                    </details>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card variant="flat">
                <x-ui.empty title="Sin OTs terminadas en el periodo consultado" hint="Ajusta los filtros de empresa o fechas para consultar otro intervalo." />
            </x-ui.card>
        @endforelse
    </div>

    @unless ($print)
        @if ($ots->hasPages())
            <div class="glass-1 px-4 py-3">
                {{ $ots->links() }}
            </div>
        @endif
    @else
        <div class="grid grid-cols-2 gap-8 pt-10 text-center text-sm text-slate-300">
            <span class="border-t border-white/30 pt-2">Responsable de calidad</span>
            <span class="border-t border-white/30 pt-2">Jefe de planta</span>
        </div>
        <div class="no-print pt-4">
            <x-ui.btn variant="primary" icon="action.print" onclick="window.print()">
                Imprimir / guardar PDF
            </x-ui.btn>
        </div>
    @endunless
@endsection
