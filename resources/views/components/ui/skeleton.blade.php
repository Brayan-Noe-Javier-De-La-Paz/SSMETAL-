@props([
    'variant' => 'panel',
    'count' => 4,
    'columns' => 5,
])
{{-- Esqueleto de carga fiel a la estructura real (sin spinners).
     variant: kpi|cards|table|tabs|panel --}}
<div {{ $attributes->merge(['aria-busy' => 'true', 'aria-live' => 'polite']) }} role="status">
    <span class="sr-only">Cargando contenido…</span>

    @if ($variant === 'kpi')
        <div class="grid gap-5 grid-cols-1 sm:grid-cols-2 xl:grid-cols-4">
            @for ($i = 0; $i < $count; $i++)
                <div class="glass-solid rounded-glass flex min-w-0 flex-col gap-3 p-5 sm:p-6">
                    <div class="flex items-center gap-2">
                        <div class="size-4 rounded-md ssmf-skeleton"></div>
                        <div class="h-3 w-28 rounded-md ssmf-skeleton"></div>
                    </div>
                    <div class="h-9 w-24 rounded-lg ssmf-skeleton"></div>
                    <div class="h-3 w-36 rounded-md ssmf-skeleton"></div>
                </div>
            @endfor
        </div>
    @elseif ($variant === 'table')
        <div class="w-full overflow-hidden rounded-glass border border-white/10 bg-ink-800">
            <div class="grid gap-4 border-b border-white/10 bg-ink-900 px-4 py-3" style="grid-template-columns: repeat({{ $columns }}, minmax(0, 1fr));">
                @for ($c = 0; $c < $columns; $c++)
                    <div class="h-3 w-20 rounded-md ssmf-skeleton"></div>
                @endfor
            </div>
            <div class="divide-y divide-white/5">
                @for ($r = 0; $r < $count; $r++)
                    <div class="grid items-center gap-4 px-4 py-3.5" style="grid-template-columns: repeat({{ $columns }}, minmax(0, 1fr));">
                        @for ($c = 0; $c < $columns; $c++)
                            <div class="h-4 {{ $c === 0 ? 'w-24' : ($c === $columns - 1 ? 'w-16 justify-self-end' : 'w-full max-w-40') }} rounded-md ssmf-skeleton"></div>
                        @endfor
                    </div>
                @endfor
            </div>
        </div>
    @elseif ($variant === 'cards')
        <div class="space-y-3">
            @for ($i = 0; $i < $count; $i++)
                <div class="glass-solid rounded-glass p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="h-6 w-24 rounded-full ssmf-skeleton"></div>
                            <div class="h-5 w-44 rounded-md ssmf-skeleton"></div>
                        </div>
                        <div class="h-6 w-20 rounded-full ssmf-skeleton"></div>
                    </div>
                    <div class="grid gap-2 grid-cols-2 sm:grid-cols-6">
                        @for ($b = 0; $b < 6; $b++)
                            <div class="h-8 rounded-lg ssmf-skeleton"></div>
                        @endfor
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <div class="h-3 w-32 rounded-md ssmf-skeleton"></div>
                        <div class="h-3 w-20 rounded-md ssmf-skeleton"></div>
                    </div>
                </div>
            @endfor
        </div>
    @elseif ($variant === 'tabs')
        <div class="w-full space-y-4">
            <div class="glass-solid rounded-glass p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="h-6 w-48 rounded-md ssmf-skeleton"></div>
                    <div class="h-6 w-24 rounded-full ssmf-skeleton"></div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="h-16 rounded-xl ssmf-skeleton"></div>
                    <div class="h-16 rounded-xl ssmf-skeleton"></div>
                    <div class="h-16 rounded-xl ssmf-skeleton"></div>
                </div>
            </div>
            <div class="glass-solid rounded-glass p-5 sm:p-6 space-y-3">
                <div class="h-5 w-40 rounded-md ssmf-skeleton"></div>
                <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                <div class="h-11 w-4/5 rounded-xl ssmf-skeleton"></div>
            </div>
        </div>
    @elseif ($variant === 'engineering-card')
        <div class="glass-solid rounded-2xl border border-white/10 p-4 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div class="space-y-1.5 min-w-0">
                    <div class="h-5 w-36 rounded-md ssmf-skeleton"></div>
                    <div class="h-3 w-44 rounded-md ssmf-skeleton"></div>
                    <div class="h-3.5 w-52 rounded-md ssmf-skeleton"></div>
                </div>
                <div class="flex flex-col items-end gap-1.5 shrink-0">
                    <div class="h-6 w-28 rounded-full ssmf-skeleton"></div>
                    <div class="h-5 w-20 rounded-full ssmf-skeleton"></div>
                </div>
            </div>
            <div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="h-3 w-36 rounded-md ssmf-skeleton"></div>
                    <div class="h-9 w-32 rounded-xl ssmf-skeleton"></div>
                </div>
                <div class="flex items-center justify-between gap-3 rounded-xl border border-white/8 bg-ink-900/60 px-3 py-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="h-6 w-10 rounded-md ssmf-skeleton shrink-0"></div>
                        <div class="h-3.5 w-40 rounded-md ssmf-skeleton"></div>
                    </div>
                    <div class="h-8 w-16 rounded-lg ssmf-skeleton shrink-0"></div>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-1">
                <div class="h-10 w-28 rounded-xl ssmf-skeleton"></div>
                <div class="h-10 w-36 rounded-xl ssmf-skeleton"></div>
            </div>
        </div>
    @elseif ($variant === 'floor-card')
        <div class="glass-solid rounded-2xl border border-white/10 p-4 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <div class="h-6 w-28 rounded-full ssmf-skeleton"></div>
                <div class="h-5 w-20 rounded-full ssmf-skeleton"></div>
            </div>
            <div class="space-y-1.5">
                <div class="h-5 w-44 rounded-md ssmf-skeleton"></div>
                <div class="h-3.5 w-36 rounded-md ssmf-skeleton"></div>
            </div>
            <div class="grid grid-cols-2 gap-2 pt-1">
                <div class="h-12 rounded-xl ssmf-skeleton"></div>
                <div class="h-12 rounded-xl ssmf-skeleton"></div>
            </div>
            <div class="h-12 w-full rounded-xl ssmf-skeleton"></div>
        </div>
    @elseif ($variant === 'machining-card')
        <div class="glass-solid rounded-2xl border border-white/10 p-4 space-y-3.5">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1.5">
                    <div class="h-5 w-32 rounded-md ssmf-skeleton"></div>
                    <div class="h-3.5 w-48 rounded-md ssmf-skeleton"></div>
                </div>
                <div class="h-6 w-24 rounded-full ssmf-skeleton"></div>
            </div>
            <div class="h-14 w-full rounded-xl ssmf-skeleton"></div>
            <div class="flex items-center justify-between gap-2 pt-1">
                <div class="h-3.5 w-36 rounded-md ssmf-skeleton"></div>
                <div class="h-9 w-28 rounded-xl ssmf-skeleton"></div>
            </div>
        </div>
    @elseif ($variant === 'quality-card')
        <div class="glass-solid rounded-2xl border border-white/10 p-4 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div class="space-y-1.5">
                    <div class="h-5 w-36 rounded-md ssmf-skeleton"></div>
                    <div class="h-3.5 w-52 rounded-md ssmf-skeleton"></div>
                </div>
                <div class="h-6 w-28 rounded-full ssmf-skeleton"></div>
            </div>
            <div class="grid gap-2.5 sm:grid-cols-2">
                <div class="h-11 rounded-xl ssmf-skeleton"></div>
                <div class="h-11 rounded-xl ssmf-skeleton"></div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-white/10">
                <div class="h-10 w-28 rounded-xl ssmf-skeleton"></div>
                <div class="h-10 w-36 rounded-xl ssmf-skeleton"></div>
            </div>
        </div>
    @else
        <div class="glass-solid rounded-glass p-5 sm:p-6 space-y-3">
            <div class="h-5 w-40 rounded-md ssmf-skeleton"></div>
            <div class="h-4 w-full rounded-md ssmf-skeleton"></div>
            <div class="h-4 w-5/6 rounded-md ssmf-skeleton"></div>
            <div class="h-4 w-2/3 rounded-md ssmf-skeleton"></div>
        </div>
    @endif
</div>

