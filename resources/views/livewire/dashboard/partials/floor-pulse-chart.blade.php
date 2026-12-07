@php
    use App\Support\Format;

    $scheduled = (int) $floorPulse['scheduled_pieces'];
    $molded = (int) $floorPulse['molded_pieces'];
    $poured = (int) $floorPulse['poured_pieces'];
    $moldedPct = (int) $floorPulse['molded_pct'];
    $pouredPct = (int) $floorPulse['poured_pct'];
    $phases = $floorPulse['phases'];
@endphp

<section class="grid gap-5 grid-cols-1 xl:grid-cols-2">
    {{-- Pulso semanal de piso: Moldeo vs Vaciado --}}
    <x-ui.card title="Pulso de piso semanal: Moldeo vs Vaciado" icon="nav.molding" variant="solid" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-white/10">
            <span class="text-meta num">{{ $floorPulse['week_label'] }} · {{ Format::number($floorPulse['items_count']) }} partidas en fusión</span>
            <x-ui.btn size="sm" variant="ghost" icon="nav.molding" class="no-print" :href="route('floor.board')">
                Ir a Moldeo y Vaciado
            </x-ui.btn>
        </div>

        @if ($scheduled === 0)
            <x-ui.empty
                icon="nav.molding"
                title="Sin piezas programadas en piso esta semana"
                hint="Cuando se programen partidas en el Armador de fusiones verás aquí el avance en tiempo real de moldeo y vaciado."
            />
        @else
            <div class="space-y-4">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2 text-body">
                        <span class="font-medium text-slate-200">Programado para colar</span>
                        <span class="num font-semibold text-slate-100">{{ Format::pieces($scheduled) }} · 100 %</span>
                    </div>
                    <div class="h-3 w-full rounded-full bg-white/10 overflow-hidden">
                        <div class="h-full rounded-full bg-info w-full"></div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2 text-body">
                        <span class="font-medium text-slate-200">Tachado en Moldeo</span>
                        <span class="num font-semibold text-ember-400">{{ Format::pieces($molded) }} · {{ Format::percent($moldedPct) }}</span>
                    </div>
                    <div class="h-3 w-full rounded-full bg-white/10 overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $moldedPct }}">
                        <div class="h-full rounded-full bg-ember-500 transition-[width]" @style(["width: {$moldedPct}%"])></div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2 text-body">
                        <span class="font-medium text-slate-200">Tachado en Vaciado</span>
                        <span class="num font-semibold text-ok">{{ Format::pieces($poured) }} · {{ Format::percent($pouredPct) }}</span>
                    </div>
                    <div class="h-3 w-full rounded-full bg-white/10 overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pouredPct }}">
                        <div class="h-full rounded-full bg-ok transition-[width]" @style(["width: {$pouredPct}%"])></div>
                    </div>
                </div>
            </div>
        @endif
    </x-ui.card>

    {{-- OTs activas por fase de fundición --}}
    <x-ui.card title="OTs activas por fase de fundición" icon="nav.furnaces" variant="solid" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-white/10">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge variant="info" icon="state.internal">OTI: {{ Format::number($floorPulse['internal_count']) }}</x-ui.badge>
                <x-ui.badge variant="ember" icon="state.external">OTE: {{ Format::number($floorPulse['external_count']) }}</x-ui.badge>
            </div>
            <x-ui.btn size="sm" variant="ghost" icon="nav.furnaces" class="no-print" :href="route('process')">
                Ver proceso
            </x-ui.btn>
        </div>

        @if ($phases === [])
            <x-ui.empty
                icon="nav.furnaces"
                title="Sin OTs en proceso"
                hint="La distribución por fase y avance promedio aparecerá cuando haya órdenes de trabajo activas."
            />
        @else
            <div class="space-y-3">
                @foreach ($phases as $phase)
                    <div wire:key="wo-phase-{{ md5($phase['fase']) }}" class="space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-body">
                            <span class="font-medium text-slate-100 truncate min-w-0">{{ $phase['fase'] }}</span>
                            <div class="flex items-center gap-3 text-meta num shrink-0">
                                <span>{{ Format::number($phase['count']) }} OTs</span>
                                <span>{{ Format::kg($phase['kg'], 0) }}</span>
                                <span class="font-semibold text-ember-400">{{ Format::percent($phase['avg_progress']) }}</span>
                            </div>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-white/10 overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $phase['percent'] }}">
                            <div
                                class="h-full rounded-full bg-linear-to-r from-ember-500 to-fire-500"
                                @style(["width: {$phase['percent']}%"])
                            ></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>
</section>

