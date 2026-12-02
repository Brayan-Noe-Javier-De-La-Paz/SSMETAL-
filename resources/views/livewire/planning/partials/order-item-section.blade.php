@php
    $isModelOnly = $tipo_pedido === 'modelo';
    $itemStepNumber = $isModelOnly ? 4 : 5;
@endphp

<div class="space-y-3">
    <div class="flex items-center gap-3">
        <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
            <x-ui.icon name="field.product" size="md" />
        </span>
        <div>
            <div class="text-label text-ember-400">{{ $itemStepNumber }}. Producto, material y cantidad</div>
            <p class="text-meta">
                {{ $isModelOnly
                    ? 'Selecciona el producto, el material con el que se fabricará el modelo y la cantidad solicitada.'
                    : 'Selecciona la pieza a fundir, la aleación o material, la cantidad de piezas y el peso unitario.' }}
            </p>
        </div>
    </div>

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        <div class="min-w-0 space-y-1.5">
            <x-ui.field name="producto_id" label="Producto" :options="$products" wire:model.live="producto_id" autocomplete="off" required />
            @if ($selectedProduct)
                <div class="flex flex-wrap items-center gap-1.5">
                    <x-ui.badge variant="neutral" icon="field.code">Interno: {{ $selectedProduct->codigo_interno }}</x-ui.badge>
                    @if ($selectedProduct->codigo_cliente)
                        <x-ui.badge variant="info">Cliente: {{ $selectedProduct->codigo_cliente }}</x-ui.badge>
                    @endif
                </div>
            @endif
        </div>

        <x-ui.field
            name="material_id"
            :label="$isModelOnly ? 'Material del modelo' : 'Material de fundición'"
            :options="$materials"
            wire:model.live="material_id"
            autocomplete="off"
            required
        />

        <x-ui.field
            name="cantidad"
            :label="$isModelOnly ? 'Cantidad (modelos)' : 'Cantidad (piezas)'"
            type="number"
            min="1"
            wire:model.live="cantidad"
            placeholder="Ej. 10"
            autocomplete="off"
            required
        />

        <x-ui.field
            name="peso_unitario_kg"
            label="Peso unitario (kg)"
            type="number"
            step="0.001"
            wire:model.live="peso_unitario_kg"
            placeholder="{{ $isModelOnly ? 'Opcional (dejar vacío si no aplica)' : 'Ej. 25.5' }}"
            autocomplete="off"
            :required="! $isModelOnly"
        />

        @if (! $isModelOnly)
            <x-ui.field
                name="nivel_fundicion_id"
                label="Nivel de fundición (opcional)"
                :options="$levels"
                wire:model.live="nivel_fundicion_id"
                autocomplete="off"
            />
        @endif
    </div>

    <x-ui.field
        name="observaciones"
        label="Observaciones del pedido"
        type="textarea"
        wire:model.blur="observaciones"
        placeholder="Ej. Empaque especial, acabado requerido o indicaciones de entrega…"
        autocomplete="off"
    />
</div>
