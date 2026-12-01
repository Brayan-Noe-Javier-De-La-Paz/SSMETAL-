@php
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Ingeniería · Validación técnica y Planos"
            eyebrow="Ingeniería"
            icon="view.engineering"
            subtitle="Planos PDF/DWG, validación de alimentación, camisa y simulación antes de liberación de Calidad"
        >
            <x-ui.btn variant="ghost" icon="nav.warehouse" :href="route('warehouse.models')">
                Ver Almacén
            </x-ui.btn>
        </x-ui.page-header>

        <x-ui.card variant="flat">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div class="min-w-0">
                    <label for="eng-status" class="{{ Presets::get('field.label') }}">Validación técnica (Etapa 4)</label>
                    <select id="eng-status" wire:model.live="statusFilter" class="{{ Presets::cls('field.control') }}">
                        <option value="open">Pendientes de validar</option>
                        <option value="done">Validadas</option>
                        <option value="all">Todas</option>
                    </select>
                </div>
                <x-ui.field
                    name="search"
                    label="Buscar pedido, producto o cliente"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Ej. SSMF-PF o bomba…"
                />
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

