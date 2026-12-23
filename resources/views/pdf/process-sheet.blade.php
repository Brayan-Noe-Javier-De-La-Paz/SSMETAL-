@php
    use App\Support\Format;
    use App\Support\Labels;

    $sheet = $order->hoja_proceso_datos ?? [];
    $stepsCollection = collect($steps ?? []);
    $gateStep = $stepsCollection->firstWhere('numero', 4);
    $sheetStep = $stepsCollection->firstWhere('numero', 5);
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Hoja de Proceso {{ $order->codigo }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 20px;
        }

        h1 {
            font-size: 16px;
            margin: 0 0 4px;
        }

        h2 {
            font-size: 12px;
            margin: 14px 0 6px;
            text-transform: uppercase;
            color: #374151;
        }

        .meta {
            color: #4b5563;
            font-size: 10px;
            margin-bottom: 12px;
        }

        .box {
            border: 1px solid #d1d5db;
            padding: 10px;
            margin-bottom: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        th,
        td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f3f4f6;
            font-size: 10px;
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <h1>SSMF · SFS — Hoja de Proceso</h1>
    <div class="meta">Generado el {{ Format::dateTime(now()) }}</div>

    <div class="box">
        <strong>Pedido:</strong> {{ $order->codigo }} &nbsp;|&nbsp;
        <strong>Empresa:</strong> {{ $order->purchaseOrder?->company?->nombre ?? Format::EMPTY }} &nbsp;|&nbsp;
        <strong>Cliente:</strong> {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}<br>
        <strong>Producto:</strong> {{ $order->product?->nombre ?? Format::EMPTY }} &nbsp;|&nbsp;
        <strong>Material:</strong> {{ $order->material?->nombre ?? Format::EMPTY }} &nbsp;|&nbsp;
        <strong>Cantidad:</strong> {{ Format::pieces($order->cantidad) }}
        ({{ Format::kg($order->peso_por_fundir_kg, 1) }})<br>
        <strong>Flujo de entrada:</strong> {{ Labels::get('entry_flow', $order->flujo_entrada) }} &nbsp;|&nbsp;
        <strong>Maquinado:</strong> {{ $order->requiere_maquinado ? 'Sí requiere' : 'No requiere' }}<br>
        <strong>Modelo:</strong>
        {{ $order->warehouseModel ? $order->warehouseModel->codigo_interno . ' · ' . $order->warehouseModel->nombre : 'Sin modelo en catálogo' }}
    </div>

    <h2>Liberación de Calidad y Validación</h2>
    <table>
        <thead>
            <tr>
                <th>Etapa</th>
                <th>Estado</th>
                <th>Responsable</th>
                <th>Fecha</th>
                <th>Observaciones</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Liberación de modelo (Etapa 4)</td>
                <td>{{ Labels::get('checklist_status', $gateStep?->estado ?? 'pendiente') }}</td>
                <td>{{ $gateStep?->responsible?->nombre ?? Format::EMPTY }}</td>
                <td>{{ $gateStep?->completado_en ? Format::dateTime($gateStep->completado_en) : Format::EMPTY }}</td>
                <td>{{ $gateStep?->notas ?? '' }}</td>
            </tr>
            <tr>
                <td>Hoja de proceso (Etapa 5)</td>
                <td>{{ Labels::get('checklist_status', $sheetStep?->estado ?? 'pendiente') }}</td>
                <td>{{ $sheetStep?->responsible?->nombre ?? Format::EMPTY }}</td>
                <td>{{ $order->hoja_proceso_generada_en ? Format::dateTime($order->hoja_proceso_generada_en) : Format::EMPTY }}
                </td>
                <td>{{ $sheetStep?->notas ?? '' }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Parámetros Técnicos de Proceso</h2>
    <table>
        <tbody>
            <tr>
                <th style="width: 28%;">Alimentación</th>
                <td>{{ $sheet['alimentacion'] ?? Format::EMPTY }}</td>
            </tr>
            <tr>
                <th>Camisa / Mazarotas</th>
                <td>{{ $sheet['camisa'] ?? Format::EMPTY }}</td>
            </tr>
            <tr>
                <th>Simulación</th>
                <td>{{ $sheet['simulacion'] ?? Format::EMPTY }}</td>
            </tr>
            <tr>
                <th>Método de moldeo</th>
                <td>{{ $sheet['metodo_moldeo'] ?? Format::EMPTY }}</td>
            </tr>
            <tr>
                <th>Temperatura de vaciado</th>
                <td>{{ $sheet['temperatura_vaciado'] ?? Format::EMPTY }}</td>
            </tr>
            <tr>
                <th>Notas de proceso</th>
                <td>{{ $sheet['notas_proceso'] ?? Format::EMPTY }}</td>
            </tr>
        </tbody>
    </table>

    @if ($order->carRequests->isNotEmpty())
        <h2>Historial de CARs (Corrective Action Request)</h2>
        <table>
            <thead>
                <tr>
                    <th>Folio CAR</th>
                    <th>Ciclo</th>
                    <th>Estado</th>
                    <th>Motivo</th>
                    <th>Solución aplicada</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->carRequests as $car)
                    @php
                        $carParsed = \App\Support\CarDetailFormatter::parse($car->motivo, $car->accion_requerida);
                        $solParsed = \App\Support\CarDetailFormatter::parseSolution($car->solucion_aplicada);
                    @endphp
                    <tr>
                        <td>{{ $car->codigo }}</td>
                        <td>#{{ $car->numero_ciclo }}</td>
                        <td>{{ Labels::get('car_status', $car->estado) }}</td>
                        <td>
                            @if ($carParsed['severidad'] !== '')
                                <strong>Severidad:</strong> {{ $carParsed['severidad'] }}<br>
                            @endif
                            {{ $carParsed['motivo'] ?: Format::EMPTY }}
                            @if ($carParsed['contencion'] !== '')
                                <br><strong>Contención:</strong> {{ $carParsed['contencion'] }}
                            @endif
                            @if ($carParsed['causa_raiz'] !== '')
                                <br><strong>Causa raíz:</strong> {{ $carParsed['causa_raiz'] }}
                            @endif
                        </td>
                        <td>{{ $solParsed['texto_limpio'] !== '' ? $solParsed['texto_limpio'] : Format::EMPTY }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($attachments->isNotEmpty())
        <h2>Planos y Evidencias Adjuntas</h2>
        <table>
            <thead>
                <tr>
                    <th>Categoría</th>
                    <th>Archivo</th>
                    <th>Extensión</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($attachments as $att)
                    <tr>
                        <td>{{ Labels::get('attachment_category', $att->categoria) }}</td>
                        <td>{{ $att->nombre_original }}</td>
                        <td>{{ strtoupper($att->extension) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>

</html>
