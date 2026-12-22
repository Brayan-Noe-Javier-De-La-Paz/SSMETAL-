@props([
    'variant' => 'form',
    'maxWidth' => 'max-w-3xl',
    'label' => 'Cargando ventana…',
])
@php
    use App\Support\Ui\Presets;
    use TailwindMerge\Laravel\Facades\TailwindMerge;

    $panelClasses = TailwindMerge::merge(Presets::get('modal.panel'), $maxWidth);
@endphp
{{-- Esqueleto de modal reutilizable para aperturas Livewire/Alpine (cero spinners).
     variant: form|search|compact --}}
<div
    {{ $attributes->merge([
        'class' => Presets::get('modal.backdrop'),
        'role' => 'status',
        'aria-busy' => 'true',
        'aria-live' => 'polite',
    ]) }}
>
    <span class="sr-only">{{ $label }}</span>
    <div class="{{ $panelClasses }}">
        @if ($variant === 'search')
            <div class="flex items-center gap-3 px-4 py-3.5 border-b border-white/10">
                <div class="size-5 rounded-md ssmf-skeleton shrink-0"></div>
                <div class="h-5 flex-1 rounded-md ssmf-skeleton"></div>
                <div class="size-8 rounded-lg ssmf-skeleton shrink-0"></div>
            </div>
            <div class="p-4 space-y-4">
                <div class="space-y-2">
                    <div class="h-3 w-20 rounded ssmf-skeleton"></div>
                    <div class="h-12 w-full rounded-xl ssmf-skeleton"></div>
                    <div class="h-12 w-full rounded-xl ssmf-skeleton"></div>
                </div>
                <div class="space-y-2">
                    <div class="h-3 w-28 rounded ssmf-skeleton"></div>
                    <div class="h-12 w-full rounded-xl ssmf-skeleton"></div>
                </div>
            </div>
        @elseif ($variant === 'compact')
            <header class="{{ Presets::get('modal.header') }}">
                <div class="space-y-2 min-w-0 flex-1">
                    <div class="h-5 w-44 rounded-md ssmf-skeleton"></div>
                    <div class="h-3 w-64 max-w-full rounded ssmf-skeleton"></div>
                </div>
            </header>
            <div class="{{ Presets::get('modal.body') }} space-y-3.5">
                <div class="space-y-1.5">
                    <div class="h-3 w-28 rounded ssmf-skeleton"></div>
                    <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                </div>
                <div class="space-y-1.5">
                    <div class="h-3 w-32 rounded ssmf-skeleton"></div>
                    <div class="h-20 w-full rounded-xl ssmf-skeleton"></div>
                </div>
            </div>
            <footer class="{{ Presets::get('modal.footer') }}">
                <div class="h-10 w-24 rounded-xl ssmf-skeleton"></div>
                <div class="h-10 w-36 rounded-xl ssmf-skeleton"></div>
            </footer>
        @else
            <header class="{{ Presets::get('modal.header') }}">
                <div class="space-y-2 min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <div class="size-5 rounded-md ssmf-skeleton shrink-0"></div>
                        <div class="h-5 w-52 max-w-full rounded-md ssmf-skeleton"></div>
                    </div>
                    <div class="h-3 w-80 max-w-full rounded ssmf-skeleton"></div>
                </div>
                <div class="size-9 rounded-xl ssmf-skeleton shrink-0"></div>
            </header>
            <div class="{{ Presets::get('modal.body') }} space-y-4">
                <div class="grid gap-3 sm:grid-cols-2">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="space-y-1.5">
                            <div class="h-3 w-24 rounded ssmf-skeleton"></div>
                            <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                        </div>
                    @endfor
                </div>
                <div class="space-y-2">
                    <div class="h-3 w-36 rounded ssmf-skeleton"></div>
                    <div class="h-10 w-full rounded-lg ssmf-skeleton"></div>
                    <div class="h-10 w-full rounded-lg ssmf-skeleton"></div>
                    <div class="h-10 w-5/6 rounded-lg ssmf-skeleton"></div>
                </div>
            </div>
            <footer class="{{ Presets::get('modal.footer') }}">
                <div class="h-10 w-24 rounded-xl ssmf-skeleton"></div>
                <div class="h-10 w-40 rounded-xl ssmf-skeleton"></div>
            </footer>
        @endif
    </div>
</div>

