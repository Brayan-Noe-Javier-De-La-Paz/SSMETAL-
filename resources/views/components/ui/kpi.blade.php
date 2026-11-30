@props(['label', 'value', 'icon' => null, 'hint' => null, 'trend' => null])
{{-- Tarjeta de indicador (KPI). trend: up|down|null (solo decorativo; el valor real va en $hint). --}}
<div {{ $attributes->twMerge(\App\Support\Ui\Presets::get('kpi.wrapper')) }}>
    <div class="{{ \App\Support\Ui\Presets::get('kpi.label') }}">
        @if ($icon)
            <x-ui.icon :name="$icon" size="md" class="text-ember-400" />
        @endif
        <span class="min-w-0 truncate">{{ $label }}</span>
        @if ($trend)
            <x-ui.icon :name="'kpi.trend_' . $trend" size="sm" @class([
                'ml-auto',
                'text-ok' => $trend === 'up',
                'text-bad' => $trend === 'down',
            ]) />
        @endif
    </div>
    <div class="{{ \App\Support\Ui\Presets::get('kpi.value') }}">{{ $value }}</div>
    @if ($hint)
        <div class="{{ \App\Support\Ui\Presets::get('kpi.hint') }}">{{ $hint }}</div>
    @endif
</div>
