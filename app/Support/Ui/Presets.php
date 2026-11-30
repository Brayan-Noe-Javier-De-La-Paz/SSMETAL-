<?php

namespace App\Support\Ui;

use InvalidArgumentException;

/**
 * Presets de Tailwind: ÚNICA fuente de clases compartidas (tarjetas, botones, tablas, campos...).
 * Los componentes x-ui.* los consumen; las vistas NO repiten estas cadenas.
 *
 * Para que Tailwind las detecte, resources/css/app.css incluye: @source "../../app/Support";
 * Cambiar un radio, una sombra o un tamaño aquí actualiza todo el sistema.
 */
final class Presets
{
    private const MAP = [
        'page' => [
            'container' => 'mx-auto w-full max-w-480 min-w-0 px-4 pb-24 sm:px-6 lg:px-8',
            'header' => 'flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between',
            'eyebrow' => 'text-xs font-semibold uppercase tracking-[.18em] text-ember-400',
            'title' => 'truncate text-xl font-semibold text-slate-50 sm:text-2xl lg:text-3xl',
            'subtitle' => 'text-sm text-slate-300 md:text-base',
            'actions' => 'flex flex-wrap items-center gap-2',
        ],
        'card' => [
            'base' => 'relative min-w-0 text-slate-100',
            'flat' => 'glass-1',
            'raised' => 'glass-2',
            'accent' => 'glass-2 border-ember-500/40 shadow-glow',
            'solid' => 'glass-solid rounded-glass',
            'pad' => 'p-4 sm:p-5 lg:p-6',
            'title' => 'mb-3 flex min-w-0 items-center gap-2 text-sm font-semibold text-slate-100',
        ],
        'btn' => [
            'base' => 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl font-medium whitespace-nowrap select-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400 disabled:pointer-events-none disabled:opacity-60 motion-reduce:transition-none floor:min-h-12',
            'primary' => 'bg-linear-to-b from-ember-500 to-fire-600 text-white shadow-glow hover:brightness-110 active:brightness-95',
            'ghost' => 'glass-1 text-slate-100 hover:bg-white/10',
            'danger' => 'border border-bad/30 bg-bad/15 text-bad hover:bg-bad/25',
            'sm' => 'px-3 text-sm',
            'md' => 'px-4 text-sm',
            'lg' => 'px-5 text-base',
            'icon' => 'size-11 p-0 floor:size-12',
        ],
        'badge' => [
            'base' => 'inline-flex max-w-full items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
            'ok' => 'border-ok/30 bg-ok/15 text-ok',
            'warn' => 'border-warn/30 bg-warn/15 text-warn',
            'bad' => 'border-bad/30 bg-bad/15 text-bad',
            'info' => 'border-info/30 bg-info/15 text-info',
            'neutral' => 'border-white/15 bg-white/10 text-slate-200',
        ],
        'chip' => [
            'base' => 'inline-flex min-h-11 items-center justify-center rounded-xl border px-4 text-sm font-medium transition motion-reduce:transition-none',
            'active' => 'border-ember-400/50 bg-ember-500/15 text-ember-400',
            'inactive' => 'border-white/10 bg-white/5 text-slate-300 hover:border-white/20 hover:text-slate-50',
        ],
        'field' => [
            'label' => 'mb-1.5 block text-sm font-medium text-slate-200',
            'control' => 'block min-h-11 w-full rounded-xl border border-white/15 bg-ink-950/70 px-3.5 text-base text-slate-100 placeholder:text-slate-500 focus:border-ember-400 focus:outline-none focus:ring-2 focus:ring-ember-400/25 disabled:opacity-60 floor:min-h-13',
            'textarea' => 'min-h-28 resize-y py-2.5',
            'invalid' => 'border-bad/60',
            'error' => 'mt-1.5 flex items-center gap-1 text-xs font-medium text-bad',
            'help' => 'mt-1 text-xs text-slate-400',
        ],
        // El contenedor estiliza <thead>, <th>, <td> y filas: en las vistas se escribe HTML plano.
        // Marcadores: class="num" (cifra a la derecha) · class="sticky-col" (primera columna fija).
        'table' => [
            'wrapper' => 'w-full max-w-full overflow-x-auto rounded-glass border border-white/10 bg-ink-800/80 '
                .'[&_table]:w-full [&_table]:border-collapse [&_table]:text-left [&_table]:text-sm [&_table]:text-slate-200 '
                .'[&_thead]:sticky [&_thead]:top-0 [&_thead]:z-10 [&_thead]:bg-ink-900 [&_thead]:text-xs [&_thead]:uppercase [&_thead]:tracking-wider [&_thead]:text-slate-300 '
                .'[&_th]:whitespace-nowrap [&_th]:px-4 [&_th]:py-3 [&_th]:font-medium '
                .'[&_td]:px-4 [&_td]:py-3 [&_td]:align-middle '
                .'[&_tbody]:divide-y [&_tbody]:divide-white/5 '
                .'[&_tbody_tr]:transition-colors [&_tbody_tr]:hover:bg-white/5 '
                .'[&_.num]:whitespace-nowrap [&_.num]:text-right [&_.num]:tabular-nums '
                .'[&_.sticky-col]:sticky [&_.sticky-col]:left-0 [&_.sticky-col]:bg-ink-800',
            'cards' => 'grid gap-3',
        ],
        'kpi' => [
            'wrapper' => 'glass-2 flex min-w-0 flex-col gap-2 p-4 sm:p-5',
            'label' => 'flex min-w-0 items-center gap-2 text-xs uppercase tracking-wider text-slate-400',
            'value' => 'text-2xl font-semibold tabular-nums text-slate-50 sm:text-3xl',
            'hint' => 'text-xs text-slate-400',
        ],
        'empty' => [
            'wrapper' => 'flex flex-col items-center justify-center gap-3 px-4 py-12 text-center text-slate-400',
            'title' => 'text-base font-medium text-slate-200',
        ],
        'progress' => [
            'track' => 'h-2 w-full overflow-hidden rounded-full bg-white/10',
            'bar' => 'h-full rounded-full bg-linear-to-r from-ember-500 to-fire-600 shadow-glow transition-[width] motion-reduce:transition-none',
        ],
        'icon' => [
            'sm' => 'size-4 shrink-0',
            'md' => 'size-5 shrink-0',
            'lg' => 'size-6 shrink-0',
            'xl' => 'size-8 shrink-0',
        ],
    ];

    /** Una clave: 'btn.primary'. Falla si no existe (un typo no debe pasar en silencio). */
    public static function get(string $key): string
    {
        [$group, $name] = array_pad(explode('.', $key, 2), 2, '');

        return self::MAP[$group][$name]
            ?? throw new InvalidArgumentException("Preset desconocido: {$key}");
    }

    /** Varias claves unidas: Presets::cls('btn.base', 'btn.primary', 'btn.md'). */
    public static function cls(string ...$keys): string
    {
        return implode(' ', array_map(self::get(...), $keys));
    }

    /** @return array<string, array<string, string>> Para pruebas y la página /ui. */
    public static function all(): array
    {
        return self::MAP;
    }
}
