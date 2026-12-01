@php
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Ingeniería · Validación técnica y Planos"
            eyebrow="02 · Almacén e Ingeniería"
            icon="view.engineering"
            subtitle="Adjunta planos PDF/DWG y valida alimentación, camisa y simulación antes de pasar a Calidad"
            :help-steps="[
                'Filtra con un clic entre Pendientes, Validadas o Todas.',
                'Adjunta planos PDF o archivos DWG directamente en la tarjeta del pedido.',
                'Marca la validación técnica (Etapa 4) para habilitar la Compuerta 1 de Calidad.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="nav.warehouse" :href="route('warehouse.models')">
                Ver Almacén
            </x-ui.btn>
        </x-ui.page-header>

        <x-ui.card variant="flat">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar validaciones de ingeniería">
                    @foreach (['open' => 'Pendientes de validar', 'done' => 'Validadas', 'all' => 'Todas'] as $key => $label)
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
                icon="view.engineering"
                title="Sin pedidos pendientes en Ingeniería"
                hint="Los pedidos por dibujar o validar técnicamente aparecerán aquí."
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
