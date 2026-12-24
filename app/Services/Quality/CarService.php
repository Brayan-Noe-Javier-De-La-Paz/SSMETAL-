<?php

namespace App\Services\Quality;

use App\Models\AuditLog;
use App\Models\CarRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\DocumentCode;
use App\Services\Reports\CarPdfService;
use Illuminate\Validation\ValidationException;

/**
 * Gestión del ciclo de vida de solicitudes CAR y SCAR en liberación de modelo.
 */
class CarService
{
    /** @var list<string> */
    public const CAR_ORIGIN_CATEGORIES = [
        'fabricacion_interna',
        'dano_almacen',
        'dano_cliente',
    ];

    public function openForModelRejection(
        Order $order,
        string $reason,
        ?string $requiredAction,
        User $user,
        string $type = 'CAR',
        string $originCategory = 'fabricacion_interna',
        ?string $externalSupplier = null,
        string $origen = 'liberacion_modelo',
    ): CarRequest {
        $normalizedType = strtoupper(trim($type));
        if (! in_array($normalizedType, ['CAR', 'SCAR'], true)) {
            throw ValidationException::withMessages([
                'tipo_car' => 'El tipo de incidencia debe ser CAR o SCAR.',
            ]);
        }

        $supplier = $externalSupplier !== null && trim($externalSupplier) !== '' ? trim($externalSupplier) : null;
        if ($normalizedType === 'SCAR') {
            $originCategory = 'proveedor_externo';
            if ($supplier === null) {
                throw ValidationException::withMessages([
                    'proveedor_externo' => 'Indica el nombre del proveedor externo para generar un SCAR.',
                ]);
            }
        } else {
            if (! in_array($originCategory, self::CAR_ORIGIN_CATEGORIES, true)) {
                $originCategory = 'fabricacion_interna';
            }
            $supplier = null;
        }

        $order->loadMissing('purchaseOrder');
        $companyId = (int) $order->purchaseOrder->empresa_id;
        $cycle = CarRequest::query()->where('pedido_id', $order->id)->count() + 1;
        $code = DocumentCode::next($companyId, $normalizedType);

        $car = CarRequest::create([
            'codigo' => $code,
            'pedido_id' => $order->id,
            'numero_ciclo' => $cycle,
            'tipo' => $normalizedType,
            'categoria_origen' => $originCategory,
            'proveedor_externo' => $supplier,
            'origen' => $origen,
            'estado' => 'abierto',
            'motivo' => trim($reason),
            'accion_requerida' => $requiredAction !== null && trim($requiredAction) !== '' ? trim($requiredAction) : null,
            'creado_por' => $user->id,
        ]);

        AuditLog::create([
            'usuario_id' => $user->id,
            'accion' => $origen === 'validacion_ingenieria' ? 'ingenieria.car_generado' : 'calidad.car_generado',
            'entidad' => 'solicitudes_car',
            'entidad_id' => $car->id,
            'detalles' => [
                'car' => $car->codigo,
                'tipo' => $normalizedType,
                'origen' => $origen,
                'categoria_origen' => $originCategory,
                'proveedor_externo' => $supplier,
                'pedido' => $order->codigo,
                'ciclo' => $cycle,
                'motivo' => $car->motivo,
            ],
        ]);

        app(CarPdfService::class)->syncGeneratedAttachment($car, $user);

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
            $kind = $openCar->tipo ?: 'CAR';
            throw ValidationException::withMessages([
                'solucion_car' => "El pedido tiene el {$kind} {$openCar->codigo} abierto. Describe la corrección realizada antes de reenviar a Calidad.",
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
                'tipo' => $openCar->tipo,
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
                'detalles' => ['car' => $car->codigo, 'tipo' => $car->tipo, 'pedido' => $order->codigo],
            ]);
        }
    }
}
