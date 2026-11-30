@props(['variant' => 'primary', 'size' => 'md', 'icon' => null, 'href' => null, 'type' => 'button'])
{{-- Botón o enlace con aspecto de botón. variant: primary|ghost|danger · size: sm|md|lg|icon.
     Solo icono (size="icon") → obligatorio aria-label. Mínimo táctil 44 px (48 en modo piso). --}}
@php
    $classes = \App\Support\Ui\Presets::cls('btn.base', 'btn.' . $variant, 'btn.' . $size);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$classes]) }}>
        @if ($icon)
            <x-ui.icon :name="$icon" size="sm" />
        @endif
        @if (!$slot->isEmpty())
            <span class="min-w-0 truncate">{{ $slot }}</span>
        @endif
    </a>
@else
    <button {{ $attributes->merge(['type' => $type])->class([$classes]) }}>
        @if ($icon)
            <x-ui.icon :name="$icon" size="sm" />
        @endif
        @if (!$slot->isEmpty())
            <span class="min-w-0 truncate">{{ $slot }}</span>
        @endif
    </button>
@endif
