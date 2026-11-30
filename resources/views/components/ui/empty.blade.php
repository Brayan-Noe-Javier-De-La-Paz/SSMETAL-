@props(['title', 'icon' => 'misc.empty', 'hint' => null])
{{-- Estado vacío. La acción sugerida va en el slot: <x-ui.empty title="Sin pedidos"><x-ui.btn …/></x-ui.empty> --}}
<div {{ $attributes->twMerge(\App\Support\Ui\Presets::get('empty.wrapper')) }}>
    <x-ui.icon :name="$icon" size="xl" />
    <p class="{{ \App\Support\Ui\Presets::get('empty.title') }}">{{ $title }}</p>
    @if ($hint)
        <p class="text-sm">{{ $hint }}</p>
    @endif
    {{ $slot }}
</div>
