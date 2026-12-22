<?php

namespace App\Livewire\Quality;

use App\Models\Order;
use App\Models\User;
use App\Models\ValidationForm;
use App\Models\WorkOrder;
use App\Services\Quality\ValidationFormService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class MaterialReleaseModal extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $orderId;

    #[Locked]
    public ?int $workOrderId = null;

    #[Locked]
    public ?int $formId = null;

    public string $cliente = '';

    public string $fechaInspeccion = '';

    public string $inspecciono = '';

    public string $recibioVentas = '';

    public string $observaciones = '';

    /** @var array<int, array<string, mixed>> */
    public array $partidas = [];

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
        $workOrder = $workOrderId ? WorkOrder::query()->find($workOrderId) : null;

        $forms = $service ?? app(ValidationFormService::class);
        $existing = $formId
            ? ValidationForm::query()->with('signedAttachment')->find($formId)
            : $forms->latestFor($orderId, ValidationForm::TYPE_CCL_MTL, $workOrderId);

        $datos = is_array($existing?->datos_json) ? $existing->datos_json : [];

        $this->formId = $existing?->id;
        $this->cliente = (string) ($datos['cliente'] ?? $order->purchaseOrder?->client?->nombre ?? '');
        $this->fechaInspeccion = $existing?->fecha_inspeccion?->toDateString() ?? now()->toDateString();
        $this->inspecciono = (string) ($datos['inspecciono'] ?? $user->nombre);
        $this->recibioVentas = (string) ($datos['recibio_ventas'] ?? '');
        $this->observaciones = (string) ($existing?->observaciones ?? '');

        if (is_array($datos['partidas'] ?? null) && $datos['partidas'] !== []) {
            $this->partidas = $datos['partidas'];
        } else {
            $this->partidas = [[
                'pzas' => (string) ($workOrder?->cantidad ?? $order->cantidad),
                'descripcion' => (string) ($order->product?->nombre ?? ''),
                'oc' => (string) ($order->purchaseOrder?->numero_externo ?: $order->purchaseOrder?->numero_interno ?: ''),
                'material' => (string) ($order->material?->nombre ?? ''),
                'peso' => (string) ($workOrder?->peso_kg ?? round((float) $order->cantidad * (float) $order->peso_unitario_kg, 2)),
                'documentos' => ['CMTR' => true, 'VT' => true, 'MT' => false, 'PT' => false, 'RD' => false],
            ]];
        }
    }

    public function addRow(): void
    {
        $this->partidas[] = [
            'pzas' => '',
            'descripcion' => '',
            'oc' => '',
            'material' => '',
            'peso' => '',
            'documentos' => ['CMTR' => false, 'VT' => false, 'MT' => false, 'PT' => false, 'RD' => false],
        ];
    }

    public function removeRow(int $index): void
    {
        if (count($this->partidas) <= 1) {
            return;
        }
        unset($this->partidas[$index]);
        $this->partidas = array_values($this->partidas);
    }

    public function saveForm(ValidationFormService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag();

        try {
            $form = $service->saveMaterialRelease($this->orderId, [
                'cliente' => $this->cliente,
                'fecha_inspeccion' => $this->fechaInspeccion,
                'inspecciono' => $this->inspecciono,
                'recibio_ventas' => $this->recibioVentas,
                'partidas' => $this->partidas,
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
        $this->dispatch('toast', type: 'success', message: "Formato F-CCL-MTL ({$form->folio}) guardado. Descargando PDF para recabar firmas…");
    }

    public function uploadSigned(ValidationFormService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag('signedFile');

        if ($this->formId === null) {
            $this->addError('signedFile', 'Guarda primero el formato antes de subir el archivo firmado.');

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
        $this->dispatch('toast', type: 'success', message: 'Formato F-CCL-MTL firmado cargado. Ya puedes liberar el lote final.');
    }

    /** @param array<string, mixed> $draft */
    public function restoreDraft(array $draft): void
    {
        abort_unless($this->currentUser()?->canInspect(), 403);
        foreach (['cliente', 'fechaInspeccion', 'inspecciono', 'recibioVentas', 'observaciones'] as $field) {
            if (isset($draft[$field]) && is_string($draft[$field])) {
                $this->{$field} = $draft[$field];
            }
        }
        if (is_array($draft['partidas'] ?? null) && $draft['partidas'] !== []) {
            $this->partidas = array_values($draft['partidas']);
        }
    }

    public function close(): void
    {
        $this->dispatch('close-validation-form-modal');
    }

    public function render(): View
    {
        return view('livewire.quality.material-release-modal', [
            'form' => $this->formId ? ValidationForm::query()->with('signedAttachment')->find($this->formId) : null,
            'order' => Order::query()->with(['product:id,nombre', 'purchaseOrder.client:id,nombre'])->find($this->orderId),
            'docKeys' => ['CMTR', 'VT', 'MT', 'PT', 'RD'],
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

