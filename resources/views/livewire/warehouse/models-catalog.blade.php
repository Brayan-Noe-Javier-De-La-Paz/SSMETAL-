@php
    use App\Support\Format;
    use App\Support\Modules;
    use App\Support\Ui\Presets;
@endphp

<div class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Almacén de modelos"
            eyebrow="Catálogo e inventario independiente"
            icon="view.warehouse"
            subtitle="Inventario físico de herramentales y ubicaciones (estante, repisa y zona). Desacoplado del flujo principal de pedidos."
            :help-steps="[
                'Este módulo funciona como catálogo e inventario aparte: no bloquea pedidos ni exige recapturar cliente o código.',
                'Registra el código interno, propietario y ubicación física (zona, estante, repisa) de cada herramental.',
                'Para avanzar dibujos, fabricación o liberación Calidad (CAR/SCAR) de un pedido, usa Flujo de modelos.',
            ]"
        >
            @if (Modules::enabled('models_workflow'))
                <x-ui.btn variant="ghost" icon="nav.models_flow" :href="route('models.workflow')">
                    Ir a Flujo de modelos
                </x-ui.btn>
            @endif
            @if ($canManageWarehouse)
                <x-ui.btn variant="primary" icon="action.add" wire:click="toggleModelForm">
                    {{ $showModelForm ? 'Ocultar formulario' : 'Nuevo modelo' }}
                </x-ui.btn>
            @endif
        </x-ui.page-header>

        {{-- Pestañas de inventario desacoplado --}}
        <x-ui.card variant="flat" class="shrink-0">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="{{ Presets::get('tabs.list') }}" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $tab === 'modelos' ? 'true' : 'false' }}"
                        wire:click="setTab('modelos')"
                        class="{{ Presets::get('tabs.tab') }} {{ $tab === 'modelos' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                    >
                        <x-ui.icon name="nav.warehouse" size="sm" />
                        <span>Catálogo e inventario ({{ $models->count() }})</span>
                    </button>
                    @if (Modules::enabled('warehouse_shipping'))
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $tab === 'embarques' ? 'true' : 'false' }}"
                            wire:click="setTab('embarques')"
                            class="{{ Presets::get('tabs.tab') }} {{ $tab === 'embarques' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                        >
                            <x-ui.icon name="nav.logistics" size="sm" />
                            <span>Logística y embarque ({{ $shippingOrders->count() }})</span>
                        </button>
                    @endif
                </div>

                @if ($tab === 'modelos')
                    <div class="grid gap-3 sm:grid-cols-2 flex-1 lg:max-w-xl">
                        <x-ui.field
                            name="statusFilter"
                            label="Estado"
                            :options="$statusOptions"
                            wire:model.live="statusFilter"
                        />
                        <x-ui.field
                            name="search"
                            label="Buscar código, nombre o estante"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Buscar por código o ubicación…"
                        />
                    </div>
                @endif
            </div>
        </x-ui.card>

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-4 pb-4">
        <x-ui.skeleton variant="table" :count="6" :columns="5" wire:loading.block wire:target="setTab,statusFilter,search" />
        <x-ui.skeleton variant="form" :count="4" wire:loading.block wire:target="toggleModelForm,editModel,openMovement" />

        <div wire:loading.remove wire:target="setTab,statusFilter,search" class="space-y-4">
        @if ($tab === 'embarques' && Modules::enabled('warehouse_shipping'))
            @include('livewire.warehouse.partials.shipping-tab')
        @else
            <div class="space-y-4">
                @if ($canManageWarehouse && ($showModelForm || $editingId))
                    @include('livewire.warehouse.partials.model-form')
                @endif

                @if ($movingModelId)
                    <x-ui.card title="Registrar movimiento de modelo" icon="nav.logistics" variant="accent" class="space-y-4">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="min-w-0">
                                <label class="{{ Presets::get('field.label') }}">Tipo de movimiento</label>
                                <select wire:model.live="movementType" class="{{ Presets::cls('field.control') }}">
                                    @foreach ($movementOptions as $key => $label)
                                        <option wire:key="mov-opt-{{ $key }}" value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <x-ui.field name="movementZone" label="Zona" wire:model.blur="movementZone" placeholder="Ingresa la zona" />
                            <x-ui.field name="movementRack" label="Estante" wire:model.blur="movementRack" placeholder="Ingresa el estante" />
                            <x-ui.field name="movementShelf" label="Repisa" wire:model.blur="movementShelf" placeholder="Ingresa la repisa" />
                        </div>
                        <x-ui.field name="movementNotes" label="Observación del traslado" wire:model.blur="movementNotes" />
                        <div class="flex flex-wrap justify-end gap-2">
                            <x-ui.btn variant="ghost" wire:click="$set('movingModelId', null)">Cancelar</x-ui.btn>
                            <x-ui.btn variant="secondary" icon="action.save" wire:click="registerMovement">Guardar movimiento</x-ui.btn>
                        </div>
                    </x-ui.card>
                @endif

                @if ($models->isEmpty())
                    <x-ui.empty
                        icon="nav.warehouse"
                        title="Sin modelos registrados"
                        hint="Registra el primer modelo físico con su código interno y ubicación en estante/repisa."
                    />
                @else
                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($models as $model)
                            @php
                                $whAccent = match ($model->estado) {
                                    'en_resguardo' => 'row-accent-ok',
                                    'en_produccion' => 'row-accent-info',
                                    'reparacion', 'mantenimiento' => 'row-accent-warn',
                                    'danado', 'baja' => 'row-accent-bad',
                                    default => 'row-accent-ember',
                                };
                            @endphp
                            <x-ui.card wire:key="wh-model-{{ $model->id }}" variant="solid" class="space-y-3 {{ $whAccent }} surface-interactive">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-body font-bold text-slate-50 num truncate">{{ $model->codigo_interno }}</div>
                                        <div class="text-sm text-slate-200 truncate" title="{{ $model->nombre }}">{{ $model->nombre }}</div>
                                        <div class="text-meta truncate">{{ $model->client?->nombre ?? 'Interno SSMF/SFS' }}</div>
                                    </div>
                                    <x-ui.badge group="model_status" :value="$model->estado" />
                                </div>

                                <div class="rounded-xl bg-white/3 border border-white/10 p-2.5 text-meta space-y-1">
                                    <div class="flex items-center gap-1.5 text-slate-200">
                                        <x-ui.icon name="field.location" size="sm" class="text-ember-400" />
                                        <span>
                                            {{ collect([$model->zona, $model->estante, $model->repisa])->filter()->implode(' / ') ?: 'Sin ubicación asignada' }}
                                        </span>
                                    </div>
                                    @if ($model->descripcion_ubicacion)
                                        <p class="text-xs text-slate-400">{{ $model->descripcion_ubicacion }}</p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap gap-2 pt-2 border-t border-white/10">
                                    @if ($canManageWarehouse)
                                        <x-ui.btn size="sm" variant="secondary" icon="nav.logistics" wire:click="openMovement({{ $model->id }})">Mover</x-ui.btn>
                                        <x-ui.btn size="sm" variant="ghost" icon="action.edit" wire:click="editModel({{ $model->id }})">Editar</x-ui.btn>
                                    @endif
                                    <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.model-receipt', $model)">PDF Resguardo</x-ui.btn>
                                </div>
                            </x-ui.card>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
        </div>
        </div>
    </x-ui.page>

    <x-ui.drawer-skeleton wire:loading.flex wire:target="openChecklist" label="Cargando checklist de 13 etapas…" />

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-wh-' . $checklistOrderId" />
    @endif
</div>
