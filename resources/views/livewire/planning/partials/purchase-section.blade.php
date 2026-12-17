@php
    use App\Support\Format;
    use App\Support\Ui\Presets;
    use Carbon\CarbonImmutable;

    $selectedClientStatus = $selectedClient?->fiscalCertificateStatus();
    $showClientFiscalAlert = $selectedClient && in_array($selectedClientStatus, ['vencida', 'por_vencer'], true);
    $selectedClientExpiry = $selectedClient?->fiscalCertificateExpiresAt();

    $suggestedCommitmentDate = null;
    if (trim((string) $po_fecha_compra) !== '') {
        try {
            $cursor = CarbonImmutable::parse($po_fecha_compra);
            $workDaysAdded = 0;
            while ($workDaysAdded < 18) {
                $cursor = $cursor->addDay();
                if (! $cursor->isSunday()) {
                    $workDaysAdded++;
                }
            }
            $suggestedCommitmentDate = $cursor;
        } catch (\Throwable) {
            $suggestedCommitmentDate = null;
        }
    }
    $suggestedCommitmentIso = $suggestedCommitmentDate?->toDateString();
    $suggestedCommitmentDisplay = $suggestedCommitmentDate ? Format::date($suggestedCommitmentDate) : null;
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
                <x-ui.searchable-select
                    name="po_cliente_id"
                    label="Cliente"
                    :options="$clientOptions"
                    :value="$po_cliente_id"
                    wire-model="po_cliente_id"
                    code-label="RFC"
                    placeholder="Buscar por nombre, razón social o RFC…"
                    empty-text="Sin clientes coincidentes; puedes crearlo abajo con + Nuevo cliente."
                    required
                />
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
                placeholder="Ingresa el número de OC interna"
                help="Folio interno de compra (inicia regularmente con números). Único en el sistema y distinto del código de producto."
                autocomplete="off"
                required
            />
            <x-ui.field
                name="po_numero_externo"
                label="OC Externa del cliente"
                maxlength="120"
                data-input-mask="code"
                wire:model.live.debounce.250ms="po_numero_externo"
                placeholder="Ingresa la OC externa del cliente"
                help="Folio del documento de compra enviado por el cliente. No confundir con el código de su pieza o modelo."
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
            <div class="min-w-0">
                <x-ui.field
                    name="po_fecha_compromiso"
                    label="Fecha compromiso"
                    type="date"
                    wire:model.live="po_fecha_compromiso"
                    autocomplete="off"
                    required
                />
                <p class="{{ Presets::get('field.help') }} flex flex-wrap items-center gap-1.5">
                    @if ($suggestedCommitmentIso && $suggestedCommitmentDisplay)
                        <span>Entrega recomendada (3 semanas sin domingos): <strong class="font-semibold text-ok num">{{ $suggestedCommitmentDisplay }}</strong></span>
                        @if ($po_fecha_compromiso !== $suggestedCommitmentIso)
                            <button
                                type="button"
                                wire:click="$set('po_fecha_compromiso', '{{ $suggestedCommitmentIso }}')"
                                class="inline-flex items-center rounded-lg border border-ember-400/60 bg-ember-500/20 px-2.5 py-1 text-xs font-semibold text-ember-400 transition hover:border-ember-400 hover:bg-ember-500/30 hover:text-slate-50 cursor-pointer"
                            >Usar fecha</button>
                        @endif
                    @else
                        Fecha acordada de entrega; define la prioridad en Backlog.
                    @endif
                </p>
            </div>
        </div>
        <p class="text-meta flex items-center gap-2">
            <x-ui.icon name="field.date" size="md" class="text-ember-400 shrink-0" />
            <span>La OC Interna (numérica) y la OC Externa (documento del cliente) son independientes de los códigos del producto o modelo.</span>
        </p>
    @else
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-ui.searchable-select
                    name="orden_compra_id"
                    label="Orden de compra registrada"
                    :options="$purchaseSearchOptions"
                    :value="$orden_compra_id"
                    wire-model="orden_compra_id"
                    code-label="OCI"
                    secondary-code-label="Ext"
                    placeholder="Buscar por cliente, empresa, OC Interna o Externa…"
                    empty-text="Sin órdenes de compra coincidentes."
                    required
                />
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
