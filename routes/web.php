<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BacklogController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CatalogImportController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\MaterialSpecController;
use App\Http\Controllers\PostalCodeController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UiShowcaseController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Middleware\ActiveUser;
use App\Livewire\Admin\AuditLogViewer;
use App\Livewire\Dashboard\ExecutiveDashboard;
use App\Livewire\Dashboard\OperationsDashboard;
use App\Livewire\Engineering\EngineeringModelValidation;
use App\Livewire\Engineering\TechnicalValidation;
use App\Livewire\Models\CarResolutionBoard;
use App\Livewire\Models\ModelWorkflowBoard;
use App\Livewire\Orders\OrderEditor;
use App\Livewire\Orders\OrderProgress;
use App\Livewire\Orders\OrderProgressIndex;
use App\Livewire\Planning\BacklogBoard;
use App\Livewire\Planning\SalesOrderIntake;
use App\Livewire\Production\FloorBoard;
use App\Livewire\Production\MachiningQueue;
use App\Livewire\Production\MeltingPlanner;
use App\Livewire\Quality\QualityCenter;
use App\Livewire\Reports\ReportsCenter;
use App\Livewire\Warehouse\ModelsCatalog;
use App\Support\Ui\NavBadges;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});
Route::middleware(['auth', ActiveUser::class])->group(function () {
    Route::redirect('/', '/backlog');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/api/nav-badges', static fn () => response()->json(NavBadges::counts()))->name('api.nav-badges');
    Route::get('/dashboard/ejecutivo', ExecutiveDashboard::class)->name('dashboard.executive');
    Route::get('/dashboard/produccion', OperationsDashboard::class)->name('dashboard.operations');
    Route::get('/fusiones', MeltingPlanner::class)->name('melts.planner');
    Route::get('/piso', FloorBoard::class)->name('floor.board');
    Route::get('/maquinados', MachiningQueue::class)->name('machining.queue');
    Route::get('/almacen/modelos', ModelsCatalog::class)->name('warehouse.models');
    Route::get('/modelos/flujo', ModelWorkflowBoard::class)->name('models.workflow');
    Route::get('/modelos/incidencias', CarResolutionBoard::class)->name('models.cars');
    Route::get('/ingenieria/validacion', EngineeringModelValidation::class)->name('engineering.validation');
    Route::get('/ingenieria', TechnicalValidation::class)->name('engineering.index');
    Route::get('/calidad', QualityCenter::class)->name('quality.center');
    Route::get('/adjuntos/{attachment}/descargar', [AttachmentController::class, 'download'])
        ->name('attachments.download');
    Route::get('/adjuntos/{attachment}/ver', [AttachmentController::class, 'preview'])
        ->name('attachments.preview');
    Route::get('/adjuntos/temporal/{filename}', [AttachmentController::class, 'previewTemp'])
        ->name('attachments.preview-temp');
    Route::get('/backlog', BacklogBoard::class)->name('backlog');
    Route::get('/pedidos/progreso', OrderProgressIndex::class)->name('orders.progress.index');
    Route::get('/pedidos/{order}/progreso', OrderProgress::class)->whereNumber('order')->name('orders.progress');
    Route::get('/comercial/alta', SalesOrderIntake::class)->name('sales.intake');
    Route::get('/comercial/editar', OrderEditor::class)->name('orders.editor');
    Route::get('/pedidos/nuevo', [BacklogController::class, 'create'])->name('orders.create');
    Route::post('/pedidos', [BacklogController::class, 'store'])->name('orders.store');
    Route::get('/pedidos/{order}/editar', [BacklogController::class, 'edit'])->name('orders.edit');
    Route::put('/pedidos/{order}', [BacklogController::class, 'update'])->name('orders.update');
    Route::get('/ots/nueva', [WorkOrderController::class, 'create'])->name('work-orders.create');
    Route::post('/ots', [WorkOrderController::class, 'store'])->name('work-orders.store');
    Route::get('/proceso', [WorkOrderController::class, 'process'])->name('process');
    Route::put('/ots/{workOrder}/avance', [WorkOrderController::class, 'advance'])->name('work-orders.advance');
    Route::put('/hornos/{furnace}', [WorkOrderController::class, 'furnace'])->name('furnaces.update');
    Route::get('/terminadas', [WorkOrderController::class, 'completed'])->name('terminado');
    Route::post('/catalogos/materiales/importar-ficha', [MaterialSpecController::class, 'importMarkdown'])
        ->name('catalogs.materials.import-spec');
    Route::post('/catalogos/materiales/especificaciones/{specification}/autorizar', [MaterialSpecController::class, 'authorizeSpec'])
        ->whereNumber('specification')
        ->name('catalogs.materials.authorize-spec');
    Route::post('/catalogos/materiales/{material}/ficha-pdf', [CatalogController::class, 'uploadMaterialPdf'])
        ->whereNumber('material')
        ->name('catalogs.materials.pdf.upload');
    Route::delete('/catalogos/materiales/{material}/ficha-pdf', [CatalogController::class, 'deleteMaterialPdf'])
        ->whereNumber('material')
        ->name('catalogs.materials.pdf.delete');
    Route::get('/catalogos/{catalog}/plantilla', [CatalogImportController::class, 'template'])
        ->name('catalogs.template');
    Route::post('/catalogos/{catalog}/importar', [CatalogImportController::class, 'import'])
        ->name('catalogs.import');
    Route::get('/catalogos/{catalog}', [CatalogController::class, 'index'])->name('catalogs.index');
    Route::post('/catalogos/{catalog}/{id?}', [CatalogController::class, 'save'])
        ->whereNumber('id')
        ->name('catalogs.save');
    Route::get('/codigos-postales/{codigo}', [PostalCodeController::class, 'show'])
        ->where('codigo', '[0-9]{5}')
        ->name('postal-codes.show');
    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('/usuarios/{user}/firma', [UserController::class, 'signature'])
        ->whereNumber('user')
        ->name('users.signature');
    Route::post('/usuarios/{user}/estado', [UserController::class, 'toggleActive'])
        ->whereNumber('user')
        ->name('users.toggle-active');
    Route::post('/usuarios/{id?}', [UserController::class, 'save'])
        ->whereNumber('id')
        ->name('users.save');
    Route::get('/reportes', ReportsCenter::class)->name('reports.index');
    Route::get('/reportes/csv', [ReportController::class, 'csv'])->name('reports.csv');
    Route::get('/reportes/imprimir', [ReportController::class, 'print'])->name('reports.print');
    Route::post('/ots/{workOrder}/calidad', [ReportController::class, 'inspect'])->name('quality.store');
    Route::get('/admin/bitacora', AuditLogViewer::class)->name('admin.audit');

    Route::get('/exportar/excel/backlog', [ExportController::class, 'backlogExcel'])->name('exports.excel.backlog');
    Route::get('/exportar/excel/fusiones', [ExportController::class, 'weeklyMeltsExcel'])->name('exports.excel.melts');
    Route::get('/exportar/excel/kilos-semanales', [ExportController::class, 'weeklyKilosExcel'])->name('exports.excel.weekly-kilos');
    Route::get('/exportar/pdf/checklist/{order}', [ExportController::class, 'orderChecklistPdf'])->name('exports.pdf.checklist');
    Route::get('/exportar/pdf/hoja-proceso/{order}', [ExportController::class, 'processSheetPdf'])->name('exports.pdf.process-sheet');
    Route::get('/exportar/pdf/oc-interna/{order}', [ExportController::class, 'internalPurchaseOrderPdf'])->whereNumber('order')->name('exports.pdf.internal-po');
    Route::get('/exportar/pdf/finanzas/{order}', [ExportController::class, 'financialSummaryPdf'])->whereNumber('order')->name('exports.pdf.finance');
    Route::get('/exportar/pdf/expediente/{order}', [ExportController::class, 'orderDossierPdf'])->whereNumber('order')->name('exports.pdf.dossier');
    Route::get('/exportar/pdf/material/{material}', [ExportController::class, 'materialSpecificationPdf'])->whereNumber('material')->name('exports.pdf.material-spec');
    Route::get('/exportar/pdf/fusiones', [ExportController::class, 'weeklyMeltsPdf'])->name('exports.pdf.weekly-melts');
    Route::get('/exportar/pdf/modelo/{model}', [ExportController::class, 'modelReceiptPdf'])->name('exports.pdf.model-receipt');
    Route::get('/exportar/pdf/calidad/{workOrder}', [ExportController::class, 'qualityInspectionPdf'])->name('exports.pdf.quality');
    Route::get('/exportar/pdf/formato-validacion/{validationForm}', [ExportController::class, 'validationFormPdf'])
        ->whereNumber('validationForm')
        ->name('exports.pdf.validation-form');
    Route::get('/exportar/pdf/car/{carRequest}', [ExportController::class, 'carPdf'])
        ->whereNumber('carRequest')
        ->name('exports.pdf.car');
    Route::get('/exportar/pdf/liberacion-modelo/{order}', [ExportController::class, 'modelReleasePdf'])
        ->whereNumber('order')
        ->name('exports.pdf.model-release');

    Route::post('/preferencias/modo-piso', [PreferenceController::class, 'toggleFloorMode'])
        ->name('preferences.floor-mode');
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/ui', UiShowcaseController::class)->name('ui.showcase');
}
