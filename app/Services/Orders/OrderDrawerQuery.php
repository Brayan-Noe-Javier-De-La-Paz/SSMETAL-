<?php

namespace App\Services\Orders;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\MeltItem;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\QualityInspection;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Models\WorkOrder;
use App\Services\Floor\ChecklistService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Arma el snapshot de lectura (con carga diferida por pestaña) para el Drawer 360°.
 */
class OrderDrawerQuery
{
    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly OrderStageMap $stageMap,
        private readonly OrderBlockService $blocks,
    ) {}

    /**
     * @param  array<string, bool>  $loadedTabs
     * @return array<string, mixed>
     */
    public function build(int $orderId, array $loadedTabs, User $user): array
    {
        $order = $this->loadOrder($orderId);
        if (! $user->canViewFinancials()) {
            $order->setRawAttributes(array_merge($order->getAttributes(), [
                'tipo_pago' => null,
                'monto_total' => null,
                'monto_anticipo' => null,
                'saldo_pendiente' => null,
                'fecha_proximo_pago' => null,
            ]), true);
        }
        $steps = $this->checklist->ensureForOrder($order);
        $ots = $this->loadOts($order, $loadedTabs);

        return array_merge([
            'order' => $order,
            'steps' => $steps,
            'stageSummary' => $this->stageMap->build($order, $steps, $user),
            'counts' => $this->tabCounts($order),
            'attachments' => $this->loadPlans($order, $loadedTabs),
            'workOrders' => $ots['workOrders'],
            'meltItems' => $ots['meltItems'],
            'inspections' => $this->loadInspections($order, $loadedTabs),
            'lastStepActivity' => $this->lastStepActivity($steps),
            'lastAudit' => $this->lastAudit($order),
            'canUpdateByStep' => $this->stepPermissions($steps, $user),
            'blockedReasonByStep' => $this->stepBlockReasons($order, $steps),
            'areaLabels' => ChecklistService::AREA_LABELS,
            'presetBlockReasons' => OrderBlockService::PRESET_REASONS,
        ], $this->userCapabilities($user));
    }

    private function loadOrder(int $orderId): Order
    {
        return Order::query()
            ->with([
                'purchaseOrder.company:id,codigo,nombre',
                'purchaseOrder.client:id,nombre',
                'product:id,codigo_interno,nombre',
                'material:id,nombre',
                'processStatus:id,codigo,nombre',
                'warehouseModel',
                'carRequests.creator:id,nombre',
                'carRequests.handler:id,nombre',
                'carRequests.closer:id,nombre',
            ])
            ->findOrFail($orderId);
    }

    /** @return array{planos: int, ots: int, calidad: int} */
    private function tabCounts(Order $order): array
    {
        return [
            'planos' => $this->attachmentsQuery($order)->count(),
            'ots' => WorkOrder::query()->where('pedido_id', $order->id)->count()
                + MeltItem::query()->where('pedido_id', $order->id)->count(),
            'calidad' => QualityInspection::query()
                ->whereHas('workOrder', fn ($q) => $q->where('pedido_id', $order->id))
                ->count(),
        ];
    }

    private function attachmentsQuery(Order $order): Builder
    {
        return Attachment::query()->where(function (Builder $q) use ($order): void {
            $q->where(fn (Builder $sub) => $sub->where('entidad_tipo', Order::class)->where('entidad_id', $order->id));
            if ($order->modelo_almacen_id) {
                $q->orWhere(fn (Builder $sub) => $sub->where('entidad_tipo', WarehouseModel::class)->where('entidad_id', $order->modelo_almacen_id));
            }
        });
    }

    /**
     * @param  array<string, bool>  $loadedTabs
     * @return Collection<int, Attachment>
     */
    private function loadPlans(Order $order, array $loadedTabs): Collection
    {
        if (empty($loadedTabs['planos'])) {
            return collect();
        }

        return $this->attachmentsQuery($order)
            ->with('uploader:id,nombre')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<string, bool>  $loadedTabs
     * @return array{workOrders: Collection<int, WorkOrder>, meltItems: Collection<int, MeltItem>}
     */
    private function loadOts(Order $order, array $loadedTabs): array
    {
        if (empty($loadedTabs['ots'])) {
            return ['workOrders' => collect(), 'meltItems' => collect()];
        }

        return [
            'workOrders' => WorkOrder::query()->with('furnace:id,nombre')->where('pedido_id', $order->id)->orderByDesc('id')->get(),
            'meltItems' => MeltItem::query()->with(['melt.furnaces:id,nombre'])->where('pedido_id', $order->id)->orderByDesc('id')->get(),
        ];
    }

    /**
     * @param  array<string, bool>  $loadedTabs
     * @return Collection<int, QualityInspection>
     */
    private function loadInspections(Order $order, array $loadedTabs): Collection
    {
        if (empty($loadedTabs['calidad'])) {
            return collect();
        }

        return QualityInspection::query()
            ->with(['workOrder:id,pedido_id,codigo', 'user:id,nombre'])
            ->whereHas('workOrder', fn ($q) => $q->where('pedido_id', $order->id))
            ->orderByDesc('id')
            ->get();
    }

    /** @param Collection<int, ProcessChecklistStep> $steps */
    private function lastStepActivity(Collection $steps): ?ProcessChecklistStep
    {
        return $steps
            ->filter(fn (ProcessChecklistStep $s): bool => $s->responsable_id !== null)
            ->sortByDesc('actualizado_en')
            ->first();
    }

    private function lastAudit(Order $order): ?AuditLog
    {
        return AuditLog::query()
            ->with('user:id,nombre')
            ->where('entidad', 'pedidos')
            ->where('entidad_id', $order->id)
            ->latest('id')
            ->first();
    }

    /**
     * @param  Collection<int, ProcessChecklistStep>  $steps
     * @return array<int, bool>
     */
    private function stepPermissions(Collection $steps, User $user): array
    {
        $permissions = [];
        foreach ($steps as $step) {
            /** @var ProcessChecklistStep $step */
            $permissions[$step->numero] = $this->checklist->canUserUpdateArea($user, $step->area);
        }

        return $permissions;
    }

    /**
     * @param  Collection<int, ProcessChecklistStep>  $steps
     * @return array<int, string|null>
     */
    private function stepBlockReasons(Order $order, Collection $steps): array
    {
        $reasons = [];
        foreach ($steps as $step) {
            /** @var ProcessChecklistStep $step */
            $prevPending = $this->checklist->firstPendingPreviousStep($order, $steps, (int) $step->numero);
            $reasons[$step->numero] = $prevPending
                ? "Etapa previa #{$prevPending->numero} «{$prevPending->nombre}» pendiente"
                : ((int) $step->numero === 4 && ! $order->hasEngineeringModelRelease()
                    ? '1ª Validación de Ingeniería pendiente'
                    : null);
        }

        return $reasons;
    }

    /** @return array<string, bool> */
    private function userCapabilities(User $user): array
    {
        return [
            'isMaster' => $user->isMaster(),
            'canToggleBlock' => $this->blocks->canToggleBlock($user),
            'canManage' => $user->canManage(),
            'canViewFinancials' => $user->canViewFinancials(),
            'canOperate' => $user->canOperate(),
            'canDecideMachining' => $user->canOperate() || $user->canMachine() || $user->canManage(),
        ];
    }
}

