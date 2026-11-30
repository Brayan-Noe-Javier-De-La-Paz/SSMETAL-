@props(['variant' => 'raised', 'title' => null, 'icon' => null, 'padded' => true])
{{-- Tarjeta de vidrio. variant: flat|raised|accent|solid. Para listas largas o tablas usa solid (sin blur). --}}
<div
    {{ $attributes->twMerge(\Illuminate\Support\Arr::toCssClasses([
        \App\Support\Ui\Presets::cls('card.base', 'card.' . $variant),
        \App\Support\Ui\Presets::get('card.pad') => $padded,
    ])) }}>
    @if ($title)
        <h2 class="{{ \App\Support\Ui\Presets::get('card.title') }}">
            @if ($icon)
                <x-ui.icon :name="$icon" size="md" class="text-ember-400" />
            @endif
            <span class="min-w-0 truncate">{{ $title }}</span>
        </h2>
    @endif
    {{ $slot }}
</div>
