@props(['name', 'title', 'subtitle' => null, 'icon' => null, 'maxWidth' => null, 'closeButton' => true, 'loadingTarget' => null, 'skeletonVariant' => 'form'])
{{-- Modal glass-modal: escucha open-modal / close-modal por $name, cierra con Esc o clic fuera. Usa :close-button="false" cuando el footer ya tiene Cancelar/Cerrar. --}}
@php
    $titleId = 'modal-title-' . $name;
    $panelClass = \TailwindMerge\Laravel\Facades\TailwindMerge::merge(
        \App\Support\Ui\Presets::get('modal.panel'),
        $maxWidth ?? '',
    );
@endphp
<div x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}' || $event.detail?.[0] === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}' || $event.detail?.[0] === '{{ $name }}' || !$event.detail) open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    x-cloak role="dialog" aria-modal="true"
    aria-labelledby="{{ $titleId }}" {{ $attributes->twMerge(\App\Support\Ui\Presets::get('modal.backdrop')) }}
    x-on:click.self="open = false">
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="{{ $panelClass }}"
        x-on:click.stop
    >
        <header class="{{ \App\Support\Ui\Presets::get('modal.header') }}">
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
                <x-ui.btn size="icon" variant="ghost" icon="action.close" aria-label="Cerrar modal"
                    x-on:click="open = false" />
            @endif
        </header>
        <div class="{{ \App\Support\Ui\Presets::get('modal.body') }}">
            @if ($loadingTarget)
                <x-ui.skeleton :variant="$skeletonVariant" wire:loading.block wire:target="{{ $loadingTarget }}" />
                <div wire:loading.remove wire:target="{{ $loadingTarget }}">{{ $slot }}</div>
            @else
                {{ $slot }}
            @endif
        </div>
        @isset($footer)
            <footer class="{{ \App\Support\Ui\Presets::get('modal.footer') }}">{{ $footer }}</footer>
        @endisset
    </div>
</div>
