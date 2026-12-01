<?php

namespace App\Livewire\Shared;

use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Orders\OrderBlockService;
use App\Services\Orders\OrderDrawerQuery;
use App\Services\Orders\OrderStageMap;
use App\Services\Quality\QualityGateService;
use App\Services\Warehouse\ModelWarehouseService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class OrderDrawer360 extends Component
{
    use WithFileUploads;

    public bool $open = false;

    public ?int $orderId = null;

    public string $activeTab = 'resumen';

    /** @var array<string, bool> */
    public array $loadedTabs = [];

    public bool $showBlockForm = false;

    public string $blockReason = '';

    /** @var array<int, string> */
    public array $notesByStep = [];

    /** @var UploadedFile|null */
    public mixed $archivo = null;

    public string $categoria = 'plano';

    public string $archivoNotas = '';

    public string $modelZone = '';

    public string $modelRack = '';

    public string $modelShelf = '';

    public string $g1Notes = '';

    public string $inspectWoId = '';

    public string $inspectVerdict = 'aprobado';

    public string $inspectNotes = '';

    public bool $inspectPorosity = false;

    #[On('open-order-360')]
    public function open(int $orderId, string $tab = 'resumen', ?ChecklistService $checklist = null): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $order = Order::query()->with('warehouseModel')->findOrFail($orderId);
        $steps = ($checklist ?? app(ChecklistService::class))->ensureForOrder($order);

        $this->resetErrorBag();
        $this->orderId = $order->id;
        $this->open = true;
        $this->activeTab = in_array($tab, ['resumen', 'planos', 'ots', 'calidad'], true) ? $tab : 'resumen';
        $this->loadedTabs = ['resumen' => true];
        if ($this->activeTab !== 'resumen') {
            $this->loadedTabs[$this->activeTab] = true;
        }

        $this->showBlockForm = false;
        $this->blockReason = '';
        $this->reset(['archivo', 'archivoNotas', 'g1Notes', 'inspectWoId', 'inspectNotes', 'inspectPorosity']);
        $this->categoria = 'plano';
        $this->inspectVerdict = 'aprobado';

        $this->notesByStep = [];
        foreach ($steps as $step) {
            /** @var ProcessChecklistStep $step */
            if ($step->notas !== null) {
                $this->notesByStep[$step->numero] = $step->notas;
            }
        }

        $this->modelZone = (string) ($order->warehouseModel?->zona ?? '');
        $this->modelRack = (string) ($order->warehouseModel?->estante ?? '');
        $this->modelShelf = (string) ($order->warehouseModel?->repisa ?? '');
    }

    public function close(): void
    {
        $this->open = false;
        $this->orderId = null;
        $this->loadedTabs = [];
        $this->showBlockForm = false;
        $this->resetErrorBag();
    }

    public function selectTab(string $tab): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! in_array($tab, ['resumen', 'planos', 'ots', 'calidad'], true)) {
            return;
        }
        $this->activeTab = $tab;
        $this->loadedTabs[$tab] = true;
        $this->resetErrorBag();
    }

    public function applyBlock(OrderBlockService $blocks): void
    {
        $user = $this->currentUser();
        abort_unless($user && $this->orderId !== null, 403);
        $this->resetErrorBag('blockReason');

        try {
            $order = $blocks->setBlock($this->orderId, $this->blockReason, $user);
        } catch (ValidationException $e) {
            $this->addError('blockReason', $e->validator->errors()->first());

            return;
        }

        $this->showBlockForm = false;
        $this->blockReason = '';
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'warn', message: "Pedido {$order->codigo} marcado como detenido: {$order->bloqueo_motivo}.");
    }

    public function releaseBlock(OrderBlockService $blocks): void
    {
        $user = $this->currentUser();
        abort_unless($user && $this->orderId !== null, 403);

        $order = $blocks->clearBlock($this->orderId, $user);
        $this->showBlockForm = false;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: "Bloqueo liberado. El pedido {$order->codigo} puede continuar su flujo.");
    }

    public function executeNextAction(
        ChecklistService $checklist,
        QualityGateService $quality,
        ModelWarehouseService $warehouse,
        OrderStageMap $stageMap,
    ): void {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $this->orderId !== null, 403);

        $order = Order::query()->findOrFail($this->orderId);
        $steps = $checklist->ensureForOrder($order);
        $summary = $stageMap->build($order, $steps, $user);
        $action = $summary['next_action'];

        if (! $action['can_execute']) {
            $this->dispatch('toast', type: 'warn', message: $action['disabled_reason'] ?? 'No puedes ejecutar esta acción en este momento.');

            return;
        }

        if ($action['type'] === 'go_quality_tab') {
            $this->selectTab('calidad');

            return;
        }

        if ($action['type'] === 'release_model_g1') {
            $quality->releaseModel($order->id, true, $user, 'Modelo liberado desde Ficha 360°');
        } elseif ($action['type'] === 'complete_shipping') {
            $warehouse->completeShipping($order->id, $user);
        } elseif ($action['type'] === 'complete_step' && $action['step_number'] !== null) {
            $num = (int) $action['step_number'];
            $checklist->updateStep($order->id, $num, 'completado', $user, $this->notesByStep[$num] ?? null);
        }

        $dest = $action['destination'] ? "pasó a {$action['destination']}" : 'se actualizó correctamente';
        $this->dispatch('order-360-updated');
        $this->dispatch('checklist-updated');
        $this->dispatch('toast', type: 'success', message: "Listo. El pedido {$order->codigo} {$dest}.");
    }

    public function setStepStatus(int $stepNumber, string $status, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $this->orderId !== null, 403);

        $step = $service->updateStep($this->orderId, $stepNumber, $status, $user, $this->notesByStep[$stepNumber] ?? null);
        $this->dispatch('order-360-updated');
        $this->dispatch('checklist-updated');
        $label = $status === 'completado' ? 'completada' : 'marcada en curso';
        $this->dispatch('toast', type: 'success', message: "Etapa «{$step->nombre}» {$label}.");
    }

    public function decideMachining(bool $requiresMachining, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $this->orderId !== null, 403);

        $order = $service->confirmMachining($this->orderId, $requiresMachining, $user);
        $this->dispatch('order-360-updated');
        $this->dispatch('checklist-updated');
        $this->dispatch('toast', type: 'success', message: $requiresMachining
            ? "Pedido {$order->codigo} enviado a bandeja de Maquinados."
            : "Maquinado omitido para {$order->codigo}.");
    }

    public function uploadAttachment(AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $this->orderId !== null, 403);
        $this->resetErrorBag('archivo');

        if (! $this->archivo instanceof UploadedFile) {
            $this->addError('archivo', 'Selecciona un archivo PDF o DWG antes de subir.');

            return;
        }

        try {
            $attachments->store($this->archivo, Order::class, $this->orderId, $this->categoria, $user, $this->archivoNotas);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['archivo', 'archivoNotas']);
        $this->loadedTabs['planos'] = true;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Plano o documento guardado correctamente.');
    }

    public function updateModelLocation(ModelWarehouseService $warehouse): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canManageWarehouse() && $this->orderId !== null, 403);

        $order = Order::query()->findOrFail($this->orderId);
        if (! $order->modelo_almacen_id) {
            return;
        }

        $warehouse->registerMovement($order->modelo_almacen_id, [
            'tipo' => 'traslado',
            'zona' => $this->modelZone,
            'estante' => $this->modelRack,
            'repisa' => $this->modelShelf,
            'notas' => 'Ubicación actualizada desde Ficha 360°',
        ], $user);

        $this->loadedTabs['planos'] = true;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: 'Ubicación del modelo actualizada en Almacén.');
    }

    public function approveQualityG1(bool $approved, QualityGateService $quality): void
    {
        $user = $this->currentUser();
        abort_unless($user && $this->orderId !== null, 403);
        $this->resetErrorBag('g1Notes');

        try {
            $order = $quality->releaseModel($this->orderId, $approved, $user, $this->g1Notes);
        } catch (ValidationException $e) {
            $this->addError('g1Notes', $e->validator->errors()->first());

            return;
        }

        $this->g1Notes = '';
        $this->loadedTabs['calidad'] = true;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: $approved ? 'success' : 'warn', message: $approved
            ? "Listo. El pedido {$order->codigo} aprobó Calidad G1 y pasó a Fundición."
            : "Modelo rechazado en Calidad G1. Ingeniería y Almacén verán la observación.");
    }

    public function registerInspection(QualityGateService $quality): void
    {
        $user = $this->currentUser();
        abort_unless($user && $this->orderId !== null, 403);
        $this->resetErrorBag(['inspectWoId', 'inspeccion']);

        if (! is_numeric($this->inspectWoId)) {
            $this->addError('inspectWoId', 'Elige una orden de trabajo terminada para inspeccionar.');

            return;
        }

        try {
            $quality->inspectAndRelease((int) $this->inspectWoId, [
                'dictamen' => $this->inspectVerdict,
                'porosidad' => $this->inspectPorosity,
                'observaciones' => $this->inspectNotes,
            ], $user, $this->inspectVerdict === 'aprobado');
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $approved = $this->inspectVerdict === 'aprobado';
        $this->reset(['inspectNotes', 'inspectPorosity']);
        $this->loadedTabs['calidad'] = true;
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: $approved ? 'success' : 'warn', message: $approved
            ? 'Inspección aprobada. El pedido avanzó a Envío.'
            : 'Inspección registrada como rechazada para corrección.');
    }

    public function render(OrderDrawerQuery $query): View
    {
        $user = $this->currentUser();
        if (! $this->open || $this->orderId === null || ! $user || ! $user->activo) {
            return view('livewire.shared.order-drawer-360', ['order' => null]);
        }

        $data = $query->build($this->orderId, $this->loadedTabs, $user);

        if ($this->inspectWoId === '' && $data['completedWorkOrders']->isNotEmpty()) {
            $this->inspectWoId = (string) $data['completedWorkOrders']->first()->id;
        }

        return view('livewire.shared.order-drawer-360', $data);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

