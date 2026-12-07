<section aria-label="Mapa de avance en 6 bloques" class="space-y-2">
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-2">
        @foreach ($blocks as $block)
            @php
                $isFiltered = $selectedBlock === $block['key'];
                $boxClass = match ($block['status']) {
                    'completed' => 'border-ok/35 bg-ok/10 text-ok',
                    'blocked' => 'border-bad/55 bg-bad/15 text-bad shadow-glass',
                    'current' => 'border-ember-400/60 bg-ember-500/18 text-slate-50 shadow-glow',
                    default => 'border-white/10 bg-white/4 text-slate-400',
                };
            @endphp
            <button
                type="button"
                wire:key="op-blk-{{ $block['key'] }}"
                wire:click="filterBlock('{{ $block['key'] }}')"
                title="Clic para filtrar etapas de {{ $block['label'] }}"
                class="text-left rounded-xl border px-3 py-2.5 space-y-1 transition cursor-pointer min-h-11 hover:brightness-115 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400 {{ $boxClass }} {{ $isFiltered ? 'ring-2 ring-ember-400' : '' }}"
            >
                <div class="flex items-center justify-between gap-1.5 text-xs sm:text-sm font-semibold">
                    <span class="truncate">{{ $block['number'] }}. {{ $block['label'] }}</span>
                    @if ($block['status'] === 'completed')
                        <x-ui.icon name="state.done" size="sm" class="size-4 text-ok shrink-0" />
                    @elseif ($block['status'] === 'blocked')
                        <x-ui.icon name="action.block" size="sm" class="size-4 text-bad shrink-0" />
                    @elseif ($block['status'] === 'current')
                        <span class="size-2.5 rounded-full bg-ember-400 animate-pulse-soft shrink-0" aria-hidden="true"></span>
                    @endif
                </div>

                @if (in_array($block['status'], ['current', 'blocked'], true))
                    <div class="flex items-center justify-between gap-1 text-xs leading-tight">
                        <span class="truncate text-slate-200">{{ $block['owner_label'] }}</span>
                        <span class="rounded-md px-1.5 py-0.5 font-bold tabular-nums shrink-0 {{ ($block['is_overdue_sla'] || $block['status'] === 'blocked') ? 'bg-bad/25 text-bad' : 'bg-white/12 text-slate-100' }}">
                            {{ $block['time_label'] }}
                        </span>
                    </div>
                @elseif ($block['status'] === 'completed')
                    <div class="text-xs text-ok/85">Completado ({{ $block['done_count'] }}/{{ $block['total_count'] }})</div>
                @else
                    <div class="text-xs text-slate-400">Pendiente ({{ $block['done_count'] }}/{{ $block['total_count'] }})</div>
                @endif
            </button>
        @endforeach
    </div>
</section>

