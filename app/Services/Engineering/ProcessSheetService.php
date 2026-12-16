<?php

namespace App\Services\Engineering;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Services\Floor\ChecklistService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Captura y aprobación de la Hoja de Proceso en Ingeniería (Etapa 5), una vez liberado el modelo por Calidad.
 */
class ProcessSheetService
{
    public function __construct(private readonly ChecklistService $checklist) {}

    /** @param array<string, mixed> $payload */
    public function save(
        int $orderId,
        array $payload,
        User $user,
        bool $approve = true,
        bool $masterOverride = false,
    ): Order {
        abort_unless($user->canValidateEngineering(), 403);

        $data = Validator::make($payload, [
            'alimentacion' => ['nullable', 'string', 'max:500'],
            'camisa' => ['nullable', 'string', 'max:500'],
            'simulacion' => ['nullable', 'string', 'max:500'],
            'metodo_moldeo' => ['nullable', 'string', 'max:250'],
            'temperatura_vaciado' => ['nullable', 'string', 'max:120'],
            'notas_proceso' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        $normalized = array_map(
            static fn ($v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null,
            $data,
        );

        return DB::transaction(function () use ($orderId, $normalized, $user, $approve, $masterOverride): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $steps = $this->checklist->ensureForOrder($order);
            $canMasterBypass = $user->isMaster() && $masterOverride;

            /** @var ProcessChecklistStep|null $gateStep */
            $gateStep = $steps->firstWhere('numero', 4);
            $gateCompleted = ($gateStep?->estado ?? 'pendiente') === 'completado';

            if (! $gateCompleted && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    $user->isMaster() ? 'master_override' : 'hoja_proceso' => $user->isMaster()
                        ? 'La liberación de Calidad aún está pendiente. Marca el check obligatorio de validación Master para autorizar esta Hoja de Proceso.'
                        : 'No puedes validar ni modificar la Hoja de Proceso hasta que Control de calidad complete la liberación del modelo.',
                ]);
            }

            if ($approve) {
                $hasData = count(array_filter($normalized)) > 0;
                $hasAttachments = Attachment::query()
                    ->where('entidad_tipo', Order::class)
                    ->where('entidad_id', $order->id)
                    ->exists();

                if (! $hasData && ! $hasAttachments) {
                    throw ValidationException::withMessages([
                        'hoja_proceso' => 'Captura al menos un parámetro técnico o adjunta un plano antes de aprobar la Hoja de Proceso.',
                    ]);
                }
            }

            $updates = ['hoja_proceso_datos' => $normalized];
            if ($approve) {
                $updates['hoja_proceso_generada_en'] = now();
            }
            $order->update($updates);

            if ($approve) {
                $summary = $normalized['notas_proceso']
                    ?? $normalized['alimentacion']
                    ?? ($canMasterBypass ? 'Hoja de proceso autorizada con check Master' : 'Hoja de proceso aprobada por Ingeniería');
                $this->checklist->updateStep($order->id, 5, 'completado', $user, $summary, $canMasterBypass);
            } else {
                /** @var ProcessChecklistStep|null $sheetStep */
                $sheetStep = $steps->firstWhere('numero', 5);
                if (($sheetStep?->estado ?? 'pendiente') === 'pendiente') {
                    $this->checklist->updateStep($order->id, 5, 'en_curso', $user, $normalized['notas_proceso'] ?? 'Borrador de Hoja de Proceso guardado');
                }
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => $approve ? 'ingenieria.hoja_proceso_aprobada' : 'ingenieria.hoja_proceso_guardada',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['codigo' => $order->codigo, 'aprobada' => $approve],
            ]);

            return $order->refresh();
        }, 3);
    }
}

