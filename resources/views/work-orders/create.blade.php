@extends('layouts.app')

@section('title', 'Alta de orden de trabajo · SSMF · SFS')

@section('content')
    <x-ui.page>
        <x-ui.page-header
            eyebrow="01 · Planeación"
            title="Alta de orden de trabajo"
            subtitle="Sigue los 3 pasos para generar una OTI o OTE con folio automático sin errores de capacidad."
            icon="view.work_order_new"
            :help-steps="[
                'Paso 1: Elige el pedido pendiente que vas a trabajar (puedes filtrarlo por cliente, folio o pieza).',
                'Paso 2: Define si la OT es interna (OTI) o externa (OTE) y selecciona un horno disponible si es fundición.',
                'Paso 3: Ajusta el peso o piezas con los botones rápidos, revisa la vista previa a la derecha y guarda.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="action.back" :href="route('process')">
                Volver a proceso
            </x-ui.btn>
        </x-ui.page-header>

        <div
            class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start min-w-0"
            x-data="{
                orders: @js($pedidosMeta),
                furnaces: @js($hornosMeta),
                selectedOrderId: '{{ old('pedido_id', $selected ?: '') }}',
                kind: '{{ old('tipo', '') }}',
                furnaceId: '{{ old('horno_id', '') }}',
                weight: '{{ old('peso_kg', '') }}',
                quantity: '{{ old('cantidad', '') }}',
                minutes: '{{ old('minutos_estimados', '') }}',
                orderFilter: '',
                get selectedOrder() {
                    return this.orders[this.selectedOrderId] || null;
                },
                get isModel() {
                    return this.selectedOrder?.tipo_pedido === 'modelo';
                },
                get missingModel() {
                    return this.selectedOrder && !this.isModel && !this.selectedOrder.modelo_recibido;
                },
                get selectedFurnace() {
                    return this.furnaces[this.furnaceId] || null;
                },
                get weightValue() {
                    const n = parseFloat(this.weight);
                    return Number.isFinite(n) ? Math.max(0, n) : 0;
                },
                get qtyValue() {
                    const n = parseInt(this.quantity, 10);
                    return Number.isFinite(n) ? Math.max(0, n) : 0;
                },
                get utilizationPct() {
                    if (!this.selectedFurnace || !this.selectedFurnace.capacidad_kg) return 0;
                    return (this.weightValue / this.selectedFurnace.capacidad_kg) * 100;
                },
                get overCapacity() {
                    return !this.isModel && this.selectedFurnace && this.weightValue > this.selectedFurnace.capacidad_kg;
                },
                get remainingAfter() {
                    if (!this.selectedOrder) return 0;
                    if (this.isModel) return Math.max(0, this.selectedOrder.cantidad_pendiente - this.qtyValue);
                    return Math.max(0, this.selectedOrder.peso_por_fundir_kg - this.weightValue);
                },
                get previewSeries() {
                    if (!this.selectedOrder || !this.kind) return 'Elige pedido y tipo de OT';
                    const prefix = this.kind === 'interna' ? 'OTI' : 'OTE';
                    return this.selectedOrder.empresa + '-' + prefix + '-{{ now()->year }}-XXXXX';
                },
                onOrderChange() {
                    const o = this.selectedOrder;
                    if (!o) return;
                    if (o.tipo_pedido === 'modelo') {
                        this.furnaceId = '';
                        if (!this.quantity) this.quantity = String(o.cantidad_pendiente);
                    } else {
                        this.weight = String(o.peso_por_fundir_kg);
                    }
                },
                setFullLoad() {
                    if (!this.selectedOrder) return;
                    this.weight = String(this.selectedOrder.peso_por_fundir_kg);
                },
                setFurnaceLoad() {
                    if (!this.selectedOrder || !this.selectedFurnace) return;
                    this.weight = String(Math.min(this.selectedOrder.peso_por_fundir_kg, this.selectedFurnace.capacidad_kg));
                },
                setHalfLoad() {
                    if (!this.selectedOrder) return;
                    this.weight = String((this.selectedOrder.peso_por_fundir_kg / 2).toFixed(1));
                }
            }"
            x-init="if (selectedOrderId && !weight && !quantity) onOrderChange()"
        >
            <form method="post" action="{{ route('work-orders.store') }}" class="lg:col-span-8 min-w-0 space-y-5">
                @csrf

                {{-- PASO 1: Elegir pedido --}}
                <x-ui.card variant="raised" title="1. Selecciona el pedido" icon="nav.orders" class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-12 items-end">
                        <div class="sm:col-span-5">
                            <label for="order-quick-filter" class="{{ \App\Support\Ui\Presets::get('field.label') }}">Filtrar lista</label>
                            <input
                                id="order-quick-filter"
                                type="search"
                                x-model="orderFilter"
                                placeholder="Folio, cliente o pieza…"
                                class="{{ \App\Support\Ui\Presets::get('field.control') }}"
                            >
                        </div>
                        <div class="sm:col-span-7 min-w-0">
                            <label for="order-picker" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                                Pedido pendiente <span class="text-ember-400" aria-hidden="true">*</span>
                            </label>
                            <select
                                name="pedido_id"
                                id="order-picker"
                                x-model="selectedOrderId"
                                @change="onOrderChange()"
                                required
                                class="{{ \App\Support\Ui\Presets::get('field.control') }}"
                            >
                                <option value="">Seleccionar pedido…</option>
                                @foreach ($pedidos as $o)
                                    @php
                                        $searchText = strtolower($o->codigo . ' ' . ($o->purchaseOrder?->client?->nombre ?? '') . ' ' . ($o->product?->nombre ?? '') . ' ' . ($o->material?->nombre ?? ''));
                                    @endphp
                                    <option
                                        value="{{ $o->id }}"
                                        x-show="!orderFilter || @js($searchText).includes(orderFilter.toLowerCase()) || selectedOrderId === '{{ $o->id }}'"
                                        @selected((string) old('pedido_id', $selected) === (string) $o->id)
                                    >
                                        {{ $o->codigo }} · {{ $o->purchaseOrder->client->nombre }} · {{ $o->product->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <template x-if="selectedOrder">
                        <div class="rounded-xl border border-white/10 bg-white/4 p-4 grid gap-3 sm:grid-cols-4 text-xs animate-fade-up">
                            <div class="min-w-0">
                                <span class="text-meta block">Cliente / Empresa</span>
                                <strong class="text-slate-100 truncate block" x-text="selectedOrder.empresa + ' · ' + selectedOrder.cliente"></strong>
                            </div>
                            <div class="min-w-0">
                                <span class="text-meta block">Pieza / Material</span>
                                <strong class="text-slate-100 truncate block" x-text="selectedOrder.producto + ' (' + selectedOrder.material + ')'"></strong>
                            </div>
                            <div>
                                <span class="text-meta block">Pendiente actual</span>
                                <strong class="text-ember-400 num" x-text="isModel ? (selectedOrder.cantidad_pendiente + ' pzas') : (selectedOrder.peso_por_fundir_kg + ' kg · ' + selectedOrder.cantidad_pendiente + ' pzas')"></strong>
                            </div>
                            <div>
                                <span class="text-meta block">Compromiso</span>
                                <strong class="text-slate-100 num" x-text="selectedOrder.compromiso"></strong>
                            </div>
                        </div>
                    </template>

                    <template x-if="missingModel">
                        <x-ui.alert variant="bad" title="Modelo faltante en Almacén" actionLabel="Ir a Almacén de modelos" :actionHref="route('warehouse.models')">
                            Este pedido aún no tiene modelo recibido. Registra primero la entrada del modelo para poder levantar una OT de fundición.
                        </x-ui.alert>
                    </template>
                </x-ui.card>

                {{-- PASO 2: Tipo de OT y Horno --}}
                <x-ui.card variant="raised" title="2. Tipo de OT y horno" icon="kpi.furnaces" class="space-y-4">
                    <div>
                        <span class="{{ \App\Support\Ui\Presets::get('field.label') }}">Tipo de orden de trabajo <span class="text-ember-400">*</span></span>
                        <input type="hidden" name="tipo" :value="kind">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <button
                                type="button"
                                @click="kind = 'interna'"
                                class="text-left rounded-xl border p-3.5 transition cursor-pointer"
                                :class="kind === 'interna' ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/6'"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-50">Interna (OTI)</span>
                                    <x-ui.badge variant="info" icon="state.internal">En planta</x-ui.badge>
                                </div>
                                <p class="text-meta mt-1">Se ejecuta dentro de las instalaciones de SSMF / SFS.</p>
                            </button>
                            <button
                                type="button"
                                @click="kind = 'externa'"
                                class="text-left rounded-xl border p-3.5 transition cursor-pointer"
                                :class="kind === 'externa' ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/6'"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-50">Externa (OTE)</span>
                                    <x-ui.badge variant="neutral" icon="state.external">Maquila / proveedor</x-ui.badge>
                                </div>
                                <p class="text-meta mt-1">Para trabajos subcontratados fuera de planta.</p>
                            </button>
                        </div>
                        @error('tipo')
                            <p class="{{ \App\Support\Ui\Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-show="!isModel" class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="furnace-picker" class="{{ \App\Support\Ui\Presets::get('field.label') }} mb-0">
                                Elige un horno disponible <span class="text-ember-400">*</span>
                            </label>
                            <span class="text-meta">Solo se pueden asignar hornos en estado «Disponible»</span>
                        </div>
                        <select name="horno_id" id="furnace-picker" x-model="furnaceId" :disabled="isModel" class="sr-only" tabindex="-1" aria-hidden="true">
                            <option value="">Sin horno</option>
                            @foreach ($hornos as $f)
                                <option value="{{ $f->id }}" @disabled($f->estado !== 'disponible')>{{ $f->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($hornos as $f)
                                @php $available = $f->estado === 'disponible'; @endphp
                                <button
                                    type="button"
                                    @if ($available) @click="furnaceId = '{{ $f->id }}'" @else disabled @endif
                                    class="text-left rounded-xl border p-3.5 transition {{ $available ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed' }}"
                                    :class="furnaceId === '{{ $f->id }}' ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/6'"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-100 truncate">{{ $f->nombre }}</span>
                                        <x-ui.badge group="furnace_status" :value="$f->estado" />
                                    </div>
                                    <div class="text-meta num mt-1">Capacidad: <strong class="text-slate-200">{{ \App\Support\Format::kg($f->capacidad_kg, 0) }}</strong></div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="isModel" x-cloak>
                        <x-ui.alert variant="info" title="Pedido de modelo (sin horno)">
                            Los pedidos de tipo modelo se miden por piezas y no ocupan horno de fundición.
                        </x-ui.alert>
                    </div>
                </x-ui.card>

                {{-- PASO 3: Carga y tiempo --}}
                <x-ui.card variant="raised" title="3. Carga y tiempo estimado" icon="field.weight" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div x-show="!isModel" class="min-w-0 space-y-2">
                            <label for="ot-weight" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                                Peso a trabajar en esta OT (kg) <span class="text-ember-400">*</span>
                            </label>
                            <input
                                id="ot-weight"
                                type="number"
                                name="peso_kg"
                                x-model="weight"
                                step="0.001"
                                min="0"
                                :disabled="isModel"
                                :required="Boolean(selectedOrder) && !isModel"
                                class="{{ \App\Support\Ui\Presets::get('field.control') }} num"
                            >
                            <div class="flex flex-wrap gap-1.5" x-show="selectedOrder">
                                <button type="button" @click="setFullLoad()" class="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 text-xs text-slate-200 hover:border-ember-400/40 cursor-pointer">Todo el pendiente</button>
                                <button type="button" x-show="selectedFurnace" @click="setFurnaceLoad()" class="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 text-xs text-slate-200 hover:border-ember-400/40 cursor-pointer">Tope del horno</button>
                                <button type="button" @click="setHalfLoad()" class="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 text-xs text-slate-200 hover:border-ember-400/40 cursor-pointer">50 %</button>
                            </div>
                            @error('peso_kg')
                                <p class="{{ \App\Support\Ui\Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="isModel" x-cloak class="min-w-0 space-y-2">
                            <label for="ot-quantity" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                                Piezas a trabajar <span class="text-ember-400">*</span>
                            </label>
                            <input
                                id="ot-quantity"
                                type="number"
                                name="cantidad"
                                x-model="quantity"
                                min="1"
                                :disabled="!isModel"
                                :required="Boolean(selectedOrder) && isModel"
                                class="{{ \App\Support\Ui\Presets::get('field.control') }} num"
                            >
                            @error('cantidad')
                                <p class="{{ \App\Support\Ui\Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="min-w-0 space-y-2">
                            <label for="ot-minutes" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                                Tiempo estimado (minutos) <span class="text-ember-400">*</span>
                            </label>
                            <input
                                id="ot-minutes"
                                type="number"
                                name="minutos_estimados"
                                x-model="minutes"
                                min="1"
                                placeholder="Ej. 180"
                                required
                                class="{{ \App\Support\Ui\Presets::get('field.control') }} num"
                            >
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ([120 => '2 h', 180 => '3 h', 240 => '4 h', 360 => '6 h'] as $m => $lbl)
                                    <button type="button" @click="minutes = '{{ $m }}'" class="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 text-xs text-slate-200 hover:border-ember-400/40 cursor-pointer">{{ $lbl }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <x-ui.field
                        name="observaciones"
                        label="Notas / especificaciones de operación"
                        type="textarea"
                        placeholder="Instrucciones claras para el operador o turno…"
                    />

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-white/10">
                        <p class="text-meta">
                            Si el pedido supera la capacidad del horno, registra una colada parcial; el resto sigue visible en el backlog.
                        </p>
                        <x-ui.btn type="submit" variant="primary" icon="action.create_work_order">
                            Generar orden de trabajo
                        </x-ui.btn>
                    </div>
                </x-ui.card>
            </form>

            @include('work-orders.partials.create-summary')
        </div>
    </x-ui.page>
@endsection
