<?php

namespace App\Services\Reports;

use App\Models\ValidationForm;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;

class ValidationFormPdfService
{
    public function render(ValidationForm $form): DomPdfDocument
    {
        $form->loadMissing([
            'company',
            'order.purchaseOrder.client',
            'order.product',
            'order.material',
            'workOrder',
            'creator:id,nombre',
        ]);

        $meta = ValidationForm::metaFor($form->tipo_formato);
        $logos = $this->resolveLogos();

        $shared = [
            'form' => $form,
            'meta' => $meta,
            'datos' => is_array($form->datos_json) ? $form->datos_json : [],
            'outCotas' => is_array($form->cotas_fuera_json) ? $form->cotas_fuera_json : [],
            'ssmfLogo' => $logos['ssmf'],
            'sfsLogo' => $logos['sfs'],
        ];

        return match ($form->tipo_formato) {
            ValidationForm::TYPE_ING_RDM, ValidationForm::TYPE_CCL_RDM => Pdf::loadView('pdf.formats.dimensional', $shared)
                ->setPaper('letter', 'landscape'),
            ValidationForm::TYPE_CCL_LDM => Pdf::loadView('pdf.formats.f-ccl-ldm', $shared)
                ->setPaper('letter', 'portrait'),
            ValidationForm::TYPE_CCL_MTL => Pdf::loadView('pdf.formats.f-ccl-mtl', $shared)
                ->setPaper('letter', 'portrait'),
            ValidationForm::TYPE_CCL_RRI => Pdf::loadView('pdf.formats.f-ccl-rri', $shared)
                ->setPaper('letter', 'portrait'),
            default => Pdf::loadView('pdf.formats.dimensional', $shared)
                ->setPaper('letter', 'landscape'),
        };
    }

    /** @return array{ssmf: ?string, sfs: ?string} */
    private function resolveLogos(): array
    {
        $ssmfPath = file_exists(public_path('Imagenes/logo-ssmf.png'))
            ? public_path('Imagenes/logo-ssmf.png')
            : (file_exists(public_path('Imagenes/Logo.png')) ? public_path('Imagenes/Logo.png') : null);
        $sfsPath = file_exists(public_path('Imagenes/logo-sfs.png'))
            ? public_path('Imagenes/logo-sfs.png')
            : null;

        return [
            'ssmf' => $ssmfPath ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($ssmfPath)) : null,
            'sfs' => $sfsPath ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($sfsPath)) : null,
        ];
    }
}

