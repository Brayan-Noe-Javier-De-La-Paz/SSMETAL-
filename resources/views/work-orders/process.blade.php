@extends('layouts.app')
@section('content')<div class="page-heading">
        <div>
            <div class="eyebrow">SEGUIMIENTO DE PRODUCCIÓN</div>
            <h1>Proceso de fundición y modelos</h1>
            <p>Avances registrados por el personal. Temperaturas de captura manual.</p>
        </div>
        @if (auth()->user()->canOperate())
            <a class="btn" href="{{ route('work-orders.create') }}">＋ Alta de OT</a>
        @endif
    </div>
    <div class="pills">
        <a href="{{ route('process') }}" class="{{ !request('tipo') ? 'selected' : '' }}">Todas las OTs</a>
        <a href="{{ route('process', ['tipo' => 'interna']) }}"
            class="{{ request('tipo') === 'interna' ? 'selected' : '' }}">OTs
            internas</a>
        <a href="{{ route('process', ['tipo' => 'externa']) }}"
            class="{{ request('tipo') === 'externa' ? 'selected' : '' }}">OTs externas</a>
    </div>
    <div class="process-grid">
        <section>
            <h2>Órdenes en proceso <span class="orange">{{ $ots->count() }}</span>
            </h2>
            <div class="stack">
                @forelse($ots as $ot)
                    <article class="panel">
                        <div class="card-heading">
                            <strong>{{ $ot->codigo }}</strong>
                            <span class="badge">{{ $ot->tipo === 'interna' ? 'Interna' : 'Externa' }}</span>
                        </div>
                        <p>{{ $ot->order->product->nombre }}</p>
                        <p class="muted">{{ $ot->order->purchaseOrder->client->nombre }} ·
                            {{ $ot->order->material->nombre }} ·
                            {{ $ot->order->tipo_pedido === 'modelo' ? $ot->cantidad . ' piezas' : number_format($ot->peso_kg, 2) . ' kg' }}
                        </p>
                        <p class="muted">{{ $ot->furnace?->nombre ?? 'Pedido de modelo · sin horno' }}</p>
                        <div class="progress">
                            <span style="width:{{ $ot->avance }}%">
                            </span>
                        </div>
                        <div class="card-heading">
                            <span>{{ $ot->fase }}</span>
                            <strong class="orange">{{ $ot->avance }}%</strong>
                        </div>
                        @if (auth()->user()->canOperate())
                            <form method="post" action="{{ route('work-orders.advance', $ot) }}" class="advance">@csrf
                                @method('PUT')<input
                                    aria-label="Porcentaje de avance"
                                    type="number"
                                    name="avance"
                                    min="{{ $ot->avance + 1 }}"
                                    max="100"
                                    value="{{ min(100, $ot->avance + 10) }}"
                                    required
                                >
                                <input name="observaciones" placeholder="Observación de avance" aria-label="Observación">
                                <button class="btn small">Registrar avance</button>
                            </form>
                        @endif
                        <details>
                            <summary>Historial de esta OT</summary>
                            @foreach ($ot->events->sortByDesc('id') as $event)
                                <p class="muted small">{{ $event->creado_en->format('d/m H:i') }} · {{ $event->avance }}%
                                    · {{ $event->user->nombre }} · {{ $event->observaciones }}</p>
                            @endforeach
                        </details>
                </article>@empty<div class="panel empty">No hay órdenes en proceso.</div>
                @endforelse
            </div>
        </section>
        <section>
            <h2>Estado de los hornos</h2>
            <div class="stack">
                @foreach ($hornos as $f)
                    <article class="panel furnace {{ $f->estado === 'en_proceso' ? 'occupied' : '' }}">
                        <div class="card-heading">
                            <strong>{{ $f->nombre }}</strong>
                            <span
                                class="badge">{{ ['disponible' => 'Disponible', 'en_proceso' => 'En proceso', 'mantenimiento' => 'Mantenimiento'][$f->estado] }}</span>
                        </div>
                        <div class="temperature">
                            {{ $f->temperatura_actual === null ? 'Sin lectura' : $f->temperatura_actual . ' °C' }}</div>
                        <p class="muted">Capacidad: {{ number_format($f->capacidad_kg, 0) }} kg</p>
                        @if ($f->activeWorkOrder)
                            <p class="orange">{{ $f->activeWorkOrder->codigo }}</p>
                        @endif
                        @if (auth()->user()->canManage() && !$f->activeWorkOrder)
                            <form method="post" action="{{ route('furnaces.update', $f) }}" class="stack">@csrf
                                @method('PUT')
                                <x-field
                                    name="estado"
                                    label="Disponibilidad"
                                    :value="$f->estado"
                                    :options="['disponible' => 'Disponible', 'mantenimiento' => 'Mantenimiento']"
                                    :required="true"
                                />
                                <x-field
                                    name="temperatura_actual"
                                    label="Temperatura medida (°C)"
                                    type="number"
                                    min="0"
                                    max="3000"
                                    :value="$f->temperatura_actual"
                                />
                                <button class="btn secondary small">Actualizar horno</button>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
        <aside class="stack">
            <section class="panel">
                <div class="eyebrow">CONTROL DE ASIGNACIÓN</div>
                <h2>Reglas operativas</h2>
                <p>Se comprueba disponibilidad del horno, capacidad de carga y peso pendiente antes de crear una OT.</p>
                <p class="muted">Al completar una OT se libera el horno y se descuenta el peso trabajado. Las etapas
                    posteriores siguen en el backlog.</p>
            </section>
            <section class="panel">
                <h2>Compatibilidad metalúrgica</h2>
                <p class="muted">Las decisiones de aleación y limpieza requieren revisión del responsable de fundición. No
                    hay reglas metalúrgicas automáticas configuradas.</p>
            </section>
        </aside>
</div>@endsection
