<?php

namespace App\Livewire\Production;

use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Services\Floor\ChecklistService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class OrderChecklistDrawer extends Component
{
    public int $orderId;

    /** @var array<int, string> */
    public array $notesByStep = [];

    /** @var array<int, bool> */
    public array $masterOverrideByStep = [];

    public function mount(int $orderId, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $this->orderId = $orderId;
        $order = Order::query()->findOrFail($orderId);
        $steps = $service->ensureForOrder($order);

        foreach ($steps as $step) {
            /** @var ProcessChecklistStep $step */
            if ($step->notas !== null) {
                $this->notesByStep[$step->numero] = $step->notas;
            }
        }
    }

    public function close(): void
    {
        $this->dispatch('close-checklist-drawer');
    }

    public function setStepStatus(int $stepNumber, string $status, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);
        $this->resetErrorBag();

        try {
            $service->updateStep(
                $this->orderId,
                $stepNumber,
                $status,
                $user,
                $this->notesByStep[$stepNumber] ?? null,
                $user->isMaster() && ! empty($this->masterOverrideByStep[$stepNumber]),
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        unset($this->masterOverrideByStep[$stepNumber]);

        $this->dispatch('checklist-updated');
        $this->dispatch('toast', type: 'success', message: "Etapa {$stepNumber} actualizada.");
    }

    public function decideMachining(bool $requiresMachining, ChecklistService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && ($user->canOperate() || $user->canMachine() || $user->canManage()), 403);

        $service->confirmMachining($this->orderId, $requiresMachining, $user);

        $this->dispatch('checklist-updated');
        $this->dispatch('toast', type: 'success', message: $requiresMachining
            ? 'Pedido enviado a bandeja de Maquinados.'
            : 'Etapa de Maquinado marcada como omitida.');
    }

    public function render(ChecklistService $service): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $order = Order::query()
            ->with(['purchaseOrder.company:id,codigo', 'purchaseOrder.client:id,nombre', 'product:id,nombre', 'processStatus:id,nombre'])
            ->findOrFail($this->orderId);

        $steps = $service->ensureForOrder($order);

        $canUpdateByStep = [];
        $blockedReasonByStep = [];
        foreach ($steps as $step) {
            /** @var ProcessChecklistStep $step */
            $canUpdateByStep[$step->numero] = $service->canUserUpdateArea($user, $step->area);
            $prevPending = $service->firstPendingPreviousStep($order, $steps, (int) $step->numero);
            $blockedReasonByStep[$step->numero] = $prevPending
                ? "Etapa previa #{$prevPending->numero} «{$prevPending->nombre}» pendiente"
                : ((int) $step->numero === 4 && ! $order->hasEngineeringModelRelease()
                    ? '1ª Validación de Ingeniería pendiente'
                    : null);
        }

        return view('livewire.production.order-checklist-drawer', [
            'order' => $order,
            'steps' => $steps,
            'areaLabels' => ChecklistService::AREA_LABELS,
            'canUpdateByStep' => $canUpdateByStep,
            'blockedReasonByStep' => $blockedReasonByStep,
            'isMaster' => $user->isMaster(),
            'canDecideMachining' => $user->canOperate() || $user->canMachine() || $user->canManage(),
        ]);
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
