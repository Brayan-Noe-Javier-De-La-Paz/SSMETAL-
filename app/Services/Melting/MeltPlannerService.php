<?php

namespace App\Services\Melting;

use App\Models\AuditLog;
use App\Models\Furnace;
use App\Models\Melt;
use App\Models\MeltItem;
use App\Models\Order;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MeltPlannerService
{
    public function __construct(private readonly MeltCalculator $calculator) {}

    /** @param array<string, mixed> $payload */
    public function schedule(array $payload, User $user): Melt
    {
        abort_unless($user->canOperate(), 403);

        $data = $this->validateSchedulePayload($payload);

        return DB::transaction(function () use ($data, $user): Melt {
            $furnaces = $this->lockAndValidateFurnaces($data['horno_ids'], $data['fecha'], $data['hora_inicio'], $data['hora_fin']);
            $orders = $this->lockAndValidateOrders($data['partidas'], isset($data['material_id']) ? (int) $data['material_id'] : null);

            $calcItems = [];
            $furnaceCapacities = [];
            foreach ($furnaces as $furnace) {
                $furnaceCapacities[] = (float) $furnace->capacidad_kg;
            }
            foreach ($data['partidas'] as $row) {
                /** @var Order $order */
                $order = $orders[(int) $row['pedido_id']];
                $calcItems[] = [
                    'piezas' => (int) $row['piezas_programadas'],
                    'peso_unitario_kg' => (float) $order->peso_unitario_kg,
                    'fecha_moldeo' => $row['fecha_moldeo'] ?? null,
                ];
            }

            $eval = $this->calculator->evaluate($furnaceCapacities, $calcItems, $data['fecha']);
            if ($eval['over_capacity']) {
                throw ValidationException::withMessages([
                    'capacidad' => "La carga ({$eval['assigned_kg']} kg) excede la capacidad combinada de los hornos ({$eval['capacity_total_kg']} kg).",
                ]);
            }

            $reason = trim((string) ($data['motivo_excepcion'] ?? ''));
            if ($eval['requires_confirmation'] && (empty($data['confirmar_excepcion']) || $reason === '')) {
                throw ValidationException::withMessages([
                    'excepcion' => 'Esta fusión requiere confirmar la excepción operativa e indicar el motivo.',
                ]);
            }

            /** @var Order $firstOrder */
            $firstOrder = reset($orders);
            $code = $this->nextMeltCode($data['fecha']);

            $melt = Melt::create([
                'codigo' => $code,
                'material_id' => $firstOrder->material_id,
                'creado_por' => $user->id,
                'fecha' => $data['fecha'],
                'hora_inicio' => $data['hora_inicio'],
                'hora_fin' => $data['hora_fin'],
                'franja' => $data['franja'],
                'estado' => 'programada',
                'capacidad_total_kg' => $eval['capacity_total_kg'],
                'peso_asignado_kg' => $eval['assigned_kg'],
                'alerta_subcarga' => (bool) $eval['underloaded'],
                'motivo_excepcion' => $eval['requires_confirmation'] ? $reason : null,
                'notas' => $data['notas'] ?? null,
            ]);

            $attachPivot = [];
            foreach ($furnaces as $furnace) {
                $attachPivot[$furnace->id] = ['capacidad_kg' => $furnace->capacidad_kg];
            }
            $melt->furnaces()->attach($attachPivot);

            foreach ($data['partidas'] as $row) {
                /** @var Order $order */
                $order = $orders[(int) $row['pedido_id']];
                $pieces = (int) $row['piezas_programadas'];
                $unitKg = (float) $order->peso_unitario_kg;
                $moldingDate = ! empty($row['fecha_moldeo']) ? (string) $row['fecha_moldeo'] : null;
                $sameDay = $moldingDate !== null && $moldingDate === $data['fecha'];
                $activeWoId = WorkOrder::query()
                    ->where('pedido_id', $order->id)
                    ->where('estado', 'en_proceso')
                    ->value('id');

                MeltItem::create([
                    'fusion_id' => $melt->id,
                    'pedido_id' => $order->id,
                    'orden_trabajo_id' => $activeWoId,
                    'piezas_programadas' => $pieces,
                    'peso_unitario_kg' => $unitKg,
                    'peso_total_kg' => round($pieces * $unitKg, 3),
                    'fecha_moldeo' => $moldingDate,
                    'alerta_mismo_dia' => $sameDay,
                    'motivo_mismo_dia' => $sameDay ? $reason : null,
                ]);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'fusion.programada',
                'entidad' => 'fusiones',
                'entidad_id' => $melt->id,
                'detalles' => [
                    'codigo' => $melt->codigo,
                    'fecha' => $data['fecha'],
                    'franja' => $data['franja'],
                    'peso_asignado_kg' => $eval['assigned_kg'],
                    'capacidad_total_kg' => $eval['capacity_total_kg'],
                ],
            ]);

            if ($eval['requires_confirmation']) {
                AuditLog::create([
                    'usuario_id' => $user->id,
                    'accion' => 'fusion.excepcion_confirmada',
                    'entidad' => 'fusiones',
                    'entidad_id' => $melt->id,
                    'detalles' => [
                        'alerta_subcarga' => $eval['underloaded'],
                        'alerta_mismo_dia' => $eval['has_same_day_warning'],
                        'utilizacion_pct' => $eval['utilization_pct'],
                        'motivo' => $reason,
                    ],
                ]);
            }

            return $melt->load(['material', 'furnaces', 'items.order']);
        }, 3);
    }

    public function updateStatus(int $meltId, string $status, User $user, ?string $reason = null): Melt
    {
        abort_unless($user->canOperate(), 403);

        Validator::make(
            ['estado' => $status, 'motivo' => $reason],
            [
                'estado' => ['required', Rule::in(['programada', 'en_proceso', 'completada', 'cancelada'])],
                'motivo' => ['nullable', 'string', 'max:500'],
            ],
        )->validate();

        return DB::transaction(function () use ($meltId, $status, $user, $reason): Melt {
            $melt = Melt::query()->lockForUpdate()->findOrFail($meltId);
            $previous = $melt->estado;

            $updates = ['estado' => $status];
            if ($reason !== null && trim($reason) !== '') {
                $note = trim((string) $melt->notas);
                $updates['notas'] = $note !== '' ? $note.' | '.trim($reason) : trim($reason);
            }

            $melt->update($updates);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'fusion.estado_actualizado',
                'entidad' => 'fusiones',
                'entidad_id' => $melt->id,
                'detalles' => ['anterior' => $previous, 'nuevo' => $status],
            ]);

            return $melt->refresh();
        }, 3);
    }

    /** @return array<string, mixed> */
    private function validateSchedulePayload(array $payload): array
    {
        return Validator::make($payload, [
            'fecha' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'franja' => ['required', Rule::in(['naranja', 'roja'])],
            'material_id' => ['nullable', 'integer', 'exists:materiales,id'],
            'horno_ids' => ['required', 'array', 'min:1'],
            'horno_ids.*' => ['required', 'integer', 'distinct', 'exists:hornos,id'],
            'partidas' => ['required', 'array', 'min:1'],
            'partidas.*.pedido_id' => ['required', 'integer', 'distinct', 'exists:pedidos,id'],
            'partidas.*.piezas_programadas' => ['required', 'integer', 'min:1'],
            'partidas.*.fecha_moldeo' => ['nullable', 'date'],
            'notas' => ['nullable', 'string', 'max:1000'],
            'confirmar_excepcion' => ['nullable', 'boolean'],
            'motivo_excepcion' => ['nullable', 'string', 'max:500'],
        ], [
            'hora_fin.after' => 'La hora de término debe ser posterior a la hora de inicio.',
            'horno_ids.required' => 'Selecciona al menos un horno.',
            'partidas.required' => 'Agrega al menos un pedido a la fusión.',
        ])->validate();
    }

    /**
     * @param  array<int, int|string>  $furnaceIds
     * @return array<int, Furnace>
     */
    private function lockAndValidateFurnaces(array $furnaceIds, string $date, string $start, string $end): array
    {
        $ids = array_map('intval', $furnaceIds);
        $rows = Furnace::query()->whereIn('id', $ids)->lockForUpdate()->get();

        $furnaces = [];
        foreach ($rows as $furnace) {
            /** @var Furnace $furnace */
            if ($furnace->estado === 'mantenimiento') {
                throw ValidationException::withMessages([
                    'horno_ids' => "El horno {$furnace->nombre} está en mantenimiento y no puede programarse.",
                ]);
            }
            $furnaces[$furnace->id] = $furnace;
        }

        $overlap = Melt::query()
            ->whereDate('fecha', $date)
            ->where('estado', '!=', 'cancelada')
            ->where('hora_inicio', '<', $end)
            ->where('hora_fin', '>', $start)
            ->whereHas('furnaces', fn ($q) => $q->whereIn('hornos.id', $ids))
            ->first();

        if ($overlap) {
            throw ValidationException::withMessages([
                'horno_ids' => "Uno de los hornos seleccionados ya está ocupado en ese horario ({$overlap->codigo}: {$overlap->hora_inicio}–{$overlap->hora_fin}).",
            ]);
        }

        return $furnaces;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, Order>
     */
    private function lockAndValidateOrders(array $items, ?int $expectedMaterialId): array
    {
        $orderIds = array_map(fn (array $row): int => (int) $row['pedido_id'], $items);
        $rows = Order::query()->with('material:id,nombre,familia_carga')->whereIn('id', $orderIds)->lockForUpdate()->get();

        $orders = [];
        $materialId = $expectedMaterialId;
        $loadFamily = $expectedMaterialId !== null
            ? ($rows->firstWhere('material_id', $expectedMaterialId)?->material?->familia_carga)
            : null;

        foreach ($rows as $order) {
            /** @var Order $order */
            if ($order->tipo_pedido !== 'fundicion' || (float) $order->peso_por_fundir_kg <= 0 || (int) $order->cantidad_pendiente <= 0) {
                throw ValidationException::withMessages([
                    'partidas' => "El pedido {$order->codigo} no tiene piezas ni peso pendiente por fundir.",
                ]);
            }

            if (! $order->hasCompletedProcessSheet()) {
                throw ValidationException::withMessages([
                    'partidas' => "El pedido {$order->codigo} requiere Hoja de Proceso aprobada antes de planearse.",
                ]);
            }

            $orderFamily = $order->material?->familia_carga;
            if ($loadFamily === null && $orderFamily !== null) {
                $loadFamily = $orderFamily;
            }

            if ($loadFamily !== null && $orderFamily !== null) {
                if ($orderFamily !== $loadFamily) {
                    throw ValidationException::withMessages([
                        'partidas' => 'Planeación separa cargas de Hierro gris y Acero: no se pueden mezclar en una misma fusión.',
                    ]);
                }
            } elseif ($materialId === null) {
                $materialId = (int) $order->material_id;
            } elseif ((int) $order->material_id !== $materialId) {
                throw ValidationException::withMessages([
                    'partidas' => 'Solo se pueden mezclar pedidos del mismo material en una misma fusión.',
                ]);
            }

            $orders[$order->id] = $order;
        }

        $committedByOrder = MeltItem::query()
            ->join('fusiones', 'fusiones.id', '=', 'fusion_partidas.fusion_id')
            ->whereIn('fusion_partidas.pedido_id', $orderIds)
            ->whereIn('fusiones.estado', ['programada', 'en_proceso'])
            ->selectRaw('fusion_partidas.pedido_id, SUM(fusion_partidas.piezas_programadas - fusion_partidas.piezas_vaciadas) as comprometidas')
            ->groupBy('fusion_partidas.pedido_id')
            ->pluck('comprometidas', 'fusion_partidas.pedido_id');

        foreach ($items as $row) {
            $orderId = (int) $row['pedido_id'];
            /** @var Order $order */
            $order = $orders[$orderId];
            $committed = max(0, (int) ($committedByOrder[$orderId] ?? 0));
            $available = max(0, (int) $order->cantidad_pendiente - $committed);

            if ((int) $row['piezas_programadas'] > $available) {
                throw ValidationException::withMessages([
                    'partidas' => "El pedido {$order->codigo} solo tiene {$available} pzas disponibles sin programar.",
                ]);
            }
        }

        return $orders;
    }

    private function nextMeltCode(string $date): string
    {
        $year = CarbonImmutable::parse($date)->year;
        $prefix = "FUS-{$year}-";

        $lastCode = Melt::query()
            ->where('codigo', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('codigo')
            ->value('codigo');

        $nextNumber = $lastCode ? ((int) substr((string) $lastCode, strlen($prefix))) + 1 : 1;

        return sprintf('%s%05d', $prefix, $nextNumber);
    }
}
