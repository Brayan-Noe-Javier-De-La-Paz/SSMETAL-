@php
    use App\Support\Format;

    $slots = $weeklyMelts['by_slot'];
@endphp

<x-ui.card title="Agenda de fusiones de la semana" icon="nav.melting_planner" variant="raised" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-white/10">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-body font-medium text-slate-200 num">{{ $weeklyMelts['week_label'] }}</span>
            <x-ui.badge variant="ok">Verdes: {{ Format::number($slots['verde']) }}</x-ui.badge>
            <x-ui.badge variant="ember">Naranjas: {{ Format::number($slots['naranja']) }}</x-ui.badge>
            <x-ui.badge variant="bad">Rojas: {{ Format::number($slots['roja']) }}</x-ui.badge>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <span class="text-meta num">
                {{ Format::kg($weeklyMelts['total_kg'], 0) }} / {{ Format::kg($weeklyMelts['total_capacity_kg'], 0) }}
                @if ($weeklyMelts['avg_load_pct'] !== null)
                    ({{ Format::percent($weeklyMelts['avg_load_pct']) }})
                @endif
            </span>
            <x-ui.btn size="sm" variant="secondary" icon="nav.melting_planner" class="no-print" :href="route('melts.planner')">
                Abrir armador
            </x-ui.btn>
        </div>
    </div>

    @if ($weeklyMelts['upcoming']->isEmpty())
        <x-ui.empty
            icon="nav.melting_planner"
            title="Sin fusiones programadas esta semana"
            hint="Programa coladas multi-horno desde el Armador de fusiones para ver aquí la carga semanal."
        />
    @else
        <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,18rem),1fr))]">
            @foreach ($weeklyMelts['upcoming'] as $melt)
                @php
                    $cap = (float) $melt->capacidad_total_kg;
                    $load = (float) $melt->peso_asignado_kg;
                    $pct = $cap > 0 ? (int) min(100, round(($load / $cap) * 100)) : 0;
                    $accent = $melt->franja === 'roja' ? 'row-accent-bad' : 'row-accent-ember';
                @endphp
                <div wire:key="wk-melt-{{ $melt->id }}" class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-2.5 {{ $accent }}">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-body font-semibold text-slate-100 num">{{ $melt->codigo }}</div>
                            <div class="text-meta num truncate">
                                {{ Format::date($melt->fecha) }} · {{ $melt->hora_inicio }}–{{ $melt->hora_fin }}
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <x-ui.badge group="melt_slot" :value="$melt->franja" />
                            <x-ui.badge group="melt_status" :value="$melt->estado" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 text-meta">
                        <span class="truncate" title="{{ $melt->material?->nombre }}">
                            {{ $melt->material?->nombre ?? Format::EMPTY }} · {{ $melt->furnaces->pluck('nombre')->implode(' + ') ?: Format::EMPTY }}
                        </span>
                        <span class="num font-semibold text-slate-200 shrink-0">
                            {{ Format::kg($load, 0) }} / {{ Format::kg($cap, 0) }}
                        </span>
                    </div>

                    <x-ui.progress :value="$pct" :label="'Carga de fusión ' . $melt->codigo" />
                </div>
            @endforeach
        </div>
    @endif
</x-ui.card>

