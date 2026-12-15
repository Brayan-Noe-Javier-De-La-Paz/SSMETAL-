<?php

namespace App\Services\Reports;

use App\Models\Attachment;
use App\Models\MaterialSpecification;
use App\Models\MeltItem;
use App\Models\Order;
use App\Models\QualityInspection;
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

    public function financialSummary(Order $order): DomPdfDocument
    {
        $order->loadMissing([
            'purchaseOrder.company',
            'purchaseOrder.client',
            'product',
            'material',
        ]);

        return Pdf::loadView('pdf.financial-summary', [
            'order' => $order,
        ])->setPaper('letter', 'portrait');
    }

    public function orderDossier(Order $order): DomPdfDocument
    {
        $order->loadMissing([
            'purchaseOrder.company',
            'purchaseOrder.client',
            'product',
            'material',
            'castingLevel',
            'warehouseModel',
            'drawingAccreditedBy:id,nombre',
            'engineeringModelReleasedBy:id,nombre',
            'carRequests',
        ]);

        $steps = $this->checklist->ensureForOrder($order)->load('responsible:id,nombre');
        $attachments = Attachment::query()
            ->with('uploader:id,nombre')
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->orderBy('creado_en')
            ->get();
        $workOrders = WorkOrder::query()
            ->with(['furnace:id,nombre', 'creator:id,nombre'])
            ->where('pedido_id', $order->id)
            ->orderBy('id')
            ->get();
        $meltItems = MeltItem::query()
            ->with(['melt.furnaces:id,nombre'])
            ->where('pedido_id', $order->id)
            ->orderBy('id')
            ->get();
        $inspections = QualityInspection::query()
            ->with(['workOrder:id,pedido_id,codigo', 'user:id,nombre'])
            ->whereHas('workOrder', fn ($q) => $q->where('pedido_id', $order->id))
            ->orderBy('id')
            ->get();

        return Pdf::loadView('pdf.order-dossier', [
            'order' => $order,
            'steps' => $steps,
            'areaLabels' => ChecklistService::AREA_LABELS,
            'attachments' => $attachments,
            'workOrders' => $workOrders,
            'meltItems' => $meltItems,
            'inspections' => $inspections,
        ])->setPaper('letter', 'portrait');
    }

    public function materialSpecification(MaterialSpecification $spec): DomPdfDocument
    {
        $spec->loadMissing(['material', 'authorizer:id,nombre']);

        return Pdf::loadView('pdf.material-specification', [
            'spec' => $spec,
        ])->setPaper('letter', 'portrait');
    }
}
