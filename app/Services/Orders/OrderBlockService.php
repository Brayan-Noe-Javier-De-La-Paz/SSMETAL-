<?php

namespace App\Services\Orders;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Registra o libera un motivo manual de detención sobre un pedido con trazabilidad en bitácora.
 */
class OrderBlockService
{
    /** @var array<int, string> */
    public const PRESET_REASONS = [
        'Falta plano',
        'Esperando material',
        'Retrabajo',
        'En espera de cliente',
        'Falta modelo',
    ];

    public function canToggleBlock(User $user): bool
    {
        return $user->activo && (
            $user->canManage()
            || $user->canOperate()
            || $user->canManageWarehouse()
            || $user->canValidateEngineering()
            || $user->canInspect()
            || $user->canMachine()
        );
    }

    public function setBlock(int $orderId, string $reason, User $user): Order
    {
        abort_unless($this->canToggleBlock($user), 403);

        $data = Validator::make(
            ['motivo' => trim($reason)],
            ['motivo' => ['required', 'string', 'max:140']],
            ['motivo.required' => 'Indica el motivo por el cual se detiene este pedido.'],
        )->validate();

        return DB::transaction(function () use ($orderId, $data, $user): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $order->update([
                'bloqueo_motivo' => $data['motivo'],
                'bloqueo_desde' => now(),
            ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.bloqueado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['codigo' => $order->codigo, 'motivo' => $data['motivo']],
            ]);

            return $order->refresh();
        }, 3);
    }

    public function clearBlock(int $orderId, User $user): Order
    {
        abort_unless($this->canToggleBlock($user), 403);

        return DB::transaction(function () use ($orderId, $user): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $previous = $order->bloqueo_motivo;

            $order->update([
                'bloqueo_motivo' => null,
                'bloqueo_desde' => null,
            ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.bloqueo_liberado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['codigo' => $order->codigo, 'motivo_anterior' => $previous],
            ]);

            return $order->refresh();
        }, 3);
    }
}

