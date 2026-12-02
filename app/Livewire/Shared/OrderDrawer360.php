<?php

namespace App\Livewire\Shared;

use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Services\Floor\ChecklistService;
use App\Services\Orders\OrderBlockService;
use App\Services\Orders\OrderDrawerQuery;
use App\Services\Orders\OrderStageMap;
use App\Services\Quality\QualityGateService;
use App\Services\Warehouse\ModelWarehouseService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class OrderDrawer360 extends Component
{
    public bool $open = false;

    public ?int $orderId = null;

    public string $activeTab = 'resumen';

    /** @var array<string, bool> */
    public array $loadedTabs = [];

    public bool $showBlockForm = false;

    public string $blockReason = '';

    /** @var array<int, string> */
    public array $notesByStep = [];

    #[On('open-order-360')]
    public function open(int $orderId, string $tab = 'resumen', ?ChecklistService $checklist = null): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $order = Order::query()->findOrFail($orderId);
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

        $this->notesByStep = [];
        foreach ($steps as $step) {
            /** @var ProcessChecklistStep $step */
            if ($step->notas !== null) {
                $this->notesByStep[$step->numero] = $step->notas;
            }
        }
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

        try {
            $step = $service->updateStep($this->orderId, $stepNumber, $status, $user, $this->notesByStep[$stepNumber] ?? null);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'warn', message: $e->validator->errors()->first());

            return;
        }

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

    public function render(OrderDrawerQuery $query): View
    {
        $user = $this->currentUser();
        if (! $this->open || $this->orderId === null || ! $user || ! $user->activo) {
            return view('livewire.shared.order-drawer-360', ['order' => null]);
        }

        return view('livewire.shared.order-drawer-360', $query->build($this->orderId, $this->loadedTabs, $user));
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

