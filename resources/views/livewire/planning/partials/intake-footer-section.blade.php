@php
    use App\Support\Format;

    $qtyInt = (int) ($cantidad ?: 0);
    $unitKgFloat = (float) ($peso_unitario_kg ?: 0);
    $totalCalculatedKg = $qtyInt * $unitKgFloat;
    $grossEstimatedKg = round($totalCalculatedKg * 1.38, 1);
@endphp

<div class="space-y-4 pt-3 border-t border-white/10">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-slate-300 num">
            <div class="inline-flex items-center gap-2">
                <x-ui.icon name="field.weight" size="md" class="text-ember-400" />
                <span>Peso total calculado: <strong class="text-ember-400">{{ Format::kg($totalCalculatedKg, 1) }}</strong></span>
                <span class="text-meta inline-flex items-center gap-1.5">
                    (<x-ui.icon name="field.quantity" size="sm" /> {{ $qtyInt }} pzas)
                </span>
            </div>
            @if ($tipo_pedido === 'fundicion')
                <div class="text-xs text-slate-400">
                    Peso bruto est. c/ alimentación (+38%): <span class="text-slate-300">{{ Format::kg($grossEstimatedKg, 1) }}</span>
                </div>
            @endif
        </div>

        <div class="flex flex-col items-end gap-1.5">
            <x-ui.btn
                variant="primary"
                icon="action.save"
                wire:click="createOrder"
                wire:loading.attr="disabled"
                :disabled="! $canSubmit"
            >
                Crear pedido
            </x-ui.btn>
            @if (! $canSubmit && $missingFields !== [])
                <p class="text-xs text-slate-400 text-right">
                    Falta completar: {{ implode(', ', array_slice($missingFields, 0, 4)) }}{{ count($missingFields) > 4 ? '…' : '' }}
                </p>
            @endif
        </div>
    </div>
</div>
