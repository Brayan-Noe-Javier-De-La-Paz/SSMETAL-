<?php

namespace App\Livewire\Engineering;

use App\Models\Attachment;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Engineering\ProcessSheetService;
use App\Services\Floor\ChecklistService;
use App\Services\Models\ModelWorkflowService;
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
#[Title('Hoja de proceso')]
class TechnicalValidation extends Component
{
    use WithFileUploads;

    #[Url(as: 'estado', except: 'ready')]
    public string $statusFilter = 'ready';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $uploadOrderId = null;

    /** @var UploadedFile|null */
    public mixed $archivo = null;

    public string $categoria = 'plano';

    public string $archivoNotas = '';

    /** @var array<int, string> */
    public array $notesByOrder = [];

    /** @var array<int, array<string, string>> */
    public array $sheetByOrder = [];

    public ?int $checklistOrderId = null;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! in_array($this->statusFilter, ['ready', 'drawing', 'waiting', 'done', 'all'], true)) {
            $this->statusFilter = 'ready';
        }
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
            $this->addError('archivo', 'Selecciona un archivo PDF, DWG o imagen válida antes de subir.');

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
        $this->dispatch('toast', type: 'success', message: 'Documento técnico adjuntado.');
    }

    public function uploadSurveyDrawing(int $orderId, ModelWorkflowService $workflow): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag(['archivo', 'dibujo']);

        if (! $this->archivo instanceof UploadedFile) {
            $this->addError('archivo', 'Selecciona el archivo de dibujo (PDF, DWG o imagen) antes de acreditar.');

            return;
        }

        try {
            $workflow->accreditDrawing($orderId, $this->archivo, $user, $this->archivoNotas !== '' ? $this->archivoNotas : null);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['uploadOrderId', 'archivo', 'archivoNotas']);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Dibujo de levantamiento acreditado. El pedido avanzó a Modelo.');
    }

    public function deleteAttachment(int $attachmentId, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);

        $attachment = Attachment::query()->findOrFail($attachmentId);
        $attachments->delete($attachment, $user);
        $this->dispatch('toast', type: 'info', message: 'Archivo eliminado.');
    }

    public function saveProcessSheet(int $orderId, bool $approve, ProcessSheetService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('hoja_proceso');

        try {
            $service->save($orderId, $this->sheetByOrder[$orderId] ?? [], $user, $approve);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: $approve
            ? 'Hoja de Proceso aprobada. El pedido pasó a Producción.'
            : 'Borrador de Hoja de Proceso guardado.');
    }

    public function markStep(int $orderId, int $stepNumber, string $status, ChecklistService $checklist): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('hoja_proceso');

        try {
            $checklist->updateStep($orderId, $stepNumber, $status, $user, $this->notesByOrder[$orderId] ?? null);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: "Etapa {$stepNumber} actualizada.");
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
            ->with([
                'purchaseOrder.company:id,codigo',
                'purchaseOrder.client:id,nombre',
                'product:id,nombre',
                'material:id,nombre',
                'warehouseModel:id,codigo_interno,zona,estante,repisa',
                'checklistSteps',
            ])
            ->whereNull('pedido_padre_id')
            ->where(function ($q): void {
                $q->where('ruta_flujo', '!=', 'solo_modelo')
                    ->orWhere('dibujo_estado', 'levantamiento_ingenieria');
            })
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->where('codigo', 'like', $like)
                        ->orWhereHas('product', fn ($p) => $p->where('nombre', 'like', $like))
                        ->orWhereHas('purchaseOrder.client', fn ($c) => $c->where('nombre', 'like', $like));
                });
            })
            ->orderByDesc('creado_en')
            ->limit(60)
            ->get();

        $surveyCount = $orders->where('dibujo_estado', 'levantamiento_ingenieria')->count();

        $orderIds = $orders->pluck('id')->all();
        $attachmentsByOrder = $orderIds === []
            ? collect()
            : Attachment::query()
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

            /** @var ProcessChecklistStep|null $gateStep */
            $gateStep = $steps->firstWhere('numero', 4);
            /** @var ProcessChecklistStep|null $sheetStep */
            $sheetStep = $steps->firstWhere('numero', 5);

            $gateReleased = ($gateStep?->estado ?? 'pendiente') === 'completado';
            $sheetDone = ($sheetStep?->estado ?? 'pendiente') === 'completado';
            $needsSurvey = $order->dibujo_estado === 'levantamiento_ingenieria';

            if ($this->statusFilter === 'drawing') {
                if (! $needsSurvey) {
                    continue;
                }
            } elseif ($order->isModelOnlyRoute()) {
                continue;
            } elseif ($this->statusFilter === 'ready' && (! $gateReleased || $sheetDone)) {
                continue;
            } elseif ($this->statusFilter === 'waiting' && $gateReleased) {
                continue;
            } elseif ($this->statusFilter === 'done' && ! $sheetDone) {
                continue;
            }

            $stored = $order->hoja_proceso_datos ?? [];
            $this->sheetByOrder[$order->id] ??= [
                'alimentacion' => (string) ($stored['alimentacion'] ?? ''),
                'camisa' => (string) ($stored['camisa'] ?? ''),
                'simulacion' => (string) ($stored['simulacion'] ?? ''),
                'metodo_moldeo' => (string) ($stored['metodo_moldeo'] ?? ''),
                'temperatura_vaciado' => (string) ($stored['temperatura_vaciado'] ?? ''),
                'notas_proceso' => (string) ($stored['notas_proceso'] ?? ''),
            ];

            $rows[] = [
                'order' => $order,
                'gateStep' => $gateStep,
                'sheetStep' => $sheetStep,
                'gateReleased' => $gateReleased,
                'sheetDone' => $sheetDone,
                'attachments' => $attachmentsByOrder[$order->id] ?? collect(),
            ];
        }

        return view('livewire.engineering.technical-validation', [
            'rows' => $rows,
            'surveyCount' => $surveyCount,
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
