@php
    use App\Support\Ui\Presets;

    $chips = [
        ['key' => 'all', 'label' => 'Pendientes', 'count' => $counts['all']],
        ['key' => 'missing_drawing', 'label' => 'Falta dibujo', 'count' => $counts['missing_drawing']],
        ['key' => 'pending_model', 'label' => 'Falta modelo / foto', 'count' => $counts['pending_model']],
        ['key' => 'uploaded', 'label' => 'Con archivo', 'count' => $counts['uploaded'] ?? 0],
    ];
@endphp

<div class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Dibujos y modelos"
            eyebrow="02 · Modelos, Calidad e Ingeniería"
            icon="view.models_flow"
            subtitle="Sube aquí los archivos de dibujo o modelo que quedaron pendientes al crear el pedido."
            :help-steps="[
                '1. Haz clic en cualquier pedido de la lista (separados por empresa SFS y SSMF) para ver qué archivo falta.',
                '2. Puedes subir uno o varios archivos de dibujo o foto física del modelo a la vez.',
                '3. Al acreditar el archivo faltante, el pedido avanza automáticamente a Validación de Ingeniería.',
            ]"
        >
            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrar órdenes por faltante">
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

            <div class="w-full sm:w-64">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Buscar folio, OCI, cliente o pieza…"
                    aria-label="Buscar orden, OC Interna, cliente o pieza"
                    class="{{ Presets::cls('field.control') }} py-2 text-xs"
                />
            </div>
        </x-ui.page-header>

        @if ($errors->any())
            <div class="shrink-0">
                <x-ui.alert variant="bad" title="Revisa lo siguiente antes de avanzar" data-validation-alert>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            </div>
        @endif

        <div class="grid gap-4 lg:grid-cols-12 items-stretch min-w-0 flex-1 min-h-0">
            <div class="lg:col-span-5 min-w-0 min-h-0 flex flex-col">
                @include('livewire.models.partials.order-list-panel')
            </div>

            <div class="lg:col-span-7 min-w-0 min-h-0 flex flex-col">
                @include('livewire.models.partials.order-dynamic-panel')
            </div>
        </div>
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-mwf-' . $checklistOrderId" />
    @endif
</div>

