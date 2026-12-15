@php
    $material = $spec->material;
    $chemistry = is_array($spec->composicion_quimica) ? $spec->composicion_quimica : [];
    $primaryElements = [];
    $residualElements = [];
    $carbonEq = null;

    foreach ($chemistry as $symbol => $row) {
        if (strtoupper((string) $symbol) === 'CE' || stripos((string) ($row['nombre'] ?? ''), 'Carbón Eq') !== false) {
            $carbonEq = $row;
        } elseif (! empty($row['residual'])) {
            $residualElements[] = $row;
        } else {
            $primaryElements[] = $row;
        }
    }

    $mechanical = is_array($spec->propiedades_mecanicas) ? $spec->propiedades_mecanicas : [];

    $ssmfLogoPath = file_exists(public_path('Imagenes/logo-ssmf.png'))
        ? public_path('Imagenes/logo-ssmf.png')
        : (file_exists(public_path('Imagenes/Logo.png')) ? public_path('Imagenes/Logo.png') : null);
    $sfsLogoPath = file_exists(public_path('Imagenes/logo-sfs.png'))
        ? public_path('Imagenes/logo-sfs.png')
        : null;

    $ssmfLogoData = $ssmfLogoPath ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($ssmfLogoPath)) : null;
    $sfsLogoData = $sfsLogoPath ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($sfsLogoPath)) : null;

    $formatParagraphs = static function (?string $text): array {
        if ($text === null || trim($text) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode("\n", str_replace(["\r\n", "\r"], "\n", $text)))));
    };

    $ttLines = $formatParagraphs($spec->tratamiento_termico);
    $weldLines = $formatParagraphs($spec->soldadura);
    $ndtLines = $formatParagraphs($spec->pruebas_ndt);
    $idLines = $formatParagraphs($spec->identificacion);
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Especificación Técnica · {{ $material?->nombre ?? 'Material' }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 105px 46px 72px 46px;
        }
        body {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 11px;
            color: #111827;
            margin: 0;
        }
        .page-header {
            position: fixed;
            top: -80px;
            left: 0;
            right: 0;
            height: 68px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }
        .logo-left {
            width: 18%;
            text-align: left;
        }
        .logo-right {
            width: 15%;
            text-align: right;
        }
        .title-cell {
            width: 67%;
            padding: 0 12px !important;
        }
        .title-box {
            border: 1px solid #111827;
            text-align: center;
            padding: 6px 10px;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11.5px;
            letter-spacing: 0.3px;
            color: #111827;
        }
        .logo-img {
            max-height: 52px;
            max-width: 105px;
        }
        .logo-badge-sfs {
            display: inline-block;
            border: 2.5px solid #4a202a;
            padding: 6px 10px;
            font-family: DejaVu Sans, sans-serif;
            font-weight: bold;
            font-size: 12px;
            color: #4a202a;
            letter-spacing: 1px;
        }
        .page-footer {
            position: fixed;
            bottom: -48px;
            left: 38px;
            right: 38px;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
        }
        .footer-table td {
            border: 1px solid #111827;
            padding: 4px 8px;
            text-align: center;
        }
        .material-box {
            width: 82%;
            margin: 0 auto 24px auto;
            border: 1.2px solid #111827;
            background: #f3f4f6;
            border-collapse: collapse;
            font-family: DejaVu Sans, sans-serif;
        }
        .material-box td {
            border: none;
            padding: 10px 14px;
            vertical-align: middle;
        }
        .mat-left {
            width: 44%;
            text-align: center;
        }
        .mat-label {
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .mat-name {
            font-size: 24px;
            font-weight: bold;
            color: #000000;
        }
        .mat-meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .mat-meta-table td {
            padding: 2.5px 4px;
            border: none;
        }
        .mat-meta-key {
            width: 28%;
            color: #111827;
        }
        .sec-title {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            font-weight: bold;
            margin: 16px 0 12px 0;
            color: #000000;
        }
        .chem-wrapper {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .chem-wrapper > tbody > tr > td {
            border: none;
            vertical-align: top;
            padding: 0;
        }
        .chem-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        .chem-table th {
            border-bottom: 1px solid #111827;
            padding: 4px 5px 8px 5px;
            font-weight: normal;
            text-align: center;
        }
        .chem-table td {
            border-bottom: 0.8px solid #111827;
            padding: 4px 5px;
            text-align: center;
        }
        .chem-table td.el-name {
            text-align: center;
            width: 40%;
        }
        .chem-table td.opt-val {
            font-weight: bold;
        }
        .mech-table {
            width: 58%;
            margin: 10px auto 0 auto;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        .mech-table th {
            border-bottom: 1px solid #111827;
            padding: 4px 8px 8px 8px;
            font-weight: normal;
            text-align: center;
        }
        .mech-table td {
            border-bottom: 0.8px solid #111827;
            padding: 4.5px 8px;
            text-align: center;
        }
        .page-break {
            page-break-before: always;
        }
        .text-sec {
            margin-bottom: 18px;
        }
        .text-sec-title {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            font-weight: bold;
            margin: 0 0 8px 0;
        }
        .text-sec p {
            margin: 0 0 8px 0;
            line-height: 1.45;
            text-align: justify;
        }
        .signatures {
            width: 72%;
            margin: 42px auto 0 auto;
            border-collapse: collapse;
            text-align: center;
            font-size: 11px;
        }
        .signatures td {
            width: 50%;
            border: none;
            padding: 4px 12px;
        }
        .sig-role {
            padding-top: 14px !important;
            font-size: 11.5px;
        }
        .sig-sub {
            font-size: 9px;
            color: #4b5563;
            font-family: DejaVu Sans, sans-serif;
        }
    </style>
</head>

<body>
    {{-- Encabezado fijo en todas las páginas --}}
    <div class="page-header">
        <table class="header-table">
            <tr>
                <td class="logo-left">
                    @if ($ssmfLogoData)
                        <img src="{{ $ssmfLogoData }}" alt="SSMF" class="logo-img">
                    @else
                        <span style="font-family:DejaVu Sans,sans-serif;font-weight:bold;font-size:16px;color:#991b1b;">SSMF</span>
                    @endif
                </td>
                <td class="title-cell">
                    <div class="title-box">ESPECIFICACION TECNICA PARA MATERIALES FUNDIDOS</div>
                </td>
                <td class="logo-right">
                    @if ($sfsLogoData)
                        <img src="{{ $sfsLogoData }}" alt="SFS" class="logo-img">
                    @else
                        <span class="logo-badge-sfs">SFS</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    {{-- Pie de página fijo en todas las páginas --}}
    <div class="page-footer">
        <table class="footer-table">
            <tr>
                <td style="width: 28%;">Código: {{ $spec->codigo_documento ?: 'F-CCL-EST' }}</td>
                <td style="width: 22%;">Versión: {{ $spec->version_documento ?: 'B' }}</td>
                <td style="width: 50%;">Fecha de Revisión: {{ $spec->fecha_revision ?: '30 de Noviembre del 2026' }}</td>
            </tr>
        </table>
    </div>

    {{-- PÁGINA 1 --}}
    <table class="material-box">
        <tr>
            <td class="mat-left">
                <div class="mat-label">MATERIAL</div>
                <div class="mat-name">{{ $material?->nombre ?? '—' }}</div>
            </td>
            <td style="width: 56%;">
                <table class="mat-meta-table">
                    <tr>
                        <td class="mat-meta-key">GRUPO:</td>
                        <td>{{ $spec->grupo ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="mat-meta-key">NORMA:</td>
                        <td>{{ $spec->norma ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="mat-meta-key">GRADO:</td>
                        <td>{{ $spec->grado ?: '—' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="sec-title">1.&nbsp;&nbsp;Requerimientos de composición química según norma.</div>

    <table class="chem-wrapper">
        <tbody>
            <tr>
                <td style="width: 49%; padding-right: 12px;">
                    <table class="chem-table">
                        <thead>
                            <tr>
                                <th>Elemento</th>
                                <th>Min (%)</th>
                                <th>Max (%)</th>
                                <th>Optimo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($primaryElements as $el)
                                <tr>
                                    <td class="el-name">{{ $el['nombre'] }}</td>
                                    <td>{{ $el['min'] ?? '' }}</td>
                                    <td>{{ $el['max'] ?? '' }}</td>
                                    <td class="opt-val">{{ $el['optimo'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">Sin elementos capturados</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td style="width: 51%; padding-left: 12px;">
                    <table class="chem-table">
                        <thead>
                            <tr>
                                <th>Elementos<br>Residuales</th>
                                <th>Min (%)</th>
                                <th>Max (%)</th>
                                <th>Optimo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($residualElements as $res)
                                <tr>
                                    <td class="el-name">{{ $res['nombre'] }}</td>
                                    <td>{{ $res['min'] ?? '' }}</td>
                                    <td>{{ $res['max'] ?? '' }}</td>
                                    <td>{{ $res['optimo'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                            @php
                                $spacerRows = max(0, count($primaryElements) - count($residualElements) - 1);
                            @endphp
                            @for ($s = 0; $s < $spacerRows; $s++)
                                <tr>
                                    <td style="border-bottom: none;">&nbsp;</td>
                                    <td style="border-bottom: none;">&nbsp;</td>
                                    <td style="border-bottom: none;">&nbsp;</td>
                                    <td style="border-bottom: none;">&nbsp;</td>
                                </tr>
                            @endfor
                            <tr>
                                <td class="el-name" style="border-top: 0.8px solid #111827;">{{ $carbonEq['nombre'] ?? 'Carbón Eq. (CE)' }}</td>
                                <td style="border-top: 0.8px solid #111827;">{{ $carbonEq['min'] ?? '' }}</td>
                                <td style="border-top: 0.8px solid #111827; font-weight: bold;">{{ $carbonEq['max'] ?? 'NA' }}</td>
                                <td style="border-top: 0.8px solid #111827;">{{ $carbonEq['optimo'] ?? '' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="sec-title">2.&nbsp;&nbsp;Propiedades Mecánicas.</div>

    <table class="mech-table">
        <thead>
            <tr>
                <th style="width: 58%;">Propiedades</th>
                <th style="width: 21%;">Min</th>
                <th style="width: 21%;">Max</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($mechanical as $prop)
                <tr>
                    <td>{{ $prop['nombre'] }}</td>
                    <td>{{ $prop['min'] ?? '' }}</td>
                    <td>{{ $prop['max'] ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">Sin propiedades mecánicas capturadas</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- PÁGINA 2 --}}
    <div class="page-break"></div>

    <div class="text-sec">
        <div class="text-sec-title">3&nbsp;&nbsp;&nbsp;&nbsp;Tratamiento Térmico.</div>
        @forelse ($ttLines as $line)
            <p>{{ $line }}</p>
        @empty
            <p>Sin especificación de tratamiento térmico.</p>
        @endforelse
    </div>

    <div class="text-sec">
        <div class="text-sec-title">4&nbsp;&nbsp;&nbsp;&nbsp;Reparación por Soldadura</div>
        @forelse ($weldLines as $line)
            <p>{{ $line }}</p>
        @empty
            <p>Sin especificación de reparación por soldadura.</p>
        @endforelse
    </div>

    <div class="text-sec">
        <div class="text-sec-title">5&nbsp;&nbsp;&nbsp;&nbsp;Pruebas No Destructivas, Calidad Superficial y Calidad Dimensional</div>
        @forelse ($ndtLines as $line)
            <p>{{ $line }}</p>
        @empty
            <p>Las pruebas no destructivas se realizarán de acuerdo al MP-CCL-PIF (Pre Inspección e Inspección Final).</p>
        @endforelse
    </div>

    <div class="text-sec">
        <div class="text-sec-title">6&nbsp;&nbsp;&nbsp;&nbsp;Identificación</div>
        @forelse ($idLines as $line)
            <p>{{ $line }}</p>
        @empty
            <p>Todas las piezas fundidas bajo esta especificación arriba de 5 kg de peso en limpio deberán traer número de colada, tipo de material y descripción o nombre del producto, así como el logotipo y/o iniciales “SFS” o “SSMF” dependiendo la razón social a la que se refiere la orden de compra del cliente.</p>
        @endforelse
    </div>

    <table class="signatures">
        <tr>
            <td>Elaboro</td>
            <td>Autorizo</td>
        </tr>
        <tr>
            <td class="sig-role">Ingeniería</td>
            <td class="sig-role">
                Dirección
                @if ($spec->authorizer)
                    <div class="sig-sub">{{ $spec->authorizer->nombre }} · v{{ $spec->numero_version }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>

</html>

