@php
    use App\Support\Format;
    use App\Support\Labels;
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Checklist {{ $order->codigo }}</title>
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
            vertical-align: top;
        }

        th {
            background: #f3f4f6;
            font-size: 10px;
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <h1>SSMF · SFS — Ruta de Proceso (13 Etapas)</h1>
    <div class="meta">Generado el {{ Format::dateTime(now()) }}</div>

    <div class="box">
        <strong>Pedido:</strong> {{ $order->codigo }} &nbsp;|&nbsp;
        <strong>Empresa:</strong> {{ $order->purchaseOrder?->company?->nombre ?? Format::EMPTY }} &nbsp;|&nbsp;
        <strong>Cliente:</strong> {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}<br>
        <strong>Producto:</strong> {{ $order->product?->nombre ?? Format::EMPTY }} &nbsp;|&nbsp;
        <strong>Material:</strong> {{ $order->material?->nombre ?? Format::EMPTY }} &nbsp;|&nbsp;
        <strong>Cantidad:</strong> {{ Format::pieces($order->cantidad) }}
        ({{ Format::kg($order->peso_por_fundir_kg, 0) }} pend.)<br>
        <strong>Maquinados:</strong>
        {{ $order->maquinado_confirmado === null ? 'Por definir' : ($order->maquinado_confirmado ? 'Sí requiere' : 'No requiere') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Etapa</th>
                <th>Área</th>
                <th>Estado</th>
                <th>Responsable</th>
                <th>Fecha</th>
                <th>Notas</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($steps as $step)
                <tr>
                    <td>{{ $step->numero }}</td>
                    <td>{{ $step->nombre }}</td>
                    <td>{{ $areaLabels[$step->area] ?? $step->area }}</td>
                    <td>{{ Labels::get('checklist_status', $step->estado) }}</td>
                    <td>{{ $step->responsible?->nombre ?? Format::EMPTY }}</td>
                    <td>{{ $step->completado_en ? Format::dateTime($step->completado_en) : Format::EMPTY }}</td>
                    <td>{{ $step->notas ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
