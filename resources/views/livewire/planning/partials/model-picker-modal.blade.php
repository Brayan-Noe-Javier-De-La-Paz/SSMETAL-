@php
    use App\Support\Ui\Presets;
@endphp

<x-ui.modal
    name="warehouse-model-picker"
    title="Concentrado de Modelos · Almacén"
    subtitle="Busca por código, nombre, cliente, producto o ubicación física y selecciona con un clic"
    icon="nav.warehouse"
    max-width="max-w-2xl"
    :close-button="false"
>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-2">
            <div class="flex-1 min-w-60">
                <x-ui.field
                    name="modalModelSearch"
                    label="Buscar modelo"
                    wire:model.live.debounce.250ms="modelSearch"
                    placeholder="Código, nombre, cliente, producto o rack…"
                />
            </div>
            @if (trim($modelSearch) !== '')
                <x-ui.btn size="sm" variant="ghost" icon="action.close" wire:click="clearModelSearch">
                    Limpiar
                </x-ui.btn>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="text-meta num flex items-center gap-1.5">
                <x-ui.icon name="nav.warehouse" size="sm" class="text-ember-400" />
                @if (trim($modelSearch) !== '')
                    <span>Coincidencias: <strong class="text-slate-200">{{ $warehouseModels->count() }}</strong> de {{ $warehouseModelsTotal }}</span>
                @else
                    <span>Mostrando los <strong class="text-slate-200">{{ $warehouseModels->count() }}</strong> más recientes de {{ $warehouseModelsTotal }}</span>
                @endif
            </span>

            @if ($hasActiveClient)
                <button
                    type="button"
                    wire:click="toggleOnlyClientModels"
                    class="{{ Presets::get('chip.base') }} py-1 px-2.5 text-xs {{ $onlyClientModels ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                >
                    Solo de este cliente
                </button>
            @endif
        </div>

        @if ($warehouseModels->isNotEmpty())
            <div class="max-h-80 overflow-y-auto space-y-2 pr-1">
                @foreach ($warehouseModels as $wm)
                    @php
                        $wmLoc = collect([$wm->zona, $wm->estante, $wm->repisa])->filter()->implode(' / ');
                    @endphp
                    <div
                        wire:key="wm-modal-{{ $wm->id }}"
                        class="rounded-xl border border-white/10 bg-white/4 hover:border-ember-500/40 hover:bg-white/6 transition p-3 flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/12 text-ember-400 flex items-center justify-center shrink-0">
                                <x-ui.icon name="nav.warehouse" size="md" />
                            </span>
                            <div class="min-w-0 space-y-0.5">
                                <div class="text-sm font-semibold text-slate-50 truncate num">
                                    {{ $wm->codigo_interno }} · {{ $wm->nombre }}
                                </div>
                                @if ($wm->client || $wm->product)
                                    <div class="text-meta truncate">
                                        {{ collect([$wm->client?->nombre, $wm->product?->nombre])->filter()->implode(' · ') }}
                                    </div>
                                @endif
                                <div class="text-meta flex items-center gap-1">
                                    <x-ui.icon name="field.location" size="sm" class="text-ember-400 shrink-0" />
                                    <span>{{ $wmLoc ?: 'Sin ubicación registrada' }}</span>
                                </div>
                            </div>
                        </div>

                        <x-ui.btn
                            size="sm"
                            variant="secondary"
                            icon="action.check_off"
                            wire:click="selectWarehouseModel({{ $wm->id }})"
                            x-on:click="$dispatch('close-modal', 'warehouse-model-picker')"
                        >
                            Seleccionar
                        </x-ui.btn>
                    </div>
                @endforeach
            </div>

            @if ($warehouseModelsTotal > $warehouseModels->count())
                <div class="flex justify-center pt-1">
                    <x-ui.btn size="sm" variant="ghost" wire:click="loadMoreModels">
                        Cargar 10 más ({{ $warehouseModels->count() }} de {{ $warehouseModelsTotal }})
                    </x-ui.btn>
                </div>
            @endif
        @else
            <x-ui.empty
                icon="nav.warehouse"
                title="Sin modelos coincidentes"
                hint="Prueba buscar por cliente, producto o rack, o abre el catálogo completo."
            />
        @endif
    </div>

    <x-slot:footer>
        <x-ui.btn
            size="sm"
            variant="ghost"
            icon="nav.warehouse"
            :href="route('warehouse.models')"
            target="_blank"
        >
            Abrir Almacén completo ↗
        </x-ui.btn>
        <x-ui.btn size="sm" variant="secondary" x-on:click="$dispatch('close-modal', 'warehouse-model-picker')">
            Cerrar
        </x-ui.btn>
    </x-slot:footer>
</x-ui.modal>

