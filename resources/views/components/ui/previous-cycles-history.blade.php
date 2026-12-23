@props([
    'previousAttachments' => null,
    'previousByCycle' => [],
    'keyPrefix' => 'prev',
])

@php
    $total = $previousAttachments ? $previousAttachments->count() : 0;
    $groups = is_array($previousByCycle) ? $previousByCycle : [];
    if ($groups === [] && $total > 0) {
        $groups = [1 => $previousAttachments];
    }
    $groupCount = count($groups);
@endphp

@if ($total > 0)
    <div x-data="{ open: false }" class="rounded-xl border border-white/10 bg-white/3 overflow-hidden">
        <button
            type="button"
            x-on:click="open = !open"
            :aria-expanded="open.toString()"
            class="w-full flex items-center justify-between gap-2 px-3 py-2.5 text-left hover:bg-white/5 transition-colors cursor-pointer"
        >
            <span class="flex items-center gap-2 min-w-0">
                <x-ui.icon name="misc.history" size="sm" class="text-ember-400 shrink-0" />
                <span class="text-xs font-semibold text-slate-200 truncate">Historial de ciclos anteriores</span>
                <x-ui.count-pill :value="$total" />
            </span>
            <span class="flex items-center gap-1.5 text-xs text-slate-400 shrink-0">
                <span x-text="open ? 'Ocultar' : 'Ver'">Ver</span>
                <x-ui.icon name="action.expand_down" size="sm" class="transition-transform duration-150" ::class="open ? 'rotate-180' : ''" />
            </span>
        </button>

        <div x-show="open" x-cloak x-transition class="px-3 pb-3 pt-2 border-t border-white/10 space-y-2 max-h-64 overflow-y-auto">
            @foreach ($groups as $cycleNum => $cycleAttachments)
                @php
                    $count = $cycleAttachments->count();
                    $isFirstGroup = $loop->first;
                @endphp
                <div
                    wire:key="{{ $keyPrefix }}-cycle-group-{{ $cycleNum }}"
                    x-data="{ cycleOpen: {{ $isFirstGroup ? 'true' : 'false' }} }"
                    class="rounded-lg border border-white/10 bg-ink-950/50 overflow-hidden"
                >
                    <button
                        type="button"
                        x-on:click="cycleOpen = !cycleOpen"
                        :aria-expanded="cycleOpen.toString()"
                        class="w-full flex items-center justify-between gap-2 px-2.5 py-2 text-left text-xs text-slate-200 hover:bg-white/5 transition-colors cursor-pointer"
                    >
                        <span class="inline-flex items-center gap-2 font-medium min-w-0">
                            <x-ui.badge variant="neutral">Ciclo #{{ $cycleNum }}</x-ui.badge>
                            <span class="truncate">{{ $count === 1 ? 'Documento' : 'Documentos' }}</span>
                            <x-ui.count-pill :value="$count" />
                        </span>
                        @if ($groupCount > 1)
                            <span class="flex items-center gap-1 text-xs text-slate-400 shrink-0">
                                <span x-text="cycleOpen ? 'Ocultar' : 'Ver'"></span>
                                <x-ui.icon name="action.expand_down" size="sm" class="transition-transform duration-150" ::class="cycleOpen ? 'rotate-180' : ''" />
                            </span>
                        @endif
                    </button>
                    <div x-show="cycleOpen" x-cloak x-transition class="px-2.5 pb-2.5 pt-1.5 space-y-1.5 border-t border-white/10">
                        @foreach ($cycleAttachments as $att)
                            <x-ui.attachment-row
                                wire:key="{{ $keyPrefix }}-prev-c{{ $cycleNum }}-{{ $att->id }}"
                                :attachment="$att"
                            />
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
