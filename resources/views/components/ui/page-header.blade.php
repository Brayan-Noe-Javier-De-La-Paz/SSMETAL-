@props(['title', 'eyebrow' => null, 'subtitle' => null, 'icon' => null, 'helpTitle' => '¿Cómo usar esta vista?', 'helpSteps' => []])
@php
    $helpPayload = [
        'title' => $helpTitle,
        'subtitle' => $subtitle,
        'steps' => array_values(array_filter(is_array($helpSteps) ? $helpSteps : [])),
    ];
    $hasFooterHelp = $helpPayload['steps'] !== [] || ($subtitle !== null && trim((string) $subtitle) !== '');
@endphp
{{-- Encabezado compacto de vista: eyebrow + icono + título en una fila; guía rápida enviada a la barra base (footer). --}}
<div
    class="min-w-0 shrink-0"
    @if ($hasFooterHelp)
        x-data
        x-init="$dispatch('ssmf-view-help', @js($helpPayload))"
    @endif
>
    <header {{ $attributes->twMerge('flex flex-col xl:flex-row xl:items-center justify-between gap-3') }}>
        <div class="min-w-0">
            @if ($eyebrow)
                <p class="{{ \App\Support\Ui\Presets::get('page.eyebrow') }}">{{ $eyebrow }}</p>
            @endif
            <h1 class="flex min-w-0 items-center gap-2 text-title font-bold text-slate-50">
                @if ($icon)
                    <x-ui.icon :name="$icon" size="md" class="text-ember-400 shrink-0" />
                @endif
                <span class="min-w-0 truncate" title="{{ $title }}">{{ $title }}</span>
            </h1>
        </div>
        @if (!$slot->isEmpty())
            <div class="flex flex-wrap items-center gap-2.5">{{ $slot }}</div>
        @endif
    </header>

    @if (isset($help) && ! $help->isEmpty())
        <div class="mt-2">{{ $help }}</div>
    @endif
</div>
