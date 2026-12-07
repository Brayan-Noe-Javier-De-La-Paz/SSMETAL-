@php
    use App\Support\Format;

    $series = $charts['production_series'];
    $gauges = $charts['gauges'];
    $buckets = $series['buckets'];
    $count = max(1, count($buckets));

    $plotLeft = 24;
    $plotWidth = 552;
    $plotBottom = 180;
    $plotHeight = 148;
    $slotW = $plotWidth / $count;

    $points = [];
    foreach ($buckets as $i => $b) {
        $cx = round($plotLeft + ($i * $slotW) + ($slotW / 2), 1);
        $barH = $b['height_pct'] > 0 ? round(($b['height_pct'] / 100) * $plotHeight, 1) : 2;
        $barY = round($plotBottom - $barH, 1);
        $points[] = "{$cx},{$barY}";
    }
    $polylinePoints = implode(' ', $points);

    $circumference = 251.33;
    $gaugeCards = [
        [
            'key' => 'on_time',
            'label' => 'Entrega a tiempo',
            'rate' => $gauges['on_time']['rate'],
            'tone' => $gauges['on_time']['tone'],
            'detail' => $gauges['on_time']['completed'] > 0
                ? Format::number($gauges['on_time']['on_time']).' a tiempo · '.Format::number($gauges['on_time']['late']).' tarde'
                : 'Sin OTs cerradas',
        ],
        [
            'key' => 'quality',
            'label' => 'Calidad aprobada',
            'rate' => $gauges['quality']['rate'],
            'tone' => $gauges['quality']['tone'],
            'detail' => $gauges['quality']['total'] > 0
                ? Format::number($gauges['quality']['approved']).' aprob. · '.Format::number($gauges['quality']['porosity_count']).' poros.'
                : 'Sin inspecciones',
        ],
        [
            'key' => 'floor_progress',
            'label' => 'Avance promedio piso',
            'rate' => $gauges['floor_progress']['rate'],
            'tone' => $gauges['floor_progress']['tone'],
            'detail' => $gauges['floor_progress']['active_count'] > 0
                ? Format::number($gauges['floor_progress']['internal_count']).' OTI · '.Format::number($gauges['floor_progress']['external_count']).' OTE'
                : 'Sin OTs activas',
        ],
    ];
@endphp

<section class="grid gap-5 grid-cols-1 xl:grid-cols-12">
    {{-- Tendencia de producción cerrada (SVG nativo) --}}
    <x-ui.card title="Tendencia de producción cerrada" icon="kpi.trend_up" variant="raised" class="xl:col-span-7 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-white/10">
            <div class="flex flex-wrap items-center gap-3 text-meta num">
                <span class="font-semibold text-slate-100">{{ Format::kg($series['total_kg'], 0) }}</span>
                <span>{{ Format::number($series['total_ots']) }} OTs cerradas</span>
            </div>
            <x-ui.badge variant="ember">{{ $series['granularity'] }}</x-ui.badge>
        </div>

        @if (! $series['has_data'])
            <x-ui.empty
                icon="kpi.trend_up"
                title="Sin producción cerrada en este periodo"
                hint="Las barras y la línea de tendencia aparecerán conforme se cierren órdenes de trabajo."
            />
        @else
            <div x-data="{ activeIdx: null }" class="space-y-3">
                <svg
                    viewBox="0 0 600 216"
                    class="w-full h-auto overflow-visible select-none"
                    role="img"
                    aria-label="Gráfica de kilos fundidos por bloque de tiempo"
                >
                    <defs>
                        <linearGradient id="ssmf-bar-grad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="var(--color-ember-400)" />
                            <stop offset="100%" stop-color="var(--color-fire-600)" />
                        </linearGradient>
                    </defs>

                    {{-- Rejilla horizontal sutil --}}
                    @foreach ([0, 0.33, 0.66, 1] as $ratio)
                        @php $gridY = round($plotBottom - ($ratio * $plotHeight), 1); @endphp
                        <line
                            x1="{{ $plotLeft }}"
                            y1="{{ $gridY }}"
                            x2="{{ $plotLeft + $plotWidth }}"
                            y2="{{ $gridY }}"
                            stroke="currentColor"
                            class="text-white/10"
                            stroke-dasharray="{{ $ratio === 0 ? 'none' : '4 4' }}"
                        />
                    @endforeach

                    {{-- Barras interactivas --}}
                    @foreach ($buckets as $i => $b)
                        @php
                            $cx = round($plotLeft + ($i * $slotW) + ($slotW / 2), 1);
                            $barW = min(48, round($slotW * 0.56, 1));
                            $barX = round($cx - ($barW / 2), 1);
                            $barH = $b['height_pct'] > 0 ? round(($b['height_pct'] / 100) * $plotHeight, 1) : 2;
                            $barY = round($plotBottom - $barH, 1);
                        @endphp
                        <g
                            class="cursor-pointer"
                            x-on:mouseenter="activeIdx = {{ $i }}"
                            x-on:mouseleave="activeIdx = null"
                            x-on:click="activeIdx = (activeIdx === {{ $i }} ? null : {{ $i }})"
                        >
                            <rect
                                x="{{ $barX }}"
                                y="{{ $barY }}"
                                width="{{ $barW }}"
                                height="{{ $barH }}"
                                rx="6"
                                fill="{{ $b['kg'] > 0 ? 'url(#ssmf-bar-grad)' : 'currentColor' }}"
                                class="{{ $b['kg'] > 0 ? 'transition-opacity duration-150' : 'text-white/15' }}"
                                :opacity="activeIdx === null || activeIdx === {{ $i }} ? '1' : '0.45'"
                            />

                            @if ($b['kg'] > 0)
                                <text
                                    x="{{ $cx }}"
                                    y="{{ max(14, $barY - 8) }}"
                                    text-anchor="middle"
                                    class="fill-slate-200 text-[11px] font-semibold tabular-nums"
                                >{{ Format::number($b['kg'], 0) }}</text>
                            @endif

                            <text
                                x="{{ $cx }}"
                                y="202"
                                text-anchor="middle"
                                class="fill-slate-400 text-[11px]"
                            >{{ $b['label'] }}</text>
                        </g>
                    @endforeach

                    {{-- Línea de tendencia sobre los topes --}}
                    @if (count($points) > 1)
                        <polyline
                            fill="none"
                            stroke="var(--color-ember-400)"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            opacity="0.75"
                            points="{{ $polylinePoints }}"
                        />
                        @foreach ($buckets as $i => $b)
                            @php
                                $cx = round($plotLeft + ($i * $slotW) + ($slotW / 2), 1);
                                $barH = $b['height_pct'] > 0 ? round(($b['height_pct'] / 100) * $plotHeight, 1) : 2;
                                $barY = round($plotBottom - $barH, 1);
                            @endphp
                            <circle
                                cx="{{ $cx }}"
                                cy="{{ $barY }}"
                                r="3.5"
                                fill="var(--color-ember-400)"
                            />
                        @endforeach
                    @endif
                </svg>

                {{-- Detalle interactivo del bloque seleccionado --}}
                <div class="rounded-xl bg-white/3 border border-white/10 px-3.5 py-2.5 text-meta flex flex-wrap items-center justify-between gap-2 min-h-10">
                    <span x-show="activeIdx === null" class="text-slate-400">
                        Toca o pasa el cursor sobre una barra para ver el detalle de OTs cerradas en ese bloque.
                    </span>
                    @foreach ($buckets as $i => $b)
                        <div x-show="activeIdx === {{ $i }}" x-cloak class="w-full flex flex-wrap items-center justify-between gap-2 text-slate-200">
                            <span class="font-semibold text-ember-400">{{ $b['label'] }}</span>
                            <div class="flex flex-wrap items-center gap-3 num">
                                <span>{{ Format::kg($b['kg'], 0) }}</span>
                                <span>{{ Format::number($b['completed_ots']) }} cerradas</span>
                                <span>{{ Format::number($b['on_time_ots']) }} a tiempo</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-ui.card>

    {{-- Indicadores radiales vivos --}}
    <x-ui.card title="Indicadores vivos de desempeño" icon="view.executive" variant="raised" class="xl:col-span-5 flex flex-col justify-between gap-4">
        <div class="grid gap-4 grid-cols-1 sm:grid-cols-3 xl:grid-cols-1 2xl:grid-cols-3">
            @foreach ($gaugeCards as $g)
                @php
                    $rate = $g['rate'];
                    $pct = $rate !== null ? max(0.0, min(100.0, (float) $rate)) : 0.0;
                    $dashOffset = round($circumference * (1 - ($pct / 100)), 2);
                    $strokeVar = match ($g['tone']) {
                        'ok' => 'var(--color-ok)',
                        'warn' => 'var(--color-warn)',
                        'bad' => 'var(--color-bad)',
                        'ember' => 'var(--color-ember-500)',
                        default => 'var(--color-info)',
                    };
                @endphp
                <div wire:key="gauge-{{ $g['key'] }}" class="rounded-xl bg-white/3 border border-white/10 p-3.5 flex sm:flex-col xl:flex-row 2xl:flex-col items-center gap-3 text-center sm:text-center xl:text-left 2xl:text-center">
                    <div class="relative size-22 shrink-0 flex items-center justify-center">
                        <svg viewBox="0 0 104 104" class="size-22" aria-hidden="true">
                            <circle
                                cx="52"
                                cy="52"
                                r="40"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="8"
                                class="text-white/10"
                            />
                            <circle
                                cx="52"
                                cy="52"
                                r="40"
                                fill="none"
                                stroke="{{ $strokeVar }}"
                                stroke-width="8"
                                stroke-linecap="round"
                                stroke-dasharray="{{ $circumference }}"
                                stroke-dashoffset="{{ $dashOffset }}"
                                transform="rotate(-90 52 52)"
                            />
                        </svg>
                        <span class="absolute inset-0 flex items-center justify-center text-sm font-bold text-slate-50 num">
                            {{ $rate !== null ? Format::percent($rate, 0) : Format::EMPTY }}
                        </span>
                    </div>

                    <div class="min-w-0 space-y-0.5">
                        <div class="text-body font-semibold text-slate-100 truncate" title="{{ $g['label'] }}">{{ $g['label'] }}</div>
                        <div class="text-meta num">{{ $g['detail'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <p class="text-meta pt-2 border-t border-white/10">
            Los porcentajes se recalculan automáticamente conforme se cierran OTs, se registran avances en piso o se dictamina calidad.
        </p>
    </x-ui.card>
</section>

