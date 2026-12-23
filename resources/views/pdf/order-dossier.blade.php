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
    $netKg = (float) $order->cantidad * (float) $order->peso_unitario_kg;
    $grossKg = round($netKg * 1.38, 1);
    $sheet = is_array($order->hoja_proceso_datos) ? $order->hoja_proceso_datos : [];
    $generatedBy = auth()->user()?->nombre ?? 'Sistema';
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Expediente {{ $order->codigo }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #111827;
            margin: 20px;
        }
        .header {
            border-bottom: 2px solid #ea580c;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h1 {
            font-size: 15px;
            margin: 0 0 3px;
            color: #111827;
        }
        .meta {
            color: #4b5563;
            font-size: 9.5px;
        }
        h2 {
            font-size: 11px;
            text-transform: uppercase;
            color: #9a3412;
            background: #fff7ed;
            border-left: 3px solid #ea580c;
            padding: 4px 8px;
            margin: 12px 0 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 5px 7px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f3f4f6;
            font-size: 9px;
            text-transform: uppercase;
            color: #374151;
        }
        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .signatures {
            margin-top: 22px;
            width: 100%;
        }
        .signatures td {
            border: none;
            width: 33.3%;
            text-align: center;
            padding-top: 24px;
        }
        .sig-line {
            border-top: 1px solid #4b5563;
            width: 82%;
            margin: 0 auto 3px;
            padding-top: 3px;
            font-size: 9px;
            color: #374151;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>EXPEDIENTE COMPLETO DE TRAZABILIDAD · {{ $order->codigo }}</h1>
        <div class="meta">
            {{ $company?->nombre ?? 'SSMF / SFS' }} ({{ $company?->codigo ?? Format::EMPTY }})
            &nbsp;|&nbsp; OC Interna: <strong>{{ $po?->numero_interno ?: Format::EMPTY }}</strong>
            @if ($po?->numero_externo)
                &nbsp;|&nbsp; OC Externa: <strong>{{ $po->numero_externo }}</strong>
            @endif
            &nbsp;|&nbsp; Generado: {{ Format::dateTime(now()) }} por {{ $generatedBy }}
        </div>
    </div>

    <h2>1. Alta del pedido, producto y especificaciones</h2>
    <table>
        <tr>
            <th style="width:20%;">Cliente</th>
            <td style="width:30%;">
                <strong>{{ $client?->nombre ?? Format::EMPTY }}</strong>
                @if ($client?->rfc)
                    <br>RFC: {{ $client->rfc }}
                @endif
            </td>
            <th style="width:20%;">Fechas</th>
            <td style="width:30%;">
                Compra: {{ Format::date($po?->fecha_compra) }}<br>
                Compromiso: <strong>{{ Format::date($po?->fecha_compromiso) }}</strong>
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
            <th>Material y Nivel</th>
            <td>
                <strong>{{ $material?->nombre ?? Format::EMPTY }}</strong><br>
                Nivel: {{ $levelLabel }}
                @if ($levelCharacteristics !== [])
                    <br><span style="font-size:8.5px;color:#4b5563;">{{ implode(' · ', $levelCharacteristics) }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Volumen y Pesos</th>
            <td>
                Cantidad: <strong>{{ Format::pieces($order->cantidad) }}</strong> (Pendiente: {{ Format::pieces($order->cantidad_pendiente) }})<br>
                Unitario: {{ Format::kg($order->peso_unitario_kg, 3) }} · Neto: {{ Format::kg($netKg, 1) }}
                @if ($order->tipo_pedido === 'fundicion')
                    · Bruto (+38%): {{ Format::kg($grossKg, 1) }}
                @endif
            </td>
            <th>Flujo y Maquinado</th>
            <td>
                Tipo: {{ Labels::get('order_type', $order->tipo_pedido) }} ({{ Labels::get('entry_flow', $order->flujo_entrada) }})<br>
                Régimen modelo: {{ $order->requiresDoubleModelRelease() ? 'Proyecto nuevo (Doble liberación)' : 'Pieza repetitiva de línea' }}<br>
                Maquinado: {{ $order->tipo_pedido === 'modelo' ? 'No aplica' : ($order->requiere_maquinado ? 'Sí requiere' : 'No requiere') }}
            </td>
        </tr>
    </table>

    <h2>2. Liberaciones de modelo e historial de rechazos (CAR / SCAR)</h2>
    <table>
        <tr>
            <th style="width:24%;">Dibujo acreditado</th>
            <td style="width:26%;">
                {{ Labels::get('drawing_status', $order->dibujo_estado) }}
                @if ($order->dibujo_acreditado_en)
                    <br>{{ Format::dateTime($order->dibujo_acreditado_en) }}
                    @if ($order->drawingAccreditedBy)
                        por {{ $order->drawingAccreditedBy->nombre }}
                    @endif
                @endif
            </td>
            <th style="width:24%;">1ª Validación Ingeniería</th>
            <td style="width:26%;">
                @if ($order->hasEngineeringModelRelease())
                    <strong>Aprobada</strong> el {{ Format::dateTime($order->modelo_ingenieria_liberado_en) }}
                    @if ($order->engineeringModelReleasedBy)
                        <br>por {{ $order->engineeringModelReleasedBy->nombre }}
                    @endif
                    @if ($order->modelo_ingenieria_notas)
                        <br>{{ $order->modelo_ingenieria_notas }}
                    @endif
                @else
                    Pendiente
                @endif
            </td>
        </tr>
        <tr>
            <th>Liberación Calidad</th>
            <td colspan="3">
                Estado del modelo: <strong>{{ Labels::get('model_stage_status', $order->modelo_estado) }}</strong>
                @if ($order->warehouseModel)
                    &nbsp;|&nbsp; Almacén: {{ $order->warehouseModel->codigo_interno }}
                @endif
            </td>
        </tr>
    </table>

    @if ($order->carRequests->isNotEmpty())
        <table>
            <thead>
                <tr>
                    <th>Folio / Ciclo</th>
                    <th>Origen / Proveedor</th>
                    <th>Motivo de rechazo</th>
                    <th>Corrección aplicada</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->carRequests as $car)
                    @php
                        $carParsed = \App\Support\CarDetailFormatter::parse($car->motivo, $car->accion_requerida);
                        $solParsed = \App\Support\CarDetailFormatter::parseSolution($car->solucion_aplicada);
                    @endphp
                    <tr>
                        <td><strong>{{ $car->codigo }}</strong> (#{{ $car->numero_ciclo }})</td>
                        <td>
                            {{ Labels::get('car_origin_category', $car->categoria_origen ?? 'fabricacion_interna') }}
                            @if ($car->proveedor_externo)
                                <br>{{ $car->proveedor_externo }}
                            @endif
                        </td>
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
                        <td>{{ Labels::get('car_status', $car->estado) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (! $order->isModelOnlyRoute())
        <h2>3. Hoja de Proceso · Ingeniería</h2>
        <table>
            <tr>
                <th style="width:22%;">Alimentación / Mazarota</th>
                <td style="width:28%;">{{ ($sheet['alimentacion'] ?? '') !== '' ? $sheet['alimentacion'] : Format::EMPTY }}</td>
                <th style="width:22%;">Camisas</th>
                <td style="width:28%;">{{ ($sheet['camisa'] ?? '') !== '' ? $sheet['camisa'] : Format::EMPTY }}</td>
            </tr>
            <tr>
                <th>Método moldeo / Corazones</th>
                <td>{{ ($sheet['metodo_moldeo'] ?? '') !== '' ? $sheet['metodo_moldeo'] : Format::EMPTY }}</td>
                <th>Simulación / Temp. vaciado</th>
                <td>
                    {{ ($sheet['simulacion'] ?? '') !== '' ? $sheet['simulacion'] : Format::EMPTY }}
                    @if (($sheet['temperatura_vaciado'] ?? '') !== '')
                        · {{ $sheet['temperatura_vaciado'] }} °C
                    @endif
                </td>
            </tr>
            @if (($sheet['notas_proceso'] ?? '') !== '')
                <tr>
                    <th>Notas técnicas</th>
                    <td colspan="3">{{ $sheet['notas_proceso'] }}</td>
                </tr>
            @endif
        </table>
    @endif

    <h2>4. Trazabilidad de las 13 etapas y responsables operativos</h2>
    <table>
        <thead>
            <tr>
                <th style="width:6%;">#</th>
                <th style="width:26%;">Etapa</th>
                <th style="width:16%;">Área</th>
                <th style="width:14%;">Estado</th>
                <th style="width:18%;">Responsable</th>
                <th style="width:20%;">Fecha / Notas</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($steps as $step)
                <tr>
                    <td class="num">{{ $step->numero }}</td>
                    <td><strong>{{ $step->nombre }}</strong></td>
                    <td>{{ $areaLabels[$step->area] ?? $step->area }}</td>
                    <td>{{ Labels::get('checklist_status', $step->estado) }}</td>
                    <td>{{ $step->responsible?->nombre ?? Format::EMPTY }}</td>
                    <td>
                        {{ $step->completado_en ? Format::dateTime($step->completado_en) : Format::EMPTY }}
                        @if ($step->notas)
                            <br><span style="color:#4b5563;font-size:8.5px;">{{ $step->notas }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>5. Órdenes de trabajo, coladas e inspecciones de calidad</h2>
    @if ($workOrders->isEmpty() && $meltItems->isEmpty())
        <p class="meta">Sin órdenes de trabajo ni coladas registradas todavía.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Folio OT / Fusión</th>
                    <th>Horno</th>
                    <th class="num">Volumen</th>
                    <th>Operador / Responsable</th>
                    <th>Estado / Avance</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($workOrders as $wo)
                    <tr>
                        <td><strong>{{ $wo->codigo }}</strong></td>
                        <td>{{ $wo->furnace?->nombre ?? Format::EMPTY }}</td>
                        <td class="num">{{ $wo->peso_kg ? Format::kg($wo->peso_kg, 1) : Format::pieces($wo->cantidad_piezas ?? 0) }}</td>
                        <td>{{ $wo->creator?->nombre ?? Format::EMPTY }}</td>
                        <td>{{ Labels::get('work_order_status', $wo->estado) }} ({{ $wo->avance }}%)</td>
                        <td>{{ Format::dateTime($wo->terminado_en ?? $wo->iniciado_en ?? $wo->creado_en) }}</td>
                    </tr>
                @endforeach
                @foreach ($meltItems as $mi)
                    <tr>
                        <td><strong>{{ $mi->melt?->codigo ?? 'Fusión' }}</strong></td>
                        <td>{{ $mi->melt?->furnaces?->pluck('nombre')->implode(' + ') ?: Format::EMPTY }}</td>
                        <td class="num">Moldeo: {{ $mi->piezas_moldeadas }}/{{ $mi->piezas_programadas }} · Vaciado: {{ $mi->piezas_vaciadas }}/{{ $mi->piezas_programadas }}</td>
                        <td>Piso de fundición</td>
                        <td>{{ $mi->melt ? Labels::get('melt_status', $mi->melt->estado) : Format::EMPTY }}</td>
                        <td>{{ Format::date($mi->melt?->fecha) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($inspections->isNotEmpty())
        <table>
            <thead>
                <tr>
                    <th>OT</th>
                    <th>Inspector Calidad</th>
                    <th>Química (% C / Si / Mn / P / S)</th>
                    <th>Porosidad</th>
                    <th>Dictamen</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($inspections as $insp)
                    <tr>
                        <td><strong>{{ $insp->workOrder?->codigo ?? Format::EMPTY }}</strong></td>
                        <td>{{ $insp->user?->nombre ?? Format::EMPTY }}</td>
                        <td class="num">
                            C:{{ $insp->carbono ?? '—' }} · Si:{{ $insp->silicio ?? '—' }} · Mn:{{ $insp->manganeso ?? '—' }} · P:{{ $insp->fosforo ?? '—' }} · S:{{ $insp->azufre ?? '—' }}
                        </td>
                        <td>{{ $insp->porosidad ? 'Detectada' : 'Sin porosidad' }}</td>
                        <td><strong>{{ Labels::get('verdict', $insp->dictamen) }}</strong></td>
                        <td>{{ $insp->observaciones ?: Format::EMPTY }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>6. Inventario documental del expediente ({{ $attachments->count() }})</h2>
    @if ($attachments->isEmpty())
        <p class="meta">Sin documentos adjuntos registrados.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Categoría</th>
                    <th>Archivo</th>
                    <th>Formato</th>
                    <th>Subido por</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($attachments as $att)
                    <tr>
                        <td>{{ Labels::get('attachment_category', $att->categoria) }}</td>
                        <td>{{ $att->nombre_original }}</td>
                        <td>{{ strtoupper($att->extension) }}</td>
                        <td>{{ $att->uploader?->nombre ?? Format::EMPTY }}</td>
                        <td>{{ Format::dateTime($att->creado_en) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signatures">
        <tr>
            <td><div class="sig-line">Ingeniería y Procesos</div></td>
            <td><div class="sig-line">Producción / Piso</div></td>
            <td><div class="sig-line">Aseguramiento de Calidad</div></td>
        </tr>
    </table>
</body>

</html>

