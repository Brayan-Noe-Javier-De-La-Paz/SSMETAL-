@props(['variant' => 'neutral', 'icon' => null, 'group' => null, 'value' => null])
{{-- Badge de estado. Dos formas:
     <x-ui.badge group="furnace_status" :value="$horno->estado" />   ← etiqueta y color salen de Labels
     <x-ui.badge variant="warn" icon="state.unassigned">Sin asignar</x-ui.badge> --}}
@php
    $isLabeled = $group !== null;
    $variant = $isLabeled ? \App\Support\Labels::badge($group, $value) : $variant;
    $text = $isLabeled && $slot->isEmpty() ? \App\Support\Labels::get($group, $value) : null;
@endphp
<span {{ $attributes->class([\App\Support\Ui\Presets::cls('badge.base', 'badge.' . $variant)]) }}>
    @if ($icon)
        <x-ui.icon :name="$icon" size="sm" />
    @endif
    <span class="min-w-0 truncate">{{ $text ?? $slot }}</span>
</span>
