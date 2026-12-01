<section aria-label="Mapa de avance en 6 bloques" class="space-y-1.5">
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-1.5">
        @foreach ($blocks as $block)
            @php
                $boxClass = match ($block['status']) {
                    'completed' => 'border-ok/35 bg-ok/10 text-ok',
                    'blocked' => 'border-bad/55 bg-bad/15 text-bad shadow-glass',
                    'current' => 'border-ember-400/60 bg-ember-500/18 text-slate-50 shadow-glow',
                    default => 'border-white/10 bg-white/4 text-slate-400',
                };
            @endphp
            <div
                wire:key="d360-blk-{{ $block['key'] }}"
                class="rounded-xl border px-2.5 py-2 space-y-1 transition {{ $boxClass }}"
            >
                <div class="flex items-center justify-between gap-1 text-xs font-semibold">
                    <span class="truncate">{{ $block['number'] }}. {{ $block['label'] }}</span>
                    @if ($block['status'] === 'completed')
                        <x-ui.icon name="state.done" size="sm" class="size-3.5 text-ok shrink-0" />
                    @elseif ($block['status'] === 'blocked')
                        <x-ui.icon name="action.block" size="sm" class="size-3.5 text-bad shrink-0" />
                    @elseif ($block['status'] === 'current')
                        <span class="size-2 rounded-full bg-ember-400 animate-pulse-soft shrink-0" aria-hidden="true"></span>
                    @endif
                </div>

                @if (in_array($block['status'], ['current', 'blocked'], true))
                    <div class="flex items-center justify-between gap-1 text-[11px] leading-tight">
                        <span class="truncate text-slate-200">{{ $block['owner_label'] }}</span>
                        <span class="rounded-md px-1.5 py-0.5 font-bold tabular-nums shrink-0 {{ ($block['is_overdue_sla'] || $block['status'] === 'blocked') ? 'bg-bad/25 text-bad' : 'bg-white/12 text-slate-100' }}">
                            {{ $block['time_label'] }}
                        </span>
                    </div>
                @elseif ($block['status'] === 'completed')
                    <div class="text-[11px] text-ok/80">Completado</div>
                @else
                    <div class="text-[11px] text-slate-500">Pendiente</div>
                @endif
            </div>
        @endforeach
    </div>
</section>

