@php
    use App\Support\Format;

    $macho = is_array($datos['macho'] ?? null) ? $datos['macho'] : [];
    $hembra = is_array($datos['hembra'] ?? null) ? $datos['hembra'] : [];
    $plantilla = is_array($datos['plantilla'] ?? null) ? $datos['plantilla'] : [];

    $modelSpecs = [
        'A' => 'Altura de ceja',
        'A1' => 'Altura de sufridera',
        'B' => 'Altura total',
        'C' => 'Diámetro de ceja',
        'D1' => 'Diámetro de mordaza',
        'D2' => 'Laterales',
        'E1' => 'Radio de ceja',
        'E2' => 'Radio de mordaza',
        'G1' => 'Distancia de vena',
        'G2' => 'Ensamble W',
    ];
    $templateKeys = ['V', 'W', 'x1', 'x2', 'y1', 'y2', 'y3', 'z1', 'z2'];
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
        th, td { border: 1px solid #374151; padding: 4px 6px; vertical-align: middle; }
        .hdr-table td { border: 1px solid #111827; padding: 6px 8px; }
        .hdr-logo-cell { text-align: center; background: #ffffff; }
        .hdr-logo { max-height: 48px; max-width: 145px; }
        .hdr-title-cell { text-align: center; background: #f3f4f6; }
        .hdr-title { font-size: 13px; font-weight: bold; }
        .hdr-sub { font-size: 8.5px; color: #4b5563; margin-top: 2px; }
        .meta-bar td { font-size: 8.5px; background: #f9fafb; border-top: none; }
        .section-title { margin-top: 12px; margin-bottom: 4px; background: #1f2937; color: #ffffff; padding: 4px 8px; font-size: 9.5px; font-weight: bold; text-transform: uppercase; }
        .info-table { margin-top: 8px; }
        .info-table th { background: #e5e7eb; width: 18%; text-align: left; font-size: 8.5px; text-transform: uppercase; }
        .data-table th { background: #e5e7eb; text-align: center; font-size: 8.5px; }
        .data-table td { text-align: center; }
        .data-table td.left { text-align: left; }
        .obs-box { margin-top: 10px; border: 1px solid #374151; padding: 6px 8px; min-height: 44px; }
        .sigs { margin-top: 28px; }
        .sigs td { border: none; text-align: center; padding: 24px 14px 4px; width: 50%; }
        .sig-line { border-top: 1px solid #111827; padding-top: 4px; font-weight: bold; font-size: 9px; }
        .sig-sub { font-size: 8px; color: #4b5563; }
        .footer-meta { margin-top: 12px; font-size: 7.5px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
    @include('pdf.formats._header')

    <table class="info-table">
        <tr>
            <th>Moldura / Producto</th>
            <td>{{ ($datos['moldura'] ?? '') ?: ($form->order?->product?->nombre ?? Format::EMPTY) }}</td>
            <th>O.T. / Pedido</th>
            <td>{{ ($datos['ot_codigo'] ?? '') ?: ($form->workOrder?->codigo ?: $form->order?->codigo) }}</td>
        </tr>
        <tr>
            <th>Fecha de Inspección</th>
            <td>{{ $form->fecha_inspeccion?->format('d/m/Y') ?? now()->format('d/m/Y') }}</td>
            <th>Inspeccionó</th>
            <td>{{ ($datos['inspecciono'] ?? '') ?: ($form->creator?->nombre ?? '') }}</td>
        </tr>
    </table>

    <div class="section-title">1. Dimensiones del Modelo (Macho / Hembra)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 12%;">Cota</th>
                <th style="width: 40%;">Descripción</th>
                <th style="width: 24%;">Macho</th>
                <th style="width: 24%;">Hembra</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($modelSpecs as $key => $label)
                <tr>
                    <td><strong>{{ $key }}</strong></td>
                    <td class="left">{{ $label }}</td>
                    <td>{{ ($macho[$key] ?? '') !== '' ? $macho[$key] : '—' }}</td>
                    <td>{{ ($hembra[$key] ?? '') !== '' ? $hembra[$key] : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">2. Plantilla y Templadera de Madera</div>
    <table class="data-table">
        <thead>
            <tr>
                @foreach ($templateKeys as $key)
                    <th>{{ $key }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                @foreach ($templateKeys as $key)
                    <td style="height: 22px;">{{ ($plantilla[$key] ?? '') !== '' ? $plantilla[$key] : '—' }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>

    <div class="obs-box">
        <strong>Observaciones:</strong><br>
        {{ $form->observaciones ?: 'Sin observaciones.' }}
    </div>

    <table class="sigs">
        <tr>
            <td>
                <div class="sig-line">Inspeccionó · Control de Calidad</div>
                <div class="sig-sub">{{ ($datos['inspecciono'] ?? '') ?: 'Nombre y firma' }}</div>
            </td>
            <td>
                <div class="sig-line">Recibido · Producción / Moldeo</div>
                <div class="sig-sub">Nombre, firma y fecha</div>
            </td>
        </tr>
    </table>

    <div class="footer-meta">
        Pedido {{ $form->order?->codigo ?? Format::EMPTY }} · Generado en SSMF/SFS el {{ now()->format('d/m/Y H:i') }} ({{ config('app.timezone') }})
    </div>
</body>
</html>

