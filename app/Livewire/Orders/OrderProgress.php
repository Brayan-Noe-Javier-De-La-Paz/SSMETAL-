<?php

namespace App\Livewire\Orders;

use App\Models\CastingLevel;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\User;
use App\Services\Floor\ChecklistService;
use App\Services\Orders\OrderBlockService;
use App\Services\Orders\OrderDrawerQuery;
use App\Services\Orders\OrderProgressService;
use App\Services\Orders\OrderStageMap;
use App\Services\Quality\QualityGateService;
use App\Services\Warehouse\ModelWarehouseService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Progreso del pedido')]
class OrderProgress extends Component
{
    private const ALLOWED_TABS = ['progreso', 'planos', 'ots', 'calidad'];

    #[Locked]
    public int $orderId;

    #[Url(as: 'tab', except: 'progreso')]
    public string $activeTab = 'progreso';

    public string $selectedBlock = 'all';

    public bool $showBlockForm = false;

    public string $blockReason = '';

    /** @var array<int, string> */
    public array $notesByStep = [];

    /** @var array<int, bool> */
    public array $masterOverrideByStep = [];

    public string $editStatusId = '';

    public string $editCastingLevelId = '';

    public bool $editModelReceived = false;

    public string $editScheduledWeek = '';

    public string $editObservations = '';

    public string $editQuantity = '';

    public string $editUnitWeight = '';

    public function mount(Order $order, ChecklistService $checklist): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $this->orderId = $order->id;
        if (! in_array($this->activeTab, self::ALLOWED_TABS, true)) {
            $this->activeTab = 'progreso';
        }

        $steps = $checklist->ensureForOrder($order);
        foreach ($steps as $step) {
            /** @var ProcessChecklistStep $step */
            if ($step->notas !== null) {
                $this->notesByStep[$step->numero] = $step->notas;
            }
        }

        $this->syncEditableFields($order);
    }

    public function selectTab(string $tab): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (! in_array($tab, self::ALLOWED_TABS, true)) {
            return;
        }
        $this->activeTab = $tab;
        $this->resetErrorBag();
    }

    public function filterBlock(string $blockKey): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $validKeys = array_column(OrderStageMap::BLOCKS, 'key');
        if ($blockKey !== 'all' && ! in_array($blockKey, $validKeys, true)) {
            return;
        }

        $this->selectedBlock = ($this->selectedBlock === $blockKey && $blockKey !== 'all') ? 'all' : $blockKey;
        $this->activeTab = 'progreso';
    }

    public function applyBlock(OrderBlockService $blocks): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);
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
        abort_unless($user && $user->activo, 403);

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
        abort_unless($user && $user->activo, 403);

        $order = Order::query()->findOrFail($this->orderId);
        $steps = $checklist->ensureForOrder($order);
        $action = $stageMap->build($order, $steps, $user)['next_action'];

        if (! $action['can_execute']) {
            $this->dispatch('toast', type: 'warn', message: $action['disabled_reason'] ?? 'No puedes ejecutar esta acción en este momento.');

            return;
        }

        if ($action['type'] === 'go_quality_tab') {
            $this->selectTab('calidad');

            return;
        }

        try {
            if ($action['type'] === 'release_model_eng') {
                $step4 = $steps->firstWhere('numero', 4);
                if ($step4 && $step4->estado === 'pendiente') {
                    $step4->update([
                        'estado' => 'en_curso',
                        'responsable_id' => $user->id,
                        'notas' => 'Turnado a 1ª validación de Ingeniería desde Progreso',
                    ]);
                }
                $engChecks = array_fill_keys(array_keys(QualityGateService::REQUIRED_ENGINEERING_CHECKS), true);
                $quality->releaseModelByEngineering($order->id, $user, '1ª validación aprobada desde Progreso del pedido', $engChecks);
            } elseif ($action['type'] === 'release_model_g1') {
                $step4 = $steps->firstWhere('numero', 4);
                if ($step4 && $step4->estado === 'pendiente') {
                    $checklist->updateStep($order->id, 4, 'en_curso', $user, 'Turnado a Calidad desde Progreso');
                }
                $defaultChecks = array_fill_keys(array_keys(QualityGateService::REQUIRED_MODEL_CHECKS), true);
                $quality->releaseModel($order->id, true, $user, 'Modelo liberado desde Progreso del pedido', null, 'CAR', 'fabricacion_interna', null, $defaultChecks);
            } elseif ($action['type'] === 'complete_shipping') {
                $warehouse->completeShipping($order->id, $user);
            } elseif ($action['type'] === 'complete_step' && $action['step_number'] !== null) {
                $num = (int) $action['step_number'];
                $checklist->updateStep($order->id, $num, 'completado', $user, $this->notesByStep[$num] ?? null);
            }
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'warn', message: $e->validator->errors()->first());

            return;
        }

        $this->syncEditableFields($order->refresh());
        $dest = $action['destination'] ? "pasó a {$action['destination']}" : 'se actualizó correctamente';
        $this->dispatch('order-360-updated');
        $this->dispatch('checklist-updated');
        $this->dispatch('toast', type: 'success', message: "Listo. El pedido {$order->codigo} {$dest}.");
    }

    public function setStepStatus(int $stepNumber, string $status, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        try {
            $step = $service->updateStep(
                $this->orderId,
                $stepNumber,
                $status,
                $user,
                $this->notesByStep[$stepNumber] ?? null,
                $user->isMaster() && ! empty($this->masterOverrideByStep[$stepNumber]),
            );
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'warn', message: $e->validator->errors()->first());

            return;
        }

        unset($this->masterOverrideByStep[$stepNumber]);

        $this->syncEditableFields(Order::query()->findOrFail($this->orderId));
        $this->dispatch('order-360-updated');
        $this->dispatch('checklist-updated');
        $statusLabel = match ($status) {
            'completado' => 'completada',
            'en_curso' => 'marcada en curso',
            'omitido' => 'omitida',
            default => 'marcada como pendiente',
        };
        $this->dispatch('toast', type: 'success', message: "Etapa «{$step->nombre}» {$statusLabel}.");
    }

    public function saveStepNote(int $stepNumber, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        try {
            $service->updateStepNote($this->orderId, $stepNumber, $this->notesByStep[$stepNumber] ?? null, $user);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'warn', message: $e->validator->errors()->first());

            return;
        }

        $this->dispatch('order-360-updated');
        $this->dispatch('checklist-updated');
        $this->dispatch('toast', type: 'success', message: "Nota de etapa {$stepNumber} guardada.");
    }

    public function decideMachining(bool $requiresMachining, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $order = $service->confirmMachining($this->orderId, $requiresMachining, $user);
        $this->syncEditableFields($order);
        $this->dispatch('order-360-updated');
        $this->dispatch('checklist-updated');
        $this->dispatch('toast', type: 'success', message: $requiresMachining
            ? "Pedido {$order->codigo} enviado a bandeja de Maquinados."
            : "Maquinado omitido para {$order->codigo}.");
    }

    public function saveOrderDetails(OrderProgressService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo && $user->canManage(), 403);
        $this->resetErrorBag();

        try {
            $updated = $service->updateDetails($this->orderId, [
                'estado_proceso_id' => $this->editStatusId,
                'nivel_fundicion_id' => $this->editCastingLevelId !== '' ? $this->editCastingLevelId : null,
                'modelo_recibido' => $this->editModelReceived,
                'fecha_semana' => $this->editScheduledWeek !== '' ? $this->editScheduledWeek : null,
                'observaciones' => $this->editObservations,
                'cantidad' => $this->editQuantity !== '' ? $this->editQuantity : null,
                'peso_unitario_kg' => $this->editUnitWeight !== '' ? $this->editUnitWeight : null,
            ], $user);
        } catch (ValidationException $e) {
            $map = [
                'estado_proceso_id' => 'editStatusId',
                'nivel_fundicion_id' => 'editCastingLevelId',
                'modelo_recibido' => 'editModelReceived',
                'fecha_semana' => 'editScheduledWeek',
                'observaciones' => 'editObservations',
                'cantidad' => 'editQuantity',
                'peso_unitario_kg' => 'editUnitWeight',
            ];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }
            $this->dispatch('toast', type: 'warn', message: $e->validator->errors()->first());

            return;
        }

        $this->syncEditableFields($updated);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: "Datos del pedido {$updated->codigo} actualizados.");
    }

    #[On('order-360-updated')]
    #[On('checklist-updated')]
    public function refreshOrder(): void {}

    public function render(OrderDrawerQuery $query): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $loadedTabs = ['resumen' => true, $this->activeTab => true];
        $data = $query->build($this->orderId, $loadedTabs, $user);

        /** @var Order $order */
        $order = $data['order'];

        $data['statuses'] = ProcessStatus::query()->orderBy('posicion')->pluck('nombre', 'id')->all();
        $data['castingLevels'] = CastingLevel::dropdownOptions();
        $data['selectedCastingLevel'] = is_numeric($this->editCastingLevelId)
            ? CastingLevel::query()->find((int) $this->editCastingLevelId)
            : null;
        $data['totalLevelCharacteristics'] = count(CastingLevel::availableCharacteristics());
        $data['hasWorkOrders'] = $order->workOrders()->exists();

        /** @var View $view */
        $view = view('livewire.orders.order-progress', $data);
        $view->macroCall('title', ["Progreso · {$order->codigo}"]);

        return $view;
    }

    private function syncEditableFields(Order $order): void
    {
        $this->editStatusId = (string) $order->estado_proceso_id;
        $this->editCastingLevelId = $order->nivel_fundicion_id ? (string) $order->nivel_fundicion_id : '';
        $this->editModelReceived = (bool) $order->modelo_recibido;
        $this->editScheduledWeek = $order->inicio_programacion?->format('Y-m-d') ?? '';
        $this->editObservations = (string) ($order->observaciones ?? '');
        $this->editQuantity = (string) $order->cantidad;
        $this->editUnitWeight = (string) $order->peso_unitario_kg;
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

