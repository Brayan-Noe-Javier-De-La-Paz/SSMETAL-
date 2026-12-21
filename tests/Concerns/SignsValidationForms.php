<?php

namespace Tests\Concerns;

use App\Models\Order;
use App\Models\User;
use App\Models\ValidationForm;
use App\Services\Quality\ValidationFormService;
use Illuminate\Http\UploadedFile;

trait SignsValidationForms
{
    protected function signValidationForm(Order $order, string $type, User $user, ?int $workOrderId = null): ValidationForm
    {
        $service = app(ValidationFormService::class);

        $form = match ($type) {
            ValidationForm::TYPE_ING_RDM, ValidationForm::TYPE_CCL_RDM => $service->saveDimensional($order->id, $type, [
                'descripcion' => $order->product?->nombre ?? 'Pieza prueba',
                'codigo' => $order->codigo,
                'cotas' => ['A' => ['nominal' => '10.000', 'medido' => '10.000']],
            ], $user),
            ValidationForm::TYPE_CCL_MTL => $service->saveMaterialRelease($order->id, [
                'cliente' => $order->purchaseOrder?->client?->nombre ?? 'Cliente prueba',
                'partidas' => [[
                    'pzas' => (string) $order->cantidad,
                    'descripcion' => $order->product?->nombre ?? 'Pieza prueba',
                    'oc' => 'OC-TEST',
                    'material' => $order->material?->nombre ?? 'ACERO',
                    'peso' => '50 kg',
                    'documentos' => ['CMTR' => true, 'VT' => true],
                ]],
            ], $user, $workOrderId),
            default => $service->saveMoldRelease($order->id, ['moldura' => 'Molde prueba'], $user, $workOrderId),
        };

        return $service->attachSignedFile(
            $form->id,
            UploadedFile::fake()->create("{$type}_firmado.pdf", 80, 'application/pdf'),
            $user,
        );
    }
}

