@php
    use App\Support\Format;
    use App\Support\Labels;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Inspección {{ $wo->codigo }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; margin: 20px; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { color: #4b5563; font-size: 10px; margin-bottom: 14px; }
        .box { border: 1px solid #d1d5db; padding: 10px; margin-bottom: 14px; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background: #f3f4f6; font-size: 10px; text-transform: uppercase; }
    </style>
</head>
<body>
    <h1>SSMF · SFS — Dictamen e Inspección de Calidad</h1>
    <div class="meta">Generado el {{ Format::dateTime(now()) }}</div>

    <div class="box">
        <strong>OT:</strong> {{ $wo->codigo }} &nbsp;|&nbsp;
        <strong>Pedido:</strong> {{ $wo->order?->codigo ?? Format::EMPTY }}<br>
        <strong>Empresa:</strong> {{ $wo->order?->purchaseOrder?->company?->nombre ?? Format::EMPTY }} &nbsp;|&nbsp;
        <strong>Cliente:</strong> {{ $wo->order?->purchaseOrder?->client?->nombre ?? Format::EMPTY }}<br>
        <strong>Producto:</strong> {{ $wo->order?->product?->nombre ?? Format::EMPTY }} &nbsp;|&nbsp;
        <strong>Material:</strong> {{ $wo->order?->material?->nombre ?? Format::EMPTY }} &nbsp;|&nbsp;
        <strong>Peso OT:</strong> {{ Format::kg($wo->peso_kg, 0) }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Inspector</th>
                <th>Dictamen</th>
                <th>C %</th>
                <th>Si %</th>
                <th>Mn %</th>
                <th>P %</th>
                <th>S %</th>
                <th>Porosidad</th>
                <th>Observaciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($wo->inspections as $insp)
                <tr>
                    <td>{{ Format::dateTime($insp->creado_en) }}</td>
                    <td>{{ $insp->user?->nombre ?? Format::EMPTY }}</td>
                    <td>{{ Labels::get('verdict', $insp->dictamen) }}</td>
                    <td>{{ $insp->carbono ?? Format::EMPTY }}</td>
                    <td>{{ $insp->silicio ?? Format::EMPTY }}</td>
                    <td>{{ $insp->manganeso ?? Format::EMPTY }}</td>
                    <td>{{ $insp->fosforo ?? Format::EMPTY }}</td>
                    <td>{{ $insp->azufre ?? Format::EMPTY }}</td>
                    <td>{{ $insp->porosidad ? 'Sí' : 'No' }}</td>
                    <td>{{ $insp->observaciones ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">Sin inspecciones registradas para esta OT.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

