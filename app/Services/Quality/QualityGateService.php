<?php

namespace App\Services\Quality;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\ProcessStatus;
use App\Models\QualityInspection;
use App\Models\User;
use App\Models\ValidationForm;
use App\Models\WorkOrder;
use App\Services\Floor\ChecklistService;
use App\Support\Ui\NavBadges;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QualityGateService
{
    public const REQUIRED_ENGINEERING_CHECKS = [
        'geometria_dibujo' => 'Geometría, dibujo técnico y medidas generales verificados por Ingeniería',
        'contraccion_angulos' => 'Contracción metalúrgica, sobrematerial y ángulos de salida conformes',
        'cajas_particion' => 'Línea de partición, cajas de corazones y factibilidad de moldeo aprobadas',
    ];

    public const REQUIRED_MODEL_CHECKS = [
        'dimensional' => 'Medidas y tolerancias dimensionales verificadas contra plano',
        'angulos_contraccion' => 'Ángulos de salida, contracción y partición correctos',
        'acabado_cajas' => 'Acabado superficial, cajas de corazones y accesorios completos',
    ];

    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly CarService $cars,
        private readonly ValidationFormService $validationForms,
    ) {}

    /**
     * 1ª validación de modelo por Ingeniería (obligatoria en todos los pedidos antes de enviar a la 2ª validación de Calidad).
     *
     * @param  array<string, bool>  $engineeringChecks
     */
    public function releaseModelByEngineering(
        int $orderId,
        User $user,
        ?string $notes = null,
        ?array $engineeringChecks = null,
        bool $masterOverride = false,
    ): Order {
        abort_unless($user->canValidateEngineering(), 403);

        $trimmedNotes = trim((string) $notes);

        return DB::transaction(function () use ($orderId, $user, $trimmedNotes, $masterOverride): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $steps = $this->checklist->ensureForOrder($order);
            $step4 = $steps->firstWhere('numero', 4);
            $canMasterBypass = $user->isMaster() && $masterOverride;

            if ($step4?->estado === 'completado' || $order->modelo_estado === 'liberado') {
                throw ValidationException::withMessages([
                    'liberacion_ingenieria' => 'Este modelo ya cuenta con 2ª validación y liberación definitiva de Calidad.',
                ]);
            }

            if ($order->hasEngineeringModelRelease()) {
                throw ValidationException::withMessages([
                    'liberacion_ingenieria' => 'Ingeniería ya aprobó la 1ª validación de este modelo.',
                ]);
            }

            if ($order->carRequests()->where('estado', 'abierto')->exists() && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    'liberacion_ingenieria' => $user->isMaster()
                        ? 'Existe una incidencia CAR/SCAR abierta. Marca el check obligatorio de validación Master para autorizar este paso.'
                        : 'Existe una incidencia CAR/SCAR abierta pendiente de corrección en Flujo de modelos.',
                ]);
            }

            if ($step4?->estado !== 'en_curso') {
                if (! $user->isMaster()) {
                    throw ValidationException::withMessages([
                        'liberacion_ingenieria' => 'El modelo aún no ha completado su paso previo en Flujo de modelos; no puede validarse todavía.',
                    ]);
                }
                if (! $masterOverride) {
                    throw ValidationException::withMessages([
                        'master_override' => 'El paso previo en Flujo de modelos sigue pendiente. Marca el check obligatorio de validación Master para poder validarlo.',
                    ]);
                }

                ProcessChecklistStep::query()
                    ->where('pedido_id', $order->id)
                    ->where('numero', 4)
                    ->update(['estado' => 'en_curso', 'responsable_id' => $user->id]);
            }

            if ($order->isModelOnlyRoute() && ! $order->hasModelDrawing() && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    'liberacion_ingenieria' => $user->isMaster()
                        ? 'Falta el Dibujo de modelo. Adjúntalo o marca el check obligatorio de validación Master.'
                        : 'En pedidos de solo modelo debes adjuntar primero el Dibujo de modelo antes de habilitar y aprobar la 1ª validación.',
                ]);
            }

            if (! $order->isModelOnlyRoute() && ! $order->hasTechnicalDrawingOrPlan() && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    'liberacion_ingenieria' => $user->isMaster()
                        ? 'Falta al menos un archivo técnico (Plano de pieza o Dibujo de modelo). Adjúntalo o marca el check obligatorio de validación Master.'
                        : 'Debes adjuntar al menos 1 archivo (Plano de pieza o Dibujo de modelo) para habilitar y aprobar la 1ª validación de Ingeniería.',
                ]);
            }

            if (! $this->validationForms->hasSignedForm($order->id, ValidationForm::TYPE_ING_RDM) && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    'formato_firmado' => $user->isMaster()
                        ? 'Falta subir el formato F-ING-RDM firmado. Súbelo o marca el check obligatorio de validación Master.'
                        : 'Debes llenar, descargar y subir el formato F-ING-RDM firmado antes de aprobar la 1ª validación de Ingeniería.',
                ]);
            }

            $note = $trimmedNotes !== ''
                ? $trimmedNotes
                : ($canMasterBypass ? '1ª validación autorizada con check Master' : '1ª validación técnica aprobada por Ingeniería');
            $engUpdates = [
                'modelo_ingenieria_liberado_en' => now(),
                'modelo_ingenieria_liberado_por' => $user->id,
                'modelo_ingenieria_notas' => $note,
            ];
            if ($canMasterBypass && $order->modelo_estado === 'pendiente') {
                $engUpdates['modelo_estado'] = 'acreditado';
                $engUpdates['modelo_acreditado_en'] = $order->modelo_acreditado_en ?? now();
            }
            $order->update($engUpdates);

            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 4)
                ->update([
                    'notas' => "1ª validación Ingeniería ({$user->nombre}) · Enviado a 2ª validación en Control de calidad",
                ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => $canMasterBypass ? 'ingenieria.modelo_liberado_master' : 'ingenieria.modelo_liberado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'codigo' => $order->codigo,
                    'notas' => $note,
                    'master_override' => $canMasterBypass,
                ],
            ]);

            NavBadges::flush();

            return $order->refresh();
        }, 3);
    }

    /**
     * Rechazo de modelo desde 1ª Validación de Ingeniería. Genera un CAR o SCAR y regresa el pedido
     * al apartado de Incidencias CAR y SCAR para que, al corregirse, repita el ciclo desde Ingeniería.
     */
    public function rejectModelByEngineering(
        int $orderId,
        User $user,
        ?string $notes = null,
        ?string $requiredAction = null,
        string $carType = 'CAR',
        string $originCategory = 'fabricacion_interna',
        ?string $externalSupplier = null,
        bool $masterOverride = false,
    ): Order {
        abort_unless($user->canValidateEngineering(), 403);

        $trimmedNotes = trim((string) $notes);
        $trimmedAction = trim((string) $requiredAction);
        $kind = strtoupper(trim($carType)) === 'SCAR' ? 'SCAR' : 'CAR';

        if (mb_strlen($trimmedNotes) < 5) {
            throw ValidationException::withMessages([
                'notas' => "Indica el motivo técnico del rechazo (mínimo 5 caracteres) para generar el {$kind}.",
            ]);
        }
        if (mb_strlen($trimmedAction) < 5) {
            throw ValidationException::withMessages([
                'accion_requerida' => "Indica la acción correctiva requerida (mínimo 5 caracteres) para el {$kind}.",
            ]);
        }

        return DB::transaction(function () use (
            $orderId,
            $user,
            $trimmedNotes,
            $trimmedAction,
            $carType,
            $originCategory,
            $externalSupplier,
            $masterOverride,
        ): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $steps = $this->checklist->ensureForOrder($order);
            $step4 = $steps->firstWhere('numero', 4);
            $canMasterBypass = $user->isMaster() && $masterOverride;

            if ($step4?->estado === 'completado' || $order->modelo_estado === 'liberado') {
                throw ValidationException::withMessages([
                    'liberacion_ingenieria' => 'Este modelo ya cuenta con liberación definitiva de Calidad y no puede rechazarse desde Ingeniería.',
                ]);
            }

            if ($order->hasEngineeringModelRelease() && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    'liberacion_ingenieria' => 'Ingeniería ya aprobó la 1ª validación de este modelo.',
                ]);
            }

            if ($order->carRequests()->where('estado', 'abierto')->exists() && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    'liberacion_ingenieria' => 'Existe una incidencia CAR/SCAR abierta pendiente de corrección.',
                ]);
            }

            if ($step4?->estado !== 'en_curso' && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    $user->isMaster() ? 'master_override' : 'liberacion_ingenieria' => $user->isMaster()
                        ? 'El paso previo en Flujo de modelos sigue pendiente. Marca el check obligatorio de validación Master para rechazar.'
                        : 'El modelo aún no ha completado su paso previo en Flujo de modelos; no puede rechazarse todavía.',
                ]);
            }

            $car = $this->cars->openForModelRejection(
                $order,
                $trimmedNotes,
                $trimmedAction,
                $user,
                $carType,
                $originCategory,
                $externalSupplier,
                'validacion_ingenieria',
            );

            $order->update([
                'modelo_recibido' => false,
                'modelo_estado' => 'en_fabricacion',
                'modelo_ingenieria_liberado_en' => null,
                'modelo_ingenieria_liberado_por' => null,
                'modelo_ingenieria_notas' => null,
            ]);

            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 2)
                ->update([
                    'estado' => 'en_curso',
                    'responsable_id' => $user->id,
                    'completado_en' => null,
                    'notas' => "{$car->tipo} {$car->codigo} (Ingeniería): {$trimmedNotes}",
                ]);

            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 4)
                ->update([
                    'estado' => 'pendiente',
                    'responsable_id' => $user->id,
                    'completado_en' => null,
                    'notas' => "{$car->tipo} {$car->codigo} abierto por Ingeniería: {$trimmedNotes}",
                ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'ingenieria.modelo_rechazado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'codigo' => $order->codigo,
                    'car_codigo' => $car->codigo,
                    'car_tipo' => $car->tipo,
                    'notas' => $trimmedNotes,
                    'master_override' => $canMasterBypass,
                ],
            ]);

            NavBadges::flush();

            return $order->refresh()->load('activeCar');
        }, 3);
    }

    /**
     * Compuerta 1: liberación o rechazo del modelo. Si rechaza, genera un CAR o SCAR y regresa a Fabricación/Reparación (etapa 2).
     *
     * @param  array<string, bool>  $qualityChecks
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
        array $qualityChecks = [],
        bool $masterOverride = false,
    ): Order {
        abort_unless($user->canInspect(), 403);

        $trimmedNotes = trim((string) $notes);
        $trimmedAction = trim((string) $requiredAction);
        if (! $approved) {
            $kind = strtoupper(trim($carType)) === 'SCAR' ? 'SCAR' : 'CAR';
            if (mb_strlen($trimmedNotes) < 5) {
                throw ValidationException::withMessages([
                    'notas' => "Indica el motivo técnico del rechazo (mínimo 5 caracteres) para generar el {$kind}.",
                ]);
            }
            if (mb_strlen($trimmedAction) < 5) {
                throw ValidationException::withMessages([
                    'accion_requerida' => "Indica la acción correctiva requerida (mínimo 5 caracteres) para el {$kind}.",
                ]);
            }
        }

        return DB::transaction(function () use (
            $orderId,
            $approved,
            $user,
            $trimmedNotes,
            $trimmedAction,
            $carType,
            $originCategory,
            $externalSupplier,
            $qualityChecks,
            $masterOverride,
        ): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $steps = $this->checklist->ensureForOrder($order);
            $step4 = $steps->firstWhere('numero', 4);
            $canMasterBypass = $user->isMaster() && $masterOverride;

            if ($step4?->estado === 'completado' || $order->modelo_estado === 'liberado') {
                throw ValidationException::withMessages([
                    'notas' => 'Este modelo ya fue liberado por Calidad.',
                ]);
            }

            if ($order->carRequests()->where('estado', 'abierto')->exists() && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    'notas' => 'Existe una incidencia CAR/SCAR abierta pendiente de atención en Flujo de modelos.',
                ]);
            }

            if ($step4?->estado !== 'en_curso') {
                if (! $user->isMaster()) {
                    throw ValidationException::withMessages([
                        'notas' => 'El modelo aún tiene pendiente su paso anterior en Flujo de modelos; Calidad no puede validarlo todavía.',
                    ]);
                }
                if (! $masterOverride) {
                    throw ValidationException::withMessages([
                        'master_override' => 'El paso anterior sigue pendiente. Marca el check obligatorio de validación Master para autorizar esta validación.',
                    ]);
                }
            }

            if (! $order->hasEngineeringModelRelease() && ! $canMasterBypass) {
                throw ValidationException::withMessages([
                    $user->isMaster() ? 'master_override' : 'notas' => $user->isMaster()
                        ? 'La 1ª validación de Ingeniería aún está pendiente. Marca el check obligatorio de validación Master para validar directamente.'
                        : 'No puedes validar en Calidad mientras la 1ª validación de Ingeniería esté pendiente.',
                ]);
            }

            if ($approved) {
                if (! $canMasterBypass) {
                    $this->guardSequentialModelRelease($order, $steps);
                    $this->guardDoubleReleaseRequirements($order);
                }
                if (! $this->validationForms->hasSignedForm($order->id, ValidationForm::TYPE_CCL_RDM) && ! $canMasterBypass) {
                    throw ValidationException::withMessages([
                        'formato_firmado' => $user->isMaster()
                            ? 'Falta subir el formato F-CCL-RDM firmado. Súbelo o marca el check obligatorio de validación Master.'
                            : 'Debes llenar, descargar y subir el formato F-CCL-RDM firmado antes de liberar el modelo.',
                    ]);
                }
                $this->cars->closePendingForOrder($order, $user);

                if ($canMasterBypass && ! $order->hasEngineeringModelRelease()) {
                    $order->update([
                        'modelo_ingenieria_liberado_en' => now(),
                        'modelo_ingenieria_liberado_por' => $user->id,
                        'modelo_ingenieria_notas' => 'Autorizado con check Master junto con liberación de Calidad',
                    ]);
                }

                $this->checklist->updateStep(
                    $order->id,
                    4,
                    'completado',
                    $user,
                    $trimmedNotes !== '' ? $trimmedNotes : ($canMasterBypass ? 'Modelo liberado con autorización Master' : 'Modelo liberado por Calidad'),
                    $canMasterBypass,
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
                        'verificaciones_calidad' => array_keys(self::REQUIRED_MODEL_CHECKS),
                        'cierre_ruta_corta' => $order->isModelOnlyRoute(),
                    ],
                ]);

                return $order->refresh()->load('activeCar');
            }

            $car = $this->cars->openForModelRejection(
                $order,
                $trimmedNotes,
                $trimmedAction,
                $user,
                $carType,
                $originCategory,
                $externalSupplier,
            );
            $order->update([
                'modelo_recibido' => false,
                'modelo_estado' => 'en_fabricacion',
                'modelo_ingenieria_liberado_en' => null,
                'modelo_ingenieria_liberado_por' => null,
                'modelo_ingenieria_notas' => null,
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

            NavBadges::flush();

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
        bool $masterOverride = false,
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

        return DB::transaction(function () use ($workOrderId, $data, $user, $releaseFinalOrder, $masterOverride): QualityInspection {
            $workOrder = WorkOrder::query()->lockForUpdate()->findOrFail($workOrderId);
            if ($workOrder->estado !== 'terminado') {
                throw ValidationException::withMessages([
                    'inspeccion' => 'La OT debe estar terminada para registrar la inspección final de Calidad.',
                ]);
            }

            $canMasterBypass = $user->isMaster() && $masterOverride;
            if (
                $releaseFinalOrder
                && $data['dictamen'] === 'aprobado'
                && ! $canMasterBypass
                && ! $this->validationForms->hasSignedForm($workOrder->pedido_id, ValidationForm::TYPE_CCL_MTL, $workOrder->id)
            ) {
                throw ValidationException::withMessages([
                    'formato_firmado' => $user->isMaster()
                        ? 'Falta subir el formato F-CCL-MTL (Material Liberado) firmado. Súbelo o autoriza con check Master.'
                        : 'Debes llenar, descargar y subir el formato F-CCL-MTL (Material Liberado) firmado antes de liberar el lote final.',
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

    private function guardDoubleReleaseRequirements(Order $order): void
    {
        if ($order->requiresDoubleModelRelease() && ! $order->hasModelDrawing()) {
            throw ValidationException::withMessages([
                'notas' => 'Calidad requiere obligatoriamente el Dibujo de modelo (con contracción y sobrematerial) para liberar un proyecto nuevo o prototipo.',
            ]);
        }

        if (! $order->hasEngineeringModelRelease()) {
            throw ValidationException::withMessages([
                'notas' => 'Requiere primero la 1ª validación de Ingeniería antes de realizar la 2ª validación en Control de calidad.',
            ]);
        }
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
