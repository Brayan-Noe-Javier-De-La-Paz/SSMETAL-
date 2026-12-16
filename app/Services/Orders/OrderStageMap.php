<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Services\Floor\ChecklistService;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Mapeo de presentación de las 13 etapas reales a 6 bloques visuales y cálculo del siguiente paso lógico.
 */
class OrderStageMap
{
    /** @var array<int, array{key: string, number: int, label: string, stages: array<int, int>, sla_hours: int, area_label: string}> */
    public const BLOCKS = [
        ['key' => 'venta', 'number' => 1, 'label' => 'Venta', 'stages' => [1], 'sla_hours' => 48, 'area_label' => 'Ventas / Comercial'],
        ['key' => 'modelo', 'number' => 2, 'label' => 'Modelo', 'stages' => [2, 3], 'sla_hours' => 72, 'area_label' => 'Fabricación / Almacén'],
        ['key' => 'calidad_g1', 'number' => 3, 'label' => 'Liberación de modelo', 'stages' => [4], 'sla_hours' => 24, 'area_label' => 'Calidad'],
        ['key' => 'hoja_proceso', 'number' => 4, 'label' => 'Hoja proceso', 'stages' => [5], 'sla_hours' => 48, 'area_label' => 'Ingeniería'],
        ['key' => 'fundicion', 'number' => 5, 'label' => 'Fundición', 'stages' => [6, 7, 8, 9, 10, 11], 'sla_hours' => 120, 'area_label' => 'Producción / Piso'],
        ['key' => 'envio', 'number' => 6, 'label' => 'Envío', 'stages' => [12, 13], 'sla_hours' => 48, 'area_label' => 'Calidad y Logística'],
    ];

    public function __construct(private readonly ChecklistService $checklist) {}

    /**
     * @param  Collection<int, ProcessChecklistStep>  $steps
     * @return array<string, mixed>
     */
    public function build(Order $order, Collection $steps, User $user): array
    {
        $stepsByNumber = $steps->keyBy('numero');
        /** @var ProcessChecklistStep|null $currentStep */
        $currentStep = $steps->first(fn (ProcessChecklistStep $s): bool => ! in_array($s->estado, ['completado', 'omitido'], true));

        $openCar = $order->relationLoaded('carRequests')
            ? $order->carRequests->firstWhere('estado', 'abierto')
            : $order->carRequests()->where('estado', 'abierto')->latest('id')->first();

        $carBlock = $openCar
            ? "CAR abierto ({$openCar->codigo}): {$openCar->motivo}"
            : null;
        $modelBlock = ($order->tipo_pedido === 'fundicion' && ! $order->modelo_recibido && ($currentStep?->numero ?? 0) >= 5)
            ? 'Falta liberar el modelo en Calidad / Almacén'
            : null;
        $autoBlock = $carBlock ?? $modelBlock;
        $manualBlock = $order->bloqueo_motivo ? trim($order->bloqueo_motivo) : null;
        $hasBlock = $manualBlock !== null || $autoBlock !== null;

        $currentBlockKey = $currentStep ? $this->blockKeyForStage($currentStep->numero) : null;
        $since = $this->resolveSinceTimestamp($order, $steps, $currentStep);
        $elapsedHours = $since ? max(0, (int) $since->diffInHours(now())) : 0;
        $timeLabel = $this->formatElapsed($elapsedHours);

        $blocks = [];
        foreach (self::BLOCKS as $def) {
            $blockSteps = collect($def['stages'])
                ->map(fn (int $num) => $stepsByNumber->get($num))
                ->filter()
                ->values();

            $doneCount = $blockSteps->whereIn('estado', ['completado', 'omitido'])->count();
            $totalCount = $blockSteps->count();
            $allDone = $totalCount > 0 && $doneCount === $totalCount;
            $isCurrent = $currentBlockKey === $def['key'];

            $status = match (true) {
                $allDone => 'completed',
                $isCurrent && $hasBlock => 'blocked',
                $isCurrent => 'current',
                default => 'pending',
            };

            $ownerLabel = ($isCurrent && $currentStep)
                ? (ChecklistService::AREA_LABELS[$currentStep->area] ?? $def['area_label'])
                : $def['area_label'];

            $blocks[] = [
                'key' => $def['key'],
                'number' => $def['number'],
                'label' => $def['label'],
                'stages' => $def['stages'],
                'status' => $status,
                'done_count' => $doneCount,
                'total_count' => $totalCount,
                'owner_label' => $ownerLabel,
                'time_label' => $isCurrent ? $timeLabel : null,
                'is_overdue_sla' => $isCurrent && ($elapsedHours >= $def['sla_hours']),
            ];
        }

        $currentBlock = collect($blocks)->firstWhere('key', $currentBlockKey);

        return [
            'blocks' => $blocks,
            'current_step' => $currentStep,
            'current_block_key' => $currentBlockKey,
            'current_block' => $currentBlock,
            'manual_block' => $manualBlock,
            'auto_block' => $autoBlock,
            'time_label' => $timeLabel,
            'elapsed_hours' => $elapsedHours,
            'next_action' => $this->resolveNextAction($order, $currentStep, $stepsByNumber, $user, $manualBlock),
        ];
    }

    public function blockKeyForStage(int $stepNumber): string
    {
        foreach (self::BLOCKS as $def) {
            if (in_array($stepNumber, $def['stages'], true)) {
                return $def['key'];
            }
        }

        return 'venta';
    }

    /** @param Collection<int, ProcessChecklistStep> $steps */
    private function resolveSinceTimestamp(Order $order, Collection $steps, ?ProcessChecklistStep $currentStep): ?CarbonInterface
    {
        if ($order->bloqueo_motivo && $order->bloqueo_desde) {
            return $order->bloqueo_desde;
        }

        if ($currentStep && $currentStep->estado === 'en_curso' && $currentStep->actualizado_en) {
            return $currentStep->actualizado_en;
        }

        $lastCompleted = $steps
            ->where('estado', 'completado')
            ->filter(fn (ProcessChecklistStep $s): bool => $s->completado_en !== null)
            ->sortByDesc('numero')
            ->first();

        return $lastCompleted?->completado_en ?? $order->creado_en;
    }

    private function formatElapsed(int $hours): string
    {
        if ($hours < 1) {
            return '< 1h';
        }
        if ($hours < 24) {
            return "{$hours}h";
        }
        $days = intdiv($hours, 24);
        $rem = $hours % 24;

        return $rem > 0 ? "{$days}d {$rem}h" : "{$days}d";
    }

    /**
     * @param  Collection<int, ProcessChecklistStep>  $stepsByNumber
     * @return array{type: string, label: string, can_execute: bool, disabled_reason: ?string, destination: ?string, step_number: ?int}
     */
    private function resolveNextAction(
        Order $order,
        ?ProcessChecklistStep $currentStep,
        Collection $stepsByNumber,
        User $user,
        ?string $manualBlock,
    ): array {
        if ($currentStep === null) {
            return [
                'type' => 'done',
                'label' => 'Pedido completado y entregado',
                'can_execute' => false,
                'disabled_reason' => 'Todas las etapas del pedido ya quedaron cerradas.',
                'destination' => null,
                'step_number' => null,
            ];
        }

        $stepNum = (int) $currentStep->numero;
        $ownerLabel = ChecklistService::AREA_LABELS[$currentStep->area] ?? ucfirst($currentStep->area);
        $destination = $this->nextDestinationName($stepNum, $stepsByNumber);

        $action = match ($stepNum) {
            4 => ! $order->hasEngineeringModelRelease()
                ? [
                    'type' => 'release_model_eng',
                    'label' => 'Validar y enviar a Calidad',
                    'destination' => 'Control de calidad',
                    'can_execute' => $user->canValidateEngineering(),
                    'disabled_reason' => $user->canValidateEngineering() ? null : 'Solo el área de Ingeniería puede realizar la 1ª validación del modelo.',
                    'step_number' => 4,
                ]
                : ($order->isModelOnlyRoute()
                    ? [
                        'type' => 'release_model_g1',
                        'label' => 'Liberar y finalizar pedido',
                        'destination' => 'Fin del flujo',
                        'can_execute' => $user->canInspect(),
                        'disabled_reason' => $user->canInspect() ? null : 'Solo el área de Calidad puede liberar esta etapa.',
                        'step_number' => 4,
                    ]
                    : [
                        'type' => 'release_model_g1',
                        'label' => 'Liberar y enviar a Ingeniería',
                        'destination' => 'Hoja de proceso',
                        'can_execute' => $user->canInspect(),
                        'disabled_reason' => $user->canInspect() ? null : 'Solo el área de Calidad puede liberar esta etapa.',
                        'step_number' => 4,
                    ]),
            5 => [
                'type' => 'complete_step',
                'label' => 'Aprobar y enviar a Producción',
                'destination' => 'Fundición',
                'can_execute' => $user->canValidateEngineering(),
                'disabled_reason' => $user->canValidateEngineering() ? null : 'Solo Ingeniería puede aprobar la Hoja de proceso.',
                'step_number' => 5,
            ],
            12 => [
                'type' => 'go_quality_tab',
                'label' => 'Registrar inspección final',
                'destination' => 'Envío',
                'can_execute' => $user->canInspect(),
                'disabled_reason' => $user->canInspect() ? null : 'Solo el área de Calidad puede realizar la inspección final.',
                'step_number' => 12,
            ],
            13 => [
                'type' => 'complete_shipping',
                'label' => 'Confirmar embarque y cerrar pedido',
                'destination' => 'Entregado',
                'can_execute' => $user->canManageWarehouse(),
                'disabled_reason' => $user->canManageWarehouse() ? null : 'Solo Almacén / Logística puede confirmar el embarque.',
                'step_number' => 13,
            ],
            default => [
                'type' => 'complete_step',
                'label' => "Completar {$currentStep->nombre} y pasar a {$destination}",
                'destination' => $destination,
                'can_execute' => $this->checklist->canUserUpdateArea($user, $currentStep->area),
                'disabled_reason' => $this->checklist->canUserUpdateArea($user, $currentStep->area)
                    ? null
                    : "Solo {$ownerLabel} puede completar esta etapa.",
                'step_number' => $stepNum,
            ],
        };

        if ($manualBlock !== null) {
            $action['can_execute'] = false;
            $action['disabled_reason'] = "Detenido por: {$manualBlock}. Libera el bloqueo arriba para continuar.";

            return $action;
        }

        if ($stepNum >= 6 && $stepNum <= 10 && $order->tipo_pedido === 'fundicion' && ! $order->modelo_recibido) {
            $action['can_execute'] = false;
            $action['disabled_reason'] = 'Bloqueado: falta recibir el modelo físico en Almacén.';

            return $action;
        }

        return $action;
    }

    /** @param Collection<int, ProcessChecklistStep> $stepsByNumber */
    private function nextDestinationName(int $currentNumber, Collection $stepsByNumber): string
    {
        for ($n = $currentNumber + 1; $n <= 13; $n++) {
            $candidate = $stepsByNumber->get($n);
            if ($candidate && $candidate->estado !== 'omitido') {
                return $candidate->nombre;
            }
        }

        return 'Cierre final';
    }
}
