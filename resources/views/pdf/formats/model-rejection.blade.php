@php
    $isEngineeringArea = ($area ?? 'calidad') === 'ingenieria';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Dictamen de Rechazo · {{ $order->codigo }}</title>
    <style>
        @page { margin: 14mm 14mm 16mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.2px; color: #111827; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        .hdr-table td { border: 1.5px solid #991b1b; padding: 7px 9px; vertical-align: middle; }
        .hdr-accent { background: #fef2f2; }
        .title { font-size: 13px; font-weight: bold; text-align: center; color: #991b1b; letter-spacing: 0.4px; }
        .subtitle { font-size: 8.2px; text-align: center; color: #7f1d1d; margin-top: 2px; font-weight: bold; }
        .folio { font-size: 10.5px; font-weight: bold; color: #991b1b; text-align: right; }
        .section-hdr { background: #991b1b; color: #ffffff; font-weight: bold; font-size: 8.8px; padding: 5px 8px; text-transform: uppercase; letter-spacing: 0.4px; margin-top: 10px; }
        .grid td, .grid th { border: 1px solid #d1d5db; padding: 5px 7px; vertical-align: top; }
        .grid th { background: #f3f4f6; font-size: 8px; text-transform: uppercase; color: #374151; text-align: left; }
        .lbl { font-size: 7.2px; font-weight: bold; text-transform: uppercase; color: #6b7280; display: block; margin-bottom: 2px; }
        .val { font-size: 9.2px; color: #111827; font-weight: 600; }
        .box { border: 1px solid #d1d5db; border-top: none; padding: 8px; min-height: 36px; white-space: pre-wrap; }
        .box-bad { background: #fef2f2; border-color: #fca5a5; }
        .badge-bad { color: #b91c1c; font-weight: bold; }
        .sig-table { margin-top: 20px; }
        .sig-table td { width: 33.33%; text-align: center; padding: 28px 10px 4px 10px; vertical-align: bottom; }
        .sig-line { border-top: 1px solid #1f2937; padding-top: 4px; font-size: 8.5px; font-weight: bold; }
        .sig-sub { font-size: 7.5px; color: #6b7280; }
        .footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
    <table class="hdr-table">
        <tr class="hdr-accent">
            <td style="width: 22%; text-align: center; background: #ffffff;">
                @if ($ssmfLogo)
                    <img src="{{ $ssmfLogo }}" alt="SSMF" style="max-height: 36px; max-width: 100px;">
                @else
                    <strong>SSMF · SFS</strong>
                @endif
            </td>
            <td style="width: 52%;">
                <div class="title">DICTAMEN DE RECHAZO DE MODELO</div>
                <div class="subtitle">NO CONFORMIDAD DETECTADA · APERTURA DE {{ $tipo }} · {{ $isEngineeringArea ? 'INGENIERÍA' : 'CONTROL DE CALIDAD' }}</div>
            </td>
            <td style="width: 26%; background: #ffffff;">
                <div class="folio">{{ $order->codigo }}</div>
                <div style="text-align: right; font-size: 8px; color: #374151; margin-top: 2px;">
                    Ciclo #{{ $cycleNumber }} · RECHAZADO<br>
                    Emitido: {{ now()->format('d/m/Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="section-hdr">1. Identificación del pedido y reportes de verificación</div>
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
                <span class="lbl">{{ $isEngineeringArea ? 'Responsable (Ingeniería)' : 'Inspector (Calidad)' }}</span>
                <span class="val">{{ $inspectorName }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">Ref. Validación Ingeniería (F-ING-RDM)</span>
                <span class="val">{{ $ingFolio ?: '—' }}</span>
            </td>
            <td colspan="2">
                <span class="lbl">Ref. Verificación Calidad (F-CCL-RDM)</span>
                <span class="val">{{ $cclFolio ?: '—' }}</span>
            </td>
        </tr>
    </table>

    <div class="section-hdr">2. Clasificación del rechazo</div>
    <table class="grid">
        <tr>
            <td style="width: 33.33%;">
                <span class="lbl">Tipo de incidencia</span>
                <span class="val badge-bad">{{ $tipo === 'SCAR' ? 'SCAR · Proveedor externo' : 'CAR · Acción correctiva interna' }}</span>
            </td>
            <td style="width: 33.33%;">
                <span class="lbl">Severidad</span>
                <span class="val">{{ $meta['severidad'] ?: 'Mayor · Requiere retrabajo' }}</span>
            </td>
            <td style="width: 33.33%;">
                <span class="lbl">Origen / Responsable</span>
                <span class="val">{{ $proveedorExterno ?: \App\Support\Labels::get('car_origin_category', $categoriaOrigen) }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="lbl">Detectado en</span>
                <span class="val">{{ $meta['detectado_en'] ?: 'Verificación dimensional de modelo' }}</span>
            </td>
            <td>
                <span class="lbl">Disposición del modelo</span>
                <span class="val">{{ $meta['disposicion'] ?: 'Reparación en taller' }}</span>
            </td>
            <td>
                <span class="lbl">Fecha compromiso sugerida</span>
                <span class="val">{{ $meta['fecha_compromiso'] ?: 'Por definir en taller' }}</span>
            </td>
        </tr>
    </table>

    @if (! empty($outOfToleranceCotas))
        <div class="section-hdr">3. Desviaciones dimensionales detectadas en {{ $isEngineeringArea ? 'F-ING-RDM' : 'F-CCL-RDM' }}</div>
        <table class="grid">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 14%; text-align: center; vertical-align: middle;">Cota</th>
                    <th rowspan="2" style="width: 20%; text-align: center; vertical-align: middle;">C. Nominal</th>
                    <th rowspan="2" style="width: 20%; text-align: center; vertical-align: middle;">Medido Calidad</th>
                    <th colspan="2" style="width: 26%; text-align: center;">Tolerancia</th>
                    <th rowspan="2" style="width: 20%; text-align: center; vertical-align: middle;">Desviación</th>
                </tr>
                <tr>
                    <th style="width: 13%; text-align: center; padding: 2px 4px;">+</th>
                    <th style="width: 13%; text-align: center; padding: 2px 4px;">−</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($outOfToleranceCotas as $cota)
                    <tr>
                        <td class="val" style="text-align: center;">{{ $cota['codigo'] ?? $cota['letra'] ?? '—' }}</td>
                        <td style="text-align: center;">{{ $cota['nominal'] ?? '—' }}</td>
                        <td class="badge-bad" style="text-align: center;">{{ $cota['medido'] ?? '—' }}</td>
                        <td style="text-align: center;">+{{ $cota['tol_mas_efectiva'] ?? $cota['tol_mas'] ?? '—' }}</td>
                        <td style="text-align: center;">−{{ $cota['tol_menos_efectiva'] ?? $cota['tol_menos'] ?? '—' }}</td>
                        <td class="badge-bad" style="text-align: center;">{{ $cota['desviacion'] ?? 'FUERA' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @php
        $secNum = ! empty($outOfToleranceCotas) ? 4 : 3;
        $hasFollowUp = ! empty($meta['contencion']) || ! empty($meta['causa_raiz']);
    @endphp

    <div class="section-hdr">{{ $secNum }}. Motivo técnico del rechazo</div>
    <div class="box box-bad">{{ $meta['motivo_limpio'] }}</div>

    @if ($hasFollowUp)
        @php $secNum++; @endphp
        <div class="section-hdr">{{ $secNum }}. Contención inmediata y causa raíz preliminar</div>
        <table class="grid">
            <tr>
                <td style="width: 50%;">
                    <span class="lbl">Contención inmediata</span>
                    <span class="val" style="font-weight: normal;">{{ $meta['contencion'] ?: '—' }}</span>
                </td>
                <td style="width: 50%;">
                    <span class="lbl">Causa raíz preliminar</span>
                    <span class="val" style="font-weight: normal;">{{ $meta['causa_raiz'] ?: '—' }}</span>
                </td>
            </tr>
        </table>
    @endif

    @php $secNum++; @endphp
    <div class="section-hdr">{{ $secNum }}. Acción correctiva requerida</div>
    <div class="box">{{ $meta['accion_limpia'] }}</div>

    @php
        $sigs = $signatures ?? [];
        $actorSig = $isEngineeringArea ? ($sigs['ingenieria']['signature'] ?? null) : ($sigs['calidad']['signature'] ?? null);
        $modelsSig = $sigs['modelos']['signature'] ?? null;
        $counterSig = $isEngineeringArea ? ($sigs['calidad']['signature'] ?? null) : ($sigs['ingenieria']['signature'] ?? null);
    @endphp
    <table class="sig-table">
        <tr>
            <td>
                @if ($actorSig)
                    <div style="height: 36px; margin-bottom: 4px;"><img src="{{ $actorSig }}" alt="Firma dictamen" style="max-height: 36px; max-width: 130px;"></div>
                @endif
                <div class="sig-line">{{ $inspectorName }}</div>
                <div class="sig-sub">Dictaminó rechazo · {{ $isEngineeringArea ? 'Ingeniería' : 'Control de Calidad' }}</div>
            </td>
            <td>
                @if ($modelsSig)
                    <div style="height: 36px; margin-bottom: 4px;"><img src="{{ $modelsSig }}" alt="Firma Modelos" style="max-height: 36px; max-width: 130px;"></div>
                @endif
                <div class="sig-line">{{ $sigs['modelos']['name'] ?? 'Taller de Modelos / Proveedor' }}</div>
                <div class="sig-sub">Enterado · Recibe modelo para corrección</div>
            </td>
            <td>
                @if ($counterSig)
                    <div style="height: 36px; margin-bottom: 4px;"><img src="{{ $counterSig }}" alt="Firma seguimiento" style="max-height: 36px; max-width: 130px;"></div>
                @endif
                <div class="sig-line">{{ $isEngineeringArea ? ($sigs['calidad']['name'] ?? 'Control de Calidad') : ($sigs['ingenieria']['name'] ?? 'Ingeniería') }}</div>
                <div class="sig-sub">{{ $isEngineeringArea ? 'Enterado · Seguimiento de calidad' : 'Enterado · Seguimiento técnico' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dictamen de Rechazo · Pedido {{ $order->codigo }} · Ciclo #{{ $cycleNumber }} · Generado el {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>

