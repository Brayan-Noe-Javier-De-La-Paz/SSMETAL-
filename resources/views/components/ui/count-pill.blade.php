@props([
    'value' => 0,
    'variant' => 'neutral',
])
@php
    $tone = match ($variant) {
        'ember' => 'bg-ember-500/20 text-ember-200',
        'active' => 'bg-ink-950/30 text-slate-50',
        default => 'bg-white/10 text-slate-200',
    };
@endphp
<span {{ $attributes->twMerge("inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums shrink-0 {$tone}") }}>
    {{ $value }}
</span>

