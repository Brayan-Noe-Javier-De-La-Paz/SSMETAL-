<?php

namespace App\Http\Controllers;

use App\Services\Catalogs\CatalogExcelImportService;
use App\Services\Catalogs\CatalogExcelTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CatalogImportController extends Controller
{
    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function template(Request $request, string $catalog, CatalogExcelTemplateService $templates): BinaryFileResponse
    {
        abort_unless($request->user()?->canManage(), 403);
        abort_unless(CatalogExcelTemplateService::supports($catalog), 404);

        $path = $templates->generateTemplateXlsx($catalog);

        return response()
            ->download($path, "SSMF_plantilla_{$catalog}.xlsx", ['Content-Type' => self::XLSX_MIME])
            ->deleteFileAfterSend(true);
    }

    public function import(Request $request, string $catalog, CatalogExcelImportService $importer): RedirectResponse
    {
        abort_unless($request->user()?->canManage(), 403);
        abort_unless(CatalogExcelTemplateService::supports($catalog), 404);

        $request->validate([
            'archivo_excel' => ['required', 'file', 'max:10240'],
        ], [
            'archivo_excel.required' => 'Selecciona un archivo Excel (.xlsx) para importar.',
            'archivo_excel.max' => 'El archivo Excel no debe superar 10 MB.',
        ]);

        $summary = $importer->import($catalog, $request->file('archivo_excel'), $request->user());
        $msg = "Importación completada: {$summary['created']} nuevos, {$summary['updated']} actualizados.";

        $redirect = redirect()->route('catalogs.index', $catalog)->with('success', $msg);
        if ($summary['errors'] !== []) {
            $redirect->with('import_errors', array_slice($summary['errors'], 0, 15));
        }

        return $redirect;
    }
}

