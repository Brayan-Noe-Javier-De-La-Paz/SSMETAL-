@php
    use App\Support\Modules;
    use App\Support\Ui\Presets;
@endphp

<div class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Control de calidad"
            eyebrow="02 · Modelos, Calidad e Ingeniería"
            icon="view.quality"
            subtitle="Libera modelos hacia Hoja de Proceso o genera un CAR o SCAR si requiere corrección"
            :help-steps="[
                'Liberación de modelo: si apruebas, el pedido pasa a Hoja de Proceso en Ingeniería; si rechazas, se genera un CAR o SCAR y regresa a Dibujos y modelos.',
            ]"
        >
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

            <div class="w-full sm:w-64">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Buscar folio, OCI, cliente o pieza…"
                    aria-label="Buscar pedido, OC Interna, producto o cliente"
                    class="{{ Presets::cls('field.control') }} py-2 text-xs"
                />
            </div>
        </x-ui.page-header>

        @if ($errors->any())
            <div class="shrink-0">
                <x-ui.alert variant="bad" title="No se pudo registrar la inspección" data-validation-alert>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            </div>
        @endif

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-4">
            @if ($tab === 'modelos')
                @include('livewire.quality.partials.gate1-models')
            @else
                @include('livewire.quality.partials.gate2-inspections')
            @endif
        </div>
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-qual-' . $checklistOrderId" />
    @endif
</div>

