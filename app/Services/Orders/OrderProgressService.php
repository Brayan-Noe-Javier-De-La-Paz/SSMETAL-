<?php

namespace App\Services\Orders;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Actualiza datos editables de un pedido desde la vista de Progreso con bloqueo transaccional y auditoría.
 */
class OrderProgressService
{
    /** @param array<string, mixed> $payload */
    public function updateDetails(int $orderId, array $payload, User $user): Order
    {
        abort_unless($user->activo && $user->canManage(), 403);

        $data = Validator::make($payload, [
            'estado_proceso_id' => ['required', 'integer', 'exists:estados_proceso,id'],
            'nivel_fundicion_id' => ['nullable', 'integer', 'exists:niveles_fundicion,id'],
            'modelo_recibido' => ['required', 'boolean'],
            'fecha_semana' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'peso_unitario_kg' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ], [
            'estado_proceso_id.required' => 'Selecciona un estado de proceso.',
            'cantidad.min' => 'La cantidad debe ser al menos 1 pieza.',
            'peso_unitario_kg.min' => 'El peso unitario no puede ser negativo.',
        ])->validate();

        return DB::transaction(function () use ($orderId, $data, $user): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $hasWorkOrders = $order->workOrders()->exists();

            $qty = isset($data['cantidad']) ? (int) $data['cantidad'] : (int) $order->cantidad;
            $unitKg = isset($data['peso_unitario_kg']) ? (float) $data['peso_unitario_kg'] : (float) $order->peso_unitario_kg;

            if ($hasWorkOrders) {
                if ($qty !== (int) $order->cantidad || round($unitKg, 3) !== round((float) $order->peso_unitario_kg, 3)) {
                    throw ValidationException::withMessages([
                        'cantidad' => 'Un pedido con OTs conserva su cantidad y peso unitario. Puedes cambiar programación, estado, nivel y observaciones.',
                    ]);
                }
            } elseif ($order->tipo_pedido === 'fundicion' && $unitKg <= 0) {
                throw ValidationException::withMessages([
                    'peso_unitario_kg' => 'En pedidos de fundición el peso unitario debe ser mayor a 0.',
                ]);
            } elseif (($qty * $unitKg) > 99999999999.999) {
                throw ValidationException::withMessages([
                    'cantidad' => 'El peso total del pedido excede el máximo permitido.',
                ]);
            }

            $schedule = $this->isoWeekFields($data['fecha_semana'] ?? null);
            $newStart = $schedule['inicio_programacion'];
            $oldStart = $order->inicio_programacion?->toDateString();

            if ($newStart !== null && $newStart !== $oldStart && $order->tipo_pedido === 'fundicion' && ! $order->hasCompletedProcessSheet()) {
                throw ValidationException::withMessages([
                    'fecha_semana' => 'No se puede planear este pedido hasta que Ingeniería complete la Hoja de Proceso.',
                ]);
            }

            $notes = isset($data['observaciones']) ? trim((string) $data['observaciones']) : '';

            $updates = [
                'estado_proceso_id' => (int) $data['estado_proceso_id'],
                'nivel_fundicion_id' => $order->tipo_pedido === 'modelo'
                    ? null
                    : ($data['nivel_fundicion_id'] ? (int) $data['nivel_fundicion_id'] : null),
                'modelo_recibido' => $order->tipo_pedido === 'fundicion'
                    ? (bool) $data['modelo_recibido']
                    : $order->modelo_recibido,
                'observaciones' => $notes !== '' ? $notes : null,
            ] + $schedule;

            if (! $hasWorkOrders) {
                $updates['cantidad'] = $qty;
                $updates['cantidad_pendiente'] = $qty;
                $updates['peso_unitario_kg'] = $unitKg;
                $updates['peso_por_fundir_kg'] = round($qty * $unitKg, 3);
            }

            $order->update($updates);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.actualizado_progreso',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'codigo' => $order->codigo,
                    'estado_proceso_id' => $order->estado_proceso_id,
                    'semana_programacion' => $order->semana_programacion,
                    'modelo_recibido' => $order->modelo_recibido,
                ],
            ]);

            return $order->refresh();
        }, 3);
    }

    /** @return array{anio_programacion: int|null, semana_programacion: int|null, inicio_programacion: string|null, fin_programacion: string|null} */
    private function isoWeekFields(?string $anyDate): array
    {
        if ($anyDate === null || trim($anyDate) === '') {
            return [
                'anio_programacion' => null,
                'semana_programacion' => null,
                'inicio_programacion' => null,
                'fin_programacion' => null,
            ];
        }

        $start = CarbonImmutable::parse($anyDate)->startOfWeek();

        return [
            'anio_programacion' => $start->isoWeekYear(),
            'semana_programacion' => $start->isoWeek(),
            'inicio_programacion' => $start->toDateString(),
            'fin_programacion' => $start->endOfWeek()->toDateString(),
        ];
    }
}

