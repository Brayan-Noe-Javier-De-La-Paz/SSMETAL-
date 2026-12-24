@props([
    'variant' => 'info',
    'title' => null,
    'icon' => null,
    'dismissible' => false,
    'autoDismiss' => null,
    'actionLabel' => null,
    'actionHref' => null,
])
{{-- Alerta unificada con borde semántico, icono automático, cierre opcional y auto-ocultado para notificaciones. --}}
@php
    $iconName = $icon ?? match ($variant) {
        'ok' => 'state.success',
        'warn' => 'state.warn',
        'bad' => 'state.error',
        'ember' => 'misc.tip',
        default => 'state.info',
    };
    $iconColor = match ($variant) {
        'ok' => 'text-ok',
        'warn' => 'text-warn',
        'bad' => 'text-bad',
        'ember' => 'text-ember-400',
        default => 'text-info',
    };
    $role = in_array($variant, ['bad', 'warn'], true) ? 'alert' : 'status';
    $autoMs = is_numeric($autoDismiss) ? max(1500, (int) $autoDismiss) : null;
    $interactive = $dismissible || $autoMs !== null;
@endphp
<div
    @if ($interactive)
        x-data="{
            shown: true,
            timer: null,
            start() {
                @if ($autoMs !== null)
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => { this.shown = false; }, {{ $autoMs }});
                @endif
            },
            pause() { clearTimeout(this.timer); }
        }"
        x-init="start()"
        x-on:mouseenter="pause()"
        x-on:mouseleave="start()"
        x-show="shown"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
    @endif
    role="{{ $role }}"
    {{ $attributes->twMerge(\App\Support\Ui\Presets::cls('alert.base', 'alert.' . $variant) . ($variant === 'bad' ? ' animate-shake-x' : '')) }}
>
    <x-ui.icon :name="$iconName" size="md" class="{{ $iconColor }} mt-0.5 shrink-0" />

    <div class="min-w-0 flex-1 space-y-1">
        @if ($title)
            <div class="font-semibold text-slate-50">{{ $title }}</div>
        @endif
        <div class="text-slate-200 leading-relaxed">{{ $slot }}</div>
        @if ($actionLabel && $actionHref)
            <div class="pt-1.5">
                <x-ui.btn size="sm" variant="secondary" icon="action.arrow_right" :href="$actionHref">
                    {{ $actionLabel }}
                </x-ui.btn>
            </div>
        @elseif (isset($action) && ! $action->isEmpty())
            <div class="pt-1.5">{{ $action }}</div>
        @endif
    </div>

    @if ($dismissible)
        <button
            type="button"
            x-on:click="shown = false"
            aria-label="Cerrar aviso"
            class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white/10 hover:text-slate-100 cursor-pointer"
        >
            <x-ui.icon name="action.close" size="sm" />
        </button>
    @endif
</div>

