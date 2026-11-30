@props(['value', 'label' => null])
{{-- Barra de avance 0–100 (OT, capacidad de horno). Accesible: role="progressbar". --}}
@php
    $percent = max(0, min(100, (int) $value));
@endphp
<div {{ $attributes->twMerge('min-w-0') }}>
    <div class="{{ \App\Support\Ui\Presets::get('progress.track') }}" role="progressbar" aria-valuemin="0"
        aria-valuemax="100" aria-valuenow="{{ $percent }}"
        @if ($label) aria-label="{{ $label }}" @endif>
        <div class="{{ \App\Support\Ui\Presets::get('progress.bar') }}" @style(["width: {$percent}%"])></div>
    </div>
</div>
