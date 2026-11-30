@extends('layouts.app')
@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">RESULTADOS DE PRODUCCIÓN</div>
            <h1>Órdenes de trabajo terminadas</h1>
        </div>
        <a class="btn secondary" href="{{ route('reports.index') }}">Calidad e historial</a>
    </div>
    <div class="metrics">
        <article class="panel">
            <span>OTs terminadas</span>
            <strong>{{ $total }}</strong>
        </article>
        <article class="panel">
            <span>Terminadas dentro del compromiso</span>
            <strong class="orange">{{ $rate === null ? 'Sin datos' : $rate . '%' }}</strong>
        </article>
    </div>
    <form class="panel filters" method="get">
        <x-field
            name="tipo"
            label="Tipo de OT"
            :value="request('tipo')"
            :options="['interna' => 'Internas', 'externa' => 'Externas']"
        />
        <button class="btn">Filtrar</button>
    </form>
    <div class="cards">
        @forelse($ots as $ot)
            <article class="panel">
                <div class="card-heading">
                    <strong>{{ $ot->codigo }}</strong>
                    <span class="badge success">Terminada</span>
                </div>
                <p>{{ $ot->order->product->nombre }}</p>
                <p class="muted">{{ $ot->order->purchaseOrder->company->nombre }} ·
                    {{ $ot->order->purchaseOrder->client->nombre }}</p>
                <p>{{ number_format($ot->peso_kg, 2) }} kg · {{ $ot->furnace?->nombre ?? 'Modelo' }} ·
                    {{ $ot->tipo === 'interna' ? 'Interna' : 'Externa' }}</p>
                <div class="furnace-row">
                    <span>Tiempo estimado</span>
                    <strong>{{ $ot->minutos_estimados }} min</strong>
                </div>
                <div class="furnace-row">
                    <span>Tiempo
                        transcurrido</span>
                    <strong>{{ round($ot->iniciado_en->diffInMinutes($ot->terminado_en)) }}
                        min</strong>
                </div>
                <p class="muted">{{ $ot->terminado_en->format('d/m/Y H:i') }} ·
                    {{ $ot->terminado_a_tiempo === null ? 'Sin fecha de compromiso' : ($ot->terminado_a_tiempo ? 'A tiempo' : 'Fuera del compromiso') }}
                </p>
                <p class="muted">{{ $ot->inspections->count() }} inspecciones registradas</p>
        </article>@empty<div class="panel empty">Todavía no hay órdenes terminadas.</div>
        @endforelse
    </div>{{ $ots->links('components.pagination') }}
@endsection
