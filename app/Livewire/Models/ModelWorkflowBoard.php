<?php

namespace App\Livewire\Models;

use App\Models\Attachment;
use App\Models\Order;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Models\ModelWorkflowQuery;
use App\Services\Models\ModelWorkflowService;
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
#[Title('Dibujos y modelos')]
class ModelWorkflowBoard extends Component
{
    use WithFileUploads;

    public const OWN_ATTACHMENT_CATEGORIES = ['dibujo_modelo', 'plano', 'acreditacion_visual', 'foto_modelo'];

    #[Url(as: 'pedido', except: null)]
    public ?int $selectedOrderId = null;

    #[Url(as: 'etapa', except: 'all')]
    public string $stageFilter = 'all';

    #[Url(as: 'empresa_id', except: '')]
    public string $companyId = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    // Paso Dibujo
    /** @var UploadedFile|null */
    public mixed $drawingFile = null;

    /** @var array<int, UploadedFile> */
    public array $drawingFiles = [];

    public string $drawingNotes = '';

    public string $surveyNotes = '';

    // Paso Modelo (cliente / fabricación)
    /** @var UploadedFile|null */
    public mixed $modelPhotoFile = null;

    /** @var array<int, UploadedFile> */
    public array $modelPhotoFiles = [];

    public string $modelNotes = '';

    public string $fabricationOrigin = '';

    public string $fabricationNotes = '';

    public string $carSolution = '';

    /** @var UploadedFile|null */
    public mixed $fabricationPhotoFile = null;

    /** @var array<int, UploadedFile> */
    public array $fabricationPhotoFiles = [];

    public bool $fabricationConfirmed = false;

    public ?int $checklistOrderId = null;

    // Reemplazo de adjunto propio (dibujo o modelo)
    public ?int $replaceAttachmentId = null;

    /** @var UploadedFile|null */
    public mixed $replaceFile = null;

    public string $replaceNotes = '';

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = ['all', 'missing_drawing', 'engineering_survey', 'pending_model', 'uploaded', 'engineering_validation', 'quality_gate', 'open_car', 'ready_process_sheet'];
        if (! in_array($this->stageFilter, $allowed, true)) {
            $this->stageFilter = 'all';
        }
    }

    public function setStageFilter(string $filter): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = ['all', 'missing_drawing', 'engineering_survey', 'pending_model', 'uploaded', 'engineering_validation', 'quality_gate', 'open_car', 'ready_process_sheet'];
        $this->stageFilter = in_array($filter, $allowed, true) ? $filter : 'all';
    }

    public function selectOrder(int $orderId): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->selectedOrderId = $orderId;
        $this->resetActionInputs();
        $this->resetErrorBag();
    }

    public function updatedDrawingFile(): void
    {
        $this->validateTempFile('drawingFile', AttachmentService::ALLOWED_EXTENSIONS);
    }

    public function updatedModelPhotoFile(): void
    {
        $this->validateTempFile('modelPhotoFile', array_merge(AttachmentService::IMAGE_EXTENSIONS, ['pdf']));
    }

    public function updatedFabricationPhotoFile(): void
    {
        $this->validateTempFile('fabricationPhotoFile', array_merge(AttachmentService::IMAGE_EXTENSIONS, ['pdf']));
    }

    public function clearDrawingFile(): void
    {
        $this->drawingFile = null;
        $this->resetErrorBag('drawingFile');
    }

    public function clearModelPhotoFile(): void
    {
        $this->modelPhotoFile = null;
        $this->resetErrorBag('modelPhotoFile');
    }

    public function clearFabricationPhotoFile(): void
    {
        $this->fabricationPhotoFile = null;
        $this->resetErrorBag('fabricationPhotoFile');
    }

    public function uploadDrawing(int $orderId, ModelWorkflowService $service, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && ($user->canManage() || $user->canValidateEngineering() || $user->canFabricateModel()), 403);
        $this->resetErrorBag(['drawingFile', 'drawingFiles', 'dibujo']);

        $files = array_values(array_filter($this->drawingFiles, static fn ($f): bool => $f instanceof UploadedFile));
        if ($this->drawingFile instanceof UploadedFile) {
            array_unshift($files, $this->drawingFile);
        }

        if ($files === []) {
            $this->addError('drawingFile', 'Selecciona al menos un archivo de dibujo (PDF, DWG o imagen) antes de acreditar.');

            return;
        }

        try {
            $primary = array_shift($files);
            $service->accreditDrawing($orderId, $primary, $user, $this->drawingNotes ?: null);
            foreach ($files as $extra) {
                $attachments->store($extra, Order::class, $orderId, 'dibujo_modelo', $user, $this->drawingNotes ?: null);
            }
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['drawingFile', 'drawingFiles', 'drawingNotes']);
        $this->selectedOrderId = $orderId;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Dibujo acreditado. El flujo avanzó a Modelo.');
    }

    public function sendToEngineeringSurvey(int $orderId, ModelWorkflowService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && ($user->canManage() || $user->canFabricateModel() || $user->canValidateEngineering()), 403);
        $this->resetErrorBag('levantamiento');

        try {
            $service->requestEngineeringDrawing($orderId, $this->surveyNotes, $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->surveyNotes = '';
        $this->selectedOrderId = $orderId;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'info', message: 'Pedido enviado a Ingeniería para levantamiento y creación de dibujo.');
    }

    public function accreditClientModel(int $orderId, ModelWorkflowService $service, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && ($user->canManage() || $user->canFabricateModel() || $user->canInspect() || $user->canManageWarehouse()), 403);
        $this->resetErrorBag(['modelPhotoFile', 'modelPhotoFiles', 'foto_modelo']);

        $files = array_values(array_filter($this->modelPhotoFiles, static fn ($f): bool => $f instanceof UploadedFile));
        if ($this->modelPhotoFile instanceof UploadedFile) {
            array_unshift($files, $this->modelPhotoFile);
        }

        if ($files === []) {
            $this->addError('modelPhotoFile', 'Sube al menos una fotografía o ficha PDF del modelo entregado por el cliente.');

            return;
        }

        try {
            $primary = array_shift($files);
            $service->accreditClientModel($orderId, $primary, $user, $this->modelNotes ?: null);
            foreach ($files as $extra) {
                $attachments->store($extra, Order::class, $orderId, 'acreditacion_visual', $user, $this->modelNotes ?: null);
            }
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['modelPhotoFile', 'modelPhotoFiles', 'modelNotes']);
        $this->selectedOrderId = $orderId;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Modelo del cliente acreditado y enviado a Validación de Ingeniería.');
    }

    public function sendFabricationToQuality(int $orderId, ModelWorkflowService $service, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canFabricateModel(), 403);
        $this->resetErrorBag(['dibujo', 'solucion_car', 'modelo_origen', 'fabricationNotes', 'fabricationPhotoFile', 'fabricationPhotoFiles', 'confirmacion_fabricacion']);

        $files = array_values(array_filter($this->fabricationPhotoFiles, static fn ($f): bool => $f instanceof UploadedFile));
        if ($this->fabricationPhotoFile instanceof UploadedFile) {
            array_unshift($files, $this->fabricationPhotoFile);
        }
        $photo = $files !== [] ? array_shift($files) : null;

        try {
            $service->completeFabrication(
                $orderId,
                $this->fabricationOrigin,
                $this->carSolution ?: null,
                $user,
                $this->fabricationNotes ?: null,
                $photo,
                $this->fabricationConfirmed,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        foreach ($files as $extraPhoto) {
            $attachments->store($extraPhoto, Order::class, $orderId, 'acreditacion_visual', $user, $this->fabricationNotes ?: null);
        }

        $this->reset(['carSolution', 'fabricationNotes', 'fabricationPhotoFile', 'fabricationPhotoFiles', 'fabricationConfirmed']);
        $this->selectedOrderId = $orderId;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Modelo enviado a Validación de Ingeniería.');
    }

    public function selectAttachmentForReplace(int $attachmentId): void
    {
        $user = $this->currentUser();
        abort_unless($user && ($user->canManage() || $user->canFabricateModel() || $user->canManageWarehouse() || $user->canValidateEngineering()), 403);
        $this->resetErrorBag(['replaceFile', 'archivo']);

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->firstOrFail();

        if (! in_array($attachment->categoria, self::OWN_ATTACHMENT_CATEGORIES, true)) {
            $this->addError('archivo', 'Solo se pueden reemplazar archivos de dibujo o modelo en Flujo de modelos. La Orden de compra interna se edita en Editar pedidos.');

            return;
        }

        $this->replaceAttachmentId = $attachment->id;
        $this->reset(['replaceFile', 'replaceNotes']);
    }

    public function cancelAttachmentReplace(): void
    {
        $this->reset(['replaceAttachmentId', 'replaceFile', 'replaceNotes']);
        $this->resetErrorBag(['replaceFile', 'archivo']);
    }

    public function replaceAttachment(AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && ($user->canManage() || $user->canFabricateModel() || $user->canManageWarehouse() || $user->canValidateEngineering()), 403);
        $this->resetErrorBag(['replaceFile', 'archivo']);

        if ($this->replaceAttachmentId === null || ! $this->replaceFile instanceof UploadedFile) {
            $this->addError('replaceFile', 'Selecciona un archivo válido antes de reemplazar.');

            return;
        }

        $attachment = Attachment::query()
            ->where('id', $this->replaceAttachmentId)
            ->where('entidad_tipo', Order::class)
            ->firstOrFail();

        try {
            $attachments->replace(
                $attachment,
                $this->replaceFile,
                $user,
                $this->replaceNotes !== '' ? $this->replaceNotes : null,
                self::OWN_ATTACHMENT_CATEGORIES,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['replaceAttachmentId', 'replaceFile', 'replaceNotes']);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Archivo de dibujo/modelo reemplazado.');
    }

    public function deleteAttachment(int $attachmentId, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && ($user->canManage() || $user->canFabricateModel() || $user->canManageWarehouse() || $user->canValidateEngineering()), 403);
        $this->resetErrorBag('archivo');

        $attachment = Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->firstOrFail();

        if (! in_array($attachment->categoria, self::OWN_ATTACHMENT_CATEGORIES, true)) {
            $this->addError('archivo', 'Solo se pueden eliminar archivos de dibujo o modelo en Dibujos y modelos.');

            return;
        }

        $attachments->delete($attachment, $user);

        if ($this->replaceAttachmentId === $attachmentId) {
            $this->reset(['replaceAttachmentId', 'replaceFile', 'replaceNotes']);
        }
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'info', message: 'Archivo de dibujo/modelo eliminado.');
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
    public function refreshBoard(): void {}

    public function render(ModelWorkflowQuery $query): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $data = $query->build($this->search, $this->stageFilter, $this->companyId, $this->selectedOrderId);

        return view('livewire.models.model-workflow-board', $data + [
            'canUploadDrawing' => $user->canManage() || $user->canValidateEngineering() || $user->canFabricateModel(),
            'canValidateEngineering' => $user->canValidateEngineering(),
            'canAccreditClientModel' => $user->canManage() || $user->canFabricateModel() || $user->canInspect() || $user->canManageWarehouse(),
            'canFabricateModel' => $user->canFabricateModel(),
            'canReplaceModelAttachment' => $user->canManage() || $user->canFabricateModel() || $user->canManageWarehouse() || $user->canValidateEngineering(),
        ]);
    }

    private function resetActionInputs(): void
    {
        $this->reset([
            'drawingFile', 'drawingNotes', 'surveyNotes',
            'modelPhotoFile', 'modelNotes',
            'fabricationNotes', 'carSolution', 'fabricationPhotoFile',
            'replaceAttachmentId', 'replaceFile', 'replaceNotes',
        ]);
        $this->fabricationOrigin = '';
    }

    /** @param array<int, string> $allowed */
    private function validateTempFile(string $property, array $allowed): void
    {
        $this->resetErrorBag($property);
        $file = $this->{$property};
        if (! $file instanceof UploadedFile) {
            return;
        }

        $ext = strtolower((string) (pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension()));
        if (! in_array($ext, $allowed, true)) {
            $this->{$property} = null;
            $this->addError($property, "Formato .{$ext} no permitido.");
        }
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

