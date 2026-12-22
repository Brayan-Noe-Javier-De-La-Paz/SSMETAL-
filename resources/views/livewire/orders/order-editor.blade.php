@php
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $groupedByCompany = [];
    /** @var iterable<int, \App\Models\Company> $companiesCollection */
    $companiesCollection = $companyList ?? [];
    foreach ($companiesCollection as $comp) {
        $groupedByCompany[(string) $comp->id] = [
            'code' => $comp->codigo,
            'name' => $comp->nombre,
            'items' => [],
        ];
    }

    foreach ($orders as $item) {
        $comp = $item->purchaseOrder?->company;
        $key = $comp ? (string) $comp->id : 'sin_empresa';
        if (! isset($groupedByCompany[$key])) {
            $groupedByCompany[$key] = [
                'code' => $comp?->codigo ?? '—',
                'name' => $comp?->nombre ?? 'Sin empresa',
                'items' => [],
            ];
        }
        $groupedByCompany[$key]['items'][] = $item;
    }

    $qtyVal = max(0, (int) $cantidad);
    $unitKgVal = max(0.0, (float) $peso_unitario_kg);
    $netKg = round($qtyVal * $unitKgVal, 3);
    $feedKg = round($netKg * 0.38, 3);
    $grossKg = round($netKg + $feedKg, 3);

    $totalPay = is_numeric($monto_total) ? (float) $monto_total : null;
    $advancePay = is_numeric($monto_anticipo) ? (float) $monto_anticipo : null;
    $remainingPay = $totalPay !== null ? max(0.0, $totalPay - ($advancePay ?? 0.0)) : null;
@endphp

<div class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            :title="$selectedOrder ? 'Editando ' . $selectedOrder->codigo : 'Editar pedidos'"
            eyebrow="01 · Comercial y planeación"
            icon="view.order_editor"
            subtitle="Selecciona un pedido de cualquier empresa para editarlo con el mismo formato de Nuevo pedido; al guardar se regenera automáticamente el PDF de Orden de compra interna."
            :help-steps="[
                '1. Selecciona un pedido de la columna de SFS o SSMF para abrir su formulario completo.',
                '2. Edita los datos de la Orden de compra, Producto, Pago o Maquinado y guarda: el PDF de OC Interna se regenera automáticamente.',
                '3. En la sección 5 puedes ver, descargar, reemplazar o eliminar los dibujos y fotos del modelo.',
            ]"
        >
            @if ($selectedOrder)
                <x-ui.btn size="sm" variant="ghost" icon="action.back" wire:click="clearSelection">
                    Volver a pedidos
                </x-ui.btn>
            @else
                <div class="w-full sm:w-72">
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Buscar folio, OC interna, cliente o pieza…"
                        aria-label="Buscar pedido generado"
                        class="{{ Presets::cls('field.control') }} py-2 text-xs"
                    />
                </div>
            @endif
        </x-ui.page-header>

        <div wire:loading.grid wire:target="search,clearSelection" class="grid-cols-1 lg:grid-cols-2 gap-4 flex-1 min-h-0" aria-busy="true" role="status">
            <span class="sr-only">Cargando listado de pedidos…</span>
            @for ($col = 0; $col < 2; $col++)
                <div class="rounded-2xl border border-white/10 bg-ink-900/75 p-4 space-y-3">
                    <div class="flex items-center justify-between border-b border-white/10 pb-2.5">
                        <div class="h-5 w-40 rounded-md ssmf-skeleton"></div>
                        <div class="h-4 w-16 rounded ssmf-skeleton"></div>
                    </div>
                    @for ($i = 0; $i < 4; $i++)
                        <div class="h-20 w-full rounded-xl ssmf-skeleton"></div>
                    @endfor
                </div>
            @endfor
        </div>

        <div wire:loading.flex wire:target="selectOrder" class="flex-1 min-h-0 flex-col gap-4" aria-busy="true" role="status">
            <x-ui.skeleton variant="order-form" />
        </div>

        <div wire:loading.remove wire:target="search,clearSelection,selectOrder" class="flex-1 min-h-0 flex flex-col">
        @if (! $selectedOrder)
            {{-- Pantalla 1: 2 columnas lado a lado (una por empresa) con scroll interno --}}
            <div class="grid gap-4 lg:grid-cols-2 items-stretch min-w-0 flex-1 min-h-0">
                @foreach ($groupedByCompany as $companyKey => $group)
                    <div
                        wire:key="oe-company-{{ $companyKey }}"
                        class="min-h-0 flex flex-col rounded-2xl border border-white/10 bg-ink-900/75 p-4 gap-3"
                    >
                        <div class="shrink-0 flex items-center justify-between gap-2 border-b border-white/10 pb-2.5">
                            <div class="flex items-center gap-2 min-w-0">
                                <x-ui.badge variant="ember">{{ $group['code'] }}</x-ui.badge>
                                <span class="text-sm font-semibold text-slate-100 truncate">{{ $group['name'] }}</span>
                            </div>
                            <span class="text-meta num shrink-0">{{ count($group['items']) }} {{ count($group['items']) === 1 ? 'pedido' : 'pedidos' }}</span>
                        </div>

                        @if ($group['items'] === [])
                            <div class="flex-1 flex items-center justify-center py-8 text-center">
                                <span class="text-meta">Sin pedidos para {{ $group['code'] }} con este filtro.</span>
                            </div>
                        @else
                            <div class="flex-1 min-h-0 overflow-y-auto space-y-2 pr-1">
                                @foreach ($group['items'] as $item)
                                    <button
                                        type="button"
                                        wire:key="ord-edit-item-{{ $item->id }}"
                                        wire:click="selectOrder({{ $item->id }})"
                                        class="w-full text-left rounded-xl border border-white/10 bg-white/3 hover:border-ember-500/50 hover:bg-ember-500/8 p-3.5 transition-colors cursor-pointer"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-bold text-slate-50 num">{{ $item->codigo }}</span>
                                            <x-ui.badge :variant="$item->isModelOnlyRoute() ? 'info' : 'ember'">
                                                {{ $item->isModelOnlyRoute() ? 'Solo modelo' : 'Fundición' }}
                                            </x-ui.badge>
                                        </div>
                                        <div class="text-xs text-slate-200 truncate mt-1">
                                            {{ $item->purchaseOrder?->numero_interno ?: 'Sin OC interna' }} · {{ $item->purchaseOrder?->client?->nombre ?? '—' }}
                                        </div>
                                        <div class="text-meta truncate mt-0.5">
                                            {{ $item->product?->nombre ?? '—' }} · {{ Format::pieces($item->cantidad) }}
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            {{-- Pantalla 2: Formulario completo a todo el ancho, idéntico a Nuevo pedido --}}
            <div class="flex-1 min-h-0 overflow-y-auto pr-1 space-y-4 pb-4">
                @if ($errors->any())
                    <x-ui.alert variant="bad" title="Revisa los datos del formulario">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @endif

                <x-ui.card variant="solid" class="space-y-5" data-dirty-guard>
                    {{-- 1. Datos de la orden de compra --}}
                    <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-3">
                        <div class="flex items-center gap-3">
                            <span class="h-10 w-10 rounded-xl border border-ember-500/35 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                                <x-ui.icon name="nav.purchases" size="md" />
                            </span>
                            <div>
                                <div class="text-section text-ember-400">1. Datos de la orden de compra</div>
                                <p class="text-meta">
                                    {{ $selectedOrder->purchaseOrder?->company?->codigo ?? '—' }} · {{ $selectedOrder->purchaseOrder?->client?->nombre ?? '—' }}. Al guardar se regenera automáticamente el PDF de OC Interna.
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <x-ui.field name="po_numero_interno" label="Orden de compra interna" wire:model.blur="po_numero_interno" help="Folio interno único en el sistema, distinto del código de producto." required />
                            <x-ui.field name="po_numero_cliente" label="OC externa del cliente" wire:model.blur="po_numero_cliente" placeholder="Ingresa la OC externa del cliente" help="Folio enviado por el cliente. No confundir con el código de pieza." />
                            <x-ui.field name="po_fecha_compra" label="Fecha de compra" type="date" wire:model.blur="po_fecha_compra" help="Fecha en que se recibió la orden de compra." />
                            <x-ui.field name="po_fecha_compromiso" label="Fecha compromiso" type="date" wire:model.blur="po_fecha_compromiso" help="Fecha acordada de entrega; define la prioridad en Backlog." />
                        </div>
                        <x-ui.field name="po_observaciones" label="Observaciones de la OC (opcional)" wire:model.blur="po_observaciones" />
                        <div class="flex items-center gap-2 text-xs text-slate-400">
                            <x-ui.icon name="field.date" size="sm" class="text-ember-400 shrink-0" />
                            <span>La OC Interna (numérica) y la OC Externa (documento del cliente) son independientes de los códigos del producto o modelo.</span>
                        </div>
                    </div>

                    {{-- 2. Producto y cantidad --}}
                    <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-xl border border-ember-500/35 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                                    <x-ui.icon name="field.product" size="md" />
                                </span>
                                <div>
                                    <div class="text-section text-ember-400">2. Producto y cantidad</div>
                                    <p class="text-meta">Selecciona la pieza, aleación, cantidad solicitada, peso unitario y nivel de fundición.</p>
                                </div>
                            </div>
                            @if ($hasWorkOrders)
                                <x-ui.badge variant="warn">Cantidad y peso bloqueados por producción iniciada</x-ui.badge>
                            @endif
                        </div>

                        @php
                            $selectedProdObj = $products->firstWhere('id', (int) $producto_id);
                        @endphp
                        <div class="grid gap-4 lg:grid-cols-12 items-stretch">
                            <div class="min-w-0 lg:col-span-7 grid gap-3 sm:grid-cols-2">
                                <div class="min-w-0">
                                    <label class="{{ Presets::get('field.label') }}">Producto / Pieza</label>
                                    <select wire:model.live="producto_id" class="{{ Presets::cls('field.control') }}">
                                        @foreach ($products as $prod)
                                            <option wire:key="oe-prod-{{ $prod->id }}" value="{{ $prod->id }}">{{ $prod->codigo_interno }} · {{ $prod->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="min-w-0">
                                    <label class="{{ Presets::get('field.label') }}">Material / Aleación</label>
                                    <select wire:model.live="material_id" class="{{ Presets::cls('field.control') }}">
                                        @foreach ($materials as $mat)
                                            <option wire:key="oe-mat-{{ $mat->id }}" value="{{ $mat->id }}">{{ $mat->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="min-w-0 lg:col-span-5 rounded-xl border border-white/10 bg-ink-950/50 p-3.5 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-label text-slate-300 flex items-center gap-1.5">
                                        <x-ui.icon name="field.product" size="sm" class="text-ember-400" />
                                        <span>Ficha del producto</span>
                                    </span>
                                    <x-ui.badge :variant="$selectedProdObj ? 'ok' : 'neutral'">
                                        {{ $selectedProdObj ? 'Seleccionado' : 'Sin seleccionar' }}
                                    </x-ui.badge>
                                </div>
                                @if ($selectedProdObj)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-ui.badge variant="neutral" icon="field.code">Interno: {{ $selectedProdObj->codigo_interno }}</x-ui.badge>
                                        @if ($selectedProdObj->codigo_cliente)
                                            <x-ui.badge variant="info">Cliente: {{ $selectedProdObj->codigo_cliente }}</x-ui.badge>
                                        @endif
                                        @if ($selectedProdObj->material)
                                            <x-ui.badge variant="ember" icon="field.material">{{ $selectedProdObj->material->nombre }}</x-ui.badge>
                                        @endif
                                    </div>
                                @else
                                    <p class="text-meta">Selecciona un producto para ver su ficha técnica.</p>
                                @endif
                            </div>
                        </div>

                        @if (! $selectedOrder->isModelOnlyRoute())
                            <div class="grid gap-4 lg:grid-cols-12 items-stretch">
                                <div class="min-w-0 lg:col-span-4 rounded-xl border border-white/10 bg-ink-950/50 p-3.5 space-y-3">
                                    <x-ui.field name="cantidad" label="Cantidad de piezas" type="number" min="1" wire:model.live="cantidad" :disabled="$hasWorkOrders" />
                                    <x-ui.field name="peso_unitario_kg" label="Peso unitario (kg)" type="number" step="0.001" min="0" wire:model.live="peso_unitario_kg" :disabled="$hasWorkOrders" />
                                    <div class="min-w-0">
                                        <label class="{{ Presets::get('field.label') }}">Nivel de fundición</label>
                                        <select wire:model.live="nivel_fundicion_id" class="{{ Presets::cls('field.control') }}">
                                            @foreach ($castingLevels as $lvl)
                                                <option wire:key="oe-lvl-{{ $lvl->id }}" value="{{ $lvl->id }}">Nivel {{ $lvl->nivel }} · {{ $lvl->nombre }}</option>
                                            @endforeach
                                        </select>
                                        <p class="text-meta mt-1">Se incluye automáticamente en el PDF de OC Interna.</p>
                                    </div>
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
                            <div class="grid gap-4 md:grid-cols-2">
                                <x-ui.field name="cantidad" label="Cantidad de modelos" type="number" min="1" wire:model.live="cantidad" :disabled="$hasWorkOrders" />
                                <x-ui.field name="peso_unitario_kg" label="Peso unitario (kg)" type="number" step="0.001" min="0" wire:model.live="peso_unitario_kg" :disabled="$hasWorkOrders" />
                            </div>
                        @endif

                        @if (! $selectedOrder->isModelOnlyRoute())
                            <div class="grid gap-3 md:grid-cols-3">
                                <div class="rounded-xl border border-white/10 bg-ink-950/60 p-3.5 flex items-center gap-3">
                                    <span class="h-10 w-10 rounded-xl border border-white/15 bg-white/5 text-slate-300 flex items-center justify-center shrink-0">
                                        <x-ui.icon name="field.product" size="md" />
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-label text-slate-400">Cantidad de piezas</div>
                                        <div class="text-lg font-bold text-slate-50 num mt-0.5">{{ Format::pieces($qtyVal) }}</div>
                                        <div class="text-meta num">Peso unitario: {{ Format::kg($unitKgVal) }}</div>
                                    </div>
                                </div>
                                <div class="rounded-xl border border-ember-500/35 bg-ember-500/10 p-3.5 flex items-center gap-3">
                                    <span class="h-10 w-10 rounded-xl border border-ember-500/35 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                                        <x-ui.icon name="field.weight" size="md" />
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-label text-ember-300">Peso neto total</div>
                                        <div class="text-lg font-bold text-ember-300 num mt-0.5">{{ Format::kg($netKg) }}</div>
                                        <div class="text-meta num">{{ $qtyVal }} pzas × {{ Format::kg($unitKgVal) }}</div>
                                    </div>
                                </div>
                                <div class="rounded-xl border border-info/35 bg-info/10 p-3.5 flex items-center gap-3">
                                    <span class="h-10 w-10 rounded-xl border border-info/35 bg-info/15 text-info flex items-center justify-center shrink-0">
                                        <x-ui.icon name="view.process" size="md" />
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-label text-info">Peso bruto est. c/ alimentación (+38%)</div>
                                        <div class="text-lg font-bold text-info num mt-0.5">{{ Format::kg($grossKg) }}</div>
                                        <div class="text-meta num">Alimentación: +{{ Format::kg($feedKg) }}</div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <x-ui.field name="observaciones" label="Observaciones del pedido (opcional)" type="textarea" wire:model.blur="observaciones" />
                    </div>

                    {{-- 3. Condiciones y monto de pago (solo perfiles financieros) --}}
                    @if ($canViewFinancials)
                        <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <span class="h-10 w-10 rounded-xl border border-ember-500/35 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                                        <x-ui.icon name="nav.purchases" size="md" />
                                    </span>
                                    <div>
                                        <div class="text-section text-ember-400">3. Condiciones y monto de pago</div>
                                        <p class="text-meta">Sección confidencial de Ventas.</p>
                                    </div>
                                </div>
                                <x-ui.badge variant="ember">Confidencial · Solo Ventas</x-ui.badge>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                                <div class="min-w-0">
                                    <label class="{{ Presets::get('field.label') }}">Tipo de pago</label>
                                    <select wire:model.live="tipo_pago" class="{{ Presets::cls('field.control') }}">
                                        <option value="">Sin especificar</option>
                                        @foreach (Labels::options('payment_terms') as $k => $v)
                                            <option wire:key="oe-pay-{{ $k }}" value="{{ $k }}">{{ $v }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <x-ui.field name="monto_total" label="Total a pagar (MXN)" type="number" step="0.01" min="0" wire:model.live="monto_total" />
                                <x-ui.field name="monto_anticipo" label="Anticipo inicial (MXN)" type="number" step="0.01" min="0" wire:model.live="monto_anticipo" />
                                <x-ui.field name="fecha_proximo_pago" label="Fecha acordada para liquidar" type="date" wire:model.blur="fecha_proximo_pago" />
                            </div>

                            <div class="rounded-xl border border-white/10 bg-ink-950/60 p-3.5 space-y-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-semibold text-slate-200">Resumen de pago</span>
                                    <x-ui.badge :variant="$tipo_pago !== '' ? 'ember' : 'neutral'">
                                        {{ $tipo_pago !== '' ? Labels::get('payment_terms', $tipo_pago) : 'Sin definir' }}
                                    </x-ui.badge>
                                </div>
                                <div class="grid gap-3 md:grid-cols-3">
                                    <div class="rounded-lg border border-white/10 bg-white/3 p-2.5">
                                        <div class="text-meta">Total del pedido</div>
                                        <div class="text-sm font-bold text-slate-100 num mt-0.5">{{ $totalPay !== null ? Format::money($totalPay) : '—' }}</div>
                                    </div>
                                    <div class="rounded-lg border border-white/10 bg-white/3 p-2.5">
                                        <div class="text-meta">Abonado / anticipo</div>
                                        <div class="text-sm font-bold text-ok num mt-0.5">{{ $advancePay !== null ? Format::money($advancePay) : '—' }}</div>
                                    </div>
                                    <div class="rounded-lg border border-white/10 bg-white/3 p-2.5">
                                        <div class="text-meta">Resta por pagar</div>
                                        <div class="text-sm font-bold text-ember-300 num mt-0.5">{{ $remainingPay !== null ? Format::money($remainingPay) : '—' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- 4. Tipo de pedido --}}
                    <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-3">
                        <div class="flex items-center gap-3">
                            <span class="h-10 w-10 rounded-xl border border-ember-500/35 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                                <x-ui.icon name="misc.rules" size="md" />
                            </span>
                            <div>
                                <div class="text-section text-ember-400">4. Tipo de pedido</div>
                                <p class="text-meta">Ruta asignada al crear este pedido.</p>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border p-4 {{ ! $selectedOrder->isModelOnlyRoute() ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-ink-950/40 opacity-50' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-semibold text-sm text-slate-50 flex items-center gap-3">
                                        <span class="h-10 w-10 rounded-xl border border-ember-500/35 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                                            <x-ui.icon name="view.process" size="md" />
                                        </span>
                                        <span>Fundición de piezas</span>
                                    </span>
                                    <x-ui.badge variant="info">Ruta completa</x-ui.badge>
                                </div>
                                <p class="text-meta mt-2">Revisión o fabricación del modelo → Calidad → Hoja de Proceso → Fundición → Embarque.</p>
                            </div>
                            <div class="rounded-xl border p-4 {{ $selectedOrder->isModelOnlyRoute() ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-ink-950/40 opacity-50' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-semibold text-sm text-slate-50 flex items-center gap-3">
                                        <span class="h-10 w-10 rounded-xl border border-warn/35 bg-warn/15 text-warn flex items-center justify-center shrink-0">
                                            <x-ui.icon name="phase.model_fabrication" size="md" />
                                        </span>
                                        <span>Solo Fabricación de Modelo</span>
                                    </span>
                                    <x-ui.badge variant="warn">Ruta corta · Cierra en CAL</x-ui.badge>
                                </div>
                                <p class="text-meta mt-2">Plano o medidas → Fabricación de Modelo → Liberación de Calidad, donde concluye el pedido.</p>
                            </div>
                        </div>
                    </div>

                    {{-- 5. ¿Requiere maquinado posterior? --}}
                    @if (! $selectedOrder->isModelOnlyRoute())
                        <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-3">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-xl border border-ember-500/35 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                                    <x-ui.icon name="nav.machining" size="md" />
                                </span>
                                <div>
                                    <div class="text-section text-ember-400">5. ¿Requiere maquinado posterior?</div>
                                    <p class="text-meta">Indica si las piezas pasarán por Maquinados después de fundición y acabados.</p>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <button
                                    type="button"
                                    wire:click="$set('requiere_maquinado', true)"
                                    class="text-left rounded-xl border p-4 transition cursor-pointer {{ $requiere_maquinado ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-ink-950/50 hover:bg-white/5' }}"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="font-semibold text-sm text-slate-50 flex items-center gap-3">
                                            <span class="h-10 w-10 rounded-xl border border-ember-500/35 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                                                <x-ui.icon name="nav.machining" size="md" />
                                            </span>
                                            <span>Sí, necesitará maquinado</span>
                                        </span>
                                        <x-ui.badge variant="ember">Con maquinado</x-ui.badge>
                                    </div>
                                    <p class="text-meta mt-2">Las piezas pasarán por el área de Maquinados antes de su liberación final y embarque.</p>
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('requiere_maquinado', false)"
                                    class="text-left rounded-xl border p-4 transition cursor-pointer {{ ! $requiere_maquinado ? 'border-ok bg-ok/15' : 'border-white/10 bg-ink-950/50 hover:bg-white/5' }}"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="font-semibold text-sm text-slate-50 flex items-center gap-3">
                                            <span class="h-10 w-10 rounded-xl border border-ok/35 bg-ok/15 text-ok flex items-center justify-center shrink-0">
                                                <x-ui.icon name="state.approved" size="md" />
                                            </span>
                                            <span>No, no necesitará</span>
                                        </span>
                                        <x-ui.badge variant="ok">Sin maquinado</x-ui.badge>
                                    </div>
                                    <p class="text-meta mt-2">Las piezas se entregan en estado de fundición y acabado sin maquinado posterior.</p>
                                </button>
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-white/10">
                        <div class="space-y-0.5">
                            <span class="text-meta block">Al guardar se regenerará y reemplazará automáticamente el PDF de Orden de compra interna.</span>
                            <span data-dirty-hint class="text-xs text-slate-400 block">Sin cambios pendientes por guardar.</span>
                        </div>
                        <x-ui.btn variant="primary" icon="action.save" wire:click="saveOrder" wire:loading.attr="disabled" data-dirty-submit disabled>
                            Guardar cambios y actualizar PDF de OC
                        </x-ui.btn>
                    </div>
                </x-ui.card>

                {{-- Visor de archivos actuales del pedido (solo consulta; dibujos/modelos se gestionan en Dibujos y modelos) --}}
                <x-ui.card variant="flat" class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-label text-slate-300">Archivos actuales del pedido (solo consulta)</div>
                        <span class="text-meta num">{{ $drawingAttachments->count() + ($ocAttachment ? 1 : 0) }} archivo(s)</span>
                    </div>

                    @if ($ocAttachment)
                        <div class="space-y-1.5">
                            <div class="text-label text-slate-300">Orden de compra interna (se regenera automáticamente al guardar)</div>
                            <x-ui.attachment-row wire:key="oe-oc-{{ $ocAttachment->id }}" :attachment="$ocAttachment" />
                        </div>
                    @endif

                    <div class="space-y-2 pt-2 border-t border-white/10">
                        <div class="text-label text-slate-300">Dibujos, planos y modelo ({{ $drawingAttachments->count() }})</div>
                        @if ($drawingAttachments->isEmpty())
                            <p class="text-meta">Sin dibujos, planos ni fotos del modelo adjuntas (se suben, reemplazan o eliminan en <strong>Dibujos y modelos</strong>).</p>
                        @else
                            <div class="space-y-1.5">
                                @foreach ($drawingAttachments as $att)
                                    <x-ui.attachment-row
                                        wire:key="oe-draw-{{ $att->id }}"
                                        :attachment="$att"
                                    />
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-ui.card>

                {{-- Zona de peligro: Eliminación permanente (exclusivo Master) --}}
                @if ($isMaster)
                    <div class="rounded-2xl border border-bad/45 bg-bad/8 p-5 space-y-3 mt-6">
                        <div class="flex items-start gap-3">
                            <span class="h-10 w-10 rounded-xl border border-bad/45 bg-bad/15 text-bad flex items-center justify-center shrink-0">
                                <x-ui.icon name="action.delete" size="md" />
                            </span>
                            <div>
                                <div class="text-sm font-bold text-bad">Zona de peligro · Eliminar pedido permanentemente (Exclusivo Master)</div>
                                <p class="text-meta mt-0.5">
                                    Esta acción elimina por completo el pedido <strong class="text-slate-100 num">{{ $selectedOrder->codigo }}</strong>, todos sus documentos adjuntos (PDFs, planos, dibujos, fotos) y registros asociados en el sistema. Solo quedará constancia de la eliminación en la bitácora de auditoría.
                                </p>
                            </div>
                        </div>

                        <x-ui.field
                            name="deleteReason"
                            label="Motivo de la eliminación (opcional, se guarda en bitácora)"
                            wire:model.blur="deleteReason"
                            placeholder="Indica el motivo de la eliminación"
                        />

                        <label class="flex items-start gap-2.5 text-xs text-slate-100 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                wire:model.live="confirmDeleteOrder"
                                class="mt-0.5 rounded border-bad/60 bg-ink-950 text-bad focus:ring-bad/50"
                            />
                            <span>
                                Confirmo como <strong>Master</strong> eliminar permanentemente el pedido <strong class="num">{{ $selectedOrder->codigo }}</strong> y todos sus archivos (acción irreversible).
                            </span>
                        </label>

                        @error('deleteOrder')
                            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                        @enderror

                        <div class="flex justify-end pt-1">
                            <x-ui.btn
                                size="sm"
                                variant="danger"
                                icon="action.delete"
                                wire:click="deleteSelectedOrder"
                                wire:loading.attr="disabled"
                                :disabled="! $confirmDeleteOrder"
                            >
                                Eliminar pedido permanentemente
                            </x-ui.btn>
                        </div>
                    </div>
                @endif
            </div>
        @endif
        </div>
    </x-ui.page>
</div>
