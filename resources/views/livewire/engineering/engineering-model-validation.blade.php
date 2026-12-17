@php
    use App\Support\Ui\Presets;

    $chips = [
        ['key' => 'pending', 'label' => 'Por validar', 'count' => $counts['pending']],
        ['key' => 'waiting_model', 'label' => 'En Dibujos y modelos', 'count' => $counts['waiting_model']],
        ['key' => 'validated', 'label' => 'Enviados a Calidad', 'count' => $counts['validated']],
        ['key' => 'all', 'label' => 'Todos', 'count' => $counts['all']],
    ];
@endphp

<div wire:poll.visible.15s class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Validación de Ingeniería"
            eyebrow="02 · Modelos, Calidad e Ingeniería"
            icon="view.engineering_validation"
            subtitle="Ingeniería realiza aquí la 1ª validación técnica del modelo y lo envía a Control de calidad para la 2ª validación"
            :help-steps="[
                '1. Dibujos y modelos acredita la foto física o termina la fabricación del modelo y lo envía aquí.',
                '2. Ingeniería adjunta plano/dibujo si falta, revisa contracción, ángulos y sobrematerial.',
                '3. Al aprobar la 1ª validación, el pedido pasa automáticamente a Control de calidad para la 2ª validación definitiva.',
            ]"
        >
            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrar validación de ingeniería">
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
                <x-ui.alert variant="bad" title="Revisa lo siguiente antes de validar" data-validation-alert>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            </div>
        @endif

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-5">
            @if ($rows === [])
                <x-ui.empty
                    icon="view.engineering_validation"
                    title="Sin pedidos en este filtro de Validación de Ingeniería"
                    hint="Cuando Dibujos y modelos acredite o fabrique un modelo, aparecerá en «Por validar» para realizar la 1ª validación de Ingeniería."
                />
            @else
                <div class="space-y-6 pb-2">
                    @if ($foundryRows !== [])
                        <section class="space-y-3" aria-label="Pedidos de fundición">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-2">
                                <div class="flex items-center gap-2">
                                    <h2 class="text-section font-semibold text-slate-50">Pedidos de fundición (PF)</h2>
                                    <x-ui.badge variant="ember">{{ count($foundryRows) }}</x-ui.badge>
                                </div>
                                <span class="text-meta">Acepta Plano de pieza y/o Dibujo de modelo (al menos 1 obligatorio para validar)</span>
                            </div>
                            <div class="grid gap-4 md:grid-cols-2">
                                @foreach ($foundryRows as $row)
                                    @include('livewire.engineering.partials.model-validation-card', ['row' => $row])
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if ($modelOnlyRows !== [])
                        <section class="space-y-3" aria-label="Pedidos de solo modelo">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-2">
                                <div class="flex items-center gap-2">
                                    <h2 class="text-section font-semibold text-slate-50">Pedidos de solo modelo (PM)</h2>
                                    <x-ui.badge variant="info">{{ count($modelOnlyRows) }}</x-ui.badge>
                                </div>
                                <span class="text-meta">Requiere Dibujo de modelo (1 archivo obligatorio para validar)</span>
                            </div>
                            <div class="grid gap-4 md:grid-cols-2">
                                @foreach ($modelOnlyRows as $row)
                                    @include('livewire.engineering.partials.model-validation-card', ['row' => $row])
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>
            @endif
        </div>
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-engval-' . $checklistOrderId" />
    @endif
</div>

