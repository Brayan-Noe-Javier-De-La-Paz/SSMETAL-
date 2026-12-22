<?php

namespace App\Services\Floor;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\User;
use App\Support\Ui\NavBadges;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ChecklistService
{
    /** @var array<int, array{numero: int, codigo_etapa: string, nombre: string, area: string}> */
    public const STAGES = [
        ['numero' => 1, 'codigo_etapa' => 'alta_pedido', 'nombre' => 'Alta de pedido y requisitos', 'area' => 'ventas'],
        ['numero' => 2, 'codigo_etapa' => 'fabricacion_modelo', 'nombre' => 'Fabricación de modelo', 'area' => 'modelos'],
        ['numero' => 3, 'codigo_etapa' => 'modelo', 'nombre' => 'Resguardo de modelo', 'area' => 'almacen'],
        ['numero' => 4, 'codigo_etapa' => 'liberacion_modelo', 'nombre' => 'Liberación de modelo (Calidad)', 'area' => 'calidad'],
        ['numero' => 5, 'codigo_etapa' => 'hoja_proceso', 'nombre' => 'Hoja de proceso', 'area' => 'ingenieria'],
        ['numero' => 6, 'codigo_etapa' => 'moldeo', 'nombre' => 'Moldeo', 'area' => 'produccion'],
        ['numero' => 7, 'codigo_etapa' => 'preparado', 'nombre' => 'Preparado', 'area' => 'produccion'],
        ['numero' => 8, 'codigo_etapa' => 'vaciado', 'nombre' => 'Vaciado', 'area' => 'produccion'],
        ['numero' => 9, 'codigo_etapa' => 'desmoldeo_corte', 'nombre' => 'Desmoldeo / Corte', 'area' => 'produccion'],
        ['numero' => 10, 'codigo_etapa' => 'acabados', 'nombre' => 'Acabados', 'area' => 'produccion'],
        ['numero' => 11, 'codigo_etapa' => 'maquinado', 'nombre' => 'Maquinado', 'area' => 'maquinados'],
        ['numero' => 12, 'codigo_etapa' => 'inspeccion_final', 'nombre' => 'Inspección final / Liberación', 'area' => 'calidad'],
        ['numero' => 13, 'codigo_etapa' => 'logistica_envio', 'nombre' => 'Logística y Envío', 'area' => 'almacen'],
    ];

    public const AREA_LABELS = [
        'ventas' => 'Ventas / Comercial',
        'modelos' => 'Fabricación de modelo / Almacén',
        'ingenieria' => 'Ingeniería',
        'almacen' => 'Almacén / Logística',
        'calidad' => 'Calidad',
        'produccion' => 'Producción',
        'maquinados' => 'Maquinados',
    ];

    public function ensureForOrder(Order $order): Collection
    {
        $existing = ProcessChecklistStep::query()
            ->where('pedido_id', $order->id)
            ->pluck('id', 'numero');

        if ($existing->count() < count(self::STAGES)) {
            foreach (self::STAGES as $stage) {
                if ($existing->has($stage['numero'])) {
                    continue;
                }

                $initialStatus = ($stage['numero'] === 11 && $order->maquinado_confirmado === false)
                    ? 'omitido'
                    : 'pendiente';

                ProcessChecklistStep::firstOrCreate(
                    ['pedido_id' => $order->id, 'numero' => $stage['numero']],
                    [
                        'codigo_etapa' => $stage['codigo_etapa'],
                        'nombre' => $stage['nombre'],
                        'area' => $stage['area'],
                        'estado' => $initialStatus,
                    ],
                );
            }
        }

        return ProcessChecklistStep::query()
            ->with('responsible:id,nombre')
            ->where('pedido_id', $order->id)
            ->orderBy('numero')
            ->get();
    }

    public function canUserUpdateArea(User $user, string $area): bool
    {
        if (! $user->activo) {
            return false;
        }

        if ($user->isMaster()) {
            return true;
        }

        return match ($area) {
            'ventas' => $user->canManage(),
            'modelos' => $user->canFabricateModel(),
            'almacen' => $user->canManageWarehouse(),
            'ingenieria' => $user->canValidateEngineering(),
            'produccion' => $user->canOperate(),
            'calidad' => $user->canInspect(),
            'maquinados' => $user->canMachine(),
            default => false,
        };
    }

    public function updateStep(
        int $orderId,
        int $stepNumber,
        string $status,
        User $user,
        ?string $notes = null,
        bool $masterOverride = false,
    ): ProcessChecklistStep {
        Validator::make(
            ['numero' => $stepNumber, 'estado' => $status, 'notas' => $notes],
            [
                'numero' => ['required', 'integer', 'min:1', 'max:13'],
                'estado' => ['required', Rule::in(['pendiente', 'en_curso', 'completado', 'omitido'])],
                'notas' => ['nullable', 'string', 'max:500'],
            ],
        )->validate();

        return DB::transaction(function () use ($orderId, $stepNumber, $status, $user, $notes, $masterOverride): ProcessChecklistStep {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $steps = $this->ensureForOrder($order);

            $step = ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', $stepNumber)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($this->canUserUpdateArea($user, $step->area), 403);

            $canBypassSequence = $user->isMaster() && $masterOverride;

            if ($status === 'completado') {
                $pendingPrev = $this->firstPendingPreviousStep($order, $steps, $stepNumber);
                if ($pendingPrev !== null) {
                    if (! $user->isMaster()) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'checklist' => "No puedes validar «{$step->nombre}» porque la etapa previa #{$pendingPrev->numero} «{$pendingPrev->nombre}» aún no está completada.",
                        ]);
                    }
                    if (! $masterOverride) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'master_override' => "La etapa previa #{$pendingPrev->numero} «{$pendingPrev->nombre}» sigue pendiente. Marca el check obligatorio de validación Master para autorizar este paso.",
                        ]);
                    }
                }
            }

            if ($stepNumber === 4 && $status === 'completado' && ! $order->hasEngineeringModelRelease() && ! $canBypassSequence) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'checklist' => $user->isMaster()
                        ? 'Falta la 1ª validación de Ingeniería. Marca el check obligatorio de validación Master si necesitas liberar directamente.'
                        : 'No se puede completar la liberación de modelo hasta que Ingeniería apruebe la 1ª validación.',
                ]);
            }

            if ($stepNumber === 5 && $status === 'completado') {
                $gateStatus = ProcessChecklistStep::query()
                    ->where('pedido_id', $order->id)
                    ->where('numero', 4)
                    ->value('estado');
                if ($gateStatus !== 'completado' && ! $canBypassSequence) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'hoja_proceso' => $user->isMaster()
                            ? 'El modelo aún no está liberado por Calidad. Marca el check obligatorio de validación Master para autorizar la Hoja de Proceso.'
                            : 'El modelo debe estar liberado por Calidad antes de aprobar la Hoja de Proceso.',
                    ]);
                }
            }

            $previous = $step->estado;
            $step->estado = $status;
            $step->responsable_id = $user->id;
            $step->completado_en = $status === 'completado' ? now() : null;

            if ($notes !== null && trim($notes) !== '') {
                $step->notas = trim($notes);
            }
            $step->save();

            if ($stepNumber === 11 && $status === 'completado') {
                $qualityStatusId = ProcessStatus::query()->where('codigo', 'calidad')->value('id');
                if ($qualityStatusId) {
                    $order->update(['estado_proceso_id' => $qualityStatusId]);
                }
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => $canBypassSequence ? 'checklist.etapa_validada_master' : 'checklist.etapa_actualizada',
                'entidad' => 'checklist_procesos',
                'entidad_id' => $step->id,
                'detalles' => [
                    'pedido_id' => $order->id,
                    'numero' => $stepNumber,
                    'anterior' => $previous,
                    'nuevo' => $status,
                    'master_override' => $canBypassSequence,
                ],
            ]);

            NavBadges::flush();

            return $step->load('responsible:id,nombre');
        }, 3);
    }

    /**
     * Devuelve la primera etapa previa obligatoria que aún sigue pendiente/en curso antes de $stepNumber.
     * La etapa 3 (Resguardo en almacén) está desacoplada del flujo principal y la etapa 11 solo aplica si maquinado fue confirmado.
     *
     * @param  Collection<int, ProcessChecklistStep>  $steps
     */
    public function firstPendingPreviousStep(Order $order, Collection $steps, int $stepNumber): ?ProcessChecklistStep
    {
        if ($stepNumber <= 1) {
            return null;
        }

        return $steps
            ->filter(function (ProcessChecklistStep $prev) use ($order, $stepNumber): bool {
                if ((int) $prev->numero >= $stepNumber) {
                    return false;
                }
                if ((int) $prev->numero === 3) {
                    return false;
                }
                if ((int) $prev->numero === 2 && $order->flujo_entrada === 'con_modelo') {
                    return false;
                }
                if ((int) $prev->numero === 11 && ! $order->requiere_maquinado && $order->maquinado_confirmado !== true) {
                    return false;
                }

                return ! in_array($prev->estado, ['completado', 'omitido'], true);
            })
            ->sortBy('numero')
            ->first();
    }

    public function updateStepNote(int $orderId, int $stepNumber, ?string $notes, User $user): ProcessChecklistStep
    {
        Validator::make(
            ['numero' => $stepNumber, 'notas' => $notes],
            [
                'numero' => ['required', 'integer', 'min:1', 'max:13'],
                'notas' => ['nullable', 'string', 'max:500'],
            ],
        )->validate();

        return DB::transaction(function () use ($orderId, $stepNumber, $notes, $user): ProcessChecklistStep {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $this->ensureForOrder($order);

            $step = ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', $stepNumber)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($this->canUserUpdateArea($user, $step->area), 403);

            $trimmed = $notes !== null ? trim($notes) : '';
            $step->notas = $trimmed !== '' ? $trimmed : null;
            $step->responsable_id = $user->id;
            $step->save();

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'checklist.nota_actualizada',
                'entidad' => 'checklist_procesos',
                'entidad_id' => $step->id,
                'detalles' => [
                    'pedido_id' => $order->id,
                    'numero' => $stepNumber,
                ],
            ]);

            NavBadges::flush();

            return $step->load('responsible:id,nombre');
        }, 3);
    }

    public function confirmMachining(int $orderId, bool $requiresMachining, User $user, ?string $notes = null): Order
    {
        abort_unless($user->canOperate() || $user->canMachine() || $user->canManage(), 403);

        return DB::transaction(function () use ($orderId, $requiresMachining, $user, $notes): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $order->update([
                'maquinado_confirmado' => $requiresMachining,
                'requiere_maquinado' => $requiresMachining,
            ]);

            $this->ensureForOrder($order);
            $step = ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 11)
                ->lockForUpdate()
                ->firstOrFail();

            if ($requiresMachining) {
                if (in_array($step->estado, ['pendiente', 'omitido'], true)) {
                    $step->estado = 'en_curso';
                    $step->completado_en = null;
                }
                $machiningStatusId = ProcessStatus::query()->where('codigo', 'maquinado')->value('id');
                if ($machiningStatusId) {
                    $order->update(['estado_proceso_id' => $machiningStatusId]);
                }
            } else {
                $step->estado = 'omitido';
                $step->completado_en = null;
                $step->notas = ($notes !== null && trim($notes) !== '') ? trim($notes) : 'Confirmado: no requiere maquinado';
            }

            $step->responsable_id = $user->id;
            $step->save();

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'pedido.maquinado_confirmado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['requiere_maquinado' => $requiresMachining],
            ]);

            return $order->refresh();
        }, 3);
    }
}
