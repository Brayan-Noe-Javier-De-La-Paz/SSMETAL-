@php
    use App\Models\CastingLevel;
    use App\Support\Format;
    use App\Support\Labels;

    $po = $order->purchaseOrder;
    $company = $po?->company;
    $client = $po?->client;
    $product = $order->product;
    $material = $order->material;
    $level = $order->castingLevel;
    $levelLabel = $order->tipo_pedido === 'modelo'
        ? 'No aplica (Solo modelo)'
        : ($level ? CastingLevel::formatLabel((int) $level->nivel, (string) $level->nombre) : 'Sin nivel asignado');
    $levelCharacteristics = ($order->tipo_pedido !== 'modelo' && $level) ? $level->characteristicsList() : [];
    $totalKg = (float) $order->cantidad * (float) $order->peso_unitario_kg;
    $grossKg = round($totalKg * 1.38, 1);
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>OC Interna {{ $po?->numero_interno ?: $order->codigo }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 22px;
        }
        .header {
            border-bottom: 2px solid #ea580c;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            font-size: 17px;
            margin: 0 0 3px;
            color: #111827;
        }
        .meta {
            color: #4b5563;
            font-size: 10px;
        }
        .highlight {
            background: #fff7ed;
            border: 1.5px solid #ea580c;
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .highlight-title {
            font-size: 10px;
            text-transform: uppercase;
            color: #9a3412;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .highlight-value {
            font-size: 15px;
            font-weight: bold;
            color: #111827;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 7px 9px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f3f4f6;
            font-size: 9.5px;
            text-transform: uppercase;
            color: #374151;
            width: 24%;
        }
        .level-box {
            background: #f9fafb;
            border: 1px solid #9ca3af;
            padding: 8px 10px;
            margin-bottom: 14px;
        }
        .signatures {
            margin-top: 28px;
            width: 100%;
        }
        .signatures td {
            border: none;
            width: 50%;
            text-align: center;
            padding-top: 28px;
        }
        .sig-line {
            border-top: 1px solid #4b5563;
            width: 78%;
            margin: 0 auto 4px;
            padding-top: 4px;
            font-size: 10px;
            color: #374151;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>ORDEN DE COMPRA INTERNA · RESPALDO DE PRODUCCIÓN</h1>
        <div class="meta">
            {{ $company?->nombre ?? 'SSMF / SFS' }} ({{ $company?->codigo ?? Format::EMPTY }})
            &nbsp;|&nbsp; Pedido: <strong>{{ $order->codigo }}</strong>
            &nbsp;|&nbsp; Emitido: {{ Format::dateTime(now()) }}
        </div>
    </div>

    <div class="highlight">
        <div class="highlight-title">Orden de Compra Interna (Llave de control)</div>
        <div class="highlight-value">
            {{ $po?->numero_interno ?: Format::EMPTY }}
            @if ($po?->numero_externo)
                &nbsp;&nbsp;|&nbsp;&nbsp;<span style="font-size:11px;font-weight:normal;color:#374151;">OC Externa (Cliente): <strong>{{ $po->numero_externo }}</strong></span>
            @endif
        </div>
    </div>

    <div class="level-box">
        <strong>Nivel de fundición:</strong> {{ $levelLabel }}
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Tipo de pedido:</strong> {{ Labels::get('order_type', $order->tipo_pedido) }}
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Flujo de entrada:</strong> {{ Labels::get('entry_flow', $order->flujo_entrada) }}
        @if ($levelCharacteristics !== [])
            <div style="margin-top:5px;padding-top:5px;border-top:1px dashed #d1d5db;font-size:10px;color:#374151;">
                <strong>Pruebas incluidas:</strong> {{ implode(' · ', $levelCharacteristics) }}
            </div>
        @endif
    </div>

    <table>
        <tr>
            <th>Cliente</th>
            <td>
                <strong>{{ $client?->nombre ?? Format::EMPTY }}</strong>
                @if ($client?->razon_social)
                    <br>{{ $client->razon_social }}
                @endif
                @if ($client?->rfc)
                    <br>RFC: {{ $client->rfc }}
                @endif
                @if ($client?->contacto_nombre)
                    <br>Contacto: {{ $client->contacto_nombre }}
                @endif
            </td>
            <th>Fechas de Compra</th>
            <td>
                <strong>Compra:</strong> {{ Format::date($po?->fecha_compra) }}<br>
                <strong>Compromiso:</strong> {{ Format::date($po?->fecha_compromiso) }}
            </td>
        </tr>
        <tr>
            <th>Producto</th>
            <td>
                <strong>{{ $product?->nombre ?? Format::EMPTY }}</strong><br>
                Código interno: {{ $product?->codigo_interno ?? Format::EMPTY }}
                @if ($product?->codigo_cliente)
                    <br>Código cliente: {{ $product->codigo_cliente }}
                @endif
            </td>
            <th>Material / Carga</th>
            <td>
                <strong>{{ $material?->nombre ?? Format::EMPTY }}</strong>
                @if ($material?->familia_carga)
                    <br>Grupo de carga: {{ Labels::get('material_load_family', $material->familia_carga) }}
                @endif
            </td>
        </tr>
        <tr>
            <th>Cantidad y Pesos</th>
            <td>
                <strong>Cantidad:</strong> {{ Format::pieces($order->cantidad) }}<br>
                <strong>Peso unitario:</strong> {{ Format::kg($order->peso_unitario_kg, 3) }}<br>
                <strong>Peso neto total:</strong> {{ Format::kg($totalKg, 1) }}
                @if ($order->tipo_pedido === 'fundicion')
                    <br><strong>Peso bruto est. (+38%):</strong> {{ Format::kg($grossKg, 1) }}
                @endif
            </td>
            <th>Maquinado</th>
            <td>
                @if ($order->tipo_pedido === 'modelo')
                    No aplica
                @else
                    {{ $order->requiere_maquinado ? 'Sí requiere maquinado posterior' : 'No requiere maquinado' }}
                @endif
            </td>
        </tr>
        @if ($order->tipo_pago)
            <tr>
                <th>Condiciones de pago</th>
                <td colspan="3">
                    <strong>{{ Labels::get('payment_terms', $order->tipo_pago) }}</strong>
                    &nbsp;|&nbsp; Total: <strong>{{ Format::money($order->monto_total) }}</strong>
                    &nbsp;|&nbsp; Abonado: <strong>{{ Format::money($order->monto_anticipo) }}</strong>
                    &nbsp;|&nbsp; Resta: <strong>{{ Format::money($order->saldo_pendiente) }}</strong>
                    @if ($order->fecha_proximo_pago && (float) $order->saldo_pendiente > 0)
                        &nbsp;|&nbsp; Próximo pago: <strong>{{ Format::date($order->fecha_proximo_pago) }}</strong>
                    @endif
                </td>
            </tr>
        @endif
        @if ($order->observaciones)
            <tr>
                <th>Observaciones</th>
                <td colspan="3">{{ $order->observaciones }}</td>
            </tr>
        @endif
    </table>

    <table class="signatures">
        <tr>
            <td><div class="sig-line">Comercial / Control (Respaldo impreso)</div></td>
            <td><div class="sig-line">Planeación / Calidad</div></td>
        </tr>
    </table>
</body>

</html>

