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
use App\Services\Quality\QualityGateService;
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

    public const OWN_ATTACHMENT_CATEGORIES = ['plano', 'dibujo_modelo', 'hoja_proceso', 'especificacion'];

    #[Url(as: 'estado', except: 'ready')]
    public string $statusFilter = 'ready';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $uploadOrderId = null;

    public ?int $replaceAttachmentId = null;

    /** @var UploadedFile|null */
    public mixed $archivo = null;

    /** @var array<int, UploadedFile> */
    public array $archivos = [];

    public string $categoria = 'plano';

    public string $archivoNotas = '';

    /** @var array<int, string> */
    public array $notesByOrder = [];

    /** @var array<int, string> */
    public array $engReleaseNotesByOrder = [];

    /** @var array<int, array<string, string>> */
    public array $sheetByOrder = [];

    /** @var array<int, bool> */
    public array $masterOverrideByOrder = [];

    public ?int $checklistOrderId = null;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! in_array($this->statusFilter, ['ready', 'model_release', 'drawing', 'waiting', 'done', 'all'], true)) {
            $this->statusFilter = 'ready';
        }
    }

    public function selectForUpload(int $orderId, string $defaultCategory = 'plano'): void
    {
        abort_unless($this->currentUser()?->canValidateEngineering(), 403);

        $this->uploadOrderId = ($this->uploadOrderId === $orderId && $this->replaceAttachmentId === null) ? null : $orderId;
        $this->replaceAttachmentId = null;
        $this->reset(['archivo', 'archivos', 'archivoNotas']);
        $this->categoria = in_array($defaultCategory, self::OWN_ATTACHMENT_CATEGORIES, true)
            ? $defaultCategory
            : 'plano';
        $this->resetErrorBag('archivo');
    }

    public function selectForReplace(int $orderId, int $attachmentId): void
    {
        abort_unless($this->currentUser()?->canValidateEngineering(), 403);

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $orderId)
            ->firstOrFail();

        if (! in_array($attachment->categoria, self::OWN_ATTACHMENT_CATEGORIES, true)) {
            $this->addError('archivo', 'Este documento pertenece a otra etapa del proceso y solo puede reemplazarse desde su propia vista.');

            return;
        }

        $this->uploadOrderId = $orderId;
        $this->replaceAttachmentId = $attachment->id;
        $this->categoria = (string) $attachment->categoria;
        $this->reset(['archivo', 'archivoNotas']);
        $this->resetErrorBag('archivo');
    }

    public function releaseEngineeringModel(int $orderId, QualityGateService $quality): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('liberacion_ingenieria');

        try {
            $quality->releaseModelByEngineering(
                $orderId,
                $user,
                $this->engReleaseNotesByOrder[$orderId] ?? null,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        unset($this->engReleaseNotesByOrder[$orderId]);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: '1ª liberación de modelo aprobada por Ingeniería. Turnado a confirmación de Calidad.');
    }

    public function uploadAttachment(AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('archivo');

        $wasReplace = $this->replaceAttachmentId !== null;
        $multiFiles = array_values(array_filter($this->archivos, static fn ($f): bool => $f instanceof UploadedFile));

        if ($this->uploadOrderId === null) {
            return;
        }

        if ($wasReplace && ! $this->archivo instanceof UploadedFile) {
            $this->addError('archivo', 'Selecciona un archivo PDF, DWG o imagen válida antes de reemplazar.');

            return;
        }

        if (! $wasReplace && ! $this->archivo instanceof UploadedFile && $multiFiles === []) {
            $this->addError('archivo', 'Selecciona al menos un archivo PDF, DWG o imagen válida antes de subir.');

            return;
        }

        $notes = $this->archivoNotas !== '' ? $this->archivoNotas : null;
        $uploadedCount = 0;

        try {
            if ($wasReplace) {
                $attachment = Attachment::query()
                    ->where('id', $this->replaceAttachmentId)
                    ->where('entidad_tipo', Order::class)
                    ->where('entidad_id', $this->uploadOrderId)
                    ->firstOrFail();

                $attachments->replace(
                    $attachment,
                    $this->archivo,
                    $user,
                    $notes,
                    self::OWN_ATTACHMENT_CATEGORIES,
                );
                $uploadedCount = 1;
            } else {
                foreach ($multiFiles as $file) {
                    $attachments->store($file, Order::class, $this->uploadOrderId, $this->categoria, $user, $notes);
                    $uploadedCount++;
                }
                if ($this->archivo instanceof UploadedFile) {
                    $attachments->store($this->archivo, Order::class, $this->uploadOrderId, $this->categoria, $user, $notes);
                    $uploadedCount++;
                }
            }
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['uploadOrderId', 'replaceAttachmentId', 'archivo', 'archivos', 'archivoNotas']);
        $this->categoria = 'plano';
        $message = $wasReplace
            ? 'Documento técnico reemplazado.'
            : ($uploadedCount > 1 ? "{$uploadedCount} documentos técnicos adjuntados." : 'Documento técnico adjuntado.');
        $this->dispatch('toast', type: 'success', message: $message);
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

    public function saveProcessSheet(int $orderId, bool $approve, ProcessSheetService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canValidateEngineering(), 403);
        $this->resetErrorBag(['hoja_proceso', 'master_override']);

        try {
            $service->save(
                $orderId,
                $this->sheetByOrder[$orderId] ?? [],
                $user,
                $approve,
                $user->isMaster() && ! empty($this->masterOverrideByOrder[$orderId]),
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        unset($this->masterOverrideByOrder[$orderId]);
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
                'engineeringModelReleasedBy:id,nombre',
                'checklistSteps',
            ])
            ->whereNull('pedido_padre_id')
            ->where(function ($q): void {
                $q->where('ruta_flujo', '!=', 'solo_modelo')
                    ->orWhere('dibujo_estado', 'levantamiento_ingenieria')
                    ->orWhere('es_proyecto_nuevo', true);
            })
            ->when($like, function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->whereLike('codigo', $like)
                        ->orWhereHas('product', fn ($p) => $p->whereLike('nombre', $like))
                        ->orWhereHas('purchaseOrder.client', fn ($c) => $c->whereLike('nombre', $like));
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

        $counts = [
            'ready' => 0,
            'model_release' => 0,
            'drawing' => $surveyCount,
            'waiting' => 0,
            'done' => 0,
            'all' => 0,
        ];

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
            $needsEngRelease = ! $order->hasEngineeringModelRelease()
                && ($gateStep?->estado ?? 'pendiente') === 'en_curso'
                && ! $order->carRequests()->where('estado', 'abierto')->exists();

            $counts['all']++;
            if ($needsEngRelease) {
                $counts['model_release']++;
            }
            if (! $order->isModelOnlyRoute()) {
                if ($gateReleased && ! $sheetDone) {
                    $counts['ready']++;
                }
                if (! $gateReleased) {
                    $counts['waiting']++;
                }
                if ($sheetDone) {
                    $counts['done']++;
                }
            }

            if ($this->statusFilter === 'drawing') {
                if (! $needsSurvey) {
                    continue;
                }
            } elseif ($this->statusFilter === 'model_release') {
                if (! $needsEngRelease) {
                    continue;
                }
            } elseif ($order->isModelOnlyRoute() && $this->statusFilter !== 'all') {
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

            $orderAttachments = $attachmentsByOrder[$order->id] ?? collect();
            $rows[] = [
                'order' => $order,
                'gateStep' => $gateStep,
                'sheetStep' => $sheetStep,
                'gateReleased' => $gateReleased,
                'sheetDone' => $sheetDone,
                'needsEngRelease' => $needsEngRelease,
                'hasModelDrawing' => $orderAttachments->contains(static fn (Attachment $a): bool => $a->categoria === 'dibujo_modelo'),
                'attachments' => $orderAttachments,
            ];
        }

        return view('livewire.engineering.technical-validation', [
            'rows' => $rows,
            'counts' => $counts,
            'surveyCount' => $surveyCount,
            'modelReleaseCount' => $counts['model_release'],
            'categoryOptions' => Labels::options('attachment_category'),
            'canValidate' => $user->canValidateEngineering(),
            'isMaster' => $user->isMaster(),
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
