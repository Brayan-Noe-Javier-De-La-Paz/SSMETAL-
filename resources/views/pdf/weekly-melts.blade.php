@php
    use App\Support\Format;
    use App\Support\Labels;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Programa Semanal de Fusiones</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; margin: 18px; }
        h1 { font-size: 15px; margin: 0 0 4px; }
        .meta { color: #4b5563; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; text-transform: uppercase; font-size: 9px; }
    </style>
</head>
<body>
    <h1>SSMF · SFS — Programa Semanal de Fusiones ({{ $agenda['summary']['week_label'] }})</h1>
    <div class="meta">
        Fusiones: {{ Format::number($agenda['summary']['total_melts']) }} |
        Kilos totales: {{ Format::kg($agenda['summary']['total_kg'], 0) }} |
        Generado: {{ Format::dateTime(now()) }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Día</th>
                <th>Folio</th>
                <th>Horario</th>
                <th>Franja</th>
                <th>Material</th>
                <th>Hornos</th>
                <th>Carga / Cap.</th>
                <th>Estado</th>
                <th>Partidas</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($agenda['days'] as $day)
                @forelse ($day['melts'] as $melt)
                    <tr>
                        <td>{{ $day['day_name'] }} ({{ $day['day_label'] }})</td>
                        <td>{{ $melt->codigo }}</td>
                        <td>{{ $melt->hora_inicio }} – {{ $melt->hora_fin }}</td>
                        <td>{{ Labels::get('melt_slot', $melt->franja) }}</td>
                        <td>{{ $melt->material?->nombre ?? Format::EMPTY }}</td>
                        <td>{{ $melt->furnaces->pluck('nombre')->implode(' + ') }}</td>
                        <td>{{ Format::kg($melt->peso_asignado_kg, 0) }} / {{ Format::kg($melt->capacidad_total_kg, 0) }}</td>
                        <td>{{ Labels::get('melt_status', $melt->estado) }}</td>
                        <td>{{ $melt->items->count() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td>{{ $day['day_name'] }} ({{ $day['day_label'] }})</td>
                        <td colspan="8">Sin fusiones programadas (franjas libres)</td>
                    </tr>
                @endforelse
            @endforeach
        </tbody>
    </table>
</body>
</html>

