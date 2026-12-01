<?php

namespace App\Services\Planning;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\WarehouseModel;
use App\Services\DocumentCode;
use App\Services\Floor\ChecklistService;
use App\Services\Warehouse\ModelWarehouseService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderIntakeService
{
    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly ModelWarehouseService $warehouse,
    ) {}

    /** @param array<string, mixed> $payload */
    public function createPurchaseOrder(array $payload, User $user): PurchaseOrder
    {
        abort_unless($user->canManage(), 403);

        $data = Validator::make($payload, [
            'empresa_id' => ['required', 'integer', 'exists:empresas,id'],
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'numero_interno' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('ordenes_compra', 'numero_interno')
                    ->where(fn ($q) => $q->where('empresa_id', $payload['empresa_id'] ?? null)),
            ],
            'numero_externo' => ['nullable', 'string', 'max:120'],
            'fecha_compra' => ['nullable', 'date'],
            'fecha_compromiso' => ['nullable', 'date', 'after_or_equal:fecha_compra'],
        ], [
            'numero_interno.unique' => 'Ese número de compra interno ya existe para la empresa seleccionada.',
            'fecha_compromiso.after_or_equal' => 'La fecha de compromiso no puede ser anterior a la compra.',
        ])->validate();

        if (empty($data['numero_interno']) && empty($data['numero_externo'])) {
            throw ValidationException::withMessages([
                'numero_interno' => 'Captura al menos el número interno o el externo de compra.',
                'numero_externo' => 'Captura al menos el número interno o el externo de compra.',
            ]);
        }

        return DB::transaction(function () use ($data, $user): PurchaseOrder {
            $po = PurchaseOrder::create($data);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'compra.creada',
                'entidad' => 'ordenes_compra',
                'entidad_id' => $po->id,
                'detalles' => ['interno' => $po->numero_interno, 'externo' => $po->numero_externo],
            ]);

            return $po;
        }, 3);
    }

    /** @param array<string, mixed> $payload */
    public function createOrderWithFlow(array $payload, User $user): Order
    {
        abort_unless($user->canManage(), 403);

        $kind = (string) ($payload['tipo_pedido'] ?? 'fundicion');
        $flow = (string) ($payload['flujo_entrada'] ?? 'con_modelo');

        $data = Validator::make($payload, [
            'orden_compra_id' => ['required', 'integer', 'exists:ordenes_compra,id'],
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'material_id' => ['required', 'integer', 'exists:materiales,id'],
            'nivel_fundicion_id' => ['nullable', 'integer', 'exists:niveles_fundicion,id'],
            'flujo_entrada' => ['required', Rule::in(['con_modelo', 'sin_modelo'])],
            'tipo_pedido' => ['required', Rule::in(['fundicion', 'modelo'])],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'peso_unitario_kg' => $kind === 'modelo'
                ? ['required', 'numeric', 'min:0', 'max:999999999']
                : ['required', 'numeric', 'min:0.001', 'max:999999999'],
            'requiere_maquinado' => ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'fecha_semana' => ['nullable', 'date'],
            'modelo_almacen_id' => ['nullable', 'integer', 'exists:modelos_almacen,id'],
            'nuevo_modelo_codigo' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('modelos_almacen', 'codigo_interno'),
            ],
            'nuevo_modelo_nombre' => ['nullable', 'required_with:nuevo_modelo_codigo', 'string', 'max:180'],
            'nuevo_modelo_zona' => ['nullable', 'string', 'max:60'],
            'nuevo_modelo_estante' => ['nullable', 'string', 'max:40'],
            'nuevo_modelo_repisa' => ['nullable', 'string', 'max:40'],
            'cotizacion_modelo' => ['nullable', 'string', 'max:500'],
            'generar_pedido_modelo' => ['nullable', 'boolean'],
        ], [
            'nuevo_modelo_codigo.unique' => 'Ya existe un modelo en almacén con ese código interno.',
        ])->validate();

        return DB::transaction(function () use ($data, $user, $flow, $kind): Order {
            $po = PurchaseOrder::query()->findOrFail($data['orden_compra_id']);
            $modelId = $data['modelo_almacen_id'] ?? null;

            if ($flow === 'con_modelo' && $modelId === null && ! empty($data['nuevo_modelo_codigo'])) {
                $model = $this->createModelDuringIntake($data, $po, $user);
                $modelId = $model->id;
            }

            $schedule = $this->isoWeekFields($data['fecha_semana'] ?? null);
            $statusCode = $flow === 'sin_modelo' ? 'modelo_pendiente' : 'pendiente';
            $statusId = ProcessStatus::query()->where('codigo', $statusCode)->value('id')
                ?? ProcessStatus::query()->orderBy('posicion')->value('id');

            $qty = (int) $data['cantidad'];
            $unitKg = (float) $data['peso_unitario_kg'];

            $order = Order::create([
                'codigo' => DocumentCode::next($po->empresa_id, $kind === 'modelo' ? 'PM' : 'PF'),
                'orden_compra_id' => $po->id,
                'producto_id' => (int) $data['producto_id'],
                'material_id' => (int) $data['material_id'],
                'nivel_fundicion_id' => $data['nivel_fundicion_id'] ?? null,
                'estado_proceso_id' => $statusId,
                'modelo_almacen_id' => $modelId,
                'flujo_entrada' => $flow,
                'tipo_pedido' => $kind,
                'cantidad' => $qty,
                'cantidad_pendiente' => $qty,
                'peso_unitario_kg' => $unitKg,
                'peso_por_fundir_kg' => round($qty * $unitKg, 3),
                'requiere_maquinado' => (bool) ($data['requiere_maquinado'] ?? false),
                'modelo_recibido' => $flow === 'con_modelo',
                'observaciones' => $data['observaciones'] ?? null,
            ] + $schedule);

            $this->initializeChecklist($order, $flow, $modelId !== null, $user, $data['cotizacion_modelo'] ?? null);

            if ($flow === 'sin_modelo' && $kind === 'fundicion' && ! empty($data['generar_pedido_modelo'])) {
                $this->createSiblingModelOrder($order, $po, $schedule, $user, $data['cotizacion_modelo'] ?? null);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.creado_flujo',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['codigo' => $order->codigo, 'flujo' => $flow, 'modelo_almacen_id' => $modelId],
            ]);

            return $order->load(['purchaseOrder.company', 'purchaseOrder.client', 'product', 'material', 'warehouseModel']);
        }, 3);
    }

    public function assignWeek(int $orderId, ?string $anyDateInWeek, User $user): Order
    {
        abort_unless($user->canManage(), 403);

        return DB::transaction(function () use ($orderId, $anyDateInWeek, $user): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $schedule = $this->isoWeekFields($anyDateInWeek);
            $order->update($schedule);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.programacion_actualizada',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => $schedule,
            ]);

            return $order->refresh();
        }, 3);
    }

    /** @param array<string, mixed> $data */
    private function createModelDuringIntake(array $data, PurchaseOrder $po, User $user): WarehouseModel
    {
        $model = WarehouseModel::create([
            'codigo_interno' => trim((string) $data['nuevo_modelo_codigo']),
            'nombre' => trim((string) $data['nuevo_modelo_nombre']),
            'cliente_id' => $po->cliente_id,
            'producto_id' => (int) $data['producto_id'],
            'propiedad' => 'cliente',
            'estado' => 'en_resguardo',
            'zona' => $data['nuevo_modelo_zona'] ?? null,
            'estante' => $data['nuevo_modelo_estante'] ?? null,
            'repisa' => $data['nuevo_modelo_repisa'] ?? null,
        ]);

        $loc = implode(' / ', array_filter([$model->zona, $model->estante, $model->repisa]));
        $model->movements()->create([
            'usuario_id' => $user->id,
            'tipo' => 'ingreso',
            'ubicacion_nueva' => $loc ?: null,
            'notas' => 'Alta directa desde recepción de pedido con modelo',
        ]);

        return $model;
    }

    private function initializeChecklist(Order $order, string $flow, bool $hasWarehouseModel, User $user, ?string $quote): void
    {
        $this->checklist->ensureForOrder($order);

        if ($flow === 'con_modelo') {
            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->whereIn('numero', [1, 2])
                ->update(['estado' => 'omitido', 'responsable_id' => $user->id]);

            if ($hasWarehouseModel) {
                ProcessChecklistStep::query()
                    ->where('pedido_id', $order->id)
                    ->where('numero', 3)
                    ->update([
                        'estado' => 'completado',
                        'responsable_id' => $user->id,
                        'completado_en' => now(),
                        'notas' => 'Modelo recibido en almacén al alta del pedido',
                    ]);
            }

            return;
        }

        ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->where('numero', 1)
            ->update([
                'estado' => 'en_curso',
                'responsable_id' => $user->id,
                'notas' => $quote ? trim($quote) : 'Cotización y desarrollo de modelo requeridos',
            ]);
    }

    /** @param array<string, mixed> $schedule */
    private function createSiblingModelOrder(Order $parent, PurchaseOrder $po, array $schedule, User $user, ?string $quote): void
    {
        $moldingStatusId = ProcessStatus::query()->where('codigo', 'moldeo')->value('id') ?? $parent->estado_proceso_id;

        $sibling = Order::create([
            'codigo' => DocumentCode::next($po->empresa_id, 'PM'),
            'orden_compra_id' => $po->id,
            'producto_id' => $parent->producto_id,
            'material_id' => $parent->material_id,
            'estado_proceso_id' => $moldingStatusId,
            'flujo_entrada' => 'sin_modelo',
            'tipo_pedido' => 'modelo',
            'cantidad' => 1,
            'cantidad_pendiente' => 1,
            'peso_unitario_kg' => 0,
            'peso_por_fundir_kg' => 0,
            'requiere_maquinado' => false,
            'modelo_recibido' => false,
            'observaciones' => trim("Fabricación de modelo para {$parent->codigo}".($quote ? " · {$quote}" : '')),
        ] + $schedule);

        $this->checklist->ensureForOrder($sibling);
        ProcessChecklistStep::query()
            ->where('pedido_id', $sibling->id)
            ->where('numero', 1)
            ->update(['estado' => 'en_curso', 'responsable_id' => $user->id]);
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
