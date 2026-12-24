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
                            <div class="flex-1 min-h-0 overflow-y-auto space-y-2.5 pr-1">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $itemMeta = $orderMetaById[$item->id] ?? [
                                            'stage' => 'initial',
                                            'edit_label' => 'Edición libre',
                                            'edit_variant' => 'ok',
                                            'accent' => 'row-accent-ok',
                                            'status_text' => 'En Flujo de modelos',
                                            'hint' => 'Todos los campos y documentos editables',
                                        ];
                                    @endphp
                                    <button
                                        type="button"
                                        wire:key="ord-edit-item-{{ $item->id }}"
                                        wire:click="selectOrder({{ $item->id }})"
                                        class="w-full text-left rounded-xl border border-white/10 bg-white/3 hover:border-ember-500/50 hover:bg-ember-500/8 p-3.5 space-y-2 transition-colors duration-150 cursor-pointer {{ $itemMeta['accent'] }}"
                                    >
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="text-sm font-bold text-slate-50 num whitespace-nowrap">{{ $item->codigo }}</span>
                                                <x-ui.badge :variant="$item->isModelOnlyRoute() ? 'info' : 'ember'">
                                                    {{ $item->isModelOnlyRoute() ? 'Solo modelo' : 'Fundición' }}
                                                </x-ui.badge>
                                            </div>
                                            <x-ui.badge :variant="$itemMeta['edit_variant']">
                                                {{ $itemMeta['edit_label'] }}
                                            </x-ui.badge>
                                        </div>

                                        <div class="space-y-0.5 min-w-0">
                                            <div class="text-xs text-slate-200 truncate">
                                                <span class="font-mono text-slate-300">{{ $item->purchaseOrder?->numero_interno ?: 'Sin OC interna' }}</span>
                                                · {{ $item->purchaseOrder?->client?->nombre ?? '—' }}
                                            </div>
                                            <div class="text-meta truncate">
                                                {{ $item->product?->nombre ?? '—' }}
                                                @if ($item->material?->nombre)
                                                    · {{ $item->material->nombre }}
                                                @endif
                                                · {{ Format::pieces($item->cantidad) }}
                                                @if (! $item->isModelOnlyRoute() && (float) $item->peso_por_fundir_kg > 0)
                                                    · {{ Format::kg($item->peso_por_fundir_kg) }}
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1.5 border-t border-white/8 text-xs">
                                            <span class="font-medium text-slate-200 truncate">
                                                {{ $itemMeta['status_text'] }}
                                            </span>
                                            <span class="text-slate-400 truncate">
                                                {{ $itemMeta['hint'] }}
                                                @if ($item->purchaseOrder?->fecha_compromiso)
                                                    · Comp. {{ Format::date($item->purchaseOrder->fecha_compromiso) }}
                                                @endif
                                            </span>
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
                            @if ($isProcessSheetLocked)
                                <x-ui.badge variant="warn">Datos técnicos bloqueados · En Hoja de proceso</x-ui.badge>
                            @elseif ($hasWorkOrders)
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
                                    <select wire:model.live="producto_id" @disabled($isProcessSheetLocked) class="{{ Presets::cls('field.control') }}">
                                        @foreach ($products as $prod)
                                            <option wire:key="oe-prod-{{ $prod->id }}" value="{{ $prod->id }}">{{ $prod->codigo_interno }} · {{ $prod->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="min-w-0">
                                    <label class="{{ Presets::get('field.label') }}">Material / Aleación</label>
                                    <select wire:model.live="material_id" @disabled($isProcessSheetLocked) class="{{ Presets::cls('field.control') }}">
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
                                    <x-ui.field name="cantidad" label="Cantidad de piezas" type="number" min="1" wire:model.live="cantidad" :disabled="$hasWorkOrders || $isProcessSheetLocked" />
                                    <x-ui.field name="peso_unitario_kg" label="Peso unitario (kg)" type="number" step="0.001" min="0" wire:model.live="peso_unitario_kg" :disabled="$hasWorkOrders || $isProcessSheetLocked" />
                                    <div class="min-w-0">
                                        <label class="{{ Presets::get('field.label') }}">Nivel de fundición</label>
                                        <select wire:model.live="nivel_fundicion_id" @disabled($isProcessSheetLocked) class="{{ Presets::cls('field.control') }}">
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
                                <x-ui.field name="cantidad" label="Cantidad de modelos" type="number" min="1" wire:model.live="cantidad" :disabled="$hasWorkOrders || $isProcessSheetLocked" />
                                <x-ui.field name="peso_unitario_kg" label="Peso unitario (kg)" type="number" step="0.001" min="0" wire:model.live="peso_unitario_kg" :disabled="$hasWorkOrders || $isProcessSheetLocked" />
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
                                    @disabled($isProcessSheetLocked)
                                    class="text-left rounded-xl border p-4 transition-colors duration-150 {{ $isProcessSheetLocked ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer' }} {{ $requiere_maquinado ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-ink-950/50 hover:bg-white/5' }}"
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
                                    @disabled($isProcessSheetLocked)
                                    class="text-left rounded-xl border p-4 transition-colors duration-150 {{ $isProcessSheetLocked ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer' }} {{ ! $requiere_maquinado ? 'border-ok bg-ok/15' : 'border-white/10 bg-ink-950/50 hover:bg-white/5' }}"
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
                            @if ($isProcessSheetLocked)
                                <span class="text-meta block">Solo se guardarán cambios administrativos menores; los documentos y especificaciones permanecen bloqueados.</span>
                            @elseif ($isValidationAdvanced)
                                <span class="text-meta block">Al guardar se te preguntará si el cambio es menor o pesado (con reversión de validación).</span>
                            @else
                                <span class="text-meta block">Al guardar se regenerará y reemplazará automáticamente el PDF de Orden de compra interna.</span>
                            @endif
                            <span data-dirty-hint class="text-xs text-slate-400 block">Sin cambios pendientes por guardar.</span>
                        </div>
                        <x-ui.btn variant="primary" icon="action.save" wire:click="saveOrder" wire:target="saveOrder" wire:loading.attr="disabled" data-dirty-submit disabled>
                            {{ $isProcessSheetLocked ? 'Guardar cambios menores' : 'Guardar cambios y actualizar PDF de OC' }}
                        </x-ui.btn>
                    </div>
                </x-ui.card>

                {{-- Documentos del pedido (bloqueados en Hoja de proceso; editables antes con aviso de impacto en validación) --}}
                <x-ui.card variant="flat" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-label text-slate-300">Archivos actuales del pedido</span>
                            @if ($isProcessSheetLocked)
                                <x-ui.badge variant="warn">Solo consulta · Bloqueado en Hoja de proceso</x-ui.badge>
                            @elseif ($isValidationAdvanced)
                                <x-ui.badge variant="info">Modificar documentos revierte validación</x-ui.badge>
                            @endif
                        </div>
                        <span class="text-meta num">{{ $drawingAttachments->count() + ($ocAttachment ? 1 : 0) }} archivo(s)</span>
                    </div>

                    @if ($ocAttachment)
                        <div class="space-y-1.5">
                            <div class="text-label text-slate-300">Orden de compra interna</div>
                            <x-ui.attachment-row wire:key="oe-oc-{{ $ocAttachment->id }}" :attachment="$ocAttachment" />
                        </div>
                    @endif

                    <div class="space-y-2 pt-2 border-t border-white/10">
                        <div class="flex items-center gap-2">
                            <span class="text-label text-slate-300">Dibujos, planos y modelo</span>
                            <x-ui.count-pill :value="$drawingAttachments->count()" />
                        </div>
                        @if ($drawingAttachments->isEmpty())
                            <p class="text-meta">Sin dibujos, planos ni fotos del modelo adjuntas.</p>
                        @else
                            <div class="space-y-1.5">
                                @foreach ($drawingAttachments as $att)
                                    <x-ui.attachment-row
                                        wire:key="oe-draw-{{ $att->id }}"
                                        :attachment="$att"
                                        :can-replace="! $isProcessSheetLocked"
                                        :replace-action="'selectDrawingForReplace(' . $att->id . ')'"
                                        :can-delete="! $isProcessSheetLocked"
                                        :delete-action="'deleteDrawingFile(' . $att->id . ')'"
                                    />
                                @endforeach
                            </div>
                        @endif

                        @if ($replaceDrawingId && ! $isProcessSheetLocked)
                            <div class="rounded-xl border border-ember-500/35 bg-ember-500/8 p-3.5 space-y-3 mt-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-ember-300">Reemplazar documento seleccionado</span>
                                    <x-ui.btn size="sm" variant="ghost" wire:click="cancelDrawingReplace">Cancelar</x-ui.btn>
                                </div>
                                <x-ui.dropzone
                                    name="drawingReplaceFile"
                                    id="dz-oe-rep-{{ $replaceDrawingId }}"
                                    label="Nuevo archivo de reemplazo (.pdf, .dwg, .jpg, .png)"
                                    wire-model="drawingReplaceFile"
                                    :file="$drawingReplaceFile"
                                    accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                                    :compact="true"
                                    :required="true"
                                    clear-action="$set('drawingReplaceFile', null)"
                                />
                                @error('drawingReplaceFile')
                                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                                @enderror
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <input
                                        type="text"
                                        wire:model.blur="drawingReplaceNotes"
                                        placeholder="Nota del reemplazo (opcional)…"
                                        class="{{ Presets::cls('field.control') }} text-xs flex-1 min-w-44"
                                    />
                                    <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="replaceDrawingFile" wire:target="replaceDrawingFile" wire:loading.attr="disabled" :disabled="! $drawingReplaceFile">
                                        Confirmar reemplazo
                                    </x-ui.btn>
                                </div>
                            </div>
                        @endif
                    </div>
                </x-ui.card>

                {{-- Historial de ediciones y auditoría del pedido (trazabilidad antes → después) --}}
                <div x-data="{ open: false }" class="rounded-2xl border border-white/10 bg-white/3 overflow-hidden">
                    <button
                        type="button"
                        x-on:click="open = !open"
                        :aria-expanded="open.toString()"
                        class="w-full flex items-center justify-between gap-2 px-4 py-3 text-left hover:bg-white/5 transition-colors cursor-pointer"
                    >
                        <span class="flex items-center gap-2 min-w-0">
                            <x-ui.icon name="misc.history" size="sm" class="text-ember-400 shrink-0" />
                            <span class="text-sm font-semibold text-slate-100 truncate">Historial de ediciones y auditoría de este pedido</span>
                            <x-ui.count-pill :value="$editHistory->count()" />
                        </span>
                        <span class="flex items-center gap-1.5 text-xs text-slate-400 shrink-0">
                            <span x-text="open ? 'Ocultar' : 'Ver'">Ver</span>
                            <x-ui.icon name="action.expand_down" size="sm" class="transition-transform duration-150" ::class="open ? 'rotate-180' : ''" />
                        </span>
                    </button>

                    <div x-show="open" x-cloak x-transition class="px-4 pb-4 pt-2 border-t border-white/10 space-y-2.5">
                        @if ($editHistory->isEmpty())
                            <p class="text-meta">Este pedido aún no tiene ediciones registradas en bitácora.</p>
                        @else
                            @php
                                $fieldLabels = [
                                    'oc_interna' => 'OC interna',
                                    'oc_externa' => 'OC externa',
                                    'fecha_compra' => 'Fecha de compra',
                                    'fecha_compromiso' => 'Fecha compromiso',
                                    'producto_id' => 'Producto (ID)',
                                    'material_id' => 'Material (ID)',
                                    'nivel_fundicion_id' => 'Nivel de fundición (ID)',
                                    'cantidad' => 'Cantidad',
                                    'peso_unitario_kg' => 'Peso unitario (kg)',
                                    'requiere_maquinado' => 'Requiere maquinado',
                                    'observaciones' => 'Observaciones',
                                    'tipo_pago' => 'Tipo de pago',
                                    'monto_total' => 'Monto total',
                                    'monto_anticipo' => 'Anticipo',
                                    'fecha_proximo_pago' => 'Fecha liquidación',
                                ];
                            @endphp
                            @foreach ($editHistory as $log)
                                @php
                                    $det = is_array($log->detalles) ? $log->detalles : [];
                                    $isRevertedLog = $log->accion === 'pedido.editado_con_reversion' || ! empty($det['proceso_revertido']);
                                    $actorName = $det['usuario_nombre'] ?? $log->user?->nombre ?? 'Usuario';
                                    $actorRole = Labels::get('profile', $det['usuario_perfil'] ?? $log->user?->perfil ?? '');
                                    $actionTitle = match ($log->accion) {
                                        'pedido.editado_con_reversion' => 'Cambio pesado con reversión',
                                        'pedido.documento_reemplazado' => 'Documento reemplazado',
                                        'pedido.documento_eliminado' => 'Documento eliminado',
                                        default => 'Edición de pedido',
                                    };
                                    $changes = is_array($det['cambios'] ?? null) ? $det['cambios'] : [];
                                @endphp
                                <div wire:key="oe-log-{{ $log->id }}" class="rounded-xl border {{ $isRevertedLog ? 'border-bad/35 bg-bad/8' : 'border-white/10 bg-ink-950/60' }} p-3 space-y-1.5 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-ui.badge :variant="$isRevertedLog ? 'bad' : 'info'">{{ $actionTitle }}</x-ui.badge>
                                            <span class="font-semibold text-slate-100">{{ $actorName }}</span>
                                            @if (! empty($det['usuario_perfil'] ?? $log->user?->perfil))
                                                <x-ui.badge group="profile" :value="$det['usuario_perfil'] ?? $log->user?->perfil" />
                                            @endif
                                        </div>
                                        <span class="text-slate-400 num">{{ Format::dateTime($log->creado_en) }}</span>
                                    </div>

                                    @if (! empty($det['motivo_reversion']))
                                        <div class="text-bad">
                                            <strong>Motivo de reversión:</strong> {{ $det['motivo_reversion'] }}
                                        </div>
                                    @endif

                                    @if (! empty($det['archivo_anterior']) || ! empty($det['archivo_nuevo']))
                                        <div class="text-slate-200">
                                            Archivo: <span class="line-through text-slate-400">{{ $det['archivo_anterior'] ?? '—' }}</span>
                                            @if (! empty($det['archivo_nuevo']))
                                                → <strong class="text-ember-300">{{ $det['archivo_nuevo'] }}</strong>
                                            @endif
                                        </div>
                                    @endif

                                    @if ($changes !== [])
                                        <ul class="space-y-1 pt-1 border-t border-white/8 text-slate-200">
                                            @foreach ($changes as $field => $diff)
                                                @php
                                                    $fmtVal = static fn ($v): string => is_bool($v) ? ($v ? 'Sí' : 'No') : (($v === null || $v === '') ? '—' : (string) $v);
                                                @endphp
                                                <li>
                                                    <span class="text-slate-400">{{ $fieldLabels[$field] ?? $field }}:</span>
                                                    <span class="line-through text-slate-400">{{ $fmtVal($diff['antes'] ?? null) }}</span>
                                                    → <strong class="text-slate-50">{{ $fmtVal($diff['despues'] ?? null) }}</strong>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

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

    @if ($isValidationAdvanced)
        <x-ui.modal-skeleton wire:loading.flex wire:target="saveOrder,replaceDrawingFile,deleteDrawingFile,replaceOcFile" label="Evaluando impacto del cambio…" />
    @endif

    {{-- Modal de ALERTA crítica al abrir un pedido que ya avanzó en el proceso --}}
    @if ($stageAlertModalOpen && $selectedOrder && $editTimeline && ($isProcessSheetLocked || $isValidationAdvanced))
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-sm p-4 animate-backdrop-in"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="stage-alert-modal-title"
            x-data
            x-on:keydown.escape.window="$wire.acknowledgeStageAlert()"
        >
            <div class="w-full max-w-2xl rounded-2xl border-2 {{ $isProcessSheetLocked ? 'border-bad/60' : 'border-warn/65' }} bg-ink-900 shadow-2xl shadow-black/70 overflow-hidden animate-modal-pop">
                <div class="px-5 py-4 border-b border-white/10 {{ $isProcessSheetLocked ? 'bg-bad/12' : 'bg-warn/12' }} flex items-start gap-3.5">
                    <span class="h-11 w-11 rounded-xl border {{ $isProcessSheetLocked ? 'border-bad/50 bg-bad/20 text-bad' : 'border-warn/50 bg-warn/20 text-warn' }} flex items-center justify-center shrink-0 mt-0.5 animate-alert-icon">
                        <x-ui.icon :name="$isProcessSheetLocked ? 'state.car' : 'misc.rules'" size="md" />
                    </span>
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :variant="$isProcessSheetLocked ? 'bad' : 'warn'">
                                {{ $editTimeline['alert_badge'] }}
                            </x-ui.badge>
                            <span class="font-mono text-xs font-bold text-ember-300">{{ $selectedOrder->codigo }}</span>
                        </div>
                        <h2 id="stage-alert-modal-title" class="text-h2 text-slate-50 leading-snug">
                            {{ $editTimeline['alert_title'] }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-200">
                            Departamento y estatus: <strong class="{{ $isProcessSheetLocked ? 'text-bad' : 'text-ember-300' }}">{{ $editTimeline['current_label'] }}</strong>
                        </p>
                    </div>
                </div>

                <div class="p-5 space-y-4 text-body text-slate-200 leading-relaxed max-h-[70dvh] overflow-y-auto">
                    {{-- Línea del tiempo visual del pedido + límite documental --}}
                    <div class="rounded-xl border border-white/10 bg-ink-950/65 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Línea del tiempo del pedido</span>
                            <span class="text-xs text-slate-400">
                                Límite para cambios de documentos: <strong class="text-bad">Hoja de proceso</strong>
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                            @foreach ($editTimeline['steps'] as $tStep)
                                @php
                                    $isDone = $tStep['state'] === 'done';
                                    $isCurrent = $tStep['state'] === 'current';
                                    $isLimit = (bool) $tStep['is_limit'];
                                    $boxCls = match (true) {
                                        $isCurrent && $isProcessSheetLocked => 'border-bad/70 bg-bad/15 text-slate-50',
                                        $isCurrent => 'border-ember-500/75 bg-ember-500/15 text-slate-50',
                                        $isDone => 'border-ok/40 bg-ok/10 text-ok',
                                        $isLimit => 'border-bad/40 border-dashed bg-bad/6 text-slate-300',
                                        default => 'border-white/10 bg-white/3 text-slate-400',
                                    };
                                @endphp
                                <div wire:key="oe-tl-{{ $tStep['key'] }}" class="rounded-xl border p-2.5 flex flex-col justify-between gap-1.5 min-w-0 {{ $boxCls }}">
                                    <div class="flex items-center justify-between gap-1">
                                        @if ($isDone)
                                            <x-ui.icon name="state.approved" size="sm" class="text-ok shrink-0" />
                                        @elseif ($isCurrent)
                                            <span class="h-2.5 w-2.5 rounded-full {{ $isProcessSheetLocked ? 'bg-bad' : 'bg-ember-400' }} animate-pulse-soft shrink-0"></span>
                                        @elseif ($isLimit)
                                            <x-ui.icon name="state.car" size="sm" class="text-bad shrink-0" />
                                        @else
                                            <span class="h-2 w-2 rounded-full bg-slate-600 shrink-0"></span>
                                        @endif

                                        @if ($isCurrent)
                                            <span class="text-xs font-bold {{ $isProcessSheetLocked ? 'text-bad' : 'text-ember-300' }} truncate">Actual</span>
                                        @elseif ($isLimit)
                                            <span class="text-xs font-semibold text-bad truncate">Límite</span>
                                        @elseif ($isDone)
                                            <span class="text-xs font-medium text-ok truncate">Listo</span>
                                        @endif
                                    </div>
                                    <div class="text-xs font-semibold leading-tight {{ $isCurrent ? 'text-slate-50' : '' }}">
                                        {{ $tStep['label'] }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($isProcessSheetLocked)
                        <div class="grid gap-3 sm:grid-cols-2 text-xs sm:text-sm">
                            <div class="rounded-xl border border-bad/40 bg-bad/10 p-3.5 space-y-1.5">
                                <div class="font-bold text-bad flex items-center gap-1.5">
                                    <x-ui.icon name="state.car" size="sm" />
                                    <span>Bloqueado (no modificable)</span>
                                </div>
                                <p class="text-slate-200 leading-relaxed">
                                    Al haber alcanzado <strong>Hoja de proceso</strong>, ya no se pueden cambiar <strong>planos, dibujos, fotos del modelo</strong> ni especificaciones técnicas (producto, material, cantidad, peso, nivel o maquinado).
                                </p>
                            </div>
                            <div class="rounded-xl border border-ok/35 bg-ok/8 p-3.5 space-y-1.5">
                                <div class="font-bold text-ok flex items-center gap-1.5">
                                    <x-ui.icon name="state.approved" size="sm" />
                                    <span>Permitido (solo cambios textuales)</span>
                                </div>
                                <p class="text-slate-200 leading-relaxed">
                                    Únicamente correcciones administrativas que no afectan el proceso (OC externa, fechas, observaciones o datos de pago); el proceso seguirá su curso normal.
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="grid gap-3 sm:grid-cols-2 text-xs sm:text-sm">
                            <div class="rounded-xl border border-bad/40 bg-bad/10 p-3.5 space-y-1.5">
                                <div class="font-bold text-bad flex items-center gap-1.5">
                                    <x-ui.icon name="action.refresh" size="sm" />
                                    <span>Si modificas documentos o medidas</span>
                                </div>
                                <p class="text-slate-200 leading-relaxed">
                                    Cambiar <strong>planos, dibujos, modelo</strong> o datos técnicos obliga a <strong>regresar todo el proceso desde el inicio</strong> para revalidar medidas, tolerancias y contracción antes de avanzar a Hoja de proceso.
                                </p>
                            </div>
                            <div class="rounded-xl border border-ok/35 bg-ok/8 p-3.5 space-y-1.5">
                                <div class="font-bold text-ok flex items-center gap-1.5">
                                    <x-ui.icon name="state.approved" size="sm" />
                                    <span>Si solo es un cambio textual</span>
                                </div>
                                <p class="text-slate-200 leading-relaxed">
                                    Correcciones menores (observaciones, OC externa, fechas o condiciones de pago) <strong>no afectan medidas ni planos</strong>: el proceso seguirá su curso normal conservando el avance actual.
                                </p>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="px-5 py-3.5 border-t border-white/10 bg-ink-950/60 flex flex-wrap items-center justify-between gap-2.5">
                    <x-ui.btn size="sm" variant="ghost" icon="action.back" wire:click="clearSelection">
                        Volver al listado
                    </x-ui.btn>
                    <x-ui.btn size="sm" variant="primary" icon="state.approved" wire:click="acknowledgeStageAlert">
                        {{ $isProcessSheetLocked ? 'Entendido, edición limitada' : 'Entendido, revisar pedido' }}
                    </x-ui.btn>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal de evaluación de impacto para pedidos que ya pasaron por Ingeniería / Calidad --}}
    @if ($impactModalOpen && $selectedOrder)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 animate-backdrop-in"
            role="dialog"
            aria-modal="true"
            aria-labelledby="impact-modal-title"
            x-data
            x-on:keydown.escape.window="$wire.cancelImpactModal()"
        >
            <div class="w-full max-w-2xl rounded-2xl border border-ember-500/40 bg-ink-900 shadow-2xl shadow-black/60 overflow-hidden animate-modal-pop">
                <div class="px-5 py-4 border-b border-white/10 flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <h2 id="impact-modal-title" class="text-h2 text-slate-50 flex items-center gap-2">
                            <x-ui.icon name="misc.rules" size="md" class="text-ember-400 shrink-0" />
                            <span>Evaluar impacto del cambio en {{ $selectedOrder->codigo }}</span>
                        </h2>
                        <p class="text-body text-slate-300">
                            Este pedido actualmente está en <strong>{{ $editTimeline['department_label'] ?? 'validación técnica' }}</strong>. Indica si el cambio afecta o no el proceso técnico.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="cancelImpactModal"
                        aria-label="Cerrar diálogo"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-400 hover:text-slate-100 hover:bg-white/8 transition-colors cursor-pointer shrink-0"
                    >
                        <x-ui.icon name="action.close" size="sm" />
                    </button>
                </div>

                <div class="p-5 space-y-4 max-h-[75dvh] overflow-y-auto">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <button
                            type="button"
                            wire:click="$set('impactChoice', 'minor')"
                            @disabled($hasPendingDocChange)
                            class="text-left rounded-xl border-2 p-4 space-y-1.5 transition-colors duration-150 {{ $hasPendingDocChange ? 'opacity-45 cursor-not-allowed border-white/10 bg-white/2' : ($impactChoice === 'minor' ? 'border-ok/70 bg-ok/15 cursor-pointer' : 'border-white/12 bg-white/4 hover:bg-white/8 cursor-pointer') }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold {{ $impactChoice === 'minor' ? 'text-ok' : 'text-slate-100' }}">Cambio menor o administrativo</span>
                                <x-ui.badge variant="ok">Conserva avance</x-ui.badge>
                            </div>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Corrección pequeña (observaciones, OC externa, fecha compromiso, nombre o condiciones de pago) que no altera el modelo ni los planos.
                            </p>
                            @if ($hasPendingDocChange)
                                <p class="text-xs text-warn font-semibold">No disponible al modificar documentos.</p>
                            @endif
                        </button>

                        <button
                            type="button"
                            wire:click="$set('impactChoice', 'heavy')"
                            class="text-left rounded-xl border-2 p-4 space-y-1.5 transition-colors duration-150 cursor-pointer {{ $impactChoice === 'heavy' ? 'border-bad/70 bg-bad/15' : 'border-white/12 bg-white/4 hover:bg-white/8' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold {{ $impactChoice === 'heavy' ? 'text-bad' : 'text-slate-100' }}">Cambio pesado o documental</span>
                                <x-ui.badge variant="bad">Revierte proceso</x-ui.badge>
                            </div>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Cambio en planos, dibujos, pieza, material, cantidad, peso o maquinado. Revierte Ingeniería y Calidad para revalidar el modelo desde el inicio.
                            </p>
                        </button>
                    </div>

                    @error('impactChoice')
                        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                    @enderror

                    @if ($impactChoice === 'heavy')
                        <div class="rounded-xl border border-bad/40 bg-bad/10 p-4 space-y-3 animate-panel-reveal">
                            <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                                <strong class="text-bad">Atención:</strong> al confirmar, las validaciones previas de Ingeniería y Calidad quedarán revertidas y los formatos dimensionales vigentes se marcarán como revertidos para impedir que el modelo avance a procesos posteriores sin nueva validación.
                            </p>
                            <div class="space-y-1">
                                <label for="oe-revert-reason" class="{{ Presets::get('field.label') }}">
                                    Motivo del cambio pesado (obligatorio para bitácora) <span class="text-ember-400" aria-hidden="true">*</span>
                                </label>
                                <textarea
                                    id="oe-revert-reason"
                                    rows="3"
                                    wire:model.live="revertReason"
                                    placeholder="Ej. Cliente envió nueva revisión del plano con cambio de diámetro y material…"
                                    class="{{ Presets::cls('field.control') }} text-sm"
                                ></textarea>
                                @error('revertReason')
                                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>

                <div class="px-5 py-3.5 border-t border-white/10 bg-ink-950/60 flex flex-wrap items-center justify-end gap-2.5">
                    <x-ui.btn size="sm" variant="ghost" wire:click="cancelImpactModal">
                        Cancelar
                    </x-ui.btn>
                    <x-ui.btn
                        size="sm"
                        :variant="$impactChoice === 'heavy' ? 'danger-solid' : 'primary'"
                        :icon="$impactChoice === 'heavy' ? 'action.refresh' : 'action.save'"
                        wire:click="confirmImpactAction"
                        wire:target="confirmImpactAction"
                        wire:loading.attr="disabled"
                        :disabled="! in_array($impactChoice, ['minor', 'heavy'], true) || ($impactChoice === 'heavy' && mb_strlen(trim($revertReason)) < 5)"
                    >
                        {{ $impactChoice === 'heavy' ? 'Guardar y revertir proceso' : 'Confirmar y guardar cambio menor' }}
                    </x-ui.btn>
                </div>
            </div>
        </div>
    @endif
</div>
