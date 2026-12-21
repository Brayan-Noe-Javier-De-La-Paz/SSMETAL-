@php
    use App\Models\ValidationForm;
    use App\Support\Format;

    $isEngineering = $form->tipo_formato === ValidationForm::TYPE_ING_RDM;
    $dynamicList = is_array($datos['cotas_lista'] ?? null) && $datos['cotas_lista'] !== []
        ? array_values($datos['cotas_lista'])
        : [];

    if ($dynamicList === []) {
        $legacyCotas = is_array($datos['cotas'] ?? null) ? $datos['cotas'] : [];
        foreach (['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z'] as $ltr) {
            $dynamicList[] = array_merge(['codigo' => $ltr], $legacyCotas[$ltr] ?? []);
        }
    }

    $blocks = array_chunk($dynamicList, 9);
    foreach ($blocks as &$blk) {
        while (count($blk) < 9) {
            $blk[] = null;
        }
    }
    unset($blk);
    $obsSummary = trim((string) ($datos['resumen_fuera'] ?? ''));
    $obsText = trim((string) ($form->observaciones ?? ''));
    $fmtNum = static fn ($v): string => ($v === null || $v === '') ? '' : number_format((float) $v, 3, '.', '');
    $fmtDev = static function ($v): string {
        if ($v === null || $v === '') {
            return '';
        }
        $f = (float) $v;
        return ($f >= 0 ? '+' : '').number_format($f, 3, '.', '');
    };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $form->tipo_formato }} · {{ $form->folio }}</title>
    <style>
        @page { margin: 16px 20px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #374151; padding: 3px 5px; vertical-align: middle; }
        .hdr-table td { border: 1px solid #111827; padding: 5px 8px; }
        .hdr-logo-cell { text-align: center; background: #ffffff; }
        .hdr-logo { max-height: 48px; max-width: 165px; }
        .hdr-title-cell { text-align: center; background: #f3f4f6; }
        .hdr-title { font-size: 13px; font-weight: bold; letter-spacing: 0.4px; }
        .hdr-sub { font-size: 8.5px; color: #4b5563; margin-top: 2px; }
        .meta-bar td { font-size: 8.5px; background: #f9fafb; padding: 4px 6px; border-top: none; }
        .info-table { margin-top: 6px; }
        .info-table th { background: #e5e7eb; font-size: 8px; text-transform: uppercase; text-align: left; width: 14%; }
        .dim-table { margin-top: 6px; table-layout: fixed; }
        .dim-table th { background: #e5e7eb; font-size: 8.5px; text-align: center; font-weight: bold; }
        .dim-table td { text-align: center; font-size: 8.5px; height: 15px; }
        .row-lbl { background: #f9fafb; font-weight: bold; font-size: 7.5px; text-align: left !important; color: #374151; }
        .out-cell { background: #fee2e2; color: #991b1b; font-weight: bold; }
        .ok-cell { color: #065f46; }
        .obs-cell { text-align: left !important; vertical-align: top !important; font-size: 8px; padding: 5px 6px; }
        .warn-box { margin-top: 6px; border: 1.5px solid #dc2626; background: #fef2f2; color: #991b1b; padding: 5px 8px; font-size: 8.5px; }
        .check-box { display: inline-block; width: 11px; height: 11px; border: 1px solid #111827; text-align: center; line-height: 10px; font-weight: bold; font-size: 8.5px; margin-left: 4px; }
        .sigs { margin-top: 18px; }
        .sigs td { border: none; text-align: center; padding: 18px 12px 2px; width: 33.33%; vertical-align: bottom; }
        .sig-line { border-top: 1px solid #111827; padding-top: 4px; font-size: 8.5px; font-weight: bold; }
        .sig-sub { font-size: 7.5px; color: #4b5563; }
        .footer-meta { margin-top: 8px; font-size: 7.5px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
    @include('pdf.formats._header')

    <table class="info-table">
        <tr>
            <th>DESCRIPCIÓN:</th>
            <td colspan="2">{{ ($datos['descripcion'] ?? '') ?: ($form->order?->product?->nombre ?? '') }}</td>
            <th>PROTOTIPO:</th>
            <td>
                Sí <span class="check-box">{{ ! empty($datos['prototipo']) ? 'X' : '' }}</span>
                &nbsp;&nbsp;No <span class="check-box">{{ empty($datos['prototipo']) ? 'X' : '' }}</span>
            </td>
        </tr>
        <tr>
            <th>CÓDIGO:</th>
            <td colspan="2">{{ ($datos['codigo'] ?? '') ?: ($form->order?->warehouseModel?->codigo_interno ?: $form->order?->codigo) }}</td>
            @if ($isEngineering)
                <th>PEDIDO:</th>
                <td>{{ $form->order?->codigo ?? Format::EMPTY }}</td>
            @else
                <th>LÍNEA:</th>
                <td>{{ ($datos['linea'] ?? '') ?: Format::EMPTY }}</td>
            @endif
        </tr>
        <tr>
            <th>REV. DIBUJO:</th>
            <td style="width: 24%;">{{ ($datos['rev_dibujo'] ?? '00') }}</td>
            <td style="width: 24%;"><strong>Tolerancia base:</strong> ±{{ number_format((float) ($datos['tolerancia_default'] ?? 0.070), 3, '.', '') }}</td>
            @if ($isEngineering)
                <th>OPERADOR:</th>
                <td>{{ ($datos['operador'] ?? '') ?: ($form->creator?->nombre ?? '') }}</td>
            @else
                <th>INSPECCIONÓ:</th>
                <td>{{ ($datos['inspecciono'] ?? '') ?: ($form->creator?->nombre ?? '') }}</td>
            @endif
        </tr>
    </table>

    @foreach ($blocks as $blockIndex => $blockItems)
        <table class="dim-table">
            <tr>
                <th style="width: 8%;">{{ $blockIndex === 0 ? 'No. COLADA' : 'TIPO' }}</th>
                <th style="width: 9%;">{{ $blockIndex === 0 ? 'FECHA' : 'REF.' }}</th>
                @foreach ($blockItems as $item)
                    <th style="width: 6.8%;">{{ $item['codigo'] ?? '' }}</th>
                @endforeach
                <th style="width: 21.8%;">OBSERVACIONES</th>
            </tr>
            <tr>
                <td rowspan="4">{{ $blockIndex === 0 ? (($datos['no_colada'] ?? '') ?: '—') : 'Nom. / Tol. / Med. / Desv.' }}</td>
                <td rowspan="4">{{ $blockIndex === 0 ? ($form->fecha_inspeccion?->format('d/m/Y') ?? now()->format('d/m/Y')) : ($form->order?->codigo ?? '') }}</td>
                @foreach ($blockItems as $item)
                    <td title="Nominal">{{ $item ? $fmtNum($item['nominal'] ?? null) : '' }}</td>
                @endforeach
                <td rowspan="4" class="obs-cell">
                    @if ($blockIndex === 0)
                        @if ($obsText !== '')
                            {{ $obsText }}
                        @else
                            <span style="color:#6b7280;">Sin observaciones adicionales.</span>
                        @endif
                    @elseif ($blockIndex === 1)
                        @if ($obsSummary !== '')
                            <strong style="color:#991b1b;">{{ $obsSummary }}</strong>
                        @else
                            <span style="color:#065f46;">Todas las cotas capturadas dentro de tolerancia.</span>
                        @endif
                    @else
                        <strong>Tolerancias estándar (F-ING-FDD):</strong><br>
                        .x ±0.200 · .xx ±0.100 · .xxx ±0.070 · Áng. ±1°
                    @endif
                </td>
            </tr>
            <tr>
                @foreach ($blockItems as $item)
                    @php
                        $tMas = ($item && ($item['tol_mas'] ?? null) !== null) ? $fmtNum($item['tol_mas']) : '';
                        $tMen = ($item && ($item['tol_menos'] ?? null) !== null) ? $fmtNum($item['tol_menos']) : '';
                    @endphp
                    <td style="padding: 0; font-size: 7px;">
                        @if ($tMas !== '' || $tMen !== '')
                            <table style="width: 100%; border-collapse: collapse; margin: 0;">
                                <tr>
                                    <td style="border: none; border-right: 1px solid #9ca3af; padding: 1px 2px; width: 50%; text-align: center;">{{ $tMas !== '' ? $tMas : '—' }}</td>
                                    <td style="border: none; padding: 1px 2px; width: 50%; text-align: center;">{{ $tMen !== '' ? $tMen : '—' }}</td>
                                </tr>
                            </table>
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                @foreach ($blockItems as $item)
                    @php $isOut = ($item['estado'] ?? '') === 'FUERA'; @endphp
                    <td class="{{ $isOut ? 'out-cell' : '' }}">{{ $item ? $fmtNum($item['medido'] ?? null) : '' }}</td>
                @endforeach
            </tr>
            <tr>
                @foreach ($blockItems as $item)
                    @php
                        $isOut = ($item['estado'] ?? '') === 'FUERA';
                        $isOk = ($item['estado'] ?? '') === 'OK';
                    @endphp
                    <td class="{{ $isOut ? 'out-cell' : ($isOk ? 'ok-cell' : '') }}" style="font-size: 7.5px;">
                        {{ $item ? $fmtDev($item['desviacion'] ?? null) : '' }}
                    </td>
                @endforeach
            </tr>
        </table>
    @endforeach

    @if ($form->fuera_de_tolerancia && $obsSummary !== '')
        <div class="warn-box">
            <strong>AVISO DE INSPECCIÓN (NO BLOQUEANTE):</strong> {{ $obsSummary }}
        </div>
    @endif

    <table class="sigs">
        @if ($isEngineering)
            <tr>
                <td>
                    <div class="sig-line">Operador / Modelista</div>
                    <div class="sig-sub">{{ ($datos['operador'] ?? '') ?: 'Nombre y firma' }}</div>
                </td>
                <td>
                    <div class="sig-line">Validación de Ingeniería</div>
                    <div class="sig-sub">Nombre, firma y fecha</div>
                </td>
                <td>
                    <div class="sig-line">Recibido Control de Calidad</div>
                    <div class="sig-sub">Nombre, firma y fecha</div>
                </td>
            </tr>
        @else
            <tr>
                <td>
                    <div class="sig-line">Inspeccionó (Control de Calidad)</div>
                    <div class="sig-sub">{{ ($datos['inspecciono'] ?? '') ?: 'Nombre y firma' }}</div>
                </td>
                <td>
                    <div class="sig-line">Jefe de Control de Calidad</div>
                    <div class="sig-sub">Autorización y firma</div>
                </td>
                <td>
                    <div class="sig-line">Recibido Ingeniería / Producción</div>
                    <div class="sig-sub">Nombre, firma y fecha</div>
                </td>
            </tr>
        @endif
    </table>

    <div class="footer-meta">
        Pedido {{ $form->order?->codigo ?? Format::EMPTY }} · Generado en SSMF/SFS el {{ now()->format('d/m/Y H:i') }} ({{ config('app.timezone') }})
    </div>
</body>
</html>

