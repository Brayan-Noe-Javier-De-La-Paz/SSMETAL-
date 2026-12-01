@php
    use App\Support\Format;

    $melt = $item->melt;
    $order = $item->order;
    $programmed = (int) $item->piezas_programadas;
    $molded = (int) $item->piezas_moldeadas;
    $poured = (int) $item->piezas_vaciadas;

    $currentDone = $tab === 'moldeo' ? $molded : $poured;
    $maxAllowed = $tab === 'moldeo' ? $programmed : $molded;
    $pct = $programmed > 0 ? (int) min(100, round(($currentDone / $programmed) * 100)) : 0;
    $isTodayPour = $melt->fecha->isSameDay(today());
    $checklistDone = $order?->checklistSteps->whereIn('estado', ['completado', 'omitido'])->count() ?? 0;
    $cardAccent = match (true) {
        $poured >= $programmed => 'row-accent-ok',
        $tab === 'moldeo' && $isTodayPour && ! $item->alerta_mismo_dia && $molded < $programmed => 'row-accent-warn',
        default => 'row-accent-ember',
    };
@endphp

<x-ui.card wire:key="floor-item-{{ $tab }}-{{ $item->id }}" variant="solid" class="space-y-3.5 {{ $cardAccent }} surface-interactive">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                @if ($order)
                    <button
                        type="button"
                        title="Ver ficha 360°"
                        x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })"
                        class="text-body font-bold text-slate-50 hover:text-ember-400 num cursor-pointer underline-offset-2 hover:underline text-left"
                    >
                        {{ $order->codigo }}
                    </button>
                @else
                    <span class="text-body font-bold text-slate-50 num">{{ Format::EMPTY }}</span>
                @endif
                <x-ui.badge group="melt_slot" :value="$melt->franja" />
            </div>
            <p class="text-meta truncate mt-0.5" title="{{ $order?->product?->nombre }}">
                {{ $order?->purchaseOrder?->client?->nombre ?? Format::EMPTY }} · {{ $order?->product?->nombre ?? Format::EMPTY }}
            </p>
        </div>
        <div class="text-right num">
            <div class="text-meta font-semibold text-ember-400">{{ $melt->codigo }}</div>
            <div class="text-meta">{{ Format::date($melt->fecha) }} · {{ $melt->hora_inicio }}</div>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-2 text-center rounded-xl bg-white/3 border border-white/10 p-2.5 num">
        <div>
            <div class="text-meta">Prog.</div>
            <div class="font-bold text-slate-100">{{ $programmed }}</div>
        </div>
        <div>
            <div class="text-meta">Moldeo</div>
            <div class="font-bold {{ $molded >= $programmed ? 'text-ok' : 'text-ember-400' }}">{{ $molded }}</div>
        </div>
        <div>
            <div class="text-meta">Vaciado</div>
            <div class="font-bold {{ $poured >= $programmed ? 'text-ok' : 'text-info' }}">{{ $poured }}</div>
        </div>
    </div>

    <x-ui.progress :value="$pct" :label="'Avance ' . ($order?->codigo ?? '')" />

    @if ($tab === 'moldeo' && $isTodayPour && ! $item->alerta_mismo_dia && $molded < $programmed)
        <p class="text-xs text-warn flex items-center gap-1.5">
            <x-ui.icon name="action.confirm_override" size="sm" />
            <span>Se vacía hoy: tachar moldeo requerirá confirmar urgencia.</span>
        </p>
    @elseif ($tab === 'vaciado' && $molded <= $poured && $poured < $programmed)
        <p class="text-xs text-meta flex items-center gap-1.5">
            <x-ui.icon name="state.info" size="sm" />
            <span>Esperando más piezas moldeadas para poder vaciar.</span>
        </p>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
        <x-ui.btn size="sm" variant="ghost" icon="misc.rules" x-on:click="$dispatch('open-order-360', { orderId: {{ $item->pedido_id }} })">
            Ficha 360° ({{ $checklistDone }}/13)
        </x-ui.btn>

        @if ($canOperate)
            @if ($tab === 'moldeo')
                <div class="flex items-center gap-1.5">
                    <x-ui.btn
                        size="sm"
                        variant="ghost"
                        wire:click="tacharMoldeo({{ $item->id }}, -1)"
                        :disabled="$molded <= $poured || $molded <= 0"
                        aria-label="Descontar pieza moldeada"
                    >
                        -1
                    </x-ui.btn>
                    <x-ui.btn
                        size="sm"
                        variant="secondary"
                        icon="action.check_off"
                        wire:click="tacharMoldeo({{ $item->id }}, 1)"
                        :disabled="$molded >= $programmed"
                    >
                        +1 Molde
                    </x-ui.btn>
                    @if ($programmed - $molded > 1)
                        <x-ui.btn
                            size="sm"
                            variant="ghost"
                            wire:click="tacharMoldeo({{ $item->id }}, {{ $programmed - $molded }})"
                        >
                            Completar ({{ $programmed - $molded }})
                        </x-ui.btn>
                    @endif
                </div>
            @else
                <div class="flex items-center gap-1.5">
                    <x-ui.btn
                        size="sm"
                        variant="ghost"
                        wire:click="tacharVaciado({{ $item->id }}, -1)"
                        :disabled="$poured <= 0"
                        aria-label="Descontar pieza vaciada"
                    >
                        -1
                    </x-ui.btn>
                    <x-ui.btn
                        size="sm"
                        variant="secondary"
                        icon="nav.pouring"
                        wire:click="tacharVaciado({{ $item->id }}, 1)"
                        :disabled="$poured >= $maxAllowed"
                    >
                        +1 Vaciada
                    </x-ui.btn>
                    @if ($maxAllowed - $poured > 1)
                        <x-ui.btn
                            size="sm"
                            variant="ghost"
                            wire:click="tacharVaciado({{ $item->id }}, {{ $maxAllowed - $poured }})"
                        >
                            Vaciar ({{ $maxAllowed - $poured }})
                        </x-ui.btn>
                    @endif
                </div>
            @endif
        @endif
    </div>
</x-ui.card>

