@php
    $step1Done = $poMode === 'existente'
        ? ! empty($orden_compra_id)
        : (! empty($po_empresa_id) && ! empty($po_cliente_id) && trim((string) ($po_numero_interno ?? '')) !== '' && ! empty($po_fecha_compromiso));

    $isModelOnly = $tipo_pedido === 'modelo';
    $step2Done = ! empty($producto_id)
        && ! empty($material_id)
        && (int) ($cantidad ?: 0) >= 1
        && ($isModelOnly || (float) ($peso_unitario_kg ?: 0) > 0);

    $step3Done = $tipo_pago !== '' && is_numeric($monto_total) && (float) $monto_total > 0;
    $step4Done = in_array($tipo_pedido, ['fundicion', 'modelo'], true);
    $step5Done = in_array($flujo_entrada, ['con_modelo', 'sin_modelo'], true);
    $step6Done = $isModelOnly || ($requiere_maquinado !== null && $requiere_maquinado !== '');

    $flowSteps = [
        ['num' => 1, 'label' => 'Compra / OC', 'done' => $step1Done],
        ['num' => 2, 'label' => 'Producto', 'done' => $step2Done],
    ];
    if ($canViewFinancials ?? false) {
        $flowSteps[] = ['num' => 3, 'label' => 'Pago (opc.)', 'done' => $step3Done];
    }
    $flowSteps[] = ['num' => 4, 'label' => 'Tipo', 'done' => $step4Done];
    $flowSteps[] = ['num' => 5, 'label' => 'Modelo', 'done' => $step5Done];
    if (! $isModelOnly) {
        $flowSteps[] = ['num' => 6, 'label' => 'Maquinado', 'done' => $step6Done];
    }
@endphp

<div class="space-y-4 pt-5 border-t border-white/10">
    <div class="flex flex-col items-center justify-center gap-4">
        <div class="w-full flex flex-wrap items-center justify-center gap-2">
            @foreach ($flowSteps as $idx => $fStep)
                <div class="inline-flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition {{ $fStep['done'] ? 'border-ok/45 bg-ok/15 text-ok' : 'border-white/15 bg-ink-950/60 text-slate-400' }}">
                        @if ($fStep['done'])
                            <x-ui.icon name="state.approved" size="sm" />
                        @else
                            <span class="h-4 w-4 rounded-full border border-current/40 inline-flex items-center justify-center text-[10px]">{{ $fStep['num'] }}</span>
                        @endif
                        <span>{{ $fStep['label'] }}</span>
                    </span>
                    @if (! $loop->last)
                        <span class="hidden sm:inline-block h-0.5 w-5 rounded-full {{ $fStep['done'] ? 'bg-ok/60' : 'bg-white/15' }}"></span>
                    @endif
                </div>
            @endforeach
        </div>

        @if (! $canSubmit && ! empty($missingFields ?? []))
            <p class="text-xs text-meta text-center">
                Falta completar: <span class="text-slate-300">{{ implode(', ', $missingFields) }}</span>.
            </p>
        @endif

        <x-ui.btn
            variant="primary"
            size="lg"
            icon="action.save"
            wire:click="createOrder"
            wire:loading.attr="disabled"
            :disabled="! $canSubmit"
            class="w-full sm:w-auto min-w-65 px-10 py-3.5 text-base font-bold justify-center shadow-lg shadow-ember-500/20"
        >
            Crear pedido
        </x-ui.btn>
    </div>
</div>
