@props(['tabs' => [], 'active' => null])
{{-- Pestañas accesibles con Alpine. Uso: pasar ['clave' => ['label' => '...', 'icon' => '...']]
     y paneles hijos con x-show="tab === 'clave'". --}}
@php
    $first = $active ?? array_key_first($tabs);
@endphp
<div x-data="{ tab: '{{ $first }}' }" {{ $attributes->twMerge('min-w-0 space-y-4') }}>
    <div role="tablist" class="{{ \App\Support\Ui\Presets::get('tabs.list') }}">
        @foreach ($tabs as $key => $item)
            @php
                $label = is_array($item) ? $item['label'] : $item;
                $icon = is_array($item) ? $item['icon'] ?? null : null;
            @endphp
            <button type="button" role="tab" :aria-selected="(tab === '{{ $key }}').toString()"
                x-on:click="tab = '{{ $key }}'"
                :class="tab === '{{ $key }}' ? '{{ \App\Support\Ui\Presets::get('tabs.active') }}' : '{{ \App\Support\Ui\Presets::get('tabs.inactive') }}'"
                class="{{ \App\Support\Ui\Presets::get('tabs.tab') }}">
                @if ($icon)
                    <x-ui.icon :name="$icon" size="sm" />
                @endif
                <span>{{ $label }}</span>
            </button>
        @endforeach
    </div>
    <div class="min-w-0">{{ $slot }}</div>
</div>

