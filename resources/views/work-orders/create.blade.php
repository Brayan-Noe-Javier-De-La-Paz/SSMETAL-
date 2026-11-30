@extends('layouts.app')
@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">ASIGNACIÓN Y DISPONIBILIDAD</div>
            <h1>Alta de orden de trabajo</h1>
            <p>El folio se genera al guardar, según empresa y tipo de OT.</p>
        </div>
    </div>
    <div class="two-columns">
        <form method="post" action="{{ route('work-orders.store') }}" class="panel stack">@csrf
            <h2>Datos de la OT</h2>
            <label class="field">
                <span>Pedido *</span>
                <select name="pedido_id" id="order-picker" required>
                    <option value="">Seleccionar pedido…</option>
                    @foreach ($pedidos as $o)
                        <option
                            value="{{ $o->id }}"
                            data-weight="{{ $o->peso_por_fundir_kg }}"
                            data-kind="{{ $o->tipo_pedido }}"
                            data-quantity="{{ $o->cantidad_pendiente }}"
                            @selected((string) old('pedido_id', $selected) === (string) $o->id)
                        >{{ $o->codigo }} · {{ $o->purchaseOrder->company->codigo }} ·
                            {{ $o->purchaseOrder->client->nombre }} · {{ $o->product->nombre }} ·
                            {{ number_format($o->peso_por_fundir_kg, 2) }} kg ? {{ $o->cantidad_pendiente }} piezas
                            pendientes</option>
                    @endforeach
                </select>
            </label>
            <div class="form-grid">
                <x-field
                    name="tipo"
                    label="Tipo de orden de trabajo"
                    :options="['interna' => 'Interna (OTI)', 'externa' => 'Externa (OTE)']"
                    :required="true"
                />
                <x-field
                    name="peso_kg"
                    label="Peso a trabajar en esta OT (kg)"
                    type="number"
                    step="0.001"
                    min="0"
                    id="ot-weight"
                />
                <x-field
                    name="cantidad"
                    label="Piezas a trabajar (solo modelos)"
                    type="number"
                    min="1"
                    id="ot-quantity"
                />
                <x-field
                    name="minutos_estimados"
                    label="Tiempo estimado (minutos)"
                    type="number"
                    min="1"
                    :value="180"
                    :required="true"
                />
                <label class="field">
                    <span>Horno (solo fundición)</span>
                    <select name="horno_id" id="furnace-picker">
                        <option value="">Sin horno / pedido de modelo</option>
                        @foreach ($hornos as $f)
                            <option
                                value="{{ $f->id }}"
                                data-capacity="{{ $f->capacidad_kg }}"
                                @disabled($f->estado !== 'disponible')
                                @selected((string) old('horno_id') === (string) $f->id)
                            >{{ $f->nombre }} ·
                                {{ number_format($f->capacidad_kg, 0) }} kg ·
                                {{ ['disponible' => 'Disponible', 'en_proceso' => 'Ocupado', 'mantenimiento' => 'Mantenimiento'][$f->estado] }}
                            </option>
                        @endforeach
                    </select>
                </label>
            </div>
            <x-field name="observaciones" label="Notas / especificaciones de operación" type="textarea" />
            <button class="btn">Generar orden de trabajo</button>
            <p class="muted">Una OT por colada. Si el pedido supera la capacidad del horno, registra una colada parcial; el
                peso restante continúa en el backlog.</p>
        </form>
        <div class="stack">
            <section class="panel">
                <h2>Hornos</h2>
                @foreach ($hornos as $f)
                    <div class="furnace-row">
                        <strong>{{ $f->nombre }}</strong>
                        <span>{{ number_format($f->capacidad_kg, 0) }} kg</span>
                        <span
                            class="badge {{ $f->estado === 'disponible' ? 'success' : 'warning' }}">{{ ['disponible' => 'Disponible', 'en_proceso' => 'En proceso', 'mantenimiento' => 'Mantenimiento'][$f->estado] }}</span>
                    </div>
                @endforeach
            </section>
            <section class="panel">
                <h2>Folios por empresa</h2>
                <p class="muted">SSMF / SFS + OTI / OTE + año + consecutivo.</p>
                <p class="muted">Los pedidos usan PF para fundición y PM para modelos. La empresa se obtiene de la orden de
                    compra.</p>
            </section>
        </div>
    </div>
@endsection
