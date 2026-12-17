@php
    use App\Support\Modules;
    use App\Support\Ui\Presets;

    $chips = array_values(array_filter([
        ['key' => '', 'label' => 'Todos', 'count' => $quickCounts['all'] ?? 0, 'visible' => true],
        ['key' => 'ready_ot', 'label' => 'Listos para OT', 'count' => $quickCounts['ready_ot'] ?? 0, 'visible' => Modules::enabled('production_ots')],
        ['key' => 'unscheduled', 'label' => 'Sin programar', 'count' => $quickCounts['unscheduled'] ?? 0, 'visible' => true],
        ['key' => 'missing_model', 'label' => 'Sin liberar', 'count' => $quickCounts['missing_model'] ?? 0, 'visible' => true],
        ['key' => 'urgent', 'label' => 'Urgentes (≤ 7d)', 'count' => $quickCounts['urgent'] ?? 0, 'visible' => true],
    ], fn (array $chip): bool => $chip['visible']));
@endphp

<x-ui.card variant="flat" class="p-4! space-y-3" x-data="{ showAdvanced: {{ $advancedFilterCount > 0 ? 'true' : 'false' }} }">
    {{-- Barra principal equilibrada: chips a la izquierda + búsqueda, empresa y toggle de filtros a la derecha --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Vistas rápidas de backlog">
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

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 xl:flex-1 xl:justify-end">
            <div class="w-full sm:flex-1 xl:max-w-xs">
                <input
                    type="search"
                    wire:model.live.debounce.350ms="search"
                    placeholder="Buscar folio, OCI, cliente o pieza…"
                    aria-label="Buscar folio, producto, cliente u OC"
                    class="{{ Presets::cls('field.control') }} py-2 text-xs"
                />
            </div>
            <div class="w-full sm:w-44 shrink-0">
                <select
                    wire:model.live="companyId"
                    aria-label="Filtrar por empresa"
                    class="{{ Presets::cls('field.control') }} py-2 text-xs"
                >
                    <option value="">Todas las empresas</option>
                    @foreach ($companies as $cId => $cName)
                        <option wire:key="bl-comp-{{ $cId }}" value="{{ $cId }}">{{ $cName }}</option>
                    @endforeach
                </select>
            </div>
            <button
                type="button"
                x-on:click="showAdvanced = ! showAdvanced"
                class="{{ Presets::get('chip.base') }} shrink-0"
                :class="showAdvanced || {{ $advancedFilterCount > 0 ? 'true' : 'false' }} ? '{{ Presets::get('chip.active') }}' : '{{ Presets::get('chip.inactive') }}'"
            >
                <x-ui.icon name="action.filter" size="sm" />
                <span>Filtros</span>
                @if ($advancedFilterCount > 0)
                    <span class="{{ Presets::get('chip.count') }}">{{ $advancedFilterCount }}</span>
                @endif
            </button>
            @if ($hasFilters)
                <x-ui.btn size="sm" variant="ghost" icon="action.filter_clear" wire:click="clearFilters" class="min-h-9 px-2.5 text-xs shrink-0">
                    Limpiar
                </x-ui.btn>
            @endif
        </div>
    </div>

    {{-- Filtros avanzados desplegables --}}
    <div x-show="showAdvanced" x-cloak x-transition class="pt-3 border-t border-white/10">
        <div class="grid gap-3 grid-cols-[repeat(auto-fit,minmax(min(100%,11rem),1fr))] items-end">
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
    </div>
</x-ui.card>
