@php
    $isEngineeringArea = ($area ?? 'calidad') === 'ingenieria';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Liberación de Modelo {{ $order->codigo }}</title>
    <style>
        @page { margin: 14mm 14mm 16mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111827; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        .hdr-table td { border: 1px solid #1f2937; padding: 6px 8px; vertical-align: middle; }
        .title { font-size: 13px; font-weight: bold; text-align: center; letter-spacing: 0.4px; }
        .subtitle { font-size: 8.5px; text-align: center; color: #047857; font-weight: bold; margin-top: 2px; }
        .folio { font-size: 11px; font-weight: bold; color: #047857; text-align: right; }
        .section-hdr { background: #1f2937; color: #ffffff; font-weight: bold; font-size: 9px; padding: 5px 8px; text-transform: uppercase; letter-spacing: 0.4px; margin-top: 10px; }
        .grid td, .grid th { border: 1px solid #d1d5db; padding: 5px 7px; vertical-align: top; }
        .grid th { background: #f3f4f6; font-size: 7.8px; text-transform: uppercase; color: #374151; text-align: center; }
        .num { text-align: center; }
        .st-ok { color: #047857; font-weight: bold; }
        .st-bad { color: #b91c1c; font-weight: bold; background: #fef2f2; }
        .lbl { font-size: 7.5px; font-weight: bold; text-transform: uppercase; color: #6b7280; display: block; margin-bottom: 2px; }
        .val { font-size: 9.5px; color: #111827; font-weight: 600; }
        .box { border: 1px solid #86efac; background: #f0fdf4; border-top: none; padding: 8px; min-height: 44px; white-space: pre-wrap; }
        .sig-table { margin-top: 22px; }
        .sig-table td { width: 33.33%; text-align: center; padding: 28px 10px 4px 10px; vertical-align: bottom; }
        .sig-line { border-top: 1px solid #1f2937; padding-top: 4px; font-size: 8.5px; font-weight: bold; }
        .sig-sub { font-size: 7.5px; color: #6b7280; }
        .footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
    <table class="hdr-table">
        <tr>
            <td style="width: 22%; text-align: center;">
                @if ($ssmfLogo)
                    <img src="{{ $ssmfLogo }}" alt="SSMF" style="max-height: 36px; max-width: 100px;">
                @else
                    <strong>SSMF · SFS</strong>
                @endif
            </td>
            <td style="width: 52%;">
                <div class="title">{{ $isEngineeringArea ? 'ACTA DE LIBERACIÓN TÉCNICA DE MODELO' : 'ACTA DE LIBERACIÓN DE MODELO' }}</div>
                <div class="subtitle">{{ $isEngineeringArea ? '1ª VALIDACIÓN APROBADA · INGENIERÍA' : 'DICTAMEN APROBADO · CONTROL DE CALIDAD' }}</div>
            </td>
            <td style="width: 26%;">
                <div class="folio">{{ $order->codigo }}</div>
                <div style="text-align: right; font-size: 8px; color: #374151; margin-top: 2px;">
                    Ciclo #{{ $cycleNumber }} · APROBADO<br>
                    Fecha: {{ now()->format('d/m/Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="section-hdr">1. Datos del pedido y trazabilidad</div>
    <table class="grid">
        <tr>
            <td style="width: 25%;">
                <span class="lbl">Pedido</span>
                <span class="val">{{ $order->codigo }}</span>
            </td>
            <td style="width: 25%;">
                <span class="lbl">OC Interna</span>
                <span class="val">{{ $order->purchaseOrder?->numero_interno ?? '—' }}</span>
            </td>
            <td style="width: 50%;" colspan="2">
                <span class="lbl">Cliente</span>
                <span class="val">{{ $order->purchaseOrder?->client?->nombre ?? '—' }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">Pieza</span>
                <span class="val">{{ $order->product?->nombre ?? '—' }}</span>
            </td>
            <td style="width: 25%;">
                <span class="lbl">Material</span>
                <span class="val">{{ $order->material?->nombre ?? '—' }}</span>
            </td>
            <td style="width: 25%;">
                <span class="lbl">Destino siguiente</span>
                <span class="val">
                    @if ($isEngineeringArea)
                        2ª Validación · Control de Calidad
                    @else
                        {{ $order->isModelOnlyRoute() ? 'Fin de pedido (Solo Modelo)' : 'Hoja de Proceso · Ingeniería' }}
                    @endif
                </span>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">1ª Validación Ingeniería (F-ING-RDM)</span>
                <span class="val">{{ $ingFolio ?: 'Validada' }} · {{ $isEngineeringArea ? $inspectorName : ($order->engineeringModelReleasedBy?->nombre ?? 'Ingeniería') }}</span>
            </td>
            <td colspan="2">
                <span class="lbl">2ª Verificación Calidad (F-CCL-RDM)</span>
                <span class="val">{{ $isEngineeringArea ? 'Siguiente etapa · Control de Calidad' : (($cclFolio ?: 'Firmado y cargado') . ' · ' . $inspectorName) }}</span>
            </td>
        </tr>
    </table>

    @if (! empty($measurements))
        <div class="section-hdr">2. Medidas verificadas del modelo (Ciclo #{{ $cycleNumber }})</div>
        <table class="grid">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 12%; vertical-align: middle;">Cota</th>
                    <th rowspan="2" style="width: 18%; vertical-align: middle;">C. Nominal</th>
                    <th colspan="2" style="width: 24%;">Tolerancia</th>
                    <th rowspan="2" style="width: 18%; vertical-align: middle;">Medido Calidad</th>
                    <th rowspan="2" style="width: 15%; vertical-align: middle;">Desviación</th>
                    <th rowspan="2" style="width: 13%; vertical-align: middle;">Estatus</th>
                </tr>
                <tr>
                    <th style="width: 12%; padding: 2px 4px;">+</th>
                    <th style="width: 12%; padding: 2px 4px;">−</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($measurements as $m)
                    @php
                        $isOut = $m['estado'] === 'FUERA';
                        $isOk = $m['estado'] === 'OK';
                    @endphp
                    <tr>
                        <td class="val num">{{ $m['codigo'] }}</td>
                        <td class="num">{{ $m['nominal'] }}</td>
                        <td class="num">+{{ $m['tol_mas'] }}</td>
                        <td class="num">−{{ $m['tol_menos'] }}</td>
                        <td class="num {{ $isOut ? 'st-bad' : 'val' }}">{{ $m['medido'] }}</td>
                        <td class="num {{ $isOut ? 'st-bad' : ($isOk ? 'st-ok' : '') }}">{{ $m['desviacion'] }}</td>
                        <td class="num {{ $isOut ? 'st-bad' : ($isOk ? 'st-ok' : '') }}">{{ $m['estado'] ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-hdr">{{ ! empty($measurements) ? '3.' : '2.' }} Dictamen y observaciones de liberación</div>
    <div class="box">@if ($isEngineeringArea)El modelo ha sido revisado técnicamente por Ingeniería conforme al formato F-ING-RDM del Ciclo #{{ $cycleNumber }}. Se autoriza su envío a Control de Calidad para la 2ª validación y liberación definitiva.

Observaciones de Ingeniería:
@else El modelo ha sido verificado dimensional y visualmente conforme a los formatos oficiales del Ciclo #{{ $cycleNumber }}. Se autoriza su liberación para continuar con el proceso productivo.

Observaciones de Control de Calidad:
@endif{{ $notes !== '' ? $notes : 'Sin observaciones adicionales.' }}</div>

    @php
        $sigs = $signatures ?? [];
        $sigVentas = $sigs['ventas']['signature'] ?? null;
        $sigModelos = $sigs['modelos']['signature'] ?? null;
        $sigIng = $sigs['ingenieria']['signature'] ?? null;
        $sigCal = $sigs['calidad']['signature'] ?? null;
    @endphp
    <table class="sig-table">
        <tr>
            @if ($isEngineeringArea)
                <td style="width: 33.33%;">
                    @if ($sigVentas)
                        <div style="height: 36px; margin-bottom: 4px;"><img src="{{ $sigVentas }}" alt="Firma Ventas" style="max-height: 36px; max-width: 130px;"></div>
                    @endif
                    <div class="sig-line">{{ $sigs['ventas']['name'] ?? 'Ventas' }}</div>
                    <div class="sig-sub">Alta de pedido · Ventas</div>
                </td>
                <td style="width: 33.33%;">
                    @if ($sigModelos)
                        <div style="height: 36px; margin-bottom: 4px;"><img src="{{ $sigModelos }}" alt="Firma Modelos" style="max-height: 36px; max-width: 130px;"></div>
                    @endif
                    <div class="sig-line">{{ $sigs['modelos']['name'] ?? 'Taller de Modelos' }}</div>
                    <div class="sig-sub">Acreditación / Fabricación · Modelos</div>
                </td>
                <td style="width: 33.33%;">
                    @if ($sigIng)
                        <div style="height: 36px; margin-bottom: 4px;"><img src="{{ $sigIng }}" alt="Firma Ingeniería" style="max-height: 36px; max-width: 130px;"></div>
                    @endif
                    <div class="sig-line">{{ $inspectorName }}</div>
                    <div class="sig-sub">Aprobó 1ª validación · Ingeniería</div>
                </td>
            @else
                <td style="width: 25%;">
                    @if ($sigVentas)
                        <div style="height: 34px; margin-bottom: 4px;"><img src="{{ $sigVentas }}" alt="Firma Ventas" style="max-height: 34px; max-width: 115px;"></div>
                    @endif
                    <div class="sig-line">{{ $sigs['ventas']['name'] ?? 'Ventas' }}</div>
                    <div class="sig-sub">Alta · Ventas</div>
                </td>
                <td style="width: 25%;">
                    @if ($sigModelos)
                        <div style="height: 34px; margin-bottom: 4px;"><img src="{{ $sigModelos }}" alt="Firma Modelos" style="max-height: 34px; max-width: 115px;"></div>
                    @endif
                    <div class="sig-line">{{ $sigs['modelos']['name'] ?? 'Modelos' }}</div>
                    <div class="sig-sub">Modelo · Taller</div>
                </td>
                <td style="width: 25%;">
                    @if ($sigIng)
                        <div style="height: 34px; margin-bottom: 4px;"><img src="{{ $sigIng }}" alt="Firma Ingeniería" style="max-height: 34px; max-width: 115px;"></div>
                    @endif
                    <div class="sig-line">{{ $sigs['ingenieria']['name'] ?? ($order->engineeringModelReleasedBy?->nombre ?? 'Ingeniería') }}</div>
                    <div class="sig-sub">1ª Validación · Ingeniería</div>
                </td>
                <td style="width: 25%;">
                    @if ($sigCal)
                        <div style="height: 34px; margin-bottom: 4px;"><img src="{{ $sigCal }}" alt="Firma Calidad" style="max-height: 34px; max-width: 115px;"></div>
                    @endif
                    <div class="sig-line">{{ $inspectorName }}</div>
                    <div class="sig-sub">Liberó · Control de Calidad</div>
                </td>
            @endif
        </tr>
    </table>

    <div class="footer">
        Acta de Liberación · Pedido {{ $order->codigo }} · Ciclo #{{ $cycleNumber }} · Generado el {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>

