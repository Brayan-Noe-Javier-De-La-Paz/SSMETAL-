@php
    $isModelOnly = $tipo_pedido === 'modelo';
    $materialLabel = match ($tipo_pedido) {
        'modelo' => 'Material del modelo',
        'fundicion' => 'Material de fundición',
        default => 'Material',
    };
@endphp

<div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-4">
    <div class="flex items-start gap-3">
        <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
            <x-ui.icon name="field.product" size="md" />
        </span>
        <div>
            <div class="text-section text-ember-400">2. Producto, material y cantidad</div>
            <p class="text-meta">
                {{ $isModelOnly
                    ? 'Selecciona el producto, el material con el que se fabricará el modelo y la cantidad solicitada.'
                    : 'Selecciona la pieza, el material o aleación, la cantidad solicitada y el peso unitario.' }}
            </p>
        </div>
    </div>

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        <div class="min-w-0 space-y-1.5">
            <x-ui.field name="producto_id" label="Producto" :options="$products" wire:model.live="producto_id" autocomplete="off" required />
            <div class="flex flex-col items-start gap-1.5">
                <button
                    type="button"
                    wire:click="$dispatch('open-quick-catalog', { kind: 'product' })"
                    class="inline-flex items-center gap-1 text-xs font-medium text-ember-400 hover:text-ember-300 cursor-pointer"
                >
                    <x-ui.icon name="action.add" size="sm" />
                    <span>Nuevo producto</span>
                </button>
                @if ($selectedProduct)
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-ui.badge variant="neutral" icon="field.code">Interno: {{ $selectedProduct->codigo_interno }}</x-ui.badge>
                        @if ($selectedProduct->codigo_cliente)
                            <x-ui.badge variant="info">Cliente: {{ $selectedProduct->codigo_cliente }}</x-ui.badge>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="min-w-0 space-y-1.5">
            <x-ui.field
                name="material_id"
                :label="$materialLabel"
                :options="$materials"
                wire:model.live="material_id"
                autocomplete="off"
                required
            />
            <div class="flex justify-start">
                <button
                    type="button"
                    wire:click="$dispatch('open-quick-catalog', { kind: 'material', defaultMaterialKind: '{{ $isModelOnly ? 'modelo' : 'fundicion' }}' })"
                    class="inline-flex items-center gap-1 text-xs font-medium text-ember-400 hover:text-ember-300 cursor-pointer"
                >
                    <x-ui.icon name="action.add" size="sm" />
                    <span>Nuevo material</span>
                </button>
            </div>
        </div>

        <x-ui.field
            name="cantidad"
            :label="$isModelOnly ? 'Cantidad de modelos' : 'Cantidad de piezas'"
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
            placeholder="{{ $isModelOnly ? 'Dejar vacío si no aplica' : 'Ej. 25.5' }}"
            autocomplete="off"
            :required="! $isModelOnly"
        />

        @if (! $isModelOnly)
            <div class="min-w-0 space-y-1.5">
                <x-ui.field
                    name="nivel_fundicion_id"
                    label="Nivel de fundición"
                    :options="$levels"
                    wire:model.live="nivel_fundicion_id"
                    help="Opcional. Se incluye en el PDF de Orden de Compra Interna."
                    autocomplete="off"
                />
                <div class="flex justify-start">
                    <button
                        type="button"
                        wire:click="$dispatch('open-quick-catalog', { kind: 'level' })"
                        class="inline-flex items-center gap-1 text-xs font-medium text-ember-400 hover:text-ember-300 cursor-pointer"
                    >
                        <x-ui.icon name="action.add" size="sm" />
                        <span>Nuevo nivel</span>
                    </button>
                </div>
            </div>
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
