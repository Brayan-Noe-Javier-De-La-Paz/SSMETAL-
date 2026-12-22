@php
    use App\Support\Ui\Presets;
@endphp

<div class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Hoja de proceso"
            eyebrow="02 · Modelos e Ingeniería"
            icon="view.engineering"
            subtitle="Los modelos liberados por Calidad llegan aquí para elaborar la Hoja de Proceso"
            :help-steps="[
                '1. Calidad debe liberar primero el modelo en Control de calidad.',
                '2. Sube los planos y captura alimentación, camisa, simulación y método de moldeo en la Hoja de Proceso.',
                '3. Aprueba la Hoja de Proceso para habilitar el pedido en Planeación y descarga el PDF cuando lo necesites.',
            ]"
        >
                <x-ui.btn variant="secondary" icon="nav.engineering_validation" :href="route('engineering.validation')">
                    Validación de Ingeniería
                </x-ui.btn>
                <x-ui.btn variant="ghost" icon="nav.models_flow" :href="route('models.workflow')">
                    Flujo de modelos
                </x-ui.btn>
        </x-ui.page-header>

        @error('hoja_proceso')
            <x-ui.alert variant="bad" title="No se pudo aprobar la Hoja de Proceso" data-validation-alert>
                {{ $message }}
            </x-ui.alert>
        @enderror

        @error('liberacion_ingenieria')
            <x-ui.alert variant="bad" title="No se pudo registrar la 1ª liberación de Ingeniería" data-validation-alert>
                {{ $message }}
            </x-ui.alert>
        @enderror

        <x-ui.card variant="flat" class="shrink-0">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar hojas de proceso">
                    @foreach ([
                        ['key' => 'ready', 'label' => 'Listos para Hoja de Proceso', 'count' => $counts['ready']],
                        ['key' => 'drawing', 'label' => 'Levantamiento de dibujo', 'count' => $counts['drawing']],
                        ['key' => 'waiting', 'label' => 'En espera de Calidad', 'count' => $counts['waiting']],
                        ['key' => 'done', 'label' => 'Aprobadas', 'count' => $counts['done']],
                        ['key' => 'all', 'label' => 'Todas', 'count' => $counts['all']],
                    ] as $chip)
                        <button
                            type="button"
                            wire:key="eng-chip-{{ $chip['key'] }}"
                            wire:click="$set('statusFilter', '{{ $chip['key'] }}')"
                            class="{{ Presets::get('chip.base') }} {{ $statusFilter === $chip['key'] ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                        >
                            <span>{{ $chip['label'] }}</span>
                            <span class="{{ Presets::get('chip.count') }}">{{ $chip['count'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="flex-1 lg:max-w-sm">
                    <x-ui.field
                        name="search"
                        label="Buscar pedido, producto o cliente"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Buscar por folio o pieza…"
                    />
                </div>
            </div>
        </x-ui.card>

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-4 pb-4">
        <div wire:loading.grid wire:target="statusFilter,search" class="gap-4 lg:grid-cols-2" aria-busy="true" role="status">
            <x-ui.skeleton variant="engineering-card" />
            <x-ui.skeleton variant="engineering-card" />
            <x-ui.skeleton variant="engineering-card" />
            <x-ui.skeleton variant="engineering-card" />
        </div>

        <div wire:loading.remove wire:target="statusFilter,search">
        @if ($rows === [])
            <x-ui.empty
                icon="phase.process_sheet"
                title="Sin pedidos en este filtro de Hoja de Proceso"
                hint="Los pedidos liberados por Calidad aparecerán en «Listos» para generar su Hoja de Proceso."
            />
        @else
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($rows as $row)
                    @include('livewire.engineering.partials.order-engineering-card', ['row' => $row])
                @endforeach
            </div>
        @endif
        </div>
        </div>
    </x-ui.page>

    <x-ui.drawer-skeleton wire:loading.flex wire:target="openChecklist" label="Cargando checklist de 13 etapas…" />

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-eng-' . $checklistOrderId" />
    @endif
</div>
