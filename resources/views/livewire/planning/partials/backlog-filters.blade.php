@php
    use App\Support\Modules;
    use App\Support\Ui\Presets;

    $chips = array_values(array_filter([
        ['key' => '', 'label' => 'Todos', 'count' => $quickCounts['all'] ?? 0, 'visible' => true],
        ['key' => 'ready_ot', 'label' => 'Listos para OT', 'count' => $quickCounts['ready_ot'] ?? 0, 'visible' => Modules::enabled('production_ots')],
        ['key' => 'unscheduled', 'label' => 'Sin programar', 'count' => $quickCounts['unscheduled'] ?? 0, 'visible' => true],
        ['key' => 'missing_model', 'label' => 'Sin modelo', 'count' => $quickCounts['missing_model'] ?? 0, 'visible' => true],
        ['key' => 'urgent', 'label' => 'Urgentes (≤ 7d)', 'count' => $quickCounts['urgent'] ?? 0, 'visible' => true],
    ], fn (array $chip): bool => $chip['visible']));
@endphp

<x-ui.card variant="flat" class="space-y-4">
    {{-- Chips rápidos de 1 clic --}}
    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Vistas rápidas de backlog">
        @foreach ($chips as $chip)
            @php $isActive = $quickView === $chip['key']; @endphp
            <button
                type="button"
                wire:key="qv-{{ $chip['key'] ?: 'all' }}"
                wire:click="setQuickView('{{ $chip['key'] }}')"
                class="{{ Presets::get('chip.base') }} {{ $isActive ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
            >
                <span>{{ $chip['label'] }}</span>
                <span class="{{ Presets::get('chip.count') }}">{{ $chip['count'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Buscador principal + empresa + toggle de filtros avanzados --}}
    <div class="grid gap-3 md:grid-cols-12 items-end">
        <div class="md:col-span-6">
            <x-ui.field
                name="search"
                label="Buscar folio, producto, cliente u OC"
                wire:model.live.debounce.350ms="search"
                placeholder="Ej. SSMF-PF, cliente o pieza…"
            />
        </div>
        <div class="md:col-span-3">
            <x-ui.field
                name="companyId"
                label="Empresa"
                :options="$companies"
                wire:model.live="companyId"
            />
        </div>
        <div class="md:col-span-3 flex flex-wrap items-center gap-2 md:justify-end">
            @if ($hasFilters)
                <x-ui.btn size="sm" variant="ghost" icon="action.filter_clear" wire:click="clearFilters">
                    Limpiar filtros
                </x-ui.btn>
            @endif
        </div>
    </div>

    <details @if ($advancedFilterCount > 0) open @endif class="pt-1 border-t border-white/10">
        <summary class="text-meta font-semibold text-ember-400 cursor-pointer select-none inline-flex items-center gap-1.5 pt-2">
            <x-ui.icon name="action.filter" size="sm" />
            <span>Más filtros (tipo, flujo, material, proceso, fechas)</span>
            @if ($advancedFilterCount > 0)
                <x-ui.badge variant="ember">{{ $advancedFilterCount }}</x-ui.badge>
            @endif
        </summary>

        <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,12rem),1fr))] mt-3 items-end">
            <x-ui.field name="orderType" label="Tipo de pedido" :options="$orderTypes" wire:model.live="orderType" />
            <x-ui.field name="entryFlow" label="Flujo de entrada" :options="$entryFlows" wire:model.live="entryFlow" />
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
</x-ui.card>
