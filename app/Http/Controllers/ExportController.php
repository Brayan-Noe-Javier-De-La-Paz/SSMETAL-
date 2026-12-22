<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\CarRequest;
use App\Models\Order;
use App\Models\ValidationForm;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use App\Services\Reports\CarPdfService;
use App\Services\Reports\ExcelExportService;
use App\Services\Reports\ModelReleasePdfService;
use App\Services\Reports\PdfExportService;
use App\Services\Reports\ValidationFormPdfService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function backlogExcel(Request $request, ExcelExportService $excel): BinaryFileResponse
    {
        abort_unless($request->user()?->activo, 403);

        $companyId = $request->filled('empresa_id') ? $request->integer('empresa_id') : null;
        $flow = $request->filled('flujo') ? (string) $request->input('flujo') : null;
        $path = $excel->backlogXlsx($companyId, $flow);

        return response()
            ->download($path, 'SSMF_SFS_backlog_'.now()->format('Ymd').'.xlsx', ['Content-Type' => self::XLSX_MIME])
            ->deleteFileAfterSend(true);
    }

    public function weeklyMeltsExcel(Request $request, ExcelExportService $excel): BinaryFileResponse
    {
        abort_unless($request->user()?->activo, 403);

        $monday = $this->parseMonday($request->input('semana'));
        $path = $excel->weeklyMeltsXlsx($monday);

        return response()
            ->download($path, 'SSMF_SFS_fusiones_'.$monday->format('Ymd').'.xlsx', ['Content-Type' => self::XLSX_MIME])
            ->deleteFileAfterSend(true);
    }

    public function weeklyKilosExcel(Request $request, ExcelExportService $excel): BinaryFileResponse
    {
        abort_unless($request->user()?->activo, 403);

        $companyId = $request->filled('empresa_id') ? $request->integer('empresa_id') : null;
        $path = $excel->weeklyKilosXlsx($companyId);

        return response()
            ->download($path, 'SSMF_SFS_kilos_semanales_'.now()->format('Ymd').'.xlsx', ['Content-Type' => self::XLSX_MIME])
            ->deleteFileAfterSend(true);
    }

    public function orderChecklistPdf(Request $request, Order $order, PdfExportService $pdf, \App\Services\Engineering\DocumentPathResolver $paths): Response
    {
        abort_unless($request->user()?->activo, 403);

        return $pdf->orderChecklist($order)->download($paths->buildOrderDocumentFilename('CHECKLIST', $order));
    }

    public function weeklyMeltsPdf(Request $request, PdfExportService $pdf): Response
    {
        abort_unless($request->user()?->activo, 403);

        $monday = $this->parseMonday($request->input('semana'));

        return $pdf->weeklyMelts($monday)->download('programa_fusiones_'.$monday->format('Ymd').'.pdf');
    }

    public function modelReceiptPdf(Request $request, WarehouseModel $model, PdfExportService $pdf): Response
    {
        abort_unless($request->user()?->activo, 403);

        return $pdf->modelReceipt($model)->download("resguardo_{$model->codigo_interno}.pdf");
    }

    public function qualityInspectionPdf(Request $request, WorkOrder $workOrder, PdfExportService $pdf): Response
    {
        abort_unless($request->user()?->activo, 403);

        return $pdf->qualityInspection($workOrder)->download("calidad_{$workOrder->codigo}.pdf");
    }

    public function processSheetPdf(Request $request, Order $order, PdfExportService $pdf, \App\Services\Engineering\DocumentPathResolver $paths): Response
    {
        abort_unless($request->user()?->activo, 403);

        return $pdf->processSheet($order)->download($paths->buildOrderDocumentFilename('HOJA-PROCESO', $order));
    }

    public function internalPurchaseOrderPdf(Request $request, Order $order, PdfExportService $pdf, \App\Services\Engineering\DocumentPathResolver $paths): Response
    {
        abort_unless($request->user()?->activo, 403);

        $filename = $paths->buildOrderDocumentFilename('OC-INTERNA', $order);
        $document = $pdf->internalPurchaseOrder($order);

        return $request->boolean('descargar')
            ? $document->download($filename)
            : $document->stream($filename);
    }

    public function orderDossierPdf(Request $request, Order $order, PdfExportService $pdf, \App\Services\Engineering\DocumentPathResolver $paths): Response
    {
        abort_unless($request->user()?->activo, 403);

        $filename = $paths->buildOrderDocumentFilename('EXPEDIENTE', $order);
        $document = $pdf->orderDossier($order);

        return $request->boolean('descargar')
            ? $document->download($filename)
            : $document->stream($filename);
    }

    public function materialSpecificationPdf(Request $request, Material $material, PdfExportService $pdf): Response
    {
        abort_unless($request->user()?->activo, 403);

        $spec = $material->activeSpecification()->first()
            ?? $material->specifications()->first();
        abort_unless($spec !== null, 404);

        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $material->nombre) ?: 'material';
        $filename = "Especificacion_{$safeName}_v{$spec->numero_version}.pdf";
        $document = $pdf->materialSpecification($spec);

        return $request->boolean('descargar')
            ? $document->download($filename)
            : $document->stream($filename);
    }

    public function financialSummaryPdf(Request $request, Order $order, PdfExportService $pdf, \App\Services\Engineering\DocumentPathResolver $paths): Response
    {
        abort_unless($request->user()?->canViewFinancials(), 403);

        $filename = $paths->buildOrderDocumentFilename('FINANZAS', $order);
        $document = $pdf->financialSummary($order);

        return $request->boolean('descargar')
            ? $document->download($filename)
            : $document->stream($filename);
    }

    public function validationFormPdf(
        Request $request,
        ValidationForm $validationForm,
        ValidationFormPdfService $pdf,
        \App\Services\Quality\ValidationFormService $forms,
    ): Response {
        abort_unless($request->user()?->activo, 403);

        $filename = $forms->generatedFilename($validationForm);
        $document = $pdf->render($validationForm);

        return $request->boolean('descargar', true)
            ? $document->download($filename)
            : $document->stream($filename);
    }

    public function carPdf(Request $request, CarRequest $carRequest, CarPdfService $pdf): Response
    {
        abort_unless($request->user()?->activo, 403);

        $filename = $pdf->generatedFilename($carRequest);
        $document = $pdf->render($carRequest);

        return $request->boolean('descargar', true)
            ? $document->download($filename)
            : $document->stream($filename);
    }

    public function modelReleasePdf(Request $request, Order $order, ModelReleasePdfService $pdf, \App\Services\Quality\ValidationFormService $forms): Response
    {
        abort_unless($request->user()?->activo, 403);

        $cycle = $forms->activeCycleNumber($order->id);
        $filename = $pdf->releaseFilename($order, $cycle);
        $document = $pdf->renderRelease($order, (string) $request->user()->nombre);

        return $request->boolean('descargar', true)
            ? $document->download($filename)
            : $document->stream($filename);
    }

    private function parseMonday(mixed $raw): CarbonImmutable
    {
        if (is_string($raw) && $raw !== '' && strtotime($raw)) {
            return CarbonImmutable::parse($raw)->startOfWeek();
        }

        return CarbonImmutable::today()->startOfWeek();
    }
}
