@props(['variant' => 'primary', 'size' => 'md', 'icon' => null, 'href' => null, 'type' => 'button', 'loadingTarget' => null])
{{-- Botón o enlace con aspecto de botón. variant: primary|secondary|quick|ghost|danger · size: sm|md|lg|icon.
     Solo icono (size="icon") → obligatorio aria-label. Mínimo táctil 44 px (48 en modo piso). --}}
@php
    $classes = \App\Support\Ui\Presets::cls('btn.base', 'btn.' . $variant, 'btn.' . $size);
    $rawClick = $attributes->wire('click')->value();
    $wireTarget = $loadingTarget ?? ($rawClick && ! str_starts_with(trim($rawClick), '$') ? $rawClick : null);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->twMerge($classes) }}>
        @if ($icon)
            <x-ui.icon :name="$icon" size="sm" />
        @endif
        @if (!$slot->isEmpty())
            <span class="min-w-0 truncate">{{ $slot }}</span>
        @endif
    </a>
@else
    <button {{ $attributes->merge(['type' => $type])->twMerge($classes) }}>
        @if ($wireTarget)
            <x-ui.icon name="misc.loading" size="sm" class="animate-spin" wire:loading wire:target="{{ $wireTarget }}" />
            @if ($icon)
                <x-ui.icon :name="$icon" size="sm" wire:loading.remove wire:target="{{ $wireTarget }}" />
            @endif
        @elseif ($icon)
            <x-ui.icon :name="$icon" size="sm" />
        @endif
        @if (!$slot->isEmpty())
            <span class="min-w-0 truncate">{{ $slot }}</span>
        @endif
    </button>
@endif
