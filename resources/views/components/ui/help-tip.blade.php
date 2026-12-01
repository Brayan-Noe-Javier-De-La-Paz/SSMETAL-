@props([
    'title' => '¿Cómo usar esta vista?',
    'steps' => [],
    'hint' => null,
])
{{-- Guía rápida desplegable para usuarios nuevos; discreta para quienes ya dominan el panel. --}}
<div x-data="{ open: false }" {{ $attributes->twMerge('min-w-0 space-y-2') }}>
    <button
        type="button"
        x-on:click="open = !open"
        :aria-expanded="open.toString()"
        class="{{ \App\Support\Ui\Presets::get('help.trigger') }}"
    >
        <x-ui.icon name="misc.tip" size="sm" class="text-ember-400" />
        <span>{{ $title }}</span>
        <x-ui.icon name="action.expand_down" size="sm" class="transition-transform duration-200" ::class="open ? 'rotate-180' : ''" />
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        class="{{ \App\Support\Ui\Presets::get('help.panel') }}"
    >
        @if ($steps !== [])
            @php
                $gridCols = match (count($steps)) {
                    1 => 'sm:grid-cols-1',
                    2 => 'sm:grid-cols-2',
                    default => 'sm:grid-cols-3',
                };
            @endphp
            <ol class="grid gap-2 {{ $gridCols }}">
                @foreach ($steps as $idx => $step)
                    <li class="flex items-start gap-2.5 rounded-xl bg-white/4 border border-white/8 px-3 py-2.5">
                        <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-ember-500/20 border border-ember-400/40 text-xs font-bold text-ember-400 tabular-nums">
                            {{ $idx + 1 }}
                        </span>
                        <span class="text-xs leading-relaxed text-slate-200">{{ $step }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
        @if (! $slot->isEmpty())
            <div class="text-xs leading-relaxed text-slate-200">{{ $slot }}</div>
        @endif
        @if ($hint)
            <p class="text-meta">{{ $hint }}</p>
        @endif
    </div>
</div>
