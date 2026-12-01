@props(['title', 'eyebrow' => null, 'subtitle' => null, 'icon' => null, 'helpTitle' => '¿Cómo usar esta vista?', 'helpSteps' => []])
{{-- Encabezado de vista: icono + título, subtítulo claro, acciones y guía rápida opcional. --}}
<div class="min-w-0 space-y-3">
    <header {{ $attributes->twMerge(\App\Support\Ui\Presets::get('page.header')) }}>
        <div class="min-w-0 space-y-1">
            @if ($eyebrow)
                <p class="{{ \App\Support\Ui\Presets::get('page.eyebrow') }}">{{ $eyebrow }}</p>
            @endif
            <h1 class="flex min-w-0 items-center gap-3 {{ \App\Support\Ui\Presets::get('page.title') }}">
                @if ($icon)
                    <x-ui.icon :name="$icon" size="lg" class="text-ember-400" />
                @endif
                <span class="min-w-0 truncate" title="{{ $title }}">{{ $title }}</span>
            </h1>
            @if ($subtitle)
                <p class="{{ \App\Support\Ui\Presets::get('page.subtitle') }}">{{ $subtitle }}</p>
            @endif
        </div>
        @if (!$slot->isEmpty())
            <div class="{{ \App\Support\Ui\Presets::get('page.actions') }}">{{ $slot }}</div>
        @endif
    </header>

    @if ($helpSteps !== [])
        <x-ui.help-tip :title="$helpTitle" :steps="$helpSteps" />
    @elseif (isset($help) && ! $help->isEmpty())
        {{ $help }}
    @endif
</div>
