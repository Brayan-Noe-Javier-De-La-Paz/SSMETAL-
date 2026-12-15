@php
    use App\Support\Format;
    use Carbon\CarbonImmutable;

    $hasPaymentType = $tipo_pago !== '';
    $isCredit = str_starts_with($tipo_pago, 'credito_');
    $totalVal = is_numeric($monto_total) ? round((float) $monto_total, 2) : null;
    $depositVal = match ($tipo_pago) {
        '' => null,
        'contado' => $totalVal,
        'sin_anticipo' => 0.0,
        default => is_numeric($monto_anticipo) ? round((float) $monto_anticipo, 2) : 0.0,
    };
    $balanceVal = $hasPaymentType && $totalVal !== null
        ? round(max(0, $totalVal - ($depositVal ?? 0.0)), 2)
        : null;
    $overpaid = $hasPaymentType && $totalVal !== null && $depositVal !== null && $depositVal > $totalVal;

    $needsDepositInput = $tipo_pago === 'anticipo' || $isCredit;
    $needsDueDate = $tipo_pago === 'sin_anticipo'
        || $isCredit
        || ($tipo_pago === 'anticipo' && ($balanceVal === null || $balanceVal > 0));

    $depositPlaceholder = match (true) {
        ! $hasPaymentType => 'Selecciona tipo de pago',
        $tipo_pago === 'contado' => 'Liquidado al 100 %',
        $tipo_pago === 'sin_anticipo' => 'No aplica (sin anticipo)',
        $isCredit => '0.00 (opcional)',
        default => 'Ej. 12500.00',
    };

    $dueDateHelp = match (true) {
        ! $hasPaymentType => 'Disponible para pagos con saldo pendiente o crédito.',
        $tipo_pago === 'contado' => 'No aplica: el pedido se liquida de contado.',
        $isCredit => 'Calculada automáticamente según los días de crédito; puedes ajustarla.',
        $tipo_pago === 'anticipo' && $balanceVal !== null && $balanceVal <= 0 => 'No aplica: el anticipo cubre el 100 % del pedido.',
        default => 'Recordatorio interno exclusivo para Ventas (nunca se envía correo al cliente).',
    };

    $dueRelative = null;
    if ($fecha_proximo_pago !== '') {
        try {
            $diff = (int) round(today()->diffInDays(CarbonImmutable::parse($fecha_proximo_pago)->startOfDay(), false));
            $dueRelative = match (true) {
                $diff === 0 => 'hoy',
                $diff === 1 => 'mañana',
                $diff > 1 => "en {$diff} días",
                default => 'hace '.abs($diff).' días',
            };
        } catch (\Throwable) {
            $dueRelative = null;
        }
    }
@endphp

<div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                <x-ui.icon name="nav.purchases" size="md" />
            </span>
            <div>
                <div class="text-section text-ember-400">3. Condiciones y monto de pago</div>
                <p class="text-meta">
                    Sección confidencial de Ventas (genera PDF independiente para Finanzas). Los recordatorios de vencimiento son estrictamente internos y nunca se envían al cliente.
                </p>
            </div>
        </div>
        <x-ui.badge variant="ember">Confidencial · Solo Ventas</x-ui.badge>
    </div>

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4 items-start">
        <x-ui.field
            name="tipo_pago"
            label="Tipo de pago"
            :options="$paymentTermsOptions"
            wire:model.live="tipo_pago"
            help="Opcional si aún no se define monto comercial."
        />

        <x-ui.field
            name="monto_total"
            :label="$tipo_pago === 'contado' ? 'Precio total del pedido (MXN)' : 'Total a pagar del pedido (MXN)'"
            type="number"
            step="0.01"
            min="0.01"
            max="999999999.99"
            inputmode="decimal"
            data-input-mask="decimal"
            wire:model.live.debounce.150ms="monto_total"
            :placeholder="$hasPaymentType ? 'Ej. 25000.00' : 'Selecciona tipo de pago'"
            :disabled="! $hasPaymentType"
            :required="$hasPaymentType"
            autocomplete="off"
        />

        <x-ui.field
            name="monto_anticipo"
            :label="$tipo_pago === 'anticipo' ? 'Anticipo / abono recibido (MXN)' : 'Anticipo inicial (MXN)'"
            type="number"
            step="0.01"
            :min="$tipo_pago === 'anticipo' ? '0.01' : '0'"
            max="999999999.99"
            inputmode="decimal"
            data-input-mask="decimal"
            wire:model.live.debounce.150ms="monto_anticipo"
            :placeholder="$depositPlaceholder"
            :disabled="! $needsDepositInput"
            :required="$tipo_pago === 'anticipo'"
            autocomplete="off"
        />

        <x-ui.field
            name="fecha_proximo_pago"
            :label="$isCredit ? 'Fecha próxima de pago' : 'Fecha acordada para liquidar'"
            type="date"
            wire:model.live="fecha_proximo_pago"
            :help="$dueDateHelp"
            :disabled="! $needsDueDate"
            :required="$needsDueDate"
            autocomplete="off"
        />
    </div>

    <div class="rounded-xl border border-white/10 bg-ink-950/60 p-3.5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-100">
                <span>Resumen de pago</span>
                @if ($hasPaymentType)
                    <x-ui.badge group="payment_terms" :value="$tipo_pago" />
                @else
                    <x-ui.badge variant="neutral">Sin definir</x-ui.badge>
                @endif
            </div>
            @if ($hasPaymentType && $fecha_proximo_pago !== '' && ($balanceVal === null || $balanceVal > 0))
                <span class="text-xs text-slate-300 num">
                    Vence: <strong class="text-ember-400">{{ Format::date($fecha_proximo_pago) }}</strong>
                    @if ($dueRelative)
                        <span class="text-meta">({{ $dueRelative }})</span>
                    @endif
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
            <div class="rounded-xl border border-white/10 bg-white/4 p-2.5 num">
                <span class="text-meta block">Total del pedido</span>
                <strong class="text-sm text-slate-50 block mt-0.5">{{ Format::money($totalVal) }}</strong>
            </div>
            <div class="rounded-xl border border-white/10 bg-white/4 p-2.5 num">
                <span class="text-meta block">Abonado / anticipo</span>
                <strong class="text-sm {{ $hasPaymentType ? 'text-ok' : 'text-slate-400' }} block mt-0.5">{{ Format::money($depositVal) }}</strong>
            </div>
            <div class="rounded-xl border border-white/10 bg-white/4 p-2.5 num">
                <span class="text-meta block">Resta por pagar</span>
                <strong class="text-sm {{ ! $hasPaymentType ? 'text-slate-400' : ($balanceVal > 0 ? 'text-ember-400' : 'text-ok') }} block mt-0.5">
                    {{ Format::money($balanceVal) }}
                </strong>
            </div>
        </div>

        @if (! $hasPaymentType)
            <p class="text-meta">
                Selecciona un tipo de pago arriba para habilitar el monto total, abono y fecha de próximo pago.
            </p>
        @elseif ($overpaid)
            <p class="text-xs font-medium text-bad" role="alert">
                El anticipo capturado ({{ Format::money($depositVal) }}) no puede ser mayor al total del pedido ({{ Format::money($totalVal) }}).
            </p>
        @elseif ($tipo_pago === 'contado' && $totalVal !== null)
            <p class="text-xs text-ok">
                Pago de contado por <strong class="num">{{ Format::money($totalVal) }}</strong> · Saldo restante: <strong class="num">{{ Format::money(0) }}</strong>.
            </p>
        @elseif ($balanceVal !== null && $balanceVal > 0 && $fecha_proximo_pago !== '')
            <p class="text-xs text-slate-200">
                Próximo pago programado: <strong class="text-ember-400 num">{{ Format::money($balanceVal) }}</strong>
                para el <strong class="text-slate-50 num">{{ Format::date($fecha_proximo_pago) }}</strong>@if ($dueRelative) <span class="text-meta">({{ $dueRelative }})</span>@endif.
            </p>
        @elseif ($balanceVal !== null && $balanceVal <= 0 && $totalVal > 0)
            <p class="text-xs text-ok">
                El abono cubre el 100 % del pedido (<strong class="num">{{ Format::money($totalVal) }}</strong>) · Sin saldo pendiente.
            </p>
        @else
            <p class="text-meta">
                Captura los importes y fecha correspondientes para calcular el saldo restante.
            </p>
        @endif
    </div>
</div>
