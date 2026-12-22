@props(['level' => null, 'totalCharacteristics' => null, 'expanded' => false, 'showEmpty' => false])
{{-- Molde tipo gráfica de cobertura y pruebas incluidas para un nivel de fundición (con esqueleto persistente si no hay selección). --}}
@if ($level || $expanded || $showEmpty)
    @php
        $hasLevel = $level !== null;
        $items = $hasLevel ? $level->characteristicsList() : [];
        $count = count($items);
        $total = max(
            (int) ($totalCharacteristics ?? count(\App\Models\CastingLevel::BASE_CHARACTERISTICS)),
            $count,
            1,
        );
        $percent = (int) round(($count / $total) * 100);
        $title = $hasLevel
            ? 'Alcance · ' . \App\Models\CastingLevel::formatLabel((int) $level->nivel, (string) $level->nombre)
            : 'Alcance del nivel de fundición';
        $barHeights = ['h-3/10', 'h-2/5', 'h-1/2', 'h-3/5', 'h-7/10', 'h-4/5', 'h-9/10', 'h-full'];
        $maxHeightIndex = count($barHeights) - 1;
        $wrapperClass = $expanded
            ? '@container min-w-0 h-full flex flex-col justify-between gap-4 rounded-xl border border-white/10 bg-ink-950/60 p-4 sm:p-5'
            : '@container min-w-0 space-y-3 rounded-xl border border-white/10 bg-ink-950/60 p-3.5 @md:p-4';
        $chartClass = $expanded
            ? 'relative flex flex-col flex-1 min-h-32 rounded-lg border border-white/8 bg-ink-900/80 px-3 pt-3 pb-2.5'
            : 'relative flex flex-col h-20 rounded-lg border border-white/8 bg-ink-900/80 px-3 pt-3 pb-2.5';
    @endphp
    <div {{ $attributes->twMerge($wrapperClass) }}>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-1.5 text-xs font-semibold {{ $hasLevel ? 'text-slate-100' : 'text-slate-300' }}">
                <x-ui.icon name="field.level" size="sm" class="{{ $hasLevel ? 'text-ember-400' : 'text-slate-500' }} shrink-0" />
                <span class="min-w-0 truncate">{{ $title }}</span>
                @if ($hasLevel && $level->es_predeterminado)
                    <x-ui.badge variant="ember">Estándar</x-ui.badge>
                @elseif (! $hasLevel)
                    <x-ui.badge variant="neutral">Sin seleccionar</x-ui.badge>
                @endif
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="text-xs font-bold {{ $hasLevel ? 'text-ember-400' : 'text-slate-500' }} num">{{ $percent }}%</span>
                <span class="text-meta num">{{ $count }}/{{ $total }} pruebas</span>
            </div>
        </div>

        <div
            role="img"
            aria-label="Cobertura del nivel: {{ $count }} de {{ $total }} pruebas ({{ $percent }}%)"
            class="{{ $chartClass }}"
        >
            <div class="pointer-events-none absolute inset-x-3 inset-y-2.5 flex flex-col justify-between" aria-hidden="true">
                <span class="border-t border-dashed border-white/8"></span>
                <span class="border-t border-dashed border-white/8"></span>
            </div>

            <div class="relative flex flex-1 items-end gap-2">
                @for ($i = 0; $i < $total; $i++)
                    @php
                        $active = $hasLevel && $i < $count;
                        $stepIndex = $total <= 1 ? $maxHeightIndex : (int) round(($i / ($total - 1)) * $maxHeightIndex);
                        $heightClass = $barHeights[$stepIndex];
                    @endphp
                    <span
                        @class([
                            'flex-1 min-w-0 rounded-t-md transition-colors duration-150',
                            $heightClass,
                            'bg-linear-to-t from-ember-600 to-ember-400 border border-ember-400/50' => $active,
                            'bg-white/6 border border-dashed border-white/15' => ! $active,
                        ])
                        title="{{ $active ? $items[$i] : ($hasLevel ? 'Disponible en niveles superiores' : 'Selecciona un nivel para ver cobertura') }}"
                    ></span>
                @endfor
            </div>
        </div>

        @if (! $hasLevel)
            <div class="space-y-2">
                <p class="text-meta">
                    Selecciona un nivel de fundición para ver las pruebas y alcances incluidos.
                </p>
                <ol class="grid grid-cols-1 @sm:grid-cols-2 @xl:grid-cols-4 gap-x-4 gap-y-2" aria-hidden="true">
                    @for ($i = 0; $i < $total; $i++)
                        <li class="flex min-w-0 items-center gap-1.5">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-md border border-dashed border-white/15 bg-white/4 text-xs font-semibold text-slate-500 num">
                                {{ $i + 1 }}
                            </span>
                            <span class="h-2.5 flex-1 rounded-full bg-white/8"></span>
                        </li>
                    @endfor
                </ol>
            </div>
        @elseif ($items !== [])
            <ol class="grid grid-cols-1 @sm:grid-cols-2 @xl:grid-cols-4 gap-x-4 gap-y-2" aria-label="Pruebas incluidas en el nivel">
                @foreach ($items as $index => $item)
                    <li class="flex min-w-0 items-center gap-1.5">
                        <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-md border border-ember-400/40 bg-ember-500/20 text-xs font-semibold text-ember-400 num">
                            {{ $index + 1 }}
                        </span>
                        <span class="min-w-0 truncate text-xs text-slate-200" title="{{ $item }}">{{ $item }}</span>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="text-meta">
                Sin pruebas configuradas para este nivel. Puedes definirlas en Catálogos → Niveles de fundición.
            </p>
        @endif
    </div>
@endif
