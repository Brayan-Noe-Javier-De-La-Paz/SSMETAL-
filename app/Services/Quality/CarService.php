<?php

namespace App\Services\Quality;

use App\Models\AuditLog;
use App\Models\CarRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\DocumentCode;
use Illuminate\Validation\ValidationException;

/**
 * Gestión del ciclo de vida de solicitudes CAR (Corrective Action Request) en liberación de modelo.
 */
class CarService
{
    public function openForModelRejection(
        Order $order,
        string $reason,
        ?string $requiredAction,
        User $user,
    ): CarRequest {
        $order->loadMissing('purchaseOrder');
        $companyId = (int) $order->purchaseOrder->empresa_id;
        $cycle = CarRequest::query()->where('pedido_id', $order->id)->count() + 1;
        $code = DocumentCode::next($companyId, 'CAR');

        $car = CarRequest::create([
            'codigo' => $code,
            'pedido_id' => $order->id,
            'numero_ciclo' => $cycle,
            'origen' => 'liberacion_modelo',
            'estado' => 'abierto',
            'motivo' => trim($reason),
            'accion_requerida' => $requiredAction !== null && trim($requiredAction) !== '' ? trim($requiredAction) : null,
            'creado_por' => $user->id,
        ]);

        AuditLog::create([
            'usuario_id' => $user->id,
            'accion' => 'calidad.car_generado',
            'entidad' => 'solicitudes_car',
            'entidad_id' => $car->id,
            'detalles' => [
                'car' => $car->codigo,
                'pedido' => $order->codigo,
                'ciclo' => $cycle,
                'motivo' => $car->motivo,
            ],
        ]);

        return $car;
    }

    public function markAttended(Order $order, ?string $solution, User $user): ?CarRequest
    {
        /** @var CarRequest|null $openCar */
        $openCar = CarRequest::query()
            ->where('pedido_id', $order->id)
            ->where('estado', 'abierto')
            ->lockForUpdate()
            ->latest('id')
            ->first();

        if (! $openCar) {
            return null;
        }

        $trimmed = trim((string) $solution);
        if ($trimmed === '') {
            throw ValidationException::withMessages([
                'solucion_car' => "El pedido tiene el CAR {$openCar->codigo} abierto. Describe la corrección realizada antes de reenviar a Calidad.",
            ]);
        }

        $openCar->update([
            'estado' => 'atendido',
            'solucion_aplicada' => $trimmed,
            'atendido_por' => $user->id,
            'atendido_en' => now(),
        ]);

        AuditLog::create([
            'usuario_id' => $user->id,
            'accion' => 'calidad.car_atendido',
            'entidad' => 'solicitudes_car',
            'entidad_id' => $openCar->id,
            'detalles' => [
                'car' => $openCar->codigo,
                'pedido' => $order->codigo,
                'solucion' => $trimmed,
            ],
        ]);

        return $openCar->refresh();
    }

    public function closePendingForOrder(Order $order, User $user): void
    {
        $pending = CarRequest::query()
            ->where('pedido_id', $order->id)
            ->whereIn('estado', ['abierto', 'atendido'])
            ->lockForUpdate()
            ->get();

        foreach ($pending as $car) {
            /** @var CarRequest $car */
            $car->update([
                'estado' => 'cerrado',
                'cerrado_por' => $user->id,
                'cerrado_en' => now(),
            ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'calidad.car_cerrado',
                'entidad' => 'solicitudes_car',
                'entidad_id' => $car->id,
                'detalles' => ['car' => $car->codigo, 'pedido' => $order->codigo],
            ]);
        }
    }
}

