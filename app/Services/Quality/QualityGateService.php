<?php

namespace App\Services\Quality;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\QualityInspection;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Floor\ChecklistService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QualityGateService
{
    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly CarService $cars,
    ) {}

    /**
     * Compuerta 1: liberación o rechazo del modelo. Si rechaza, genera un CAR o SCAR y regresa a Fabricación/Reparación (etapa 2).
     */
    public function releaseModel(
        int $orderId,
        bool $approved,
        User $user,
        ?string $notes = null,
        ?string $requiredAction = null,
        string $carType = 'CAR',
        string $originCategory = 'fabricacion_interna',
        ?string $externalSupplier = null,
    ): Order {
        abort_unless($user->canInspect(), 403);

        $trimmedNotes = trim((string) $notes);
        if (! $approved && $trimmedNotes === '') {
            $kind = strtoupper(trim($carType)) === 'SCAR' ? 'SCAR' : 'CAR';
            throw ValidationException::withMessages([
                'notas' => "Indica el motivo técnico del rechazo del modelo para generar el {$kind}.",
            ]);
        }

        return DB::transaction(function () use (
            $orderId,
            $approved,
            $user,
            $trimmedNotes,
            $requiredAction,
            $carType,
            $originCategory,
            $externalSupplier,
        ): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $steps = $this->checklist->ensureForOrder($order);

            if ($approved) {
                $this->guardSequentialModelRelease($order, $steps);
                $this->cars->closePendingForOrder($order, $user);

                $this->checklist->updateStep(
                    $order->id,
                    4,
                    'completado',
                    $user,
                    $trimmedNotes !== '' ? $trimmedNotes : 'Modelo liberado por Calidad',
                );

                if ($order->isModelOnlyRoute()) {
                    $doneStatusId = ProcessStatus::query()->where('codigo', 'terminado')->value('id');
                    $order->update(array_filter([
                        'modelo_recibido' => true,
                        'modelo_estado' => 'liberado',
                        'cantidad_pendiente' => 0,
                        'peso_por_fundir_kg' => 0,
                        'estado_proceso_id' => $doneStatusId,
                    ], static fn ($v) => $v !== null));

                    ProcessChecklistStep::query()
                        ->where('pedido_id', $order->id)
                        ->whereBetween('numero', [5, 13])
                        ->update([
                            'estado' => 'omitido',
                            'responsable_id' => $user->id,
                            'notas' => 'Ruta corta (Solo Modelo): finalizado al liberar Calidad',
                        ]);
                } else {
                    $order->update([
                        'modelo_recibido' => true,
                        'modelo_estado' => 'liberado',
                    ]);

                    ProcessChecklistStep::query()
                        ->where('pedido_id', $order->id)
                        ->where('numero', 5)
                        ->where('estado', 'pendiente')
                        ->update([
                            'estado' => 'en_curso',
                            'responsable_id' => $user->id,
                            'notas' => 'Habilitado tras liberación de Calidad',
                        ]);

                    $this->closeChildModelSuborder($order, $user);
                }

                AuditLog::create([
                    'usuario_id' => $user->id,
                    'accion' => 'calidad.modelo_liberado',
                    'entidad' => 'pedidos',
                    'entidad_id' => $order->id,
                    'detalles' => [
                        'codigo' => $order->codigo,
                        'notas' => $trimmedNotes,
                        'cierre_ruta_corta' => $order->isModelOnlyRoute(),
                    ],
                ]);

                return $order->refresh()->load('activeCar');
            }

            $car = $this->cars->openForModelRejection(
                $order,
                $trimmedNotes,
                $requiredAction,
                $user,
                $carType,
                $originCategory,
                $externalSupplier,
            );
            $order->update([
                'modelo_recibido' => false,
                'modelo_estado' => 'en_fabricacion',
            ]);

            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 2)
                ->update([
                    'estado' => 'en_curso',
                    'responsable_id' => $user->id,
                    'completado_en' => null,
                    'notas' => "{$car->tipo} {$car->codigo}: {$trimmedNotes}",
                ]);

            $this->checklist->updateStep(
                $order->id,
                4,
                'pendiente',
                $user,
                "{$car->tipo} {$car->codigo} abierto: {$trimmedNotes}",
            );

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'calidad.modelo_rechazado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'codigo' => $order->codigo,
                    'car_codigo' => $car->codigo,
                    'car_tipo' => $car->tipo,
                    'notas' => $trimmedNotes,
                ],
            ]);

            return $order->refresh()->load('activeCar');
        }, 3);
    }

    /**
     * Compuerta 2: inspección química/porosidad sobre OT terminada + liberación final opcional del lote (etapa 12).
     *
     * @param  array<string, mixed>  $payload
     */
    public function inspectAndRelease(
        int $workOrderId,
        array $payload,
        User $user,
        bool $releaseFinalOrder = false,
    ): QualityInspection {
        abort_unless($user->canInspect(), 403);

        $rules = [
            'dictamen' => ['required', Rule::in(['aprobado', 'rechazado'])],
            'porosidad' => ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ];
        foreach (['carbono', 'silicio', 'manganeso', 'fosforo', 'azufre'] as $element) {
            $rules[$element] = ['nullable', 'numeric', 'between:0,100'];
        }

        $data = Validator::make($payload, $rules)->validate();
        $data['porosidad'] = (bool) ($data['porosidad'] ?? false);

        return DB::transaction(function () use ($workOrderId, $data, $user, $releaseFinalOrder): QualityInspection {
            $workOrder = WorkOrder::query()->lockForUpdate()->findOrFail($workOrderId);
            if ($workOrder->estado !== 'terminado') {
                throw ValidationException::withMessages([
                    'inspeccion' => 'La OT debe estar terminada para registrar la inspección final de Calidad.',
                ]);
            }

            $inspection = $workOrder->inspections()->create($data + ['usuario_id' => $user->id]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'calidad.registrada',
                'entidad' => 'inspecciones_calidad',
                'entidad_id' => $inspection->id,
                'detalles' => ['ot' => $workOrder->codigo, 'dictamen' => $data['dictamen']],
            ]);

            if ($releaseFinalOrder) {
                $stepStatus = $data['dictamen'] === 'aprobado' ? 'completado' : 'en_curso';
                $this->checklist->updateStep(
                    $workOrder->pedido_id,
                    12,
                    $stepStatus,
                    $user,
                    $data['observaciones'] ?? ($data['dictamen'] === 'aprobado'
                        ? "Lote liberado con {$workOrder->codigo}"
                        : "Observación de rechazo en {$workOrder->codigo}"),
                );
            }

            return $inspection;
        }, 3);
    }

    /** @param \Illuminate\Support\Collection<int, ProcessChecklistStep> $steps */
    private function guardSequentialModelRelease(Order $order, $steps): void
    {
        if ($order->modelo_estado === 'acreditado' || $order->modelo_estado === 'liberado' || $order->modelo_recibido) {
            return;
        }

        $step2Completed = $steps->firstWhere('numero', 2)?->estado === 'completado';
        if ($order->flujo_entrada === 'sin_modelo' && $step2Completed) {
            return;
        }

        $hasVisualAttachment = Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->where('categoria', 'acreditacion_visual')
            ->exists();

        if ($order->flujo_entrada === 'con_modelo' && $hasVisualAttachment) {
            return;
        }

        throw ValidationException::withMessages([
            'notas' => 'No se puede liberar un modelo que aún no ha sido acreditado con foto ni fabricado.',
        ]);
    }

    private function closeChildModelSuborder(Order $parent, User $user): void
    {
        $child = $parent->childModelOrder()->lockForUpdate()->first();
        if (! $child instanceof Order) {
            return;
        }

        $doneStatusId = ProcessStatus::query()->where('codigo', 'terminado')->value('id');
        $child->update(array_filter([
            'modelo_recibido' => true,
            'modelo_estado' => 'liberado',
            'cantidad_pendiente' => 0,
            'peso_por_fundir_kg' => 0,
            'estado_proceso_id' => $doneStatusId,
        ], static fn ($v) => $v !== null));

        $this->checklist->ensureForOrder($child);
        ProcessChecklistStep::query()
            ->where('pedido_id', $child->id)
            ->whereIn('numero', [2, 3, 4])
            ->update([
                'estado' => 'completado',
                'responsable_id' => $user->id,
                'completado_en' => now(),
                'notas' => "Cerrado junto con liberación de {$parent->codigo}",
            ]);
    }
}
