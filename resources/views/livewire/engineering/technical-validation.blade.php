@php
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-5">
    <x-ui.page>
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

        <x-ui.card variant="flat">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar hojas de proceso">
                    @foreach ([
                        'ready' => 'Listos para Hoja de Proceso',
                        'model_release' => "1ª Liberación modelo ({$modelReleaseCount})",
                        'drawing' => "Levantamiento de dibujo ({$surveyCount})",
                        'waiting' => 'En espera de Calidad',
                        'done' => 'Aprobadas',
                        'all' => 'Todas',
                    ] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('statusFilter', '{{ $key }}')"
                            class="{{ Presets::get('chip.base') }} {{ $statusFilter === $key ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="flex-1 lg:max-w-sm">
                    <x-ui.field
                        name="search"
                        label="Buscar pedido, producto o cliente"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Ej. SSMF-PF o bomba…"
                    />
                </div>
            </div>
        </x-ui.card>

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
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-eng-' . $checklistOrderId" />
    @endif
</div>
