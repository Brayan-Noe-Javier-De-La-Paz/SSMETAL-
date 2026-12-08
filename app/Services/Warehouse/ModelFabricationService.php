<?php

namespace App\Services\Warehouse;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\CarService;
use Illuminate\Support\Facades\DB;

/**
 * Controla el cierre de fabricación de modelo y la atención de CARs antes de enviar a Calidad.
 */
class ModelFabricationService
{
    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly CarService $cars,
    ) {}

    public function finishFabrication(
        int $orderId,
        ?int $warehouseModelId,
        ?string $carSolution,
        User $user,
        ?string $notes = null,
    ): Order {
        abort_unless($user->canFabricateModel(), 403);

        return DB::transaction(function () use ($orderId, $warehouseModelId, $carSolution, $user, $notes): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $this->checklist->ensureForOrder($order);

            $attendedCar = $this->cars->markAttended($order, $carSolution, $user);

            if ($warehouseModelId !== null) {
                $model = WarehouseModel::query()->findOrFail($warehouseModelId);
                $order->update(['modelo_almacen_id' => $model->id]);
            }

            $order->update([
                'modelo_estado' => 'acreditado',
                'modelo_origen' => $order->modelo_origen ?: 'fabricacion_interna',
                'modelo_acreditado_en' => now(),
            ]);

            $trimmedNotes = trim((string) $notes);
            $fabNote = $attendedCar
                ? "CAR {$attendedCar->codigo} corregido: {$attendedCar->solucion_aplicada}"
                : ($trimmedNotes !== '' ? $trimmedNotes : 'Modelo fabricado y enviado a liberación de Calidad');

            $this->checklist->updateStep($order->id, 2, 'completado', $user, $fabNote);

            if ($order->modelo_almacen_id) {
                ProcessChecklistStep::query()
                    ->where('pedido_id', $order->id)
                    ->where('numero', 3)
                    ->update([
                        'estado' => 'completado',
                        'responsable_id' => $user->id,
                        'completado_en' => now(),
                        'notas' => 'Modelo fabricado e identificado en Almacén',
                    ]);
            } else {
                ProcessChecklistStep::query()
                    ->where('pedido_id', $order->id)
                    ->where('numero', 3)
                    ->update([
                        'estado' => 'omitido',
                        'responsable_id' => $user->id,
                        'notas' => 'Enviado directo a Calidad tras fabricación',
                    ]);
            }

            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 4)
                ->update([
                    'estado' => 'en_curso',
                    'responsable_id' => $user->id,
                    'completado_en' => null,
                    'notas' => $attendedCar
                        ? "Reenvío tras CAR {$attendedCar->codigo}: {$attendedCar->solucion_aplicada}"
                        : 'Pendiente de liberación por Calidad',
                ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'modelo.fabricacion_enviada_calidad',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'codigo' => $order->codigo,
                    'modelo_almacen_id' => $order->modelo_almacen_id,
                    'car' => $attendedCar?->codigo,
                ],
            ]);

            return $order->refresh();
        }, 3);
    }
}

