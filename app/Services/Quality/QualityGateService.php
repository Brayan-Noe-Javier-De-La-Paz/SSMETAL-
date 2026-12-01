<?php

namespace App\Services\Quality;

use App\Models\AuditLog;
use App\Models\Order;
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
    public function __construct(private readonly ChecklistService $checklist) {}

    /** Compuerta 1: liberación o rechazo técnico del modelo antes/durante producción. */
    public function releaseModel(int $orderId, bool $approved, User $user, ?string $notes = null): Order
    {
        abort_unless($user->canInspect(), 403);

        $trimmedNotes = trim((string) $notes);
        if (! $approved && $trimmedNotes === '') {
            throw ValidationException::withMessages([
                'notas' => 'Indica el motivo técnico del rechazo del modelo.',
            ]);
        }

        return DB::transaction(function () use ($orderId, $approved, $user, $trimmedNotes): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            if ($approved) {
                $order->update(['modelo_recibido' => true]);
            }

            $this->checklist->updateStep(
                $order->id,
                5,
                $approved ? 'completado' : 'pendiente',
                $user,
                $trimmedNotes !== '' ? $trimmedNotes : ($approved ? 'Modelo liberado por Calidad' : 'Modelo rechazado'),
            );

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => $approved ? 'calidad.modelo_liberado' : 'calidad.modelo_rechazado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['codigo' => $order->codigo, 'notas' => $trimmedNotes],
            ]);

            return $order->refresh();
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
}
