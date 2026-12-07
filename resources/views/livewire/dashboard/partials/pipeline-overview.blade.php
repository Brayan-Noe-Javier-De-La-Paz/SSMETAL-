@php
    use App\Support\Format;
@endphp

<x-ui.card title="Flujo de pedidos por área" icon="nav.board" variant="solid" class="space-y-4">
    <div class="grid gap-3 grid-cols-2 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($pipeline as $stage)
            <a
                href="{{ $stage['url'] }}"
                wire:key="pipe-{{ $stage['key'] }}"
                class="group min-w-0 rounded-xl border p-3.5 flex flex-col justify-between gap-3 transition-colors {{ $stage['is_bottleneck'] ? 'border-ember-400/45 bg-ember-500/8 hover:bg-ember-500/14' : 'border-white/10 bg-white/3 hover:border-white/20 hover:bg-white/6' }}"
            >
                <div class="flex items-start justify-between gap-2 min-w-0">
                    <div class="min-w-0">
                        <div class="text-label truncate" title="{{ $stage['area_label'] }}">{{ $stage['area_label'] }}</div>
                        <div class="text-body font-semibold text-slate-100 truncate mt-0.5" title="{{ $stage['label'] }}">{{ $stage['label'] }}</div>
                    </div>
                    <x-ui.icon :name="$stage['icon']" size="md" class="{{ $stage['is_bottleneck'] ? 'text-ember-400' : 'text-slate-400 group-hover:text-ember-400' }}" />
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="text-h3 num text-slate-50">{{ Format::number($stage['count']) }}</span>
                        <span class="text-meta num">{{ Format::kg($stage['pending_kg'], 0) }}</span>
                    </div>

                    @if ($stage['is_bottleneck'] || $stage['blocked_count'] > 0)
                        <div class="flex flex-wrap gap-1 pt-1">
                            @if ($stage['is_bottleneck'])
                                <x-ui.badge variant="ember">Mayor carga</x-ui.badge>
                            @endif
                            @if ($stage['blocked_count'] > 0)
                                <x-ui.badge variant="bad">{{ Format::number($stage['blocked_count']) }} det.</x-ui.badge>
                            @endif
                        </div>
                    @endif
                </div>
            </a>
        @endforeach
    </div>
</x-ui.card>

