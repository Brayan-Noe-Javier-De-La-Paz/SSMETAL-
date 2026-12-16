@php
    use App\Support\Modules;
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Control de calidad"
            eyebrow="02 · Modelos, Calidad e Ingeniería"
            icon="view.quality"
            subtitle="Libera modelos hacia Hoja de Proceso o genera un CAR o SCAR si requiere corrección"
            :help-steps="[
                'Liberación de modelo: si apruebas, el pedido pasa a Hoja de Proceso en Ingeniería; si rechazas, se genera un CAR o SCAR y regresa a Flujo de modelos.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="nav.models_flow" :href="route('models.workflow')">
                Flujo de modelos
            </x-ui.btn>
            <x-ui.btn variant="secondary" icon="nav.engineering_validation" :href="route('engineering.validation')">
                Validación de Ingeniería
            </x-ui.btn>
            @if (Modules::enabled('reports'))
                <x-ui.btn variant="ghost" icon="nav.reports" :href="route('reports.index')">
                    Histórico de reportes
                </x-ui.btn>
            @endif
        </x-ui.page-header>

        @if ($errors->any())
            <x-ui.alert variant="bad" title="No se pudo registrar la inspección" data-validation-alert>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <x-ui.card variant="flat">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="{{ Presets::get('tabs.list') }}" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $tab === 'modelos' ? 'true' : 'false' }}"
                        wire:click="setTab('modelos')"
                        class="{{ Presets::get('tabs.tab') }} {{ $tab === 'modelos' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                    >
                        <x-ui.icon name="phase.model_release" size="sm" />
                        <span>Liberación de modelo</span>
                        <span class="{{ Presets::get('chip.count') }}">{{ $gate1Counts['ready'] ?? 0 }}</span>
                    </button>
                    @if (Modules::enabled('quality_gate2'))
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $tab === 'inspecciones' ? 'true' : 'false' }}"
                            wire:click="setTab('inspecciones')"
                            class="{{ Presets::get('tabs.tab') }} {{ $tab === 'inspecciones' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                        >
                            <x-ui.icon name="phase.final_inspection" size="sm" />
                            <span>Inspección final</span>
                        </button>
                    @endif
                </div>

                <div class="flex-1 lg:max-w-sm">
                    <x-ui.field
                        name="search"
                        label="Buscar pedido, OC Interna, producto o cliente"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Ej. SFS-PF, A-1124, cliente o pieza…"
                    />
                </div>
            </div>
        </x-ui.card>

        @if ($tab === 'modelos')
            @include('livewire.quality.partials.gate1-models')
        @else
            @include('livewire.quality.partials.gate2-inspections')
        @endif
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-qual-' . $checklistOrderId" />
    @endif
</div>

