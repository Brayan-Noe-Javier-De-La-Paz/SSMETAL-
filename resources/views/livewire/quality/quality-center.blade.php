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
            subtitle="Libera modelos y acreditaciones visuales hacia Hoja de Proceso (Compuerta 1) o genera CAR"
            :help-steps="[
                'Compuerta 1 (Liberación de modelo · Etapa 4): si apruebas, pasa a Ingeniería (Hoja de Proceso). Si rechazas, se genera un CAR y regresa a Fabricación de modelo.',
            ]"
        >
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
                        <span>Compuerta 1 · Liberación de modelo</span>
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
                            <span>Compuerta 2 · Inspección final</span>
                        </button>
                    @endif
                </div>

                <div class="flex-1 lg:max-w-sm">
                    <x-ui.field
                        name="search"
                        label="Buscar pedido, OT o producto"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Ej. SSMF-PF o OTI…"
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

