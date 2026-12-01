<?php

namespace App\Livewire\Engineering;

use App\Models\Attachment;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Support\Labels;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.glass')]
#[Title('Ingeniería · Validación y Planos')]
class TechnicalValidation extends Component
{
    use WithFileUploads;

    #[Url(as: 'estado', except: 'open')]
    public string $statusFilter = 'open';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $uploadOrderId = null;

    /** @var UploadedFile|null */
    public mixed $archivo = null;

    public string $categoria = 'plano';

    public string $archivoNotas = '';

    /** @var array<int, string> */
    public array $notesByOrder = [];

    public ?int $checklistOrderId = null;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
    }

    public function selectForUpload(int $orderId): void
    {
        abort_unless($this->currentUser()?->canValidateEngineering(), 403);

        $this->uploadOrderId = $this->uploadOrderId === $orderId ? null : $orderId;
        $this->reset(['archivo', 'archivoNotas']);
        $this->categoria = 'plano';
        $this->resetErrorBag('archivo');
    }

    public function uploadAttachment(AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('archivo');

        if ($this->uploadOrderId === null || ! $this->archivo instanceof UploadedFile) {
            $this->addError('archivo', 'Selecciona un archivo PDF o DWG válido antes de subir.');

            return;
        }

        try {
            $attachments->store(
                $this->archivo,
                Order::class,
                $this->uploadOrderId,
                $this->categoria,
                $user,
                $this->archivoNotas !== '' ? $this->archivoNotas : null,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['uploadOrderId', 'archivo', 'archivoNotas']);
        $this->categoria = 'plano';
        $this->dispatch('toast', type: 'success', message: 'Archivo técnico adjuntado.');
    }

    public function deleteAttachment(int $attachmentId, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);

        $attachment = Attachment::query()->findOrFail($attachmentId);
        $attachments->delete($attachment, $user);
        $this->dispatch('toast', type: 'info', message: 'Archivo eliminado.');
    }

    public function markStep(int $orderId, int $stepNumber, string $status, ChecklistService $checklist): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);

        $checklist->updateStep($orderId, $stepNumber, $status, $user, $this->notesByOrder[$orderId] ?? null);
        $this->dispatch('order-360-updated');
        $message = $stepNumber === 4 && $status === 'completado'
            ? 'Validación técnica aprobada. El pedido pasó a Calidad (Compuerta 1).'
            : "Dibujo (Etapa {$stepNumber}) actualizado.";
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function openChecklist(int $orderId): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->checklistOrderId = $orderId;
    }

    #[On('close-checklist-drawer')]
    public function closeChecklist(): void
    {
        $this->checklistOrderId = null;
    }

    #[On('checklist-updated')]
    #[On('order-360-updated')]
    public function refreshList(): void {}

    public function render(ChecklistService $checklist): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $like = trim($this->search) !== '' ? '%'.trim($this->search).'%' : null;

        $orders = Order::query()
            ->with(['purchaseOrder.company:id,codigo', 'purchaseOrder.client:id,nombre', 'product:id,nombre', 'material:id,nombre', 'warehouseModel:id,codigo_interno,zona,estante,repisa', 'checklistSteps'])
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->where('codigo', 'like', $like)
                        ->orWhereHas('product', fn ($p) => $p->where('nombre', 'like', $like))
                        ->orWhereHas('purchaseOrder.client', fn ($c) => $c->where('nombre', 'like', $like));
                });
            })
            ->orderByDesc('creado_en')
            ->limit(35)
            ->get();

        $orderIds = $orders->pluck('id')->all();
        $attachmentsByOrder = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->whereIn('entidad_id', $orderIds)
            ->orderByDesc('creado_en')
            ->get()
            ->groupBy('entidad_id');

        $rows = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $steps = $order->checklistSteps->count() >= 13
                ? $order->checklistSteps
                : $checklist->ensureForOrder($order);

            /** @var ProcessChecklistStep|null $drawingStep */
            $drawingStep = $steps->firstWhere('numero', 2);
            /** @var ProcessChecklistStep|null $techStep */
            $techStep = $steps->firstWhere('numero', 4);

            $isValidated = ($techStep?->estado ?? 'pendiente') === 'completado';
            if ($this->statusFilter === 'open' && $isValidated) {
                continue;
            }
            if ($this->statusFilter === 'done' && ! $isValidated) {
                continue;
            }

            $rows[] = [
                'order' => $order,
                'drawingStep' => $drawingStep,
                'techStep' => $techStep,
                'attachments' => $attachmentsByOrder[$order->id] ?? collect(),
            ];
        }

        return view('livewire.engineering.technical-validation', [
            'rows' => $rows,
            'categoryOptions' => Labels::options('attachment_category'),
            'canValidate' => $user->canValidateEngineering(),
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
