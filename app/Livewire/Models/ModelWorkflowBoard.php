<?php

namespace App\Livewire\Models;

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
#[Title('Flujo de modelos')]
class ModelWorkflowBoard extends Component
{
    use WithFileUploads;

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

    public string $drawingNotes = '';

    public string $surveyNotes = '';

    // Paso Modelo (cliente / fabricación)
    /** @var UploadedFile|null */
    public mixed $modelPhotoFile = null;

    public string $modelNotes = '';

    public string $fabricationOrigin = 'fabricacion_interna';

    public string $fabricationNotes = '';

    public string $carSolution = '';

    /** @var UploadedFile|null */
    public mixed $fabricationPhotoFile = null;

    public bool $fabricationConfirmed = false;

    public ?int $checklistOrderId = null;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = ['all', 'missing_drawing', 'engineering_survey', 'pending_model', 'engineering_validation', 'quality_gate', 'open_car', 'ready_process_sheet'];
        if (! in_array($this->stageFilter, $allowed, true)) {
            $this->stageFilter = 'all';
        }
    }

    public function setStageFilter(string $filter): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = ['all', 'missing_drawing', 'engineering_survey', 'pending_model', 'engineering_validation', 'quality_gate', 'open_car', 'ready_process_sheet'];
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

    public function uploadDrawing(int $orderId, ModelWorkflowService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && ($user->canManage() || $user->canValidateEngineering() || $user->canFabricateModel()), 403);
        $this->resetErrorBag(['drawingFile', 'dibujo']);

        if (! $this->drawingFile instanceof UploadedFile) {
            $this->addError('drawingFile', 'Selecciona el archivo de dibujo (PDF, DWG o imagen) antes de acreditar.');

            return;
        }

        try {
            $service->accreditDrawing($orderId, $this->drawingFile, $user, $this->drawingNotes ?: null);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['drawingFile', 'drawingNotes']);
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

    public function accreditClientModel(int $orderId, ModelWorkflowService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && ($user->canManage() || $user->canFabricateModel() || $user->canInspect() || $user->canManageWarehouse()), 403);
        $this->resetErrorBag(['modelPhotoFile', 'foto_modelo']);

        if (! $this->modelPhotoFile instanceof UploadedFile) {
            $this->addError('modelPhotoFile', 'Sube la fotografía o ficha PDF del modelo entregado por el cliente.');

            return;
        }

        try {
            $service->accreditClientModel($orderId, $this->modelPhotoFile, $user, $this->modelNotes ?: null);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['modelPhotoFile', 'modelNotes']);
        $this->selectedOrderId = $orderId;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Modelo del cliente acreditado y enviado a Validación de Ingeniería.');
    }

    public function sendFabricationToQuality(int $orderId, ModelWorkflowService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canFabricateModel(), 403);
        $this->resetErrorBag(['dibujo', 'solucion_car', 'modelo_origen', 'fabricationNotes', 'fabricationPhotoFile', 'confirmacion_fabricacion']);

        $photo = $this->fabricationPhotoFile instanceof UploadedFile ? $this->fabricationPhotoFile : null;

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

        $this->reset(['carSolution', 'fabricationNotes', 'fabricationPhotoFile', 'fabricationConfirmed']);
        $this->selectedOrderId = $orderId;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Modelo enviado a Validación de Ingeniería.');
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
        ]);
    }

    private function resetActionInputs(): void
    {
        $this->reset([
            'drawingFile', 'drawingNotes', 'surveyNotes',
            'modelPhotoFile', 'modelNotes',
            'fabricationNotes', 'carSolution', 'fabricationPhotoFile',
        ]);
        $this->fabricationOrigin = 'fabricacion_interna';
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

