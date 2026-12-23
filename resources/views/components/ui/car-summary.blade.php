@props([
    'motivo' => null,
    'accion' => null,
    'compact' => false,
])
@php
    $data = \App\Support\CarDetailFormatter::parse($motivo, $accion);
    $metaItems = array_filter([
        'Severidad' => $data['severidad'],
        'Detectado en' => $data['detectado_en'],
        'Disposición' => $data['disposicion'],
        'Ref. F-CCL-RDM' => $data['ref_ccl_rdm'],
    ], static fn (string $v): bool => $v !== '');
    $valueSize = $compact ? 'text-xs' : 'text-body';
@endphp

<div {{ $attributes->twMerge($compact ? 'space-y-2' : 'space-y-3') }}>
    @if ($metaItems !== [])
        <dl class="grid gap-2.5 {{ $compact ? 'grid-cols-2' : 'grid-cols-2 sm:grid-cols-4' }}">
            @foreach ($metaItems as $label => $value)
                <div class="rounded-lg border border-white/8 bg-white/3 px-3 py-2 min-w-0">
                    <dt class="text-label truncate">{{ $label }}</dt>
                    <dd class="mt-1 {{ $valueSize }} font-semibold truncate {{ $label === 'Severidad' ? 'text-bad' : ($label === 'Ref. F-CCL-RDM' ? 'font-mono text-ember-300' : 'text-slate-100') }}" title="{{ $value }}">
                        {{ $value }}
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif

    @if ($data['motivo'] !== '')
        <div class="rounded-lg border border-bad/25 bg-bad/6 px-3.5 py-2.5 space-y-1">
            <div class="text-label text-bad">Motivo técnico del rechazo</div>
            <p class="{{ $valueSize }} text-slate-100 leading-relaxed whitespace-pre-line">{{ $data['motivo'] }}</p>
        </div>
    @endif

    @if ($data['contencion'] !== '' || $data['causa_raiz'] !== '')
        <div class="grid grid-cols-1 {{ ($data['contencion'] !== '' && $data['causa_raiz'] !== '') ? 'sm:grid-cols-2' : '' }} gap-2.5">
            @if ($data['contencion'] !== '')
                <div class="rounded-lg border border-white/10 bg-white/3 px-3.5 py-2.5 space-y-1 min-w-0">
                    <div class="text-label">Contención inmediata</div>
                    <p class="{{ $valueSize }} text-slate-100 leading-relaxed">{{ $data['contencion'] }}</p>
                </div>
            @endif
            @if ($data['causa_raiz'] !== '')
                <div class="rounded-lg border border-white/10 bg-white/3 px-3.5 py-2.5 space-y-1 min-w-0">
                    <div class="text-label">Causa raíz preliminar</div>
                    <p class="{{ $valueSize }} text-slate-100 leading-relaxed">{{ $data['causa_raiz'] }}</p>
                </div>
            @endif
        </div>
    @endif

    @if ($data['accion'] !== '' || $data['fecha_compromiso'] !== '')
        <div class="rounded-lg border border-ember-500/25 bg-ember-500/6 px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2.5">
            <div class="space-y-1 min-w-0">
                <div class="text-label text-ember-300">Acción correctiva requerida</div>
                <p class="{{ $valueSize }} text-slate-100 leading-relaxed whitespace-pre-line">{{ $data['accion'] ?: '—' }}</p>
            </div>
            @if ($data['fecha_compromiso'] !== '')
                <div class="shrink-0 sm:text-right">
                    <div class="text-label">Compromiso</div>
                    <div class="mt-1 {{ $valueSize }} font-semibold text-ember-300 tabular-nums whitespace-nowrap">{{ $data['fecha_compromiso'] }}</div>
                </div>
            @endif
        </div>
    @endif
</div>
