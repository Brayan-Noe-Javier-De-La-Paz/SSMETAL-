@props([
    'rows' => 6,
    'label' => 'Cargando panel lateral…',
])
@php
    use App\Support\Ui\Presets;
@endphp
{{-- Esqueleto de drawer lateral reutilizable para aperturas Livewire (ej. checklist de 13 etapas). --}}
<div
    {{ $attributes->merge([
        'class' => Presets::get('drawer.backdrop'),
        'role' => 'status',
        'aria-busy' => 'true',
        'aria-live' => 'polite',
    ]) }}
>
    <span class="sr-only">{{ $label }}</span>
    <aside class="{{ Presets::get('drawer.panel') }}">
        <header class="{{ Presets::get('drawer.header') }}">
            <div class="space-y-2 min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <div class="size-5 rounded-md ssmf-skeleton shrink-0"></div>
                    <div class="h-5 w-44 rounded-md ssmf-skeleton"></div>
                </div>
                <div class="h-3 w-64 max-w-full rounded ssmf-skeleton"></div>
            </div>
            <div class="size-9 rounded-xl ssmf-skeleton shrink-0"></div>
        </header>
        <div class="{{ Presets::get('drawer.body') }} space-y-3">
            <div class="h-2.5 w-full rounded-full ssmf-skeleton"></div>
            @for ($i = 0; $i < $rows; $i++)
                <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="size-6 rounded-full ssmf-skeleton shrink-0"></div>
                            <div class="h-4 w-40 rounded-md ssmf-skeleton"></div>
                        </div>
                        <div class="h-5 w-20 rounded-full ssmf-skeleton shrink-0"></div>
                    </div>
                    <div class="h-3 w-56 max-w-full rounded ssmf-skeleton"></div>
                </div>
            @endfor
        </div>
    </aside>
</div>

