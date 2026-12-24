<?php

namespace App\Services\Reports;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Models\ValidationForm;

/**
 * Recolecta las firmas digitales (PNG base64 transparente) de los responsables de cada etapa
 * del flujo de un pedido (Ventas -> Modelos -> Ingeniería -> Calidad) para incrustarlas en PDFs.
 */
final class OrderSignatureResolver
{
    /**
     * @return array{
     *     ventas: array{name: ?string, signature: ?string},
     *     modelos: array{name: ?string, signature: ?string},
     *     ingenieria: array{name: ?string, signature: ?string},
     *     calidad: array{name: ?string, signature: ?string}
     * }
     */
    public function resolveForOrder(Order $order, ?User $currentActor = null, ?string $currentStage = null): array
    {
        $steps = ProcessChecklistStep::query()
            ->with('responsible')
            ->where('pedido_id', $order->id)
            ->whereIn('numero', [1, 2, 4])
            ->get()
            ->keyBy('numero');

        // 1. Ventas: responsable de etapa 1 o creador en bitácora
        $salesUser = $steps->get(1)?->responsible;
        if (! $salesUser) {
            $salesLog = AuditLog::query()
                ->with('user')
                ->where('entidad', 'pedidos')
                ->where('entidad_id', $order->id)
                ->whereIn('accion', ['pedido.creado_flujo', 'pedido.creado'])
                ->oldest('id')
                ->first();
            $salesUser = $salesLog?->user;
        }

        // 2. Modelos: responsable de etapa 2 o acreditador de dibujo
        $modelsUser = $steps->get(2)?->responsible;
        if (! $modelsUser && $order->dibujo_acreditado_por) {
            $modelsUser = User::query()->find($order->dibujo_acreditado_por);
        }

        // 3. Ingeniería: liberador de Ingeniería o creador de F-ING-RDM
        $engUser = $order->engineeringModelReleasedBy;
        if (! $engUser && $order->modelo_ingenieria_liberado_por) {
            $engUser = User::query()->find($order->modelo_ingenieria_liberado_por);
        }
        if (! $engUser) {
            $ingForm = ValidationForm::query()
                ->with('creator')
                ->where('pedido_id', $order->id)
                ->where('tipo_formato', ValidationForm::TYPE_ING_RDM)
                ->where('estatus', '!=', 'revertido')
                ->latest('id')
                ->first();
            $engUser = $ingForm?->creator;
        }

        // 4. Calidad: responsable de etapa 4 (si completada) o creador de F-CCL-RDM
        $qualityUser = $steps->get(4)?->estado === 'completado' ? $steps->get(4)?->responsible : null;
        if (! $qualityUser) {
            $cclForm = ValidationForm::query()
                ->with('creator')
                ->where('pedido_id', $order->id)
                ->where('tipo_formato', ValidationForm::TYPE_CCL_RDM)
                ->where('estatus', '!=', 'revertido')
                ->latest('id')
                ->first();
            $qualityUser = $cclForm?->creator;
        }

        if ($currentActor && $currentStage === 'ingenieria') {
            $engUser = $currentActor;
        } elseif ($currentActor && $currentStage === 'calidad') {
            $qualityUser = $currentActor;
        } elseif ($currentActor && $currentStage === 'modelos') {
            $modelsUser = $currentActor;
        } elseif ($currentActor && $currentStage === 'ventas') {
            $salesUser = $currentActor;
        }

        return [
            'ventas' => $this->pack($salesUser),
            'modelos' => $this->pack($modelsUser),
            'ingenieria' => $this->pack($engUser),
            'calidad' => $this->pack($qualityUser),
        ];
    }

    /** @return array{name: ?string, signature: ?string} */
    private function pack(?User $user): array
    {
        if (! $user) {
            return ['name' => null, 'signature' => null];
        }

        return [
            'name' => $user->nombre,
            'signature' => $user->signatureDataUri(),
        ];
    }
}

