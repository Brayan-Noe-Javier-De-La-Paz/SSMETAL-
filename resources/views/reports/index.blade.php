@extends('layouts.app')
@section('content')<div class="page-heading">
        <div>
            <div class="eyebrow">STEEL FUSED SOLUTIONS AND SS METAL FOUNDRY</div>
            <h1>Histórico y calidad</h1>
            <p>Datos registrados de producción e inspección · {{ now()->format('d/m/Y H:i') }}</p>
        </div>
        <div class="actions no-print">
            <a class="btn secondary" href="{{ route('reports.csv', request()->query()) }}">Descargar
                CSV</a>
            <a
                class="btn"
                href="{{ route('reports.print', request()->query()) }}"
                target="_blank"
                rel="noopener"
            >Imprimir / guardar PDF</a>
        </div>
    </div>
    @unless ($print)
        <form method="get" class="panel filters no-print">
            <x-field
                name="empresa_id"
                label="Empresa"
                :value="request('empresa_id')"
                :options="$empresas->pluck('nombre', 'id')->all()"
            />
            <x-field
                name="from"
                label="Terminadas desde"
                type="date"
                :value="request('from')"
            />
            <x-field
                name="to"
                label="Terminadas hasta"
                type="date"
                :value="request('to')"
            />
            <button class="btn">Consultar</button>
        </form>
    @endunless
    <div class="stack">
        @forelse($ots as $ot)
            <article class="panel report-card">
                <div class="card-heading">
                    <h2>{{ $ot->codigo }}</h2>
                    <span class="badge success">{{ $ot->terminado_en->format('d/m/Y H:i') }}</span>
                </div>
                <p>{{ $ot->order->purchaseOrder->company->nombre }} · {{ $ot->order->purchaseOrder->client->nombre }}</p>
                <p>{{ $ot->order->product->nombre }} · {{ $ot->order->material->nombre }} ·
                    {{ number_format($ot->peso_kg, 3) }} kg · {{ $ot->furnace?->nombre ?? 'Modelo' }}</p>
                <p class="muted">OC exterior: {{ $ot->order->purchaseOrder->numero_externo ?? '—' }} · OC interior:
                    {{ $ot->order->purchaseOrder->numero_interno ?? '—' }}</p>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha / responsable</th>
                                <th>C %</th>
                                <th>Si %</th>
                                <th>Mn %</th>
                                <th>P %</th>
                                <th>S %</th>
                                <th>Porosidad</th>
                                <th>Dictamen</th>
                                <th>Notas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ot->inspections as $i)
                                <tr>
                                    <td>{{ $i->creado_en->format('d/m/Y H:i') }}<small>{{ $i->user->nombre }}</small>
                                    </td>
                                    @foreach (['carbono', 'silicio', 'manganeso', 'fosforo', 'azufre'] as $e)
                                        <td>{{ $i->$e ?? 'Sin medición' }}</td>
                                    @endforeach
                                    <td>
                                        {{ $i->porosidad ? 'Sí' : 'No' }}</td>
                                    <td>{{ $i->dictamen === 'aprobado' ? 'Aprobado' : 'Rechazado' }}</td>
                                    <td>{{ $i->observaciones }}</td>
                            </tr>@empty<tr>
                                    <td colspan="9" class="muted">Sin inspecciones registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (!$print && auth()->user()->canInspect())
                    <details class="no-print">
                        <summary>Registrar inspección de calidad</summary>
                        <form method="post" action="{{ route('quality.store', $ot) }}" class="stack">@csrf
                            <div class="form-grid">
                                @foreach (['carbono' => 'Carbono C %', 'silicio' => 'Silicio Si %', 'manganeso' => 'Manganeso Mn %', 'fosforo' => 'Fósforo P %', 'azufre' => 'Azufre S %'] as $nombre => $label)
                                    <x-field
                                        :name="$nombre"
                                        :label="$label"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.0001"
                                    />
                                @endforeach
                                <x-field
                                    name="dictamen"
                                    label="Dictamen"
                                    :options="['aprobado' => 'Aprobado', 'rechazado' => 'Rechazado']"
                                    :required="true"
                                />
                            </div>
                            <label>
                                <input type="checkbox" name="porosidad" value="1"> Se detectó
                                porosidad</label>
                            <x-field name="observaciones" label="Observaciones" type="textarea" />
                            <button class="btn">Guardar inspección</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty<section class="panel empty">Sin OTs terminadas en el periodo consultado.</section>
        @endforelse
    </div>
    @unless ($print)
        {{ $ots->links('components.pagination') }}
    @else
        <div class="signatures">
            <span>Responsable de calidad</span>
            <span>Jefe de
                planta</span>
        </div>
        <button class="btn no-print" onclick="window.print()">Imprimir / guardar PDF</button>
    @endunless
@endsection
