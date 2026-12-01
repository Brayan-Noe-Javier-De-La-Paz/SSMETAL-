<?php

namespace App\Services\Reports;

use App\Models\Melt;
use App\Models\Order;
use App\Support\Format;
use App\Support\Labels;
use Carbon\CarbonImmutable;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class ExcelExportService
{
    public function backlogXlsx(?int $companyId = null, ?string $entryFlow = null): string
    {
        $orders = Order::query()
            ->with([
                'purchaseOrder.company:id,codigo,nombre',
                'purchaseOrder.client:id,nombre',
                'product:id,codigo_interno,nombre',
                'material:id,nombre',
                'processStatus:id,nombre',
                'warehouseModel:id,codigo_interno',
            ])
            ->when($companyId, fn ($q) => $q->whereHas('purchaseOrder', fn ($po) => $po->where('empresa_id', $companyId)))
            ->when($entryFlow, fn ($q) => $q->where('flujo_entrada', $entryFlow))
            ->orderByRaw('inicio_programacion IS NOT NULL')
            ->orderBy('inicio_programacion')
            ->orderByDesc('id')
            ->get();

        $headers = [
            'Folio Pedido',
            'Empresa',
            'OC Interna',
            'OC Externa',
            'Cliente',
            'Código Producto',
            'Producto',
            'Material',
            'Tipo',
            'Flujo',
            'Modelo Almacén',
            'Modelo Listo',
            'Cantidad',
            'Pendiente (pzas)',
            'Peso Unitario (kg)',
            'Por Fundir (kg)',
            'Semana ISO',
            'Compromiso',
            'Proceso',
        ];

        $rows = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $po = $order->purchaseOrder;
            $rows[] = [
                $order->codigo,
                $po?->company?->codigo ?? Format::EMPTY,
                $po?->numero_interno ?? '',
                $po?->numero_externo ?? '',
                $po?->client?->nombre ?? Format::EMPTY,
                $order->product?->codigo_interno ?? '',
                $order->product?->nombre ?? Format::EMPTY,
                $order->material?->nombre ?? Format::EMPTY,
                Labels::get('order_type', $order->tipo_pedido),
                Labels::get('entry_flow', $order->flujo_entrada),
                $order->warehouseModel?->codigo_interno ?? '',
                $order->modelo_recibido ? 'Sí' : 'No',
                (int) $order->cantidad,
                (int) $order->cantidad_pendiente,
                (float) $order->peso_unitario_kg,
                (float) $order->peso_por_fundir_kg,
                Format::isoWeek($order->anio_programacion, $order->semana_programacion),
                $po?->fecha_compromiso ? $po->fecha_compromiso->format('Y-m-d') : '',
                $order->processStatus?->nombre ?? Format::EMPTY,
            ];
        }

        return $this->writeRows($headers, $rows, 'ssmf_backlog_');
    }

    public function weeklyMeltsXlsx(CarbonImmutable $monday): string
    {
        $start = $monday->startOfWeek();
        $end = $start->addDays(6);

        $melts = Melt::query()
            ->with(['material:id,nombre', 'furnaces:id,nombre', 'items'])
            ->whereBetween('fecha', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->get();

        $headers = [
            'Folio Fusión',
            'Fecha',
            'Inicio',
            'Fin',
            'Franja',
            'Estado',
            'Material',
            'Hornos',
            'Capacidad Total (kg)',
            'Peso Asignado (kg)',
            'Partidas',
            'Subcarga',
            'Motivo Excepción',
        ];

        $rows = [];
        foreach ($melts as $melt) {
            /** @var Melt $melt */
            $rows[] = [
                $melt->codigo,
                $melt->fecha->format('Y-m-d'),
                $melt->hora_inicio,
                $melt->hora_fin,
                Labels::get('melt_slot', $melt->franja),
                Labels::get('melt_status', $melt->estado),
                $melt->material?->nombre ?? Format::EMPTY,
                $melt->furnaces->pluck('nombre')->implode(' + '),
                (float) $melt->capacidad_total_kg,
                (float) $melt->peso_asignado_kg,
                $melt->items->count(),
                $melt->alerta_subcarga ? 'Sí' : 'No',
                $melt->motivo_excepcion ?? '',
            ];
        }

        return $this->writeRows($headers, $rows, 'ssmf_fusiones_');
    }

    public function weeklyKilosXlsx(?int $companyId = null): string
    {
        $grouped = Order::query()
            ->join('ordenes_compra', 'ordenes_compra.id', '=', 'pedidos.orden_compra_id')
            ->when($companyId, fn ($q) => $q->where('ordenes_compra.empresa_id', $companyId))
            ->where('pedidos.peso_por_fundir_kg', '>', 0)
            ->whereNotNull('pedidos.anio_programacion')
            ->whereNotNull('pedidos.semana_programacion')
            ->selectRaw('pedidos.anio_programacion as anio, pedidos.semana_programacion as semana, COUNT(pedidos.id) as partidas, SUM(pedidos.peso_por_fundir_kg) as kg_pendientes')
            ->groupBy('pedidos.anio_programacion', 'pedidos.semana_programacion')
            ->orderBy('pedidos.anio_programacion')
            ->orderBy('pedidos.semana_programacion')
            ->get();

        $headers = ['Año ISO', 'Semana ISO', 'Rango Fechas', 'Partidas', 'Kg Pendientes'];
        $rows = [];

        foreach ($grouped as $row) {
            $year = (int) $row->anio;
            $week = (int) $row->semana;
            $rows[] = [
                $year,
                $week,
                Format::isoWeek($year, $week),
                (int) $row->partidas,
                round((float) $row->kg_pendientes, 3),
            ];
        }

        return $this->writeRows($headers, $rows, 'ssmf_kilos_semanales_');
    }

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    private function writeRows(array $headers, iterable $rows, string $prefix): string
    {
        $path = tempnam(sys_get_temp_dir(), $prefix).'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers));

        foreach ($rows as $row) {
            $safe = array_map(fn (mixed $cell): mixed => $this->safeCell($cell), $row);
            $writer->addRow(Row::fromValues($safe));
        }

        $writer->close();

        return $path;
    }

    private function safeCell(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return preg_match('/^[=+@\-\t\r]/u', $value) === 1 ? "'".$value : $value;
    }
}
