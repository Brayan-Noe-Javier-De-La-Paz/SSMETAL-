<?php

namespace App\Services\Warehouse;

use App\Models\AuditLog;
use App\Models\ModelMovement;
use App\Models\Order;
use App\Models\ProcessStatus;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\Floor\ChecklistService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ModelWarehouseService
{
    public function __construct(private readonly ChecklistService $checklist) {}

    /** @param array<string, mixed> $payload */
    public function saveModel(array $payload, User $user, ?int $modelId = null): WarehouseModel
    {
        abort_unless($user->canManageWarehouse(), 403);

        $data = Validator::make($payload, [
            'codigo_interno' => [
                'required',
                'string',
                'max:60',
                Rule::unique('modelos_almacen', 'codigo_interno')->ignore($modelId),
            ],
            'nombre' => ['required', 'string', 'max:180'],
            'cliente_id' => ['nullable', 'integer', 'exists:clientes,id'],
            'producto_id' => ['nullable', 'integer', 'exists:productos,id'],
            'propiedad' => ['required', Rule::in(['cliente', 'interno'])],
            'estado' => ['required', Rule::in(['en_resguardo', 'en_ingenieria', 'en_produccion', 'entregado_cliente', 'baja'])],
            'zona' => ['nullable', 'string', 'max:60'],
            'estante' => ['nullable', 'string', 'max:40'],
            'repisa' => ['nullable', 'string', 'max:40'],
            'descripcion_ubicacion' => ['nullable', 'string', 'max:1000'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ], [
            'codigo_interno.unique' => 'Ya existe un modelo registrado con ese código interno.',
        ])->validate();

        return DB::transaction(function () use ($data, $user, $modelId): WarehouseModel {
            $isNew = $modelId === null;
            $model = $isNew
                ? new WarehouseModel
                : WarehouseModel::query()->lockForUpdate()->findOrFail($modelId);

            $prevLocation = $this->formatLocation($model->zona, $model->estante, $model->repisa);

            $model->fill($data)->save();

            $newLocation = $this->formatLocation($model->zona, $model->estante, $model->repisa);

            if ($isNew || $prevLocation !== $newLocation) {
                ModelMovement::create([
                    'modelo_id' => $model->id,
                    'usuario_id' => $user->id,
                    'tipo' => $isNew ? 'ingreso' : 'traslado',
                    'ubicacion_anterior' => $isNew ? null : ($prevLocation ?: null),
                    'ubicacion_nueva' => $newLocation ?: null,
                    'notas' => $data['descripcion_ubicacion'] ?? null,
                ]);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => $isNew ? 'almacen.modelo_creado' : 'almacen.modelo_actualizado',
                'entidad' => 'modelos_almacen',
                'entidad_id' => $model->id,
                'detalles' => ['codigo_interno' => $model->codigo_interno, 'ubicacion' => $newLocation],
            ]);

            return $model->refresh();
        }, 3);
    }

    /** @param array<string, mixed> $payload */
    public function registerMovement(int $modelId, array $payload, User $user): ModelMovement
    {
        abort_unless($user->canManageWarehouse(), 403);

        $data = Validator::make($payload, [
            'tipo' => ['required', Rule::in([
                'ingreso',
                'traslado',
                'prestamo_ingenieria',
                'prestamo_produccion',
                'devolucion',
                'entrega_cliente',
                'baja',
            ])],
            'zona' => ['nullable', 'string', 'max:60'],
            'estante' => ['nullable', 'string', 'max:40'],
            'repisa' => ['nullable', 'string', 'max:40'],
            'descripcion_ubicacion' => ['nullable', 'string', 'max:1000'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($modelId, $data, $user): ModelMovement {
            $model = WarehouseModel::query()->lockForUpdate()->findOrFail($modelId);
            $prevLocation = $this->formatLocation($model->zona, $model->estante, $model->repisa);

            $nextStatus = match ($data['tipo']) {
                'prestamo_ingenieria' => 'en_ingenieria',
                'prestamo_produccion' => 'en_produccion',
                'entrega_cliente' => 'entregado_cliente',
                'baja' => 'baja',
                default => 'en_resguardo',
            };

            $updates = ['estado' => $nextStatus];
            foreach (['zona', 'estante', 'repisa', 'descripcion_ubicacion'] as $field) {
                if (array_key_exists($field, $data) && $data[$field] !== null && trim((string) $data[$field]) !== '') {
                    $updates[$field] = trim((string) $data[$field]);
                }
            }
            $model->update($updates);

            $newLocation = $this->formatLocation($model->zona, $model->estante, $model->repisa);

            $movement = ModelMovement::create([
                'modelo_id' => $model->id,
                'usuario_id' => $user->id,
                'tipo' => $data['tipo'],
                'ubicacion_anterior' => $prevLocation ?: null,
                'ubicacion_nueva' => $newLocation ?: null,
                'notas' => $data['notas'] ?? null,
            ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'almacen.movimiento_registrado',
                'entidad' => 'movimientos_modelos',
                'entidad_id' => $movement->id,
                'detalles' => ['modelo' => $model->codigo_interno, 'tipo' => $data['tipo'], 'estado' => $nextStatus],
            ]);

            return $movement;
        }, 3);
    }

    public function assignModelToOrder(int $orderId, int $warehouseModelId, User $user, ?string $notes = null): Order
    {
        abort_unless($user->canManageWarehouse(), 403);

        return DB::transaction(function () use ($orderId, $warehouseModelId, $user, $notes): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $model = WarehouseModel::query()->findOrFail($warehouseModelId);

            $order->update([
                'modelo_almacen_id' => $model->id,
                'modelo_recibido' => true,
            ]);

            $location = $this->formatLocation($model->zona, $model->estante, $model->repisa);
            $stepNote = trim((string) $notes) !== ''
                ? trim((string) $notes)
                : "Modelo {$model->codigo_interno}".($location !== '' ? " ({$location})" : '').' recibido en Almacén';

            $this->checklist->updateStep($order->id, 3, 'completado', $user, $stepNote);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'almacen.modelo_vinculado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'pedido' => $order->codigo,
                    'modelo' => $model->codigo_interno,
                    'ubicacion' => $location,
                ],
            ]);

            return $order->refresh();
        }, 3);
    }

    public function completeShipping(int $orderId, User $user, ?string $notes = null): Order
    {
        abort_unless($user->canManageWarehouse(), 403);

        return DB::transaction(function () use ($orderId, $user, $notes): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            $this->checklist->updateStep(
                $order->id,
                13,
                'completado',
                $user,
                $notes ?: 'Embarque y entrega registrados por Almacén / Logística',
            );

            $doneStatusId = ProcessStatus::query()->where('codigo', 'terminado')->value('id');
            if ($doneStatusId) {
                $order->update(['estado_proceso_id' => $doneStatusId]);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'logistica.embarque_completado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['codigo' => $order->codigo, 'notas' => $notes],
            ]);

            return $order->refresh();
        }, 3);
    }

    private function formatLocation(?string $zone, ?string $rack, ?string $shelf): string
    {
        return implode(' / ', array_filter([
            $zone ? trim($zone) : null,
            $rack ? trim($rack) : null,
            $shelf ? trim($shelf) : null,
        ]));
    }
}
