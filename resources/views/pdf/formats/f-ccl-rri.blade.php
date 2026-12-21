@php
    use App\Support\Format;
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
        th, td { border: 1px solid #374151; padding: 5px 7px; vertical-align: top; }
        .hdr-table td { border: 1px solid #111827; padding: 6px 8px; vertical-align: middle; }
        .hdr-logo-cell { text-align: center; background: #ffffff; }
        .hdr-logo { max-height: 48px; max-width: 145px; }
        .hdr-title-cell { text-align: center; background: #f3f4f6; }
        .hdr-title { font-size: 13px; font-weight: bold; }
        .hdr-sub { font-size: 8.5px; color: #4b5563; margin-top: 2px; }
        .meta-bar td { font-size: 8.5px; background: #f9fafb; border-top: none; }
        .rri-table { margin-top: 10px; }
        .rri-table th { background: #e5e7eb; width: 20%; text-align: left; font-size: 8.5px; text-transform: uppercase; }
        .check-box { display: inline-block; width: 12px; height: 12px; border: 1px solid #111827; text-align: center; line-height: 11px; font-weight: bold; font-size: 9px; margin-right: 4px; }
        .cause-cell { min-height: 70px; background: #fffbeb; }
        .sigs { margin-top: 34px; }
        .sigs td { border: none; text-align: center; padding: 26px 10px 4px; width: 33.33%; }
        .sig-line { border-top: 1px solid #111827; padding-top: 4px; font-weight: bold; font-size: 8.5px; }
        .sig-sub { font-size: 7.5px; color: #4b5563; }
        .footer-meta { margin-top: 14px; font-size: 7.5px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
    @include('pdf.formats._header')

    <table class="rri-table">
        <tr>
            <th>Fecha</th>
            <td>{{ $form->fecha_inspeccion?->format('d/m/Y') ?? now()->format('d/m/Y') }}</td>
            <th>No. Pedido / O.T.</th>
            <td>{{ $form->order?->codigo ?? Format::EMPTY }} @if ($form->workOrder) · OT {{ $form->workOrder->codigo }} @endif</td>
        </tr>
        <tr>
            <th>Cliente / Interno</th>
            <td>{{ ($datos['cliente'] ?? '') ?: ($form->order?->purchaseOrder?->client?->nombre ?? 'Interno') }}</td>
            <th>Detectado en</th>
            <td><strong>{{ ($datos['detectado_en'] ?? '') ?: 'Laboratorio' }}</strong></td>
        </tr>
        <tr>
            <th>Nombre de Inspector</th>
            <td colspan="3">{{ ($datos['nombre_inspector'] ?? '') ?: ($form->creator?->nombre ?? '') }}</td>
        </tr>
        <tr>
            <th>Descripción</th>
            <td colspan="3">{{ ($datos['descripcion'] ?? '') ?: ($form->order?->product?->nombre ?? Format::EMPTY) }}</td>
        </tr>
        <tr>
            <th>Material</th>
            <td>{{ ($datos['material'] ?? '') ?: ($form->order?->material?->nombre ?? Format::EMPTY) }}</td>
            <th>Cantidad</th>
            <td>{{ ($datos['cantidad'] ?? '') ?: Format::pieces($form->order?->cantidad) }}</td>
        </tr>
        <tr>
            <th>Causa del Rechazo</th>
            <td colspan="3" class="cause-cell">{{ $datos['causa'] ?? '' }}</td>
        </tr>
        <tr>
            <th>Disposición</th>
            <td colspan="3">
                <span class="check-box">{{ ! empty($datos['desviacion']) ? 'X' : '' }}</span> Desviación
                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                <span class="check-box">{{ ! empty($datos['reparacion']) ? 'X' : '' }}</span> Reparación
            </td>
        </tr>
        <tr>
            <th>Observaciones</th>
            <td colspan="3" style="min-height: 44px;">{{ $form->observaciones ?: 'Sin observaciones adicionales.' }}</td>
        </tr>
    </table>

    <table class="sigs">
        <tr>
            <td>
                <div class="sig-line">Inspector de Control de Calidad</div>
                <div class="sig-sub">{{ ($datos['nombre_inspector'] ?? '') ?: 'Nombre y firma' }}</div>
            </td>
            <td>
                <div class="sig-line">Autorizó (Calidad / Dirección)</div>
                <div class="sig-sub">{{ ($datos['autorizo'] ?? '') ?: 'Nombre y firma' }}</div>
            </td>
            <td>
                <div class="sig-line">Enterado Producción / Taller</div>
                <div class="sig-sub">Nombre, firma y fecha</div>
            </td>
        </tr>
    </table>

    <div class="footer-meta">
        Pedido {{ $form->order?->codigo ?? Format::EMPTY }} · Generado en SSMF/SFS el {{ now()->format('d/m/Y H:i') }} ({{ config('app.timezone') }})
    </div>
</body>
</html>

