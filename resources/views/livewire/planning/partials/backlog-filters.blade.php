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

<div x-show="showFilters" x-cloak x-transition class="shrink-0">
    <x-ui.card variant="flat" class="p-4! space-y-3">
        {{-- Vistas rápidas --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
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

            @if ($hasFilters)
                <x-ui.btn size="sm" variant="ghost" icon="action.filter_clear" wire:click="clearFilters" class="min-h-9 px-2.5 text-xs shrink-0">
                    Limpiar filtros
                </x-ui.btn>
            @endif
        </div>

        {{-- Filtros avanzados --}}
        <div class="pt-3 border-t border-white/10">
            <div class="grid gap-3 grid-cols-[repeat(auto-fit,minmax(min(100%,11rem),1fr))] items-end">
                <x-ui.field name="entryFlow" label="Flujo de entrada" :options="$entryFlows" wire:model.live="entryFlow" />
                <x-ui.field name="materialId" label="Material" :options="$materials" wire:model.live="materialId" />
                <x-ui.field name="statusId" label="Proceso" :options="$statuses" wire:model.live="statusId" />
                <div class="min-w-0">
                    <label for="bl-assign" class="{{ Presets::get('field.label') }}">Programación</label>
                    <select id="bl-assign" wire:model.live="assignment" class="{{ Presets::cls('field.control') }}">
                        <option value="">Todas</option>
                        @foreach ($assignmentOptions as $assignKey => $assignLabel)
                            <option wire:key="bl-assign-{{ $assignKey }}" value="{{ $assignKey }}">{{ $assignLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.field name="from" label="Desde" type="date" wire:model.live="from" />
                <x-ui.field name="to" label="Hasta" type="date" wire:model.live="to" />
            </div>
        </div>
    </x-ui.card>
</div>
