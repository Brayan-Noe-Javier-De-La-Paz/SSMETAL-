<x-ui.card title="Nueva Orden de Compra" icon="nav.purchases" variant="raised" class="space-y-4">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.field name="po_empresa_id" label="Empresa" :options="$companies" wire:model.live="po_empresa_id" required />
        <x-ui.field name="po_cliente_id" label="Cliente" :options="$clients" wire:model.live="po_cliente_id" required />
        <x-ui.field name="po_numero_interno" label="Número de compra interno" wire:model.blur="po_numero_interno" placeholder="Ej. OCI-2026-100" />
        <x-ui.field name="po_numero_externo" label="Número de compra exterior (cliente)" wire:model.blur="po_numero_externo" placeholder="Ej. PO-45009" />
        <x-ui.field name="po_fecha_compra" label="Fecha de compra" type="date" wire:model.blur="po_fecha_compra" />
        <x-ui.field name="po_fecha_compromiso" label="Fecha compromiso" type="date" wire:model.blur="po_fecha_compromiso" />
    </div>

    <p class="text-meta">Captura al menos el número interno o el número externo del cliente.</p>

    @if ($errors->any())
        <x-ui.alert variant="bad" title="Revisa los datos de la orden de compra" data-validation-alert>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-white/10">
        <x-ui.btn variant="ghost" wire:click="setTab('pedido')">Volver a pedido</x-ui.btn>
        <x-ui.btn variant="primary" icon="action.save" wire:click="createPurchase" wire:loading.attr="disabled">
            Guardar compra y continuar
        </x-ui.btn>
    </div>
</x-ui.card>

