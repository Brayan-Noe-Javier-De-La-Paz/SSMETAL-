@php
    use App\Support\Ui\Presets;

    $chips = [
        ['key' => 'pending', 'label' => 'Por validar', 'count' => $counts['pending']],
        ['key' => 'waiting_model', 'label' => 'En Flujo de modelos', 'count' => $counts['waiting_model']],
        ['key' => 'validated', 'label' => 'Enviados a Calidad', 'count' => $counts['validated']],
        ['key' => 'all', 'label' => 'Todos', 'count' => $counts['all']],
    ];
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Validación de Ingeniería"
            eyebrow="02 · Modelos, Calidad e Ingeniería"
            icon="view.engineering_validation"
            subtitle="Ingeniería realiza aquí la 1ª validación técnica del modelo y lo envía a Control de calidad para la 2ª validación"
            :help-steps="[
                '1. Flujo de modelos acredita la foto física o termina la fabricación del modelo y lo envía aquí.',
                '2. Ingeniería revisa dibujos, contracción, ángulos y sobrematerial (sube Dibujo de modelo si es proyecto nuevo).',
                '3. Al aprobar la 1ª validación, el pedido pasa automáticamente a Control de calidad para la 2ª validación definitiva.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="nav.models_flow" :href="route('models.workflow')">
                Flujo de modelos
            </x-ui.btn>
            <x-ui.btn variant="secondary" icon="nav.quality" :href="route('quality.center')">
                Control de calidad
            </x-ui.btn>
        </x-ui.page-header>

        @if ($errors->any())
            <x-ui.alert variant="bad" title="Revisa lo siguiente antes de validar" data-validation-alert>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <x-ui.card variant="flat">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar validación de ingeniería">
                    @foreach ($chips as $chip)
                        <button
                            type="button"
                            wire:key="engval-chip-{{ $chip['key'] }}"
                            wire:click="setFilter('{{ $chip['key'] }}')"
                            class="{{ Presets::get('chip.base') }} {{ $filter === $chip['key'] ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                        >
                            <span>{{ $chip['label'] }}</span>
                            <span class="{{ Presets::get('chip.count') }}">{{ $chip['count'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="flex-1 lg:max-w-sm">
                    <x-ui.field
                        name="search"
                        label="Buscar pedido, OC Interna, producto o cliente"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Ej. SSMF-PF, OCI, cliente o pieza…"
                    />
                </div>
            </div>
        </x-ui.card>

        @if ($rows === [])
            <x-ui.empty
                icon="view.engineering_validation"
                title="Sin pedidos en este filtro de Validación de Ingeniería"
                hint="Cuando Flujo de modelos acredite o fabrique un modelo, aparecerá en «Por validar» para realizar la 1ª validación de Ingeniería."
            >
                <x-ui.btn size="sm" variant="secondary" icon="nav.models_flow" :href="route('models.workflow')">
                    Ir a Flujo de modelos
                </x-ui.btn>
            </x-ui.empty>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($rows as $row)
                    @include('livewire.engineering.partials.model-validation-card', ['row' => $row])
                @endforeach
            </div>
        @endif
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-engval-' . $checklistOrderId" />
    @endif
</div>

