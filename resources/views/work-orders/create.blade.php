@extends('layouts.app')

@section('title', 'Nueva orden de trabajo · SSMF · SFS')

@section('content')
    <x-ui.page>
        <x-ui.page-header
            eyebrow="03 · Producción"
            title="Nueva orden de trabajo"
            subtitle="Genera la OTI o OTE con folio automático. Los hornos y días de vaciado se programan en el Armador de fusiones."
            icon="view.work_order_new"
            :help-steps="[
                'Paso 1: Elige el pedido pendiente que vas a trabajar (puedes filtrarlo por folio, cliente o pieza).',
                'Paso 2: Define si la OT es interna (OTI) o externa (OTE). El horno se asigna después en el Armador de fusiones.',
                'Paso 3: Indica los kilos o piezas y el tiempo estimado; revisa la vista previa y guarda.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="nav.melting_planner" :href="route('melts.planner')">
                Armador de fusiones
            </x-ui.btn>
            <x-ui.btn variant="ghost" icon="action.back" :href="route('process')">
                Volver a proceso
            </x-ui.btn>
        </x-ui.page-header>

        <div
            class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start min-w-0"
            x-data="{
                orders: @js($pedidosMeta),
                selectedOrderId: '{{ old('pedido_id', $selected ?: '') }}',
                kind: '{{ old('tipo', '') }}',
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
                get weightValue() {
                    const n = parseFloat(this.weight);
                    return Number.isFinite(n) ? Math.max(0, n) : 0;
                },
                get qtyValue() {
                    const n = parseInt(this.quantity, 10);
                    return Number.isFinite(n) ? Math.max(0, n) : 0;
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
                        if (!this.quantity) this.quantity = String(o.cantidad_pendiente);
                    } else {
                        this.weight = String(o.peso_por_fundir_kg);
                    }
                },
                setFullLoad() {
                    if (!this.selectedOrder) return;
                    this.weight = String(this.selectedOrder.peso_por_fundir_kg);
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

                {{-- PASO 2: Tipo de OT --}}
                <x-ui.card variant="raised" title="2. Tipo de orden de trabajo" icon="view.work_order_new" class="space-y-4">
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

                    <x-ui.alert variant="info" title="Horno y horario se asignan en Agenda semanal" actionLabel="Ir a Armador de fusiones" :actionHref="route('melts.planner')">
                        Aquí solo generas la OT del pedido; el acomodo por día, franja y horno(s) se realiza en el <strong>Armador de fusiones</strong>.
                    </x-ui.alert>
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
                                placeholder="Ingresa el valor"
                                :disabled="isModel"
                                :required="Boolean(selectedOrder) && !isModel"
                                class="{{ \App\Support\Ui\Presets::get('field.control') }} num"
                            >
                            <div class="flex flex-wrap gap-1.5" x-show="selectedOrder">
                                <button type="button" @click="setFullLoad()" class="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 text-xs text-slate-200 hover:border-ember-400/40 cursor-pointer">Todo el pendiente</button>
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
                                placeholder="Ingresa el valor"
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

                    @if ($errors->any())
                        <x-ui.alert variant="bad" title="Revisa los datos de la OT" data-validation-alert>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-white/10">
                        <p class="text-meta">
                            Si divides el pedido en partes, el peso o piezas restantes siguen visibles en el backlog.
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
