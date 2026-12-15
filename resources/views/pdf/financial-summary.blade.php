@php
    use App\Support\Format;
    use App\Support\Labels;

    $po = $order->purchaseOrder;
    $company = $po?->company;
    $client = $po?->client;
    $product = $order->product;
    $material = $order->material;
    $generatedBy = auth()->user()?->nombre ?? 'Sistema';
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Resumen Financiero {{ $order->codigo }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 24px;
        }
        .header {
            border-bottom: 2px solid #ea580c;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            font-size: 16px;
            margin: 0 0 3px;
            color: #111827;
        }
        .badge-confidential {
            display: inline-block;
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #f87171;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 2px 7px;
            margin-top: 4px;
        }
        .meta {
            color: #4b5563;
            font-size: 10px;
        }
        .summary-box {
            background: #fff7ed;
            border: 1.5px solid #ea580c;
            padding: 12px 14px;
            margin-bottom: 16px;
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
            width: 26%;
        }
        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .signatures {
            margin-top: 32px;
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
        <h1>RESUMEN COMERCIAL Y CONDICIONES DE PAGO · FINANZAS</h1>
        <div class="meta">
            {{ $company?->nombre ?? 'SSMF / SFS' }} ({{ $company?->codigo ?? Format::EMPTY }})
            &nbsp;|&nbsp; Pedido: <strong>{{ $order->codigo }}</strong>
            &nbsp;|&nbsp; Generado: {{ Format::dateTime(now()) }} por {{ $generatedBy }}
        </div>
        <div class="badge-confidential">Confidencial · Uso exclusivo Ventas, Dirección y Finanzas</div>
    </div>

    <div class="summary-box">
        <strong>Modalidad comercial:</strong>
        {{ $order->tipo_pago ? Labels::get('payment_terms', $order->tipo_pago) : 'Sin modalidad capturada' }}
        @if ($order->fecha_proximo_pago && (float) $order->saldo_pendiente > 0)
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Fecha compromiso de pago:</strong> {{ Format::date($order->fecha_proximo_pago) }}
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
                @if ($client?->correo_empresa || $client?->correo)
                    <br>Correo: {{ $client->correo_empresa ?: $client->correo }}
                @endif
            </td>
            <th>Referencias de Compra</th>
            <td>
                <strong>OC Interna:</strong> {{ $po?->numero_interno ?: Format::EMPTY }}<br>
                <strong>OC Externa (Cliente):</strong> {{ $po?->numero_externo ?: Format::EMPTY }}<br>
                <strong>Fecha compra:</strong> {{ Format::date($po?->fecha_compra) }}<br>
                <strong>Entrega pieza:</strong> {{ Format::date($po?->fecha_compromiso) }}
            </td>
        </tr>
        <tr>
            <th>Partida</th>
            <td>
                <strong>{{ $product?->nombre ?? Format::EMPTY }}</strong><br>
                Código interno: {{ $product?->codigo_interno ?? Format::EMPTY }}
                @if ($product?->codigo_cliente)
                    <br>Código cliente: {{ $product->codigo_cliente }}
                @endif
            </td>
            <th>Volumen</th>
            <td>
                <strong>Cantidad:</strong> {{ Format::pieces($order->cantidad) }}<br>
                <strong>Material:</strong> {{ $material?->nombre ?? Format::EMPTY }}
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Concepto financiero</th>
                <th class="num">Importe (MXN)</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Monto total acordado</strong></td>
                <td class="num"><strong>{{ Format::money($order->monto_total) }}</strong></td>
                <td>Base del pedido</td>
            </tr>
            <tr>
                <td>Anticipo / abono inicial</td>
                <td class="num">{{ Format::money($order->monto_anticipo) }}</td>
                <td>{{ (float) $order->monto_anticipo > 0 ? 'Registrado en alta' : 'Sin anticipo' }}</td>
            </tr>
            <tr>
                <td><strong>Saldo pendiente por cobrar</strong></td>
                <td class="num"><strong>{{ Format::money($order->saldo_pendiente) }}</strong></td>
                <td>
                    @if (! $order->tipo_pago)
                        Pendiente de captura comercial
                    @elseif ((float) $order->saldo_pendiente <= 0)
                        Liquidado al 100 %
                    @elseif ($order->fecha_proximo_pago)
                        Vence el {{ Format::date($order->fecha_proximo_pago) }} (recordatorio solo interno a Ventas)
                    @else
                        Pendiente de cobro
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td><div class="sig-line">Ventas / Comercial</div></td>
            <td><div class="sig-line">Finanzas / Administración</div></td>
        </tr>
    </table>
</body>

</html>

