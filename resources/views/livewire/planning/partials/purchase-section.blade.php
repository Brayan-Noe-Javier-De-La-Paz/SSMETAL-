@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $selectedClientStatus = $selectedClient?->fiscalCertificateStatus();
    $showClientFiscalAlert = $selectedClient && in_array($selectedClientStatus, ['vencida', 'por_vencer'], true);
    $selectedClientExpiry = $selectedClient?->fiscalCertificateExpiresAt();
@endphp

<div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                <x-ui.icon name="nav.purchases" size="md" />
            </span>
            <div>
                <div class="text-section text-ember-400">1. Datos de la orden de compra</div>
                <p class="text-meta">Nada sube al Backlog sin Orden de Compra Interna. Al guardar se genera el PDF de respaldo con su nivel de fundición.</p>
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
                <div class="flex justify-start pt-0.5">
                    <x-ui.btn
                        size="sm"
                        variant="quick"
                        icon="action.add"
                        wire:click="$dispatch('open-quick-catalog', { kind: 'client' })"
                    >
                        Nuevo cliente
                    </x-ui.btn>
                </div>
            </div>
            <x-ui.field
                name="po_numero_interno"
                label="Orden de Compra Interna"
                maxlength="120"
                data-input-mask="code"
                wire:model.live.debounce.250ms="po_numero_interno"
                placeholder="Ej. OCI-2026-100"
                help="Obligatoria y única en todo el sistema; no se permiten duplicados."
                autocomplete="off"
                required
            />
            <x-ui.field
                name="po_numero_externo"
                label="OC Externa del cliente"
                maxlength="120"
                data-input-mask="code"
                wire:model.live.debounce.250ms="po_numero_externo"
                placeholder="Ej. PO-45009"
                help="Opcional. Folio que envía el cliente; puede repetirse entre distintos clientes."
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
            <span>Orden de Compra Interna obligatoria y única en el sistema. La OC Externa del cliente es opcional y puede repetirse.</span>
        </p>
    @else
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-ui.field name="orden_compra_id" label="Orden de compra registrada" :options="$purchases" wire:model.live="orden_compra_id" autocomplete="off" required />
            </div>
        </div>
    @endif

    @if ($showClientFiscalAlert && $selectedClientExpiry)
        <x-ui.alert
            :variant="$selectedClientStatus === 'vencida' ? 'bad' : 'warn'"
            :title="$selectedClientStatus === 'vencida'
                ? 'Constancia de Situación Fiscal vencida · ' . $selectedClient->nombre
                : 'Constancia de Situación Fiscal próxima a vencer · ' . $selectedClient->nombre"
        >
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span>
                    {{ $selectedClientStatus === 'vencida' ? 'Caducó el' : 'Vence el' }}
                    <strong class="text-slate-100 num">{{ Format::date($selectedClientExpiry) }}</strong>.
                    Solicita al cliente su constancia actualizada para renovarla sin bloquear este pedido.
                </span>
                <a
                    href="{{ route('catalogs.index', ['clientes', 'edit' => $selectedClient->id]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1 rounded-lg border border-white/20 bg-white/10 px-2.5 py-1 font-semibold text-slate-100 hover:bg-white/20"
                >
                    Renovar en Catálogos
                </a>
            </div>
        </x-ui.alert>
    @endif
</div>
