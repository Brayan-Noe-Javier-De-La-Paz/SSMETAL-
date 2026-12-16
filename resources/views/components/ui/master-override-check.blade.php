@props([
    'wireModel',
    'pendingLabel' => 'el paso previo',
])

<div {{ $attributes->twMerge('rounded-xl border border-ember-500/45 bg-ember-500/12 p-3 space-y-1.5') }}>
    <div class="flex items-center gap-2 text-xs font-semibold text-ember-400">
        <x-ui.icon name="action.confirm_override" size="sm" />
        <span>Autorización especial exclusiva Master (check obligatorio)</span>
    </div>
    <label class="flex items-start gap-2.5 text-xs text-slate-100 cursor-pointer select-none">
        <input
            type="checkbox"
            wire:model.live="{{ $wireModel }}"
            class="mt-0.5 rounded border-ember-400/60 bg-ink-950 text-ember-500 focus:ring-ember-500/50"
        />
        <span>
            Confirmo como <strong>Master</strong> validar este paso aunque <strong>{{ $pendingLabel }}</strong> aún esté pendiente (queda registrado en bitácora).
        </span>
    </label>
</div>

