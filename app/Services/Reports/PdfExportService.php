<?php

namespace App\Services\Reports;

use App\Models\Attachment;
use App\Models\Order;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use App\Services\Floor\ChecklistService;
use App\Services\Melting\WeeklyAgendaQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Carbon\CarbonImmutable;

class PdfExportService
{
    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly WeeklyAgendaQuery $agenda,
    ) {}

    public function orderChecklist(Order $order): DomPdfDocument
    {
        $order->loadMissing([
            'purchaseOrder.company',
            'purchaseOrder.client',
            'product',
            'material',
            'warehouseModel',
        ]);

        $steps = $this->checklist->ensureForOrder($order);

        return Pdf::loadView('pdf.order-checklist', [
            'order' => $order,
            'steps' => $steps,
            'areaLabels' => ChecklistService::AREA_LABELS,
        ])->setPaper('letter', 'portrait');
    }

    public function weeklyMelts(CarbonImmutable $monday): DomPdfDocument
    {
        $grid = $this->agenda->weekGrid($monday);

        return Pdf::loadView('pdf.weekly-melts', [
            'agenda' => $grid,
        ])->setPaper('letter', 'landscape');
    }

    public function modelReceipt(WarehouseModel $model): DomPdfDocument
    {
        $model->loadMissing([
            'client',
            'product',
            'movements' => fn ($q) => $q->with('user:id,nombre')->latest('creado_en')->limit(15),
        ]);

        return Pdf::loadView('pdf.model-receipt', [
            'model' => $model,
        ])->setPaper('letter', 'portrait');
    }

    public function qualityInspection(WorkOrder $workOrder): DomPdfDocument
    {
        $workOrder->loadMissing([
            'order.purchaseOrder.company',
            'order.purchaseOrder.client',
            'order.product',
            'order.material',
            'furnace',
            'inspections' => fn ($q) => $q->with('user:id,nombre')->latest('id'),
        ]);

        return Pdf::loadView('pdf.quality-inspection', [
            'wo' => $workOrder,
        ])->setPaper('letter', 'portrait');
    }

    public function processSheet(Order $order): DomPdfDocument
    {
        $order->loadMissing([
            'purchaseOrder.company',
            'purchaseOrder.client',
            'product',
            'material',
            'warehouseModel',
            'carRequests.creator:id,nombre',
        ]);

        $steps = $this->checklist->ensureForOrder($order);
        $attachments = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->orderByDesc('creado_en')
            ->get();

        return Pdf::loadView('pdf.process-sheet', [
            'order' => $order,
            'steps' => $steps,
            'attachments' => $attachments,
        ])->setPaper('letter', 'portrait');
    }

    public function internalPurchaseOrder(Order $order): DomPdfDocument
    {
        $order->loadMissing([
            'purchaseOrder.company',
            'purchaseOrder.client',
            'product',
            'material',
            'castingLevel',
        ]);

        return Pdf::loadView('pdf.internal-purchase-order', [
            'order' => $order,
        ])->setPaper('letter', 'portrait');
    }
}
