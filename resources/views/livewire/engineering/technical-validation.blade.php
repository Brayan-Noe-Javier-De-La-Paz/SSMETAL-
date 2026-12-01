@php
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Ingeniería · Validación técnica y Planos"
            eyebrow="02 · Almacén e Ingeniería"
            icon="view.engineering"
            subtitle="Solo 2 pasos: sube planos PDF/DWG (Paso A) y aprueba la validación técnica para pasar a Calidad G1 (Paso B)"
            :help-steps="[
                'Paso A (Dibujo · Etapa 2): adjunta archivos PDF/DWG del pedido o simulación y cierra Dibujo si aplica.',
                'Paso B (Validación técnica · Etapa 4): revisa alimentación, camisa y modelo vinculado, anota observaciones y presiona «Validar y pasar a Calidad G1».',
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
