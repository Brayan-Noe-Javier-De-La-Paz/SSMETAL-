@php
    use App\Support\Ui\Presets;

        $chips = [
        ['key' => 'all', 'label' => 'Todas', 'count' => $counts['all']],
        ['key' => 'missing_drawing', 'label' => 'Falta dibujo', 'count' => $counts['missing_drawing']],
        ['key' => 'engineering_survey', 'label' => 'Levantamiento Ing.', 'count' => $counts['engineering_survey']],
        ['key' => 'pending_model', 'label' => 'Pendiente de modelo', 'count' => $counts['pending_model']],
        ['key' => 'engineering_validation', 'label' => '1ª Validación Ing.', 'count' => $counts['engineering_validation']],
        ['key' => 'quality_gate', 'label' => '2ª Validación Calidad', 'count' => $counts['quality_gate']],
        ['key' => 'open_car', 'label' => 'Incidencias abiertas', 'count' => $counts['open_car']],
        ['key' => 'ready_process_sheet', 'label' => 'Puerta Hoja Proceso', 'count' => $counts['ready_process_sheet']],
    ];
@endphp

<div class="space-y-5 min-w-0 w-full">
    <x-ui.page>
        <x-ui.page-header
            title="Flujo de modelos"
            eyebrow="02 · Modelos, Calidad e Ingeniería"
            icon="view.models_flow"
            subtitle="Gestiona dibujo, modelo y correcciones de cada orden. Cuando termina el modelo se turna a Control de calidad y después a Hoja de proceso."
            :help-steps="[
                '1. Haz clic en cualquier orden de trabajo de la lista para ver en qué etapa se encuentra.',
                '2. Si no existe dibujo, súbelo aquí o envíalo a Ingeniería; sin dibujo no se fabrica modelo. El levantamiento se sube en Hoja de proceso.',
                '3. Cuando el cliente entrega el modelo, sube su foto física; si se fabricó o reparó, envíalo a Control de calidad.',
                '4. Calidad libera o levanta CAR/SCAR en la vista Control de calidad; Ingeniería elabora la Hoja de proceso en su propia vista.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="nav.orders" :href="route('backlog')">
                Ver Backlog
            </x-ui.btn>
            <x-ui.btn variant="secondary" icon="nav.engineering_validation" :href="route('engineering.validation')">
                Validación de Ingeniería
            </x-ui.btn>
            <x-ui.btn variant="ghost" icon="nav.quality" :href="route('quality.center')">
                Control de calidad
            </x-ui.btn>
            <x-ui.btn variant="ghost" icon="nav.engineering" :href="route('engineering.index')">
                Hoja de proceso
            </x-ui.btn>
        </x-ui.page-header>

        <x-ui.card variant="flat" class="space-y-4">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar órdenes por etapa">
                @foreach ($chips as $chip)
                    <button
                        type="button"
                        wire:key="mwf-chip-{{ $chip['key'] }}"
                        wire:click="setStageFilter('{{ $chip['key'] }}')"
                        class="{{ Presets::get('chip.base') }} {{ $stageFilter === $chip['key'] ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                    >
                        <span>{{ $chip['label'] }}</span>
                        <span class="{{ Presets::get('chip.count') }}">{{ $chip['count'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="grid gap-3 md:grid-cols-12 items-end">
                <div class="md:col-span-8">
                    <x-ui.field
                        name="search"
                        label="Buscar orden, OC Interna, cliente o pieza"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Ej. A1124, SSMF-PF, OCI o cliente…"
                    />
                </div>
                <div class="md:col-span-4">
                    <x-ui.field
                        name="companyId"
                        label="Empresa"
                        :options="$companies"
                        wire:model.live="companyId"
                    />
                </div>
            </div>
        </x-ui.card>

        @if ($errors->any())
            <x-ui.alert variant="bad" title="Revisa lo siguiente antes de avanzar" data-validation-alert>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div class="grid gap-5 lg:grid-cols-12 items-start min-w-0">
            <div class="lg:col-span-5 min-w-0">
                @include('livewire.models.partials.order-list-panel')
            </div>

            <div class="lg:col-span-7 min-w-0">
                @include('livewire.models.partials.order-dynamic-panel')
            </div>
        </div>
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-mwf-' . $checklistOrderId" />
    @endif
</div>

