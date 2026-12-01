@php
    use App\Support\Ui\Presets;
@endphp

<x-ui.card variant="flat" class="space-y-3">
    <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))]">
        <x-ui.field
            name="search"
            label="Buscar folio, producto, cliente u OC"
            wire:model.live.debounce.350ms="search"
            placeholder="Ej. SSMF-PF, cliente o pieza…"
        />
        <x-ui.field
            name="companyId"
            label="Empresa"
            :options="$companies"
            wire:model.live="companyId"
        />
        <x-ui.field
            name="orderType"
            label="Tipo de pedido"
            :options="$orderTypes"
            wire:model.live="orderType"
        />
        <x-ui.field
            name="entryFlow"
            label="Flujo de entrada"
            :options="$entryFlows"
            wire:model.live="entryFlow"
        />
    </div>

    <details @if ($materialId !== '' || $statusId !== '' || $assignment !== '' || $from !== '' || $to !== '') open @endif class="pt-1">
        <summary class="text-meta font-semibold text-ember-400 cursor-pointer select-none inline-flex items-center gap-1.5">
            <x-ui.icon name="action.filter" size="sm" />
            <span>Filtros avanzados (material, proceso, semana)</span>
        </summary>

        <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,12rem),1fr))] mt-3 items-end">
            <x-ui.field name="materialId" label="Material" :options="$materials" wire:model.live="materialId" />
            <x-ui.field name="statusId" label="Proceso" :options="$statuses" wire:model.live="statusId" />
            <div class="min-w-0">
                <label for="bl-assign" class="{{ Presets::get('field.label') }}">Programación</label>
                <select id="bl-assign" wire:model.live="assignment" class="{{ Presets::cls('field.control') }}">
                    <option value="">Todas</option>
                    <option value="unassigned">Sin asignar</option>
                    <option value="assigned">Programadas</option>
                </select>
            </div>
            <x-ui.field name="from" label="Desde" type="date" wire:model.live="from" />
            <x-ui.field name="to" label="Hasta" type="date" wire:model.live="to" />
        </div>
    </details>

    @if ($hasFilters)
        <div class="flex justify-end pt-1">
            <x-ui.btn size="sm" variant="ghost" icon="action.filter_clear" wire:click="clearFilters">
                Limpiar filtros
            </x-ui.btn>
        </div>
    @endif
</x-ui.card>

