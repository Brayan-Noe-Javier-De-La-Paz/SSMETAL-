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
            'container' => '@container/page w-full min-w-0 space-y-5 px-4 pb-6 sm:px-6 lg:space-y-6 lg:px-8',
            'header' => 'flex flex-col gap-4 py-2 sm:flex-row sm:items-center sm:justify-between',
            'eyebrow' => 'text-label text-ember-400',
            'title' => 'truncate text-h1',
            'subtitle' => 'text-body text-slate-300',
            'actions' => 'flex flex-wrap items-center gap-3',
        ],
        'card' => [
            'base' => 'relative min-w-0 text-slate-100',
            'flat' => 'glass-1',
            'raised' => 'glass-2',
            'modal' => 'glass-modal',
            'accent' => 'glass-2 border-ember-500/40 shadow-glow',
            'solid' => 'glass-solid rounded-glass',
            'interactive' => 'surface-interactive hover:border-white/20 hover:bg-white/8',
            'pad' => 'p-5 sm:p-6',
            'title' => 'mb-4 flex min-w-0 items-center gap-2.5 text-h3',
        ],
        'btn' => [
            'base' => 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl font-medium whitespace-nowrap select-none cursor-pointer transition duration-150 ease-out active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400 disabled:pointer-events-none disabled:opacity-45 disabled:shadow-none disabled:saturate-50 motion-reduce:transition-none motion-reduce:active:scale-100 motion-reduce:animate-none floor:min-h-12',
            'primary' => 'ssmf-btn-confirm bg-linear-135 from-ember-600 to-fire-700 text-slate-50 font-semibold shadow-glow hover:from-ember-500 hover:to-fire-600 active:brightness-95',
            'secondary' => 'border border-ember-500/75 bg-transparent text-ember-400 font-semibold hover:bg-ember-500/12 hover:border-ember-400 hover:text-ember-300 active:brightness-95',
            'quick' => 'border border-ember-400/75 bg-transparent text-ember-400 font-semibold hover:border-ember-400 hover:bg-ember-500/15 hover:text-ember-300 active:brightness-95',
            'ghost' => 'ssmf-btn-cancel border border-white/15 bg-white/6 text-slate-200 hover:border-bad/60 hover:bg-bad/18 hover:text-bad active:brightness-95',
            'danger' => 'ssmf-btn-danger border border-bad/45 bg-bad/15 text-bad hover:bg-bad/25 hover:border-bad/75',
            'danger-solid' => 'ssmf-btn-danger bg-linear-135 from-red-600 to-red-700 text-slate-50 font-semibold shadow-lg shadow-bad/30 hover:from-red-500 hover:to-red-600 active:brightness-95',
            'sm' => 'px-3 text-sm',
            'md' => 'px-4 text-sm',
            'lg' => 'min-h-12 px-6 text-base floor:min-h-13',
            'icon' => 'size-11 p-0 floor:size-12',
        ],
        'badge' => [
            'base' => 'inline-flex max-w-full items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs leading-[1.2] font-semibold whitespace-nowrap',
            'ok' => 'badge-ok',
            'warn' => 'badge-warn',
            'ember' => 'badge-ember',
            'bad' => 'badge-bad',
            'info' => 'badge-info',
            'neutral' => 'border-white/15 bg-white/10 text-slate-200 font-semibold',
        ],
        'chip' => [
            'base' => 'inline-flex min-h-11 items-center justify-center rounded-xl border px-4 text-sm font-medium cursor-pointer transition duration-150 ease-out active:scale-[0.98] motion-reduce:transition-none motion-reduce:active:scale-100',
            'active' => 'border-ember-400/50 bg-ember-500/15 text-ember-400',
            'inactive' => 'border-white/10 bg-white/5 text-slate-300 hover:border-white/20 hover:text-slate-50',
            'count' => 'ml-1.5 inline-flex items-center justify-center rounded-full bg-white/10 px-1.5 py-0.5 text-xs font-semibold tabular-nums',
        ],
        'alert' => [
            'base' => 'relative flex min-w-0 items-start gap-3 rounded-glass border px-4 py-3.5 text-sm shadow-glass animate-fade-up',
            'ok' => 'border-ok/35 bg-ok/10 text-slate-100',
            'warn' => 'border-warn/35 bg-warn/10 text-slate-100',
            'bad' => 'border-bad/35 bg-bad/12 text-slate-100',
            'info' => 'border-info/35 bg-info/10 text-slate-100',
            'ember' => 'border-ember-500/35 bg-ember-500/10 text-slate-100',
        ],
        'help' => [
            'trigger' => 'inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-white/10 bg-white/5 px-3 text-xs font-medium text-slate-300 transition hover:border-ember-400/40 hover:bg-ember-500/10 hover:text-ember-400 cursor-pointer',
            'panel' => 'glass-1 border-ember-500/25 p-4 text-sm text-slate-200 space-y-2',
        ],
        'field' => [
            'label' => 'mb-1.5 block text-label',
            'control' => 'block min-h-11 w-full rounded-xl border border-white/15 bg-ink-950/70 px-3.5 text-base text-slate-100 placeholder:text-slate-500 focus:border-ember-400 focus:outline-none focus:ring-2 focus:ring-ember-400/25 disabled:opacity-60 floor:min-h-13',
            'textarea' => 'min-h-28 resize-y py-2.5',
            'invalid' => 'border-bad/80 ring-1 ring-bad/30',
            'error' => 'mt-1.5 flex items-center gap-1 text-xs font-medium text-bad',
            'help' => 'mt-1 text-meta',
        ],
        // El contenedor estiliza <thead>, <th>, <td> y filas: en las vistas se escribe HTML plano.
        // Marcadores: class="num" (cifra a la derecha) · class="sticky-col" (primera columna fija).
        'table' => [
            'wrapper' => '@container/table w-full max-w-full min-w-0 overflow-x-auto rounded-2xl border border-ember-500/25 bg-ink-900/80 shadow-lg shadow-black/25 '
                .'[&_table]:w-full [&_table]:border-collapse [&_table]:text-left [&_table]:text-sm [&_table]:leading-[1.5] [&_table]:text-slate-100 '
                .'[&_th]:sticky [&_th]:top-0 [&_th]:z-20 [&_th]:whitespace-nowrap [&_th]:bg-ink-900 [&_th]:bg-linear-to-b [&_th]:from-ember-500/22 [&_th]:to-ember-600/12 [&_th]:text-xs [&_th]:font-bold [&_th]:leading-[1.2] [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-ember-200 [&_th]:border-b-2 [&_th]:border-ember-500/45 [&_th]:border-r [&_th]:border-white/10 [&_th:last-child]:border-r-0 '
                .'[&_td]:align-middle [&_td]:border-r [&_td]:border-white/6 [&_td:last-child]:border-r-0 '
                .'[&_tbody]:divide-y [&_tbody]:divide-white/8 '
                .'[&_tbody_tr:nth-child(even)]:bg-white/2.5 '
                .'[&_tbody_tr]:transition-colors [&_tbody_tr]:duration-150 [&_tbody_tr]:hover:bg-ember-500/8 '
                .'[&_.num]:whitespace-nowrap [&_.num]:text-right [&_.num]:tabular-nums '
                .'[&_.sticky-col]:sticky [&_.sticky-col]:left-0 [&_thead_.sticky-col]:z-30 [&_tbody_.sticky-col]:z-10 [&_tbody_.sticky-col]:bg-ink-900 [&_tbody_tr:nth-child(even)_.sticky-col]:bg-ink-800 [&_tbody_.sticky-col]:border-r [&_tbody_.sticky-col]:border-white/10 [&_tbody_tr:hover_.sticky-col]:bg-ink-700',
            'padded' => '[&_th]:px-3.5 [&_th]:py-3 [&_td]:px-3.5 [&_td]:py-3',
            'compact' => '[&_th]:px-2.5 [&_th]:py-2.5 [&_td]:px-2.5 [&_td]:py-2.5 @[1200px]/table:[&_th]:px-3.5 @[1200px]/table:[&_td]:px-3.5 @[1200px]/table:[&_td]:py-3',
            'cards' => 'grid gap-4',
        ],
        'kpi' => [
            'wrapper' => 'glass-2 flex min-w-0 flex-col gap-2.5 p-5 sm:p-6',
            'label' => 'flex min-w-0 items-center gap-2 text-label',
            'value' => 'text-kpi',
            'hint' => 'text-meta',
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
        'modal' => [
            'backdrop' => 'fixed inset-0 z-50 flex items-center justify-center bg-ink-950/75 p-4 backdrop-blur-xs overscroll-contain',
            'panel' => 'glass-modal flex max-h-[90dvh] w-full max-w-3xl min-w-0 flex-col overflow-hidden text-slate-100',
            'header' => 'flex shrink-0 items-start justify-between gap-3 border-b border-white/10 px-6 py-4 sm:px-7',
            'body' => 'min-h-0 flex-1 overflow-y-auto overscroll-contain px-6 py-5 sm:px-7',
            'footer' => 'flex shrink-0 flex-col-reverse gap-2 border-t border-white/10 px-6 py-4 sm:flex-row sm:justify-end sm:px-7',
        ],
        'drawer' => [
            'backdrop' => 'fixed inset-0 z-50 flex justify-end bg-ink-950/75 backdrop-blur-xs overscroll-contain',
            'panel' => 'glass-modal ml-auto flex h-dvh w-full min-w-0 flex-col rounded-none text-slate-100 sm:w-112 sm:rounded-l-glass lg:w-136',
            'header' => 'flex shrink-0 items-start justify-between gap-3 border-b border-white/10 px-5 py-4',
            'body' => 'min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-4',
            'footer' => 'flex shrink-0 flex-col-reverse gap-2 border-t border-white/10 px-5 py-4 sm:flex-row sm:justify-end',
        ],
        'tabs' => [
            'list' => 'flex flex-wrap items-center gap-1.5 rounded-glass border border-white/10 bg-ink-900/70 p-1.5',
            'tab' => 'inline-flex min-h-11 items-center gap-2 rounded-xl px-4 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400 motion-reduce:transition-none floor:min-h-12 cursor-pointer',
            'active' => 'bg-ember-500/15 text-ember-400 border border-ember-400/40',
            'inactive' => 'text-slate-300 border border-transparent hover:bg-white/5 hover:text-slate-100',
        ],
        'checklist' => [
            'list' => 'grid gap-2',
            'item' => 'glass-solid flex min-w-0 items-start gap-3 rounded-xl px-4 py-3',
            'done' => 'border-ok/25',
            'active' => 'border-ember-400/40',
            'pending' => 'border-white/10',
            'skipped' => 'border-white/5 opacity-60',
            'step_num' => 'inline-flex size-7 shrink-0 items-center justify-center rounded-full border border-white/15 bg-ink-900 text-meta font-semibold tabular-nums text-slate-200',
        ],
        'toast' => [
            'container' => 'pointer-events-none fixed bottom-4 right-4 z-50 flex w-[min(100%-2rem,24rem)] flex-col gap-2',
            'item' => 'ssmf-toast pointer-events-auto flex items-start gap-3 p-4 text-body font-semibold text-slate-50',
        ],
        'pagination' => [
            'nav' => 'glass-1 flex flex-col gap-2 px-3.5 py-2 sm:flex-row sm:items-center sm:justify-between',
            'summary' => 'text-xs text-slate-300',
            'list' => 'flex flex-wrap items-center gap-1',
            'btn' => 'inline-flex min-h-9 min-w-9 items-center justify-center gap-1 rounded-lg border border-white/10 bg-white/5 px-2.5 text-xs font-medium text-slate-200 transition-colors duration-150 hover:border-white/20 hover:bg-white/10 hover:text-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400 cursor-pointer num floor:min-h-11 floor:min-w-11',
            'active' => 'inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border border-ember-400/50 bg-ember-500/20 px-2.5 text-xs font-semibold text-ember-400 num floor:min-h-11 floor:min-w-11',
            'disabled' => 'inline-flex min-h-9 min-w-9 items-center justify-center gap-1 rounded-lg border border-white/5 bg-white/3 px-2.5 text-xs font-medium text-slate-500 cursor-not-allowed num floor:min-h-11 floor:min-w-11',
            'dots' => 'inline-flex min-h-9 min-w-6 items-center justify-center px-1 text-xs text-slate-400 select-none',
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
