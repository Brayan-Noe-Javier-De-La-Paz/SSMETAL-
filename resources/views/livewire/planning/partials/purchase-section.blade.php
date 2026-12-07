@php
    use App\Support\Ui\Presets;
@endphp

<div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                <x-ui.icon name="nav.purchases" size="md" />
            </span>
            <div>
                <div class="text-section text-ember-400">1. Datos de la orden de compra</div>
                <p class="text-meta">Registra una orden de compra nueva o selecciona una existente para asociar este pedido.</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2" role="group" aria-label="Modo de orden de compra">
            <button
                type="button"
                wire:click="setPoMode('nueva')"
                class="inline-flex items-center gap-1.5 {{ Presets::get('chip.base') }} {{ $poMode === 'nueva' ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
            >
                <x-ui.icon name="action.add" size="md" />
                <span>Nueva orden de compra</span>
            </button>
            <button
                type="button"
                wire:click="setPoMode('existente')"
                class="inline-flex items-center gap-1.5 {{ Presets::get('chip.base') }} {{ $poMode === 'existente' ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
            >
                <x-ui.icon name="nav.orders" size="md" />
                <span>Usar orden existente</span>
            </button>
        </div>
    </div>

    @if ($poMode === 'nueva')
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <x-ui.field name="po_empresa_id" label="Empresa" :options="$companies" wire:model.live="po_empresa_id" autocomplete="off" required />
            <div class="min-w-0 space-y-1.5">
                <x-ui.field name="po_cliente_id" label="Cliente" :options="$clients" wire:model.live="po_cliente_id" autocomplete="off" required />
                <div class="flex justify-start">
                    <button
                        type="button"
                        wire:click="$dispatch('open-quick-catalog', { kind: 'client' })"
                        class="inline-flex items-center gap-1 text-xs font-medium text-ember-400 hover:text-ember-300 cursor-pointer"
                    >
                        <x-ui.icon name="action.add" size="sm" />
                        <span>Nuevo cliente</span>
                    </button>
                </div>
            </div>
            <x-ui.field
                name="po_numero_interno"
                label="Número de compra interno"
                wire:model.live.debounce.250ms="po_numero_interno"
                placeholder="Ej. OCI-2026-100"
                help="Folio interno de la planta (ej. OCI-2026-100)"
                autocomplete="off"
            />
            <x-ui.field
                name="po_numero_externo"
                label="Número de compra exterior (Cliente)"
                wire:model.live.debounce.250ms="po_numero_externo"
                placeholder="Ej. PO-45009"
                help="Número de orden de compra que proporciona el cliente (ej. PO-45009)"
                autocomplete="off"
            />
            <x-ui.field
                name="po_fecha_compra"
                label="Fecha de compra"
                type="date"
                wire:model.live="po_fecha_compra"
                help="Fecha en que se recibió la orden de compra"
                autocomplete="off"
            />
            <x-ui.field
                name="po_fecha_compromiso"
                label="Fecha compromiso"
                type="date"
                wire:model.live="po_fecha_compromiso"
                help="Fecha acordada de entrega; define la prioridad en Backlog"
                autocomplete="off"
                required
            />
        </div>
        <p class="text-meta flex items-center gap-2">
            <x-ui.icon name="field.date" size="md" class="text-ember-400 shrink-0" />
            <span>Captura al menos uno de los dos números de compra (interno o del cliente). La fecha compromiso define el orden de atención en el Backlog.</span>
        </p>
    @else
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-ui.field name="orden_compra_id" label="Orden de compra registrada" :options="$purchases" wire:model.live="orden_compra_id" autocomplete="off" required />
            </div>
        </div>
    @endif
</div>
