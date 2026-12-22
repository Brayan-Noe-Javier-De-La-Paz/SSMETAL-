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

class MoldReleaseModal extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $orderId;

    #[Locked]
    public ?int $workOrderId = null;

    #[Locked]
    public ?int $formId = null;

    public string $moldura = '';

    public string $otCodigo = '';

    public string $fechaInspeccion = '';

    public string $inspecciono = '';

    public string $observaciones = '';

    /** @var array<string, string> */
    public array $macho = [];

    /** @var array<string, string> */
    public array $hembra = [];

    /** @var array<string, string> */
    public array $plantilla = [];

    /** @var UploadedFile|null */
    public mixed $signedFile = null;

    public string $signedNotes = '';

    public function mount(int $orderId, ?int $workOrderId = null, ?int $formId = null, ?ValidationFormService $service = null): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);

        $this->orderId = $orderId;
        $this->workOrderId = $workOrderId;

        $order = Order::query()->with('product:id,nombre')->findOrFail($orderId);
        $forms = $service ?? app(ValidationFormService::class);
        $existing = $formId
            ? ValidationForm::query()->with('signedAttachment')->find($formId)
            : $forms->latestFor($orderId, ValidationForm::TYPE_CCL_LDM, $workOrderId);

        $datos = is_array($existing?->datos_json) ? $existing->datos_json : [];

        $this->formId = $existing?->id;
        $this->moldura = (string) ($datos['moldura'] ?? $order->product?->nombre ?? '');
        $this->otCodigo = (string) ($datos['ot_codigo'] ?? $order->codigo);
        $this->fechaInspeccion = $existing?->fecha_inspeccion?->toDateString() ?? now()->toDateString();
        $this->inspecciono = (string) ($datos['inspecciono'] ?? $user->nombre);
        $this->observaciones = (string) ($existing?->observaciones ?? '');

        foreach (ValidationFormService::MOLD_MODEL_KEYS as $key) {
            $this->macho[$key] = (string) ($datos['macho'][$key] ?? '');
            $this->hembra[$key] = (string) ($datos['hembra'][$key] ?? '');
        }
        foreach (ValidationFormService::MOLD_TEMPLATE_KEYS as $key) {
            $this->plantilla[$key] = (string) ($datos['plantilla'][$key] ?? '');
        }
    }

    public function saveForm(ValidationFormService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canInspect(), 403);
        $this->resetErrorBag();

        try {
            $form = $service->saveMoldRelease($this->orderId, [
                'moldura' => $this->moldura,
                'ot_codigo' => $this->otCodigo,
                'fecha_inspeccion' => $this->fechaInspeccion,
                'inspecciono' => $this->inspecciono,
                'macho' => $this->macho,
                'hembra' => $this->hembra,
                'plantilla' => $this->plantilla,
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
        $this->dispatch('toast', type: 'success', message: "Formato F-CCL-LDM ({$form->folio}) guardado. Descargando PDF para recabar firmas…");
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
        $this->dispatch('toast', type: 'success', message: 'Formato F-CCL-LDM firmado cargado correctamente.');
    }

    /** @param array<string, mixed> $draft */
    public function restoreDraft(array $draft): void
    {
        abort_unless($this->currentUser()?->canInspect(), 403);
        foreach (['moldura', 'otCodigo', 'fechaInspeccion', 'inspecciono', 'observaciones'] as $field) {
            if (isset($draft[$field]) && is_string($draft[$field])) {
                $this->{$field} = $draft[$field];
            }
        }
        foreach (['macho', 'hembra', 'plantilla'] as $group) {
            if (is_array($draft[$group] ?? null)) {
                foreach ($draft[$group] as $k => $v) {
                    if (array_key_exists($k, $this->{$group})) {
                        $this->{$group}[$k] = (string) $v;
                    }
                }
            }
        }
    }

    public function close(): void
    {
        $this->dispatch('close-validation-form-modal');
    }

    public function render(): View
    {
        return view('livewire.quality.mold-release-modal', [
            'form' => $this->formId ? ValidationForm::query()->with('signedAttachment')->find($this->formId) : null,
            'order' => Order::query()->with(['product:id,nombre', 'purchaseOrder.client:id,nombre'])->find($this->orderId),
            'modelSpecs' => [
                'A' => 'Altura de ceja',
                'A1' => 'Altura de sufridera',
                'B' => 'Altura total',
                'C' => 'Diám. de ceja',
                'D1' => 'Diám. de mordaza',
                'D2' => 'Laterales',
                'E1' => 'Radio de ceja',
                'E2' => 'Radio de mordaza',
                'G1' => 'Distancia de vena',
                'G2' => 'Ensamble W',
            ],
            'templateKeys' => ValidationFormService::MOLD_TEMPLATE_KEYS,
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

