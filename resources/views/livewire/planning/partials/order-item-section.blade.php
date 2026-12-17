@php
    $isModelOnly = $tipo_pedido === 'modelo';
@endphp

<div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-4">
    <div class="flex items-start gap-3">
        <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
            <x-ui.icon name="field.product" size="md" />
        </span>
        <div>
            <div class="text-section text-ember-400">2. Producto y cantidad</div>
            <p class="text-meta">
                {{ $isModelOnly
                    ? 'Selecciona el producto y la cantidad de modelos solicitados. El material se toma automáticamente de la ficha del producto.'
                    : 'Selecciona el producto, la cantidad solicitada y el peso unitario. El material se asigna automáticamente desde la ficha del producto.' }}
            </p>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-12 items-stretch">
        <div class="min-w-0 lg:col-span-7 space-y-1.5">
            <x-ui.searchable-select
                name="producto_id"
                label="Producto"
                :options="$productOptions"
                :value="$producto_id"
                wire-model="producto_id"
                code-label="Interno"
                secondary-code-label="Cliente"
                placeholder="Buscar por nombre, código interno (B/Q), código del cliente o material…"
                empty-text="Sin productos coincidentes; puedes crearlo abajo con + Nuevo producto."
                help="Código interno de pieza (inicia regularmente con B o Q) y código de modelo del cliente son independientes de las órdenes de compra."
                required
            />
            <div class="flex justify-start pt-0.5">
                <x-ui.btn
                    size="sm"
                    variant="quick"
                    icon="action.add"
                    wire:click="$dispatch('open-quick-catalog', { kind: 'product' })"
                >
                    Nuevo producto
                </x-ui.btn>
            </div>
        </div>

        <div class="min-w-0 lg:col-span-5">
            <div class="flex h-full flex-col justify-between gap-2.5 rounded-xl border border-white/10 bg-ink-950/60 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-1.5">
                        <x-ui.icon name="field.product" size="sm" class="{{ $selectedProduct ? 'text-ember-400' : 'text-slate-500' }} shrink-0" />
                        <span class="text-label">Ficha del producto</span>
                    </div>
                    @if (! $selectedProduct)
                        <x-ui.badge variant="neutral">Sin seleccionar</x-ui.badge>
                    @endif
                </div>

                @if ($selectedProduct)
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-ui.badge variant="neutral" icon="field.code">Interno: {{ $selectedProduct->codigo_interno }}</x-ui.badge>
                        @if ($selectedProduct->codigo_cliente)
                            <x-ui.badge variant="info">Cliente: {{ $selectedProduct->codigo_cliente }}</x-ui.badge>
                        @endif
                        @if ($selectedProduct->material)
                            <x-ui.badge variant="ember" icon="field.material">Material: {{ $selectedProduct->material->nombre }}</x-ui.badge>
                        @endif
                    </div>
                    <p class="text-meta">Si la pieza requiere otro material, regístrala con un código interno distinto desde <strong>+ Nuevo producto</strong>.</p>
                @else
                    <div class="flex flex-wrap items-center gap-1.5" aria-hidden="true">
                        <span class="inline-flex h-6 w-28 items-center gap-1.5 rounded-full border border-dashed border-white/15 bg-white/6 px-2.5">
                            <span class="size-2.5 shrink-0 rounded-full bg-white/15"></span>
                            <span class="h-2 flex-1 rounded-full bg-white/10"></span>
                        </span>
                        <span class="inline-flex h-6 w-24 items-center gap-1.5 rounded-full border border-dashed border-info/25 bg-info/8 px-2.5">
                            <span class="h-2 flex-1 rounded-full bg-info/20"></span>
                        </span>
                        <span class="inline-flex h-6 w-36 items-center gap-1.5 rounded-full border border-dashed border-ember-400/25 bg-ember-500/8 px-2.5">
                            <span class="size-2.5 shrink-0 rounded-full bg-ember-400/25"></span>
                            <span class="h-2 flex-1 rounded-full bg-ember-400/20"></span>
                        </span>
                    </div>
                    <p class="text-meta">Al seleccionar un producto se cargan automáticamente su material asignado y peso unitario de catálogo.</p>
                @endif
            </div>
        </div>
    </div>

    @if (! $isModelOnly)
        <div class="grid gap-4 lg:grid-cols-12 items-stretch">
            <div class="min-w-0 lg:col-span-4 rounded-xl border border-white/10 bg-ink-950/50 p-3.5 space-y-3">
                <x-ui.field
                    name="cantidad"
                    label="Cantidad de piezas"
                    type="number"
                    min="1"
                    max="1000000"
                    step="1"
                    inputmode="numeric"
                    data-input-mask="integer"
                    wire:model.live="cantidad"
                    placeholder="Ingresa la cantidad"
                    autocomplete="off"
                    required
                />
                <x-ui.field
                    name="peso_unitario_kg"
                    label="Peso unitario (kg)"
                    type="number"
                    step="0.001"
                    min="0.001"
                    max="999999"
                    inputmode="decimal"
                    data-input-mask="decimal"
                    wire:model.live="peso_unitario_kg"
                    placeholder="Ingresa el peso en kg"
                    autocomplete="off"
                    required
                />
                <x-ui.field
                    name="nivel_fundicion_id"
                    label="Nivel de fundición"
                    :options="$levels"
                    wire:model.live="nivel_fundicion_id"
                    help="Predeterminado: Nivel 3 (estándar comercial). Se incluye en el PDF de OC Interna."
                    autocomplete="off"
                />
            </div>

            <div class="min-w-0 lg:col-span-8">
                <x-ui.casting-level-spec
                    :level="$selectedLevel"
                    :total-characteristics="$totalLevelCharacteristics"
                    :expanded="true"
                />
            </div>
        </div>
    @else
        <div class="grid gap-3 md:grid-cols-2 items-start">
            <x-ui.field
                name="cantidad"
                label="Cantidad de modelos"
                type="number"
                min="1"
                max="1000000"
                step="1"
                inputmode="numeric"
                data-input-mask="integer"
                wire:model.live="cantidad"
                placeholder="Ingresa la cantidad"
                autocomplete="off"
                required
            />
            <x-ui.field
                name="peso_unitario_kg"
                label="Peso unitario (kg)"
                type="number"
                step="0.001"
                min="0"
                max="999999"
                inputmode="decimal"
                data-input-mask="decimal"
                wire:model.live="peso_unitario_kg"
                placeholder="Dejar vacío si no aplica"
                autocomplete="off"
            />
        </div>
    @endif

    @php
        $qtyInt = (int) ($cantidad ?: 0);
        $unitKgFloat = (float) ($peso_unitario_kg ?: 0);
        $totalCalculatedKg = $qtyInt * $unitKgFloat;
        $grossEstimatedKg = round($totalCalculatedKg * 1.38, 1);
        $feedingAllowanceKg = max(0, round($grossEstimatedKg - $totalCalculatedKg, 1));
    @endphp
    <div class="grid gap-3 {{ $isModelOnly ? 'sm:grid-cols-2' : 'sm:grid-cols-3' }}">
        <div class="rounded-xl border border-white/10 bg-ink-950/50 p-3.5 flex items-center gap-3 min-w-0">
            <span class="h-10 w-10 rounded-xl border border-white/15 bg-white/5 text-slate-300 flex items-center justify-center shrink-0">
                <x-ui.icon name="field.quantity" size="md" />
            </span>
            <div class="min-w-0">
                <div class="text-label text-slate-400">Cantidad de piezas</div>
                <div class="text-xl sm:text-2xl font-bold text-slate-100 num">{{ $qtyInt }} pzas</div>
                <div class="text-xs text-slate-400 num truncate">Peso unitario: {{ \App\Support\Format::kg($unitKgFloat, 1) }}</div>
            </div>
        </div>

        <div class="rounded-xl border border-ember-500/35 bg-ember-500/10 p-3.5 flex items-center gap-3 min-w-0">
            <span class="h-10 w-10 rounded-xl border border-ember-500/40 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                <x-ui.icon name="field.weight" size="md" />
            </span>
            <div class="min-w-0">
                <div class="text-label text-slate-300">Peso neto total</div>
                <div class="text-xl sm:text-2xl font-bold text-ember-400 num">{{ \App\Support\Format::kg($totalCalculatedKg, 1) }}</div>
                <div class="text-xs text-slate-300 num truncate">{{ $qtyInt }} pzas × {{ \App\Support\Format::kg($unitKgFloat, 1) }}</div>
            </div>
        </div>

        @if (! $isModelOnly)
            <div class="rounded-xl border border-info/30 bg-info/10 p-3.5 flex items-center gap-3 min-w-0">
                <span class="h-10 w-10 rounded-xl border border-info/40 bg-info/15 text-info flex items-center justify-center shrink-0">
                    <x-ui.icon name="phase.melting" size="md" />
                </span>
                <div class="min-w-0">
                    <div class="text-label text-slate-300">Peso bruto est. c/ alimentación (+38%)</div>
                    <div class="text-xl sm:text-2xl font-bold text-slate-100 num">{{ \App\Support\Format::kg($grossEstimatedKg, 1) }}</div>
                    <div class="text-xs text-slate-300 num truncate">Alimentación: +{{ \App\Support\Format::kg($feedingAllowanceKg, 1) }}</div>
                </div>
            </div>
        @endif
    </div>

    <x-ui.field
        name="observaciones"
        label="Observaciones del pedido"
        type="textarea"
        wire:model.blur="observaciones"
        placeholder="Agrega observaciones o indicaciones del pedido"
        autocomplete="off"
    />
</div>
