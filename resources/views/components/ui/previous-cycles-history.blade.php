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
    <details class="pt-2 border-t border-white/10">
        <summary class="text-xs font-medium text-slate-400 hover:text-slate-200 cursor-pointer select-none">
            Historial de ciclos anteriores ({{ $total }})
        </summary>
        <div class="mt-2 space-y-2 max-h-64 overflow-y-auto pr-1">
            @foreach ($groups as $cycleNum => $cycleAttachments)
                @php
                    $count = $cycleAttachments->count();
                    $isFirstGroup = $loop->first;
                @endphp
                <details
                    wire:key="{{ $keyPrefix }}-cycle-group-{{ $cycleNum }}"
                    @if ($isFirstGroup) open @endif
                    class="rounded-lg border border-white/10 bg-ink-950/50 p-2"
                >
                    <summary class="flex items-center justify-between gap-2 cursor-pointer select-none text-xs text-slate-300 hover:text-white">
                        <span class="inline-flex items-center gap-2 font-medium">
                            <x-ui.badge variant="neutral">Ciclo #{{ $cycleNum }}</x-ui.badge>
                            <span>{{ $count }} {{ $count === 1 ? 'documento' : 'documentos' }}</span>
                        </span>
                        @if ($groupCount > 1)
                            <span class="text-[11px] text-slate-500">Ver / ocultar</span>
                        @endif
                    </summary>
                    <div class="mt-2 space-y-1.5">
                        @foreach ($cycleAttachments as $prevAtt)
                            <x-ui.attachment-row
                                wire:key="{{ $keyPrefix }}-c{{ $cycleNum }}-att-{{ $prevAtt->id }}"
                                :attachment="$prevAtt"
                            />
                        @endforeach
                    </div>
                </details>
            @endforeach
        </div>
    </details>
@endif

