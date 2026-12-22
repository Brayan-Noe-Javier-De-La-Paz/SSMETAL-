@php
    use App\Support\Modules;
    use App\Support\Ui\Presets;

    $gate1Chips = [
        ['key' => 'all', 'label' => 'Todos', 'count' => $gate1Counts['all'] ?? 0],
        ['key' => 'ready', 'label' => 'Listos para liberar', 'count' => $gate1Counts['ready'] ?? 0],
        ['key' => 'engineering', 'label' => 'En 1ª Validación Ing.', 'count' => $gate1Counts['engineering'] ?? 0],
        ['key' => 'car', 'label' => 'Incidencias abiertas', 'count' => $gate1Counts['car'] ?? 0],
        ['key' => 'released', 'label' => 'Liberados', 'count' => $gate1Counts['released'] ?? 0],
    ];
@endphp

<div
    wire:poll.visible.15s
    x-data="{ pendingFormatMode: 'form' }"
    x-on:click.capture="
        const trigger = $event.target instanceof Element ? $event.target.closest('[wire\\:click]') : null;
        if (!trigger) return;
        const expr = trigger.getAttribute('wire:click') || '';
        if (expr.includes('F-CCL-LDM') || expr.includes('F-CCL-MTL') || expr.includes('F-CCL-RRI')) {
            pendingFormatMode = 'modal';
        } else if (expr.includes('F-CCL-RDM')) {
            pendingFormatMode = 'form';
        }
    "
    class="min-w-0 w-full lg:h-full flex flex-col"
>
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
            @if (Modules::enabled('quality_gate2') || Modules::enabled('quality_formats'))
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
                    @if (Modules::enabled('quality_formats'))
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $tab === 'formatos' ? 'true' : 'false' }}"
                            wire:click="setTab('formatos')"
                            class="{{ Presets::get('tabs.tab') }} {{ $tab === 'formatos' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                        >
                            <x-ui.icon name="action.inspect" size="sm" />
                            <span>Formatos oficiales</span>
                        </button>
                    @endif
                </div>
            @endif

            @if ($tab === 'modelos')
                @php
                    $g1Chips = [
                        ['key' => 'ready', 'label' => 'Listos para liberar', 'count' => $gate1Counts['ready'] ?? 0, 'done' => false],
                        ['key' => 'car', 'label' => 'Incidencias abiertas', 'count' => $gate1Counts['car'] ?? 0, 'done' => false],
                        ['key' => 'engineering', 'label' => 'En 1ª Validación Ing.', 'count' => $gate1Counts['engineering'] ?? 0, 'done' => false],
                        ['key' => 'active', 'label' => 'Por atender', 'count' => $gate1Counts['active'] ?? 0, 'done' => false],
                        ['key' => 'all', 'label' => 'Todos', 'count' => $gate1Counts['all'] ?? 0, 'done' => false],
                        ['key' => 'released', 'label' => 'Liberados y aprobados', 'count' => $gate1Counts['released'] ?? 0, 'done' => true],
                    ];
                @endphp
                <div class="flex flex-wrap items-center justify-end gap-1.5" role="group" aria-label="Filtrar liberación de modelo">
                    @foreach ($g1Chips as $chip)
                        <button
                            type="button"
                            wire:key="g1-chip-{{ $chip['key'] }}"
                            wire:click="$set('gate1Filter', '{{ $chip['key'] }}')"
                            class="{{ Presets::get('chip.base') }} gap-1.5 {{ $gate1Filter === $chip['key'] ? ($chip['done'] ? 'border-ok/60 bg-ok/18 text-ok' : Presets::get('chip.active')) : ($chip['done'] && $chip['count'] > 0 ? 'border-ok/30 bg-ok/8 text-ok hover:bg-ok/15' : Presets::get('chip.inactive')) }}"
                        >
                            @if ($chip['done'])
                                <x-ui.icon name="state.approved" size="sm" />
                            @endif
                            <span>{{ $chip['label'] }}</span>
                            <span class="{{ Presets::get('chip.count') }}">{{ $chip['count'] }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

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

        <div wire:loading.flex wire:target="setTab,gate1Filter,search,closeValidationForm" class="flex-1 min-h-0 flex-col" aria-busy="true" role="status">
            <x-ui.skeleton variant="quality-board" class="flex-1 min-h-0 flex flex-col" />
        </div>

        <div
            wire:loading.flex
            wire:target="openValidationForm,createFormatForSelectedOrder"
            x-bind:class="pendingFormatMode !== 'form' ? 'hidden!' : ''"
            class="flex-1 min-h-0 flex-col gap-3"
            aria-busy="true"
            role="status"
        >
            <x-ui.skeleton variant="dimensional-form" />
        </div>

        <div wire:loading.remove wire:target="setTab,gate1Filter,search,closeValidationForm" class="flex-1 min-h-0 flex flex-col">
            <div
                wire:loading.class="hidden"
                wire:target="openValidationForm,createFormatForSelectedOrder"
                x-bind:class="pendingFormatMode === 'modal' ? 'flex!' : ''"
                class="flex-1 min-h-0 flex flex-col"
            >
        @if ($modalOrderId && $modalFormType === 'F-CCL-RDM')
            <livewire:shared.dimensional-report-modal
                :order-id="$modalOrderId"
                form-type="F-CCL-RDM"
                :focus-section="$modalFocusSection"
                :key="'dim-ccl-' . $modalOrderId . '-' . $modalFocusSection"
            />
        @elseif ($tab === 'modelos')
            <div class="flex-1 min-h-0 flex flex-col">
                @include('livewire.quality.partials.gate1-models')
            </div>
        @elseif ($tab === 'inspecciones' && Modules::enabled('quality_gate2'))
            <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-4">
                @include('livewire.quality.partials.gate2-inspections')
            </div>
        @elseif ($tab === 'formatos' && Modules::enabled('quality_formats'))
            <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-4">
                @include('livewire.quality.partials.quality-formats-panel')
            </div>
        @else
            <div class="flex-1 min-h-0 flex flex-col">
                @include('livewire.quality.partials.gate1-models')
            </div>
        @endif
            </div>
        </div>
    </x-ui.page>

    <x-ui.drawer-skeleton wire:loading.flex wire:target="openChecklist" label="Cargando checklist de 13 etapas…" />

    <div x-show="pendingFormatMode === 'modal'" x-cloak>
        <x-ui.modal-skeleton
            wire:loading.flex
            wire:target="openValidationForm,createFormatForSelectedOrder"
            max-width="max-w-4xl"
            label="Cargando formato oficial de calidad…"
        />
    </div>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-qual-' . $checklistOrderId" />
    @endif

    @if ($modalOrderId && $modalFormType === 'F-CCL-LDM')
        <livewire:quality.mold-release-modal
            :order-id="$modalOrderId"
            :work-order-id="$modalWorkOrderId"
            :form-id="$modalFormId"
            :key="'ldm-' . $modalOrderId . '-' . ($modalFormId ?? 'new')"
        />
    @elseif ($modalOrderId && $modalFormType === 'F-CCL-MTL')
        <livewire:quality.material-release-modal
            :order-id="$modalOrderId"
            :work-order-id="$modalWorkOrderId"
            :form-id="$modalFormId"
            :key="'mtl-' . $modalOrderId . '-' . ($modalFormId ?? 'new')"
        />
    @elseif ($modalOrderId && $modalFormType === 'F-CCL-RRI')
        <livewire:quality.internal-rejection-modal
            :order-id="$modalOrderId"
            :work-order-id="$modalWorkOrderId"
            :form-id="$modalFormId"
            :key="'rri-' . $modalOrderId . '-' . ($modalFormId ?? 'new')"
        />
    @endif
</div>

