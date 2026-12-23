@props(['name', 'title', 'subtitle' => null, 'icon' => null, 'closeButton' => true, 'loadingTarget' => null, 'skeletonVariant' => 'panel'])
{{-- Drawer lateral derecho con glass-modal (ideal para ficha de OT sobre tablas). --}}
@php
    $titleId = 'drawer-title-' . $name;
@endphp
<div x-data="{ open: false }"
    x-on:open-drawer.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = true"
    x-on:close-drawer.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}' || !$event.detail) open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    x-cloak role="dialog" aria-modal="true"
    aria-labelledby="{{ $titleId }}" {{ $attributes->twMerge(\App\Support\Ui\Presets::get('drawer.backdrop')) }}
    x-on:click.self="open = false">
    <aside
        x-show="open"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="{{ \App\Support\Ui\Presets::get('drawer.panel') }}"
        x-on:click.stop
    >
        <header class="{{ \App\Support\Ui\Presets::get('drawer.header') }}">
            <div class="min-w-0">
                <h2 id="{{ $titleId }}" class="text-h2 flex min-w-0 items-center gap-2">
                    @if ($icon)
                        <x-ui.icon :name="$icon" size="md" class="text-ember-400" />
                    @endif
                    <span class="min-w-0 truncate">{{ $title }}</span>
                </h2>
                @if ($subtitle)
                    <p class="text-meta mt-1">{{ $subtitle }}</p>
                @endif
            </div>
            @if ($closeButton)
                <x-ui.btn size="icon" variant="ghost" icon="action.close" aria-label="Cerrar panel"
                    x-on:click="open = false" />
            @endif
        </header>
        <div class="{{ \App\Support\Ui\Presets::get('drawer.body') }}">
            @if ($loadingTarget)
                <x-ui.skeleton :variant="$skeletonVariant" wire:loading.block wire:target="{{ $loadingTarget }}" />
                <div wire:loading.remove wire:target="{{ $loadingTarget }}">{{ $slot }}</div>
            @else
                {{ $slot }}
            @endif
        </div>
        @isset($footer)
            <footer class="{{ \App\Support\Ui\Presets::get('drawer.footer') }}">{{ $footer }}</footer>
        @endisset
    </aside>
</div>
