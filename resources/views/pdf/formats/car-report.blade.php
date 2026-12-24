<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Corrección {{ $car->tipo }} {{ $car->codigo }}</title>
    <style>
        @page { margin: 14mm 14mm 16mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.2px; color: #111827; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        .hdr-table td { border: 1.5px solid #1e3a5f; padding: 7px 9px; vertical-align: middle; }
        .hdr-accent { background: #eff6ff; }
        .title { font-size: 13px; font-weight: bold; text-align: center; color: #1e3a5f; letter-spacing: 0.4px; }
        .subtitle { font-size: 8.2px; text-align: center; color: #1d4ed8; margin-top: 2px; font-weight: bold; }
        .folio { font-size: 11px; font-weight: bold; color: #1e3a5f; text-align: right; }
        .section-hdr { background: #1e3a5f; color: #ffffff; font-weight: bold; font-size: 8.8px; padding: 5px 8px; text-transform: uppercase; letter-spacing: 0.4px; margin-top: 10px; }
        .section-hdr-ok { background: #065f46; }
        .grid td { border: 1px solid #d1d5db; padding: 5px 7px; vertical-align: top; }
        .lbl { font-size: 7.2px; font-weight: bold; text-transform: uppercase; color: #6b7280; display: block; margin-bottom: 2px; }
        .val { font-size: 9.2px; color: #111827; font-weight: 600; }
        .box { border: 1px solid #d1d5db; border-top: none; padding: 8px; min-height: 40px; white-space: pre-wrap; }
        .box-ok { background: #f0fdf4; border-color: #86efac; }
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
                <div class="title">
                    {{ $car->isScar() ? 'REPORTE DE CORRECCIÓN A PROVEEDOR (SCAR)' : 'REPORTE DE CORRECCIÓN DE MODELO (CAR)' }}
                </div>
                <div class="subtitle">CIERRE DE ACCIÓN CORRECTIVA · REINICIO DE CICLO DE VALIDACIÓN</div>
            </td>
            <td style="width: 26%; background: #ffffff;">
                <div class="folio">{{ $car->codigo }}</div>
                <div style="text-align: right; font-size: 8px; color: #374151; margin-top: 2px;">
                    Ciclo #{{ $car->numero_ciclo }} · {{ strtoupper((string) $car->estado) }}<br>
                    Fecha: {{ $car->atendido_en?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="section-hdr">1. Datos del pedido y referencia del rechazo</div>
    <table class="grid">
        <tr>
            <td style="width: 25%;">
                <span class="lbl">Pedido</span>
                <span class="val">{{ $car->order?->codigo ?? '—' }}</span>
            </td>
            <td style="width: 25%;">
                <span class="lbl">OC Interna</span>
                <span class="val">{{ $car->order?->purchaseOrder?->numero_interno ?? '—' }}</span>
            </td>
            <td style="width: 50%;" colspan="2">
                <span class="lbl">Cliente</span>
                <span class="val">{{ $car->order?->purchaseOrder?->client?->nombre ?? '—' }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">Pieza</span>
                <span class="val">{{ $car->order?->product?->nombre ?? '—' }}</span>
            </td>
            <td style="width: 25%;">
                <span class="lbl">Material</span>
                <span class="val">{{ $car->order?->material?->nombre ?? '—' }}</span>
            </td>
            <td style="width: 25%;">
                <span class="lbl">Rechazado por</span>
                <span class="val">{{ $car->creator?->nombre ?? 'Control de calidad' }}</span>
            </td>
        </tr>
        @if (! empty($rejectionMeta['severidad']) || ! empty($rejectionMeta['detectado_en']) || ! empty($rejectionMeta['disposicion']) || ! empty($rejectionMeta['ref_ccl_rdm']) || ! empty($rejectionMeta['ref_ing_rdm']))
            <tr>
                <td style="width: 25%;">
                    <span class="lbl">Severidad</span>
                    <span class="val">{{ $rejectionMeta['severidad'] ?: '—' }}</span>
                </td>
                <td style="width: 25%;">
                    <span class="lbl">Detectado en</span>
                    <span class="val">{{ $rejectionMeta['detectado_en'] ?: '—' }}</span>
                </td>
                <td style="width: 25%;">
                    <span class="lbl">Disposición</span>
                    <span class="val">{{ $rejectionMeta['disposicion'] ?: '—' }}</span>
                </td>
                <td style="width: 25%;">
                    <span class="lbl">{{ ! empty($rejectionMeta['ref_ing_rdm']) && empty($rejectionMeta['ref_ccl_rdm']) ? 'Ref. F-ING-RDM' : 'Ref. F-CCL-RDM' }}</span>
                    <span class="val">{{ $rejectionMeta['ref_ccl_rdm'] ?: ($rejectionMeta['ref_ing_rdm'] ?: '—') }}</span>
                </td>
            </tr>
        @endif
        <tr>
            <td colspan="4">
                <span class="lbl">Motivo técnico del rechazo</span>
                <span class="val" style="font-weight: normal;">{{ $rejectionMeta['motivo'] ?: $rejectionSummary }}</span>
            </td>
        </tr>
        @if (! empty($rejectionMeta['contencion']) || ! empty($rejectionMeta['causa_raiz']))
            <tr>
                <td colspan="2" style="width: 50%;">
                    <span class="lbl">Contención inmediata</span>
                    <span class="val" style="font-weight: normal;">{{ $rejectionMeta['contencion'] ?: '—' }}</span>
                </td>
                <td colspan="2" style="width: 50%;">
                    <span class="lbl">Causa raíz preliminar</span>
                    <span class="val" style="font-weight: normal;">{{ $rejectionMeta['causa_raiz'] ?: '—' }}</span>
                </td>
            </tr>
        @endif
        @if (! empty($rejectionMeta['accion']) || ! empty($rejectionMeta['fecha_compromiso']))
            <tr>
                <td colspan="{{ ! empty($rejectionMeta['fecha_compromiso']) ? 3 : 4 }}">
                    <span class="lbl">Acción correctiva solicitada por Calidad</span>
                    <span class="val" style="font-weight: normal;">{{ $rejectionMeta['accion'] ?: '—' }}</span>
                </td>
                @if (! empty($rejectionMeta['fecha_compromiso']))
                    <td style="width: 25%;">
                        <span class="lbl">Fecha compromiso</span>
                        <span class="val">{{ $rejectionMeta['fecha_compromiso'] }}</span>
                    </td>
                @endif
            </tr>
        @endif
    </table>

    <div class="section-hdr section-hdr-ok">2. Detalle de la corrección aplicada</div>
    <table class="grid">
        <tr>
            <td style="width: 33.33%;">
                <span class="lbl">Ejecución de la corrección</span>
                <span class="val">{{ $solutionMeta['ejecucion'] ?: ($car->isScar() ? 'Proveedor externo' : 'Reparación interna') }}</span>
            </td>
            <td style="width: 33.33%;">
                <span class="lbl">Responsable técnico</span>
                <span class="val">{{ $solutionMeta['responsable'] ?: ($car->handler?->nombre ?? ($handlerName ?: 'Pendiente')) }}</span>
            </td>
            <td style="width: 33.33%;">
                <span class="lbl">Fecha de corrección</span>
                <span class="val">{{ $solutionMeta['fecha'] ?: ($car->atendido_en?->format('d/m/Y') ?? now()->format('d/m/Y')) }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="lbl">Tipo(s) de corrección aplicada</span>
                <span class="val">{{ $solutionMeta['tipos'] ?: 'Corrección general de modelo' }}</span>
            </td>
            <td>
                <span class="lbl">Proveedor externo</span>
                <span class="val">{{ $solutionMeta['proveedor'] ?: ($car->proveedor_externo ?: 'No aplica (Interno)') }}</span>
            </td>
        </tr>
    </table>
    <div class="box box-ok">{{ $solutionMeta['texto_limpio'] ?: 'Pendiente de documentar corrección aplicada.' }}</div>

    <table class="sig-table">
        <tr>
            <td>
                @if (! empty($handlerSignature))
                    <div style="height: 36px; margin-bottom: 4px;"><img src="{{ $handlerSignature }}" alt="Firma corrección" style="max-height: 36px; max-width: 130px;"></div>
                @endif
                <div class="sig-line">{{ $solutionMeta['responsable'] ?: ($car->handler?->nombre ?? ($handlerName ?: 'Responsable Técnico')) }}</div>
                <div class="sig-sub">Ejecutó corrección · Taller / Proveedor</div>
            </td>
            <td>
                @if (! empty($signatures['ingenieria']['signature']))
                    <div style="height: 36px; margin-bottom: 4px;"><img src="{{ $signatures['ingenieria']['signature'] }}" alt="Firma Ingeniería" style="max-height: 36px; max-width: 130px;"></div>
                @endif
                <div class="sig-line">{{ $signatures['ingenieria']['name'] ?? 'Ingeniería' }}</div>
                <div class="sig-sub">Recibe para nueva 1ª validación</div>
            </td>
            <td>
                @if (! empty($creatorSignature))
                    <div style="height: 36px; margin-bottom: 4px;"><img src="{{ $creatorSignature }}" alt="Firma apertura" style="max-height: 36px; max-width: 130px;"></div>
                @endif
                <div class="sig-line">{{ $car->creator?->nombre ?? 'Control de Calidad' }}</div>
                <div class="sig-sub">Vo.Bo. · {{ $car->origen === 'validacion_ingenieria' ? 'Ingeniería' : 'Control de Calidad' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Reporte de Corrección {{ $car->codigo }} · Pedido {{ $car->order?->codigo ?? '—' }} · Ciclo #{{ $car->numero_ciclo }} · Generado el {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
