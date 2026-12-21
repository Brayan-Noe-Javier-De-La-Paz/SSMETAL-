@php
    use App\Support\Format;

    $partidas = is_array($datos['partidas'] ?? null) ? $datos['partidas'] : [];
    $docKeys = ['CMTR', 'VT', 'MT', 'PT', 'RD'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $form->tipo_formato }} · {{ $form->folio }}</title>
    <style>
        @page { margin: 20px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111827; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #374151; padding: 5px 6px; vertical-align: middle; }
        .hdr-table td { border: 1px solid #111827; padding: 6px 8px; }
        .hdr-logo-cell { text-align: center; background: #ffffff; }
        .hdr-logo { max-height: 48px; max-width: 145px; }
        .hdr-title-cell { text-align: center; background: #f3f4f6; }
        .hdr-title { font-size: 13px; font-weight: bold; }
        .hdr-sub { font-size: 8.5px; color: #4b5563; margin-top: 2px; }
        .meta-bar td { font-size: 8.5px; background: #f9fafb; border-top: none; }
        .info-table { margin-top: 10px; }
        .info-table th { background: #e5e7eb; width: 16%; text-align: left; font-size: 8.5px; text-transform: uppercase; }
        .items-table { margin-top: 10px; }
        .items-table th { background: #1f2937; color: #ffffff; font-size: 8.5px; text-transform: uppercase; text-align: center; }
        .items-table td { font-size: 9px; }
        .center { text-align: center; }
        .legend { margin-top: 10px; padding: 6px 8px; background: #f9fafb; border: 1px solid #9ca3af; font-size: 8.5px; }
        .obs-box { margin-top: 10px; border: 1px solid #374151; padding: 6px 8px; min-height: 44px; }
        .sigs { margin-top: 34px; }
        .sigs td { border: none; text-align: center; padding: 26px 14px 4px; width: 50%; }
        .sig-line { border-top: 1px solid #111827; padding-top: 4px; font-weight: bold; font-size: 9px; }
        .sig-sub { font-size: 8px; color: #4b5563; }
        .footer-meta { margin-top: 14px; font-size: 7.5px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
    @include('pdf.formats._header')

    <table class="info-table">
        <tr>
            <th>Cliente</th>
            <td>{{ ($datos['cliente'] ?? '') ?: ($form->order?->purchaseOrder?->client?->nombre ?? Format::EMPTY) }}</td>
            <th>Fecha</th>
            <td style="width: 22%;">{{ $form->fecha_inspeccion?->format('d/m/Y') ?? now()->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <th>Pedido / O.T.</th>
            <td>{{ $form->order?->codigo ?? Format::EMPTY }} @if ($form->workOrder) · OT {{ $form->workOrder->codigo }} @endif</td>
            <th>O.C. Interna</th>
            <td>{{ $form->order?->purchaseOrder?->numero_interno ?: Format::EMPTY }}</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 9%;">Pzas</th>
                <th style="width: 31%;">Descripción</th>
                <th style="width: 12%;">O.C.</th>
                <th style="width: 14%;">Material</th>
                <th style="width: 12%;">Peso (kg)</th>
                <th style="width: 22%;">Documentos</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($partidas as $row)
                @php
                    $docs = is_array($row['documentos'] ?? null) ? $row['documentos'] : [];
                    $checked = array_values(array_filter($docKeys, static fn (string $k): bool => ! empty($docs[$k])));
                @endphp
                <tr>
                    <td class="center">{{ $row['pzas'] ?? '' }}</td>
                    <td>{{ $row['descripcion'] ?? '' }}</td>
                    <td class="center">{{ $row['oc'] ?? '' }}</td>
                    <td class="center">{{ $row['material'] ?? '' }}</td>
                    <td class="center">{{ $row['peso'] ?? '' }}</td>
                    <td class="center"><strong>{{ $checked !== [] ? implode(', ', $checked) : '—' }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="legend">
        <strong>Siglas de documentación:</strong>
        <strong>CMTR</strong> Certificado de material &nbsp;|&nbsp;
        <strong>VT</strong> Inspección visual &nbsp;|&nbsp;
        <strong>MT</strong> Partículas magnéticas &nbsp;|&nbsp;
        <strong>PT</strong> Líquidos penetrantes &nbsp;|&nbsp;
        <strong>RD</strong> Reporte dimensional
    </div>

    <div class="obs-box">
        <strong>Observaciones:</strong><br>
        {{ $form->observaciones ?: 'Sin observaciones.' }}
    </div>

    <table class="sigs">
        <tr>
            <td>
                <div class="sig-line">Control de Calidad</div>
                <div class="sig-sub">{{ ($datos['inspecciono'] ?? '') ?: 'Nombre y firma' }}</div>
            </td>
            <td>
                <div class="sig-line">Recibido Ventas / Embarques</div>
                <div class="sig-sub">{{ ($datos['recibio_ventas'] ?? '') ?: 'Nombre, firma y fecha' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer-meta">
        Pedido {{ $form->order?->codigo ?? Format::EMPTY }} · Generado en SSMF/SFS el {{ now()->format('d/m/Y H:i') }} ({{ config('app.timezone') }})
    </div>
</body>
</html>

