@props([
    'variant' => 'panel',
    'count' => 4,
    'columns' => 5,
])
{{-- Esqueleto de carga fiel a la estructura real (sin spinners).
     variant: kpi|cards|table|tabs|form|backlog-board|quality-board|dimensional-form|order-form|engineering-card|floor-card|machining-card|quality-card|panel --}}
<div {{ $attributes->twMerge('w-full min-w-0')->merge(['aria-busy' => 'true', 'aria-live' => 'polite']) }} role="status">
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
    @elseif ($variant === 'quality-board')
        <div class="flex-1 min-h-0 flex flex-col gap-3">
            {{-- Barra de filtros de Control de calidad (5 chips) --}}
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                <div class="h-9 w-24 rounded-full ssmf-skeleton"></div>
                <div class="h-9 w-36 rounded-full ssmf-skeleton"></div>
                <div class="h-9 w-40 rounded-full ssmf-skeleton"></div>
                <div class="h-9 w-40 rounded-full ssmf-skeleton"></div>
                <div class="h-9 w-28 rounded-full ssmf-skeleton"></div>
            </div>

            {{-- 2 columnas PF y PM con contenedores de tarjetas y documentos --}}
            <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-2 gap-4">
                @for ($col = 0; $col < 2; $col++)
                    <section class="flex flex-col min-h-0 rounded-2xl border border-white/10 bg-white/2 p-3.5 gap-3">
                        <div class="shrink-0 space-y-1.5 border-b border-white/10 pb-2.5">
                            <div class="flex items-center gap-2">
                                <div class="h-5 {{ $col === 0 ? 'w-48' : 'w-52' }} rounded-md ssmf-skeleton"></div>
                                <div class="h-5 w-7 rounded-full ssmf-skeleton"></div>
                            </div>
                            <div class="h-3 w-72 max-w-full rounded ssmf-skeleton"></div>
                        </div>

                        <div class="glass-solid rounded-2xl border border-white/10 p-4 space-y-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="h-5 w-36 rounded-md ssmf-skeleton"></div>
                                    <div class="h-3 w-44 rounded ssmf-skeleton"></div>
                                    <div class="h-3.5 w-32 rounded ssmf-skeleton"></div>
                                </div>
                                <div class="flex flex-col items-end gap-1.5 shrink-0">
                                    <div class="h-6 w-24 rounded-full ssmf-skeleton"></div>
                                    <div class="h-5 w-32 rounded-full ssmf-skeleton"></div>
                                </div>
                            </div>

                            <div class="h-9 w-full rounded-xl ssmf-skeleton"></div>

                            <div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-2">
                                <div class="h-3 w-40 rounded ssmf-skeleton"></div>
                                @for ($doc = 0; $doc < 3; $doc++)
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-white/8 bg-ink-900/60 px-3 py-2.5">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <div class="h-5 w-20 rounded-full ssmf-skeleton shrink-0"></div>
                                            <div class="h-4 w-8 rounded ssmf-skeleton shrink-0"></div>
                                            <div class="h-3.5 w-44 max-w-full rounded ssmf-skeleton"></div>
                                        </div>
                                        <div class="h-8 w-16 rounded-lg ssmf-skeleton shrink-0"></div>
                                    </div>
                                @endfor
                            </div>

                            <div class="rounded-xl border border-white/10 bg-white/3 p-3 flex flex-wrap items-center justify-between gap-3">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <div class="h-3.5 w-44 rounded ssmf-skeleton"></div>
                                        <div class="h-5 w-20 rounded-full ssmf-skeleton"></div>
                                    </div>
                                    <div class="h-3 w-64 max-w-full rounded ssmf-skeleton"></div>
                                </div>
                                <div class="h-11 w-44 rounded-xl ssmf-skeleton shrink-0"></div>
                            </div>
                        </div>
                    </section>
                @endfor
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
    @elseif ($variant === 'dimensional-form')
        <div class="glass-solid rounded-2xl border border-white/10 p-5 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-white/10 pb-4">
                <div class="space-y-2 min-w-0">
                    <div class="flex items-center gap-2">
                        <div class="h-8 w-32 rounded-xl ssmf-skeleton"></div>
                        <div class="h-6 w-28 rounded-full ssmf-skeleton"></div>
                    </div>
                    <div class="h-6 w-72 max-w-full rounded-md ssmf-skeleton"></div>
                    <div class="h-3.5 w-60 max-w-full rounded-md ssmf-skeleton"></div>
                </div>
                <div class="flex gap-2">
                    <div class="h-11 w-32 rounded-xl ssmf-skeleton"></div>
                    <div class="h-11 w-40 rounded-xl ssmf-skeleton"></div>
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @for ($i = 0; $i < 8; $i++)
                    <div class="space-y-1.5">
                        <div class="h-3 w-20 rounded ssmf-skeleton"></div>
                        <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                    </div>
                @endfor
            </div>
            <div class="rounded-xl border border-white/10 p-3 space-y-2.5">
                @for ($r = 0; $r < 4; $r++)
                    <div class="grid grid-cols-6 gap-2">
                        @for ($c = 0; $c < 6; $c++)
                            <div class="h-9 rounded-lg ssmf-skeleton"></div>
                        @endfor
                    </div>
                @endfor
            </div>
        </div>
    @elseif ($variant === 'backlog-board')
        <div class="w-full space-y-4">
            {{-- 4 KPIs compactos 1:1 --}}
            <div class="grid gap-3 grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))]">
                @for ($i = 0; $i < 4; $i++)
                    <div class="glass-solid rounded-glass flex min-w-0 flex-col gap-2 p-4">
                        <div class="flex items-center gap-2">
                            <div class="size-4 rounded-md ssmf-skeleton shrink-0"></div>
                            <div class="h-3 w-28 rounded-md ssmf-skeleton"></div>
                        </div>
                        <div class="h-8 w-20 rounded-lg ssmf-skeleton"></div>
                        <div class="h-3 w-36 max-w-full rounded-md ssmf-skeleton"></div>
                    </div>
                @endfor
            </div>

            {{-- Bloque empresa + tabla de 6 columnas 1:1 --}}
            <div class="space-y-3">
                <div class="flex items-center gap-2.5 px-1">
                    <div class="h-9 w-9 rounded-xl ssmf-skeleton shrink-0"></div>
                    <div class="space-y-1.5 min-w-0">
                        <div class="h-5 w-48 max-w-full rounded-md ssmf-skeleton"></div>
                        <div class="h-3 w-40 max-w-full rounded-md ssmf-skeleton"></div>
                    </div>
                </div>

                <div class="w-full overflow-hidden rounded-glass border border-white/10 bg-ink-800">
                    <div class="grid grid-cols-6 items-center gap-4 border-b border-white/10 bg-ink-900 px-3.5 py-2.5">
                        <div class="h-3 w-20 rounded ssmf-skeleton"></div>
                        <div class="h-3 w-28 rounded ssmf-skeleton"></div>
                        <div class="h-3 w-28 rounded ssmf-skeleton"></div>
                        <div class="h-3 w-24 rounded ssmf-skeleton"></div>
                        <div class="h-3 w-16 rounded ssmf-skeleton justify-self-end"></div>
                        <div class="h-3 w-16 rounded ssmf-skeleton justify-self-end"></div>
                    </div>
                    <div class="divide-y divide-white/5">
                        @for ($r = 0; $r < $count; $r++)
                            <div class="grid grid-cols-6 items-center gap-4 px-3.5 py-3">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="h-4 w-32 max-w-full rounded ssmf-skeleton"></div>
                                    <div class="flex items-center gap-1.5">
                                        <div class="h-3 w-20 rounded ssmf-skeleton"></div>
                                        <div class="h-4 w-7 rounded-full ssmf-skeleton"></div>
                                    </div>
                                </div>
                                <div class="space-y-1.5 min-w-0">
                                    <div class="h-4 w-36 max-w-full rounded ssmf-skeleton"></div>
                                    <div class="h-3 w-44 max-w-full rounded ssmf-skeleton"></div>
                                </div>
                                <div class="space-y-1.5 min-w-0">
                                    <div class="h-3 w-24 rounded ssmf-skeleton"></div>
                                    <div class="flex items-center gap-1.5">
                                        <div class="size-7 rounded-lg ssmf-skeleton"></div>
                                        <div class="size-7 rounded-lg ssmf-skeleton"></div>
                                        <div class="size-7 rounded-lg ssmf-skeleton"></div>
                                        <div class="size-7 rounded-lg ssmf-skeleton"></div>
                                    </div>
                                </div>
                                <div class="space-y-1.5 min-w-0">
                                    <div class="h-5 w-32 max-w-full rounded-full ssmf-skeleton"></div>
                                    <div class="h-3 w-24 rounded ssmf-skeleton"></div>
                                </div>
                                <div class="space-y-1.5 justify-self-end text-right">
                                    <div class="h-4 w-14 rounded ssmf-skeleton ml-auto"></div>
                                    <div class="h-3 w-16 rounded ssmf-skeleton ml-auto"></div>
                                    <div class="h-2 w-20 rounded-full ssmf-skeleton ml-auto"></div>
                                </div>
                                <div class="flex items-center justify-end gap-1.5">
                                    <div class="h-9 w-20 rounded-xl ssmf-skeleton"></div>
                                    <div class="h-5 w-9 rounded-full ssmf-skeleton"></div>
                                    <div class="size-9 rounded-xl ssmf-skeleton"></div>
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>
    @elseif ($variant === 'form')
        <div class="w-full space-y-4">
            <div class="grid gap-3.5 sm:grid-cols-2">
                @for ($i = 0; $i < $count; $i++)
                    <div class="space-y-1.5">
                        <div class="h-3 w-28 rounded ssmf-skeleton"></div>
                        <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                    </div>
                @endfor
            </div>
            <div class="space-y-1.5">
                <div class="h-3 w-36 rounded ssmf-skeleton"></div>
                <div class="h-24 w-full rounded-xl ssmf-skeleton"></div>
            </div>
        </div>
    @elseif ($variant === 'order-form')
        <div class="glass-solid rounded-2xl border border-white/10 p-5 sm:p-6 space-y-6">
            <div class="h-6 w-64 max-w-full rounded-md ssmf-skeleton"></div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @for ($i = 0; $i < 6; $i++)
                    <div class="space-y-2">
                        <div class="h-3 w-24 rounded-md ssmf-skeleton"></div>
                        <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                    </div>
                @endfor
            </div>
            <div class="border-t border-white/10 pt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @for ($i = 0; $i < 3; $i++)
                    <div class="space-y-2">
                        <div class="h-3 w-28 rounded-md ssmf-skeleton"></div>
                        <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                    </div>
                @endfor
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

