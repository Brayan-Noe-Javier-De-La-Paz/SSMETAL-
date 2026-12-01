@php
    use App\Support\Format;
    use App\Support\Labels;
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Resguardo {{ $model->codigo_interno }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 20px;
        }

        h1 {
            font-size: 16px;
            margin: 0 0 4px;
        }

        .meta {
            color: #4b5563;
            font-size: 10px;
            margin-bottom: 14px;
        }

        .box {
            border: 1px solid #d1d5db;
            padding: 10px;
            margin-bottom: 14px;
            line-height: 1.5;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
        }

        th {
            background: #f3f4f6;
            font-size: 10px;
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <h1>SSMF · SFS — Resguardo Físico de Modelo</h1>
    <div class="meta">Impreso: {{ Format::dateTime(now()) }}</div>

    <div class="box">
        <strong>Código interno:</strong> {{ $model->codigo_interno }} &nbsp;|&nbsp;
        <strong>Nombre:</strong> {{ $model->nombre }}<br>
        <strong>Propiedad:</strong> {{ Labels::get('model_ownership', $model->propiedad) }} &nbsp;|&nbsp;
        <strong>Estado:</strong> {{ Labels::get('model_status', $model->estado) }}<br>
        <strong>Cliente:</strong> {{ $model->client?->nombre ?? 'Interno' }} &nbsp;|&nbsp;
        <strong>Producto:</strong> {{ $model->product?->nombre ?? Format::EMPTY }}<br>
        <strong>Ubicación:</strong>
        {{ collect([$model->zona, $model->estante, $model->repisa])->filter()->implode(' / ') ?:'Sin ubicación' }}<br>
        @if ($model->descripcion_ubicacion)
            <strong>Señas físicas:</strong> {{ $model->descripcion_ubicacion }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Movimiento</th>
                <th>Ubicación anterior</th>
                <th>Ubicación nueva</th>
                <th>Responsable</th>
                <th>Notas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($model->movements as $mov)
                <tr>
                    <td>{{ Format::dateTime($mov->creado_en) }}</td>
                    <td>{{ Labels::get('model_movement', $mov->tipo) }}</td>
                    <td>{{ $mov->ubicacion_anterior ?? Format::EMPTY }}</td>
                    <td>{{ $mov->ubicacion_nueva ?? Format::EMPTY }}</td>
                    <td>{{ $mov->user?->nombre ?? Format::EMPTY }}</td>
                    <td>{{ $mov->notas ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Sin movimientos registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
