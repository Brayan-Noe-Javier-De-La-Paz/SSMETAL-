<?php

namespace App\Livewire\Quality;

use App\Models\Order;
use App\Models\User;
use App\Models\ValidationForm;
use App\Services\Quality\ValidationFormService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class InternalRejectionModal extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $orderId;

    #[Locked]
    public ?int $workOrderId = null;

    #[Locked]
    public ?int $formId = null;

    public string $fechaInspeccion = '';

    public string $cliente = '';

    public string $detectadoEn = 'Laboratorio';

    public string $nombreInspector = '';

    public string $descripcion = '';

    public string $material = '';

    public string $cantidad = '';

    public string $causa = '';

    public bool $desviacion = false;

    public bool $reparacion = false;

    public string $autorizo = '';

    public string $observaciones = '';

    /** @var UploadedFile|null */
    public mixed $signedFile = null;

    public string $signedNotes = '';

    public function mount(int $orderId, ?int $workOrderId = null, ?int $formId = null, ?ValidationFormService $service = null): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);

        $this->orderId = $orderId;
        $this->workOrderId = $workOrderId;

        $order = Order::query()
            ->with(['purchaseOrder.client:id,nombre', 'product:id,nombre', 'material:id,nombre'])
            ->findOrFail($orderId);

        $existing = $formId ? ValidationForm::query()->with('signedAttachment')->find($formId) : null;
        $datos = is_array($existing?->datos_json) ? $existing->datos_json : [];

        $this->formId = $existing?->id;
        $this->fechaInspeccion = $existing?->fecha_inspeccion?->toDateString() ?? now()->toDateString();
        $this->cliente = (string) ($datos['cliente'] ?? $order->purchaseOrder?->client?->nombre ?? 'Interno');
        $this->detectadoEn = (string) ($datos['detectado_en'] ?? 'Laboratorio');
        $this->nombreInspector = (string) ($datos['nombre_inspector'] ?? $user->nombre);
        $this->descripcion = (string) ($datos['descripcion'] ?? $order->product?->nombre ?? '');
        $this->material = (string) ($datos['material'] ?? $order->material?->nombre ?? '');
        $this->cantidad = (string) ($datos['cantidad'] ?? $order->cantidad.' pzas');
        $this->causa = (string) ($datos['causa'] ?? '');
        $this->desviacion = (bool) ($datos['desviacion'] ?? false);
        $this->reparacion = (bool) ($datos['reparacion'] ?? false);
        $this->autorizo = (string) ($datos['autorizo'] ?? '');
        $this->observaciones = (string) ($existing?->observaciones ?? '');
    }

    public function saveForm(ValidationFormService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag();

        try {
            $form = $service->saveInternalRejection($this->orderId, [
                'fecha_inspeccion' => $this->fechaInspeccion,
                'cliente' => $this->cliente,
                'detectado_en' => $this->detectadoEn,
                'nombre_inspector' => $this->nombreInspector,
                'descripcion' => $this->descripcion,
                'material' => $this->material,
                'cantidad' => $this->cantidad,
                'causa' => $this->causa,
                'desviacion' => $this->desviacion,
                'reparacion' => $this->reparacion,
                'autorizo' => $this->autorizo,
                'observaciones' => $this->observaciones,
            ], $user, $this->workOrderId, $this->formId);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->formId = $form->id;
        $this->dispatch('validation-form-updated');
        $this->dispatch('quality-form-saved');
        $this->dispatch('ssmf-download-pdf', url: route('exports.pdf.validation-form', $form));
        $this->dispatch('toast', type: 'warning', message: "Rechazo interno F-CCL-RRI ({$form->folio}) guardado. Descargando PDF para recabar firmas…");
    }

    public function uploadSigned(ValidationFormService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag('signedFile');

        if ($this->formId === null) {
            $this->addError('signedFile', 'Guarda primero el reporte antes de subir el documento firmado.');

            return;
        }
        if (! $this->signedFile instanceof UploadedFile) {
            $this->addError('signedFile', 'Selecciona el PDF o imagen del formato firmado.');

            return;
        }

        try {
            $service->attachSignedFile($this->formId, $this->signedFile, $user, trim($this->signedNotes) ?: null);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['signedFile', 'signedNotes']);
        $this->dispatch('validation-form-updated');
        $this->dispatch('toast', type: 'success', message: 'Formato F-CCL-RRI firmado cargado correctamente.');
    }

    /** @param array<string, mixed> $draft */
    public function restoreDraft(array $draft): void
    {
        abort_unless($this->currentUser()?->canInspect(), 403);
        foreach (['fechaInspeccion', 'cliente', 'detectadoEn', 'nombreInspector', 'descripcion', 'material', 'cantidad', 'causa', 'autorizo', 'observaciones'] as $field) {
            if (isset($draft[$field]) && is_string($draft[$field])) {
                $this->{$field} = $draft[$field];
            }
        }
        foreach (['desviacion', 'reparacion'] as $boolField) {
            if (isset($draft[$boolField])) {
                $this->{$boolField} = (bool) $draft[$boolField];
            }
        }
    }

    public function close(): void
    {
        $this->dispatch('close-validation-form-modal');
    }

    public function render(): View
    {
        return view('livewire.quality.internal-rejection-modal', [
            'form' => $this->formId ? ValidationForm::query()->with('signedAttachment')->find($this->formId) : null,
            'order' => Order::query()->with(['product:id,nombre', 'purchaseOrder.client:id,nombre'])->find($this->orderId),
            'detectedOptions' => ['Laboratorio', 'Moldeo', 'Vaciado', 'Limpieza', 'Maquinado', 'Almacén de modelos', 'Otro'],
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

