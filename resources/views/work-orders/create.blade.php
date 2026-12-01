@extends('layouts.app')

@section('title', 'Alta de orden de trabajo · SSMF · SFS')

@section('content')
    <x-ui.page-header
        eyebrow="Asignación y disponibilidad"
        title="Alta de orden de trabajo"
        subtitle="El folio se genera al guardar, según empresa y tipo de OT."
        icon="view.work_order_new"
    >
        <x-ui.btn variant="ghost" icon="action.back" :href="route('process')">
            Volver a proceso
        </x-ui.btn>
    </x-ui.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start min-w-0">
        <form
            method="post"
            action="{{ route('work-orders.store') }}"
            class="lg:col-span-8 min-w-0"
            x-data="{
                isModel: false,
                hasOrder: false,
                syncOrder() {
                    const select = this.$refs.orderPicker;
                    const option = select?.selectedOptions?.[0];
                    this.hasOrder = Boolean(option?.value);
                    this.isModel = option?.dataset?.kind === 'modelo';

                    if (this.$refs.furnacePicker && this.isModel) {
                        this.$refs.furnacePicker.value = '';
                    }
                    if (this.$refs.weightInput && !this.isModel && option?.dataset?.weight) {
                        this.$refs.weightInput.value = option.dataset.weight;
                    }
                    if (this.$refs.quantityInput && this.isModel && option?.dataset?.quantity) {
                        this.$refs.quantityInput.value = option.dataset.quantity;
                    }
                }
            }"
            x-init="syncOrder()"
        >
            @csrf

            <x-ui.card variant="raised" title="Datos de la OT" icon="view.work_order_new" class="space-y-4">
                <div class="min-w-0">
                    <label for="order-picker" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                        Pedido <span class="text-ember-400" aria-hidden="true">*</span>
                    </label>
                    <select
                        name="pedido_id"
                        id="order-picker"
                        x-ref="orderPicker"
                        @change="syncOrder()"
                        required
                        class="{{ \App\Support\Ui\Presets::get('field.control') }}"
                    >
                        <option value="">Seleccionar pedido…</option>
                        @foreach ($pedidos as $o)
                            <option
                                value="{{ $o->id }}"
                                data-weight="{{ $o->peso_por_fundir_kg }}"
                                data-kind="{{ $o->tipo_pedido }}"
                                data-quantity="{{ $o->cantidad_pendiente }}"
                                @selected((string) old('pedido_id', $selected) === (string) $o->id)
                            >
                                {{ $o->codigo }} · {{ $o->purchaseOrder->company->codigo }} ·
                                {{ $o->purchaseOrder->client->nombre }} · {{ $o->product->nombre }} ·
                                {{ \App\Support\Format::kg($o->peso_por_fundir_kg) }} ·
                                {{ \App\Support\Format::pieces($o->cantidad_pendiente) }} pendientes
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.field
                        name="tipo"
                        label="Tipo de orden de trabajo"
                        :options="\App\Support\Labels::options('work_order_kind')"
                        :required="true"
                    />

                    <div class="min-w-0">
                        <label for="ot-weight" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                            Peso a trabajar en esta OT (kg)
                        </label>
                        <input
                            id="ot-weight"
                            x-ref="weightInput"
                            type="number"
                            name="peso_kg"
                            step="0.001"
                            min="0"
                            value="{{ old('peso_kg') }}"
                            :disabled="isModel"
                            :required="hasOrder && !isModel"
                            class="{{ \App\Support\Ui\Presets::get('field.control') }}"
                        >
                        @error('peso_kg')
                            <p class="{{ \App\Support\Ui\Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="min-w-0">
                        <label for="ot-quantity" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                            Piezas a trabajar (solo modelos)
                        </label>
                        <input
                            id="ot-quantity"
                            x-ref="quantityInput"
                            type="number"
                            name="cantidad"
                            min="1"
                            value="{{ old('cantidad') }}"
                            :disabled="!isModel"
                            :required="hasOrder && isModel"
                            class="{{ \App\Support\Ui\Presets::get('field.control') }}"
                        >
                        @error('cantidad')
                            <p class="{{ \App\Support\Ui\Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-ui.field
                        name="minutos_estimados"
                        label="Tiempo estimado (minutos)"
                        type="number"
                        min="1"
                        :value="180"
                        :required="true"
                    />

                    <div class="min-w-0 sm:col-span-2">
                        <label for="furnace-picker" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                            Horno (solo fundición)
                        </label>
                        <select
                            name="horno_id"
                            id="furnace-picker"
                            x-ref="furnacePicker"
                            :disabled="isModel"
                            :required="hasOrder && !isModel"
                            class="{{ \App\Support\Ui\Presets::get('field.control') }}"
                        >
                            <option value="">Sin horno / pedido de modelo</option>
                            @foreach ($hornos as $f)
                                <option
                                    value="{{ $f->id }}"
                                    data-capacity="{{ $f->capacidad_kg }}"
                                    @disabled($f->estado !== 'disponible')
                                    @selected((string) old('horno_id') === (string) $f->id)
                                >
                                    {{ $f->nombre }} · {{ \App\Support\Format::kg($f->capacidad_kg, 0) }} ·
                                    {{ \App\Support\Labels::get('furnace_status', $f->estado) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <x-ui.field
                    name="observaciones"
                    label="Notas / especificaciones de operación"
                    type="textarea"
                />

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <x-ui.btn type="submit" variant="primary" icon="action.create_work_order">
                        Generar orden de trabajo
                    </x-ui.btn>
                    <p class="text-meta">
                        Una OT por colada. Si el pedido supera la capacidad del horno, registra una colada parcial; el peso restante continúa en el backlog.
                    </p>
                </div>
            </x-ui.card>
        </form>

        <aside class="lg:col-span-4 space-y-5 min-w-0">
            <x-ui.card variant="flat" title="Hornos" icon="kpi.furnaces" class="space-y-2.5">
                @foreach ($hornos as $f)
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-white/10 bg-white/5 px-3.5 py-2.5 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-100 truncate">{{ $f->nombre }}</p>
                            <p class="text-meta num">{{ \App\Support\Format::kg($f->capacidad_kg, 0) }}</p>
                        </div>
                        <x-ui.badge group="furnace_status" :value="$f->estado" />
                    </div>
                @endforeach
            </x-ui.card>

            <x-ui.card variant="flat" title="Folios por empresa" icon="misc.folios" class="space-y-2 text-sm text-slate-300">
                <p>SSMF / SFS + OTI / OTE + año + consecutivo.</p>
                <p class="text-meta">
                    Los pedidos usan PF para fundición y PM para modelos. La empresa se obtiene de la orden de compra.
                </p>
            </x-ui.card>
        </aside>
    </div>
@endsection
