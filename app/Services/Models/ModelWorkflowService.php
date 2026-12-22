<?php

namespace App\Services\Models;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\CarRequest;
use App\Models\Order;
use App\Models\ProcessChecklistStep;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Floor\ChecklistService;
use App\Services\Quality\CarService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Flujo secuencial certificado: OC Interna -> Dibujo -> Modelo -> Calidad (CAR/SCAR) -> Hoja de Proceso.
 */
class ModelWorkflowService
{
    public function __construct(
        private readonly ChecklistService $checklist,
        private readonly AttachmentService $attachments,
        private readonly CarService $cars,
    ) {}

    public function accreditDrawing(
        int $orderId,
        UploadedFile $file,
        User $user,
        ?string $notes = null,
    ): Order {
        abort_unless(
            $user->canManage() || $user->canValidateEngineering() || $user->canFabricateModel(),
            403,
        );

        return DB::transaction(function () use ($orderId, $file, $user, $notes): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $this->checklist->ensureForOrder($order);

            $trimmedNotes = trim((string) $notes);
            $this->attachments->store(
                $file,
                Order::class,
                $order->id,
                'dibujo_bosquejo',
                $user,
                $trimmedNotes !== '' ? $trimmedNotes : 'Dibujo acreditado para fabricación de modelo',
            );

            $now = now();
            $nextModelState = ($order->flujo_entrada === 'sin_modelo' && $order->modelo_estado === 'pendiente')
                ? 'en_fabricacion'
                : $order->modelo_estado;

            $updates = [
                'dibujo_estado' => 'acreditado',
                'dibujo_acreditado_en' => $now,
                'dibujo_acreditado_por' => $user->id,
                'modelo_estado' => $nextModelState,
            ];
            if ($trimmedNotes !== '') {
                $updates['medidas_bosquejo'] = $trimmedNotes;
            }
            $order->update($updates);

            if ($order->flujo_entrada === 'sin_modelo') {
                ProcessChecklistStep::query()
                    ->where('pedido_id', $order->id)
                    ->where('numero', 2)
                    ->where('estado', 'pendiente')
                    ->update([
                        'estado' => 'en_curso',
                        'responsable_id' => $user->id,
                        'notas' => 'Dibujo acreditado. Listo para fabricación de modelo.',
                    ]);
            }

            $sibling = $order->childModelOrder()->lockForUpdate()->first();
            if ($sibling instanceof Order) {
                $sibling->update([
                    'dibujo_estado' => 'acreditado',
                    'dibujo_acreditado_en' => $now,
                    'dibujo_acreditado_por' => $user->id,
                    'modelo_estado' => $sibling->modelo_estado === 'pendiente' ? 'en_fabricacion' : $sibling->modelo_estado,
                ]);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'modelo.dibujo_acreditado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['codigo' => $order->codigo],
            ]);

            return $order->refresh();
        }, 3);
    }

    public function requestEngineeringDrawing(int $orderId, string $notes, User $user): Order
    {
        abort_unless($user->canManage() || $user->canFabricateModel() || $user->canValidateEngineering(), 403);

        $trimmed = trim($notes);
        if (mb_strlen($trimmed) < 5) {
            throw ValidationException::withMessages([
                'levantamiento' => 'Indica los detalles o requerimientos del levantamiento (mínimo 5 caracteres) para Ingeniería.',
            ]);
        }

        return DB::transaction(function () use ($orderId, $trimmed, $user): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $this->checklist->ensureForOrder($order);

            $order->update([
                'dibujo_estado' => 'levantamiento_ingenieria',
                'medidas_bosquejo' => $trimmed,
            ]);

            $sibling = $order->childModelOrder()->lockForUpdate()->first();
            if ($sibling instanceof Order) {
                $sibling->update([
                    'dibujo_estado' => 'levantamiento_ingenieria',
                    'medidas_bosquejo' => $trimmed,
                ]);
            }

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'modelo.levantamiento_solicitado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['codigo' => $order->codigo, 'notas' => $trimmed],
            ]);

            return $order->refresh();
        }, 3);
    }

    public function accreditClientModel(
        int $orderId,
        UploadedFile $photo,
        User $user,
        ?string $notes = null,
    ): Order {
        abort_unless(
            $user->canManage() || $user->canFabricateModel() || $user->canInspect() || $user->canManageWarehouse(),
            403,
        );

        $ext = strtolower((string) (pathinfo($photo->getClientOriginalName(), PATHINFO_EXTENSION) ?: $photo->getClientOriginalExtension()));
        if (! in_array($ext, array_merge(AttachmentService::IMAGE_EXTENSIONS, ['pdf']), true)) {
            throw ValidationException::withMessages([
                'foto_modelo' => 'Sube una fotografía (JPG, PNG, WEBP) o ficha PDF del modelo físico entregado por el cliente.',
            ]);
        }

        return DB::transaction(function () use ($orderId, $photo, $user, $notes): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $this->checklist->ensureForOrder($order);

            $trimmedNotes = trim((string) $notes);
            $this->attachments->store(
                $photo,
                Order::class,
                $order->id,
                'acreditacion_visual',
                $user,
                $trimmedNotes !== '' ? $trimmedNotes : 'Acreditación de condiciones físicas del modelo del cliente',
            );

            $order->update([
                'modelo_origen' => 'cliente',
                'modelo_estado' => 'acreditado',
                'modelo_acreditado_en' => now(),
                'acreditacion_visual_notas' => $trimmedNotes !== '' ? $trimmedNotes : $order->acreditacion_visual_notas,
            ]);

            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->whereIn('numero', [2, 3])
                ->update(['estado' => 'omitido', 'responsable_id' => $user->id]);

            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 4)
                ->update([
                    'estado' => 'en_curso',
                    'responsable_id' => $user->id,
                    'completado_en' => null,
                    'notas' => 'Foto de acreditación cargada · Listo para revisión de Calidad',
                ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'modelo.cliente_acreditado',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => ['codigo' => $order->codigo],
            ]);

            return $order->refresh();
        }, 3);
    }

    public function completeFabrication(
        int $orderId,
        string $origin,
        ?string $carSolution,
        User $user,
        ?string $notes = null,
        ?UploadedFile $photo = null,
        bool $confirmed = false,
    ): Order {
        abort_unless($user->canFabricateModel(), 403);

        if (! in_array($origin, ['fabricacion_interna', 'proveedor_externo', 'cliente'], true)) {
            throw ValidationException::withMessages([
                'modelo_origen' => 'Selecciona un origen válido de fabricación o reparación.',
            ]);
        }

        return DB::transaction(function () use ($orderId, $origin, $carSolution, $user, $notes, $photo, $confirmed): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $steps = $this->checklist->ensureForOrder($order);
            $step4 = $steps->firstWhere('numero', 4);

            if ($order->modelo_estado === 'liberado' || $step4?->estado === 'completado') {
                throw ValidationException::withMessages([
                    'dibujo' => 'Este modelo ya fue liberado por Calidad.',
                ]);
            }

            if ($step4?->estado === 'en_curso' && ! $order->carRequests()->where('estado', 'abierto')->exists()) {
                throw ValidationException::withMessages([
                    'dibujo' => 'El modelo ya se encuentra en revisión de Calidad.',
                ]);
            }

            if ($order->flujo_entrada === 'sin_modelo' && ! $this->orderHasDrawing($order)) {
                throw ValidationException::withMessages([
                    'dibujo' => 'Para fabricar un modelo es obligatorio contar primero con el dibujo acreditado.',
                ]);
            }

            if (! $confirmed) {
                throw ValidationException::withMessages([
                    'confirmacion_fabricacion' => 'Debes confirmar que el modelo cumple con medidas, ángulos de salida y acabados antes de enviarlo a Calidad.',
                ]);
            }

            $hasExistingCarEvidence = $order->carRequests()->where('estado', 'abierto')->exists()
                && Attachment::query()
                    ->where('entidad_tipo', Order::class)
                    ->where('entidad_id', $order->id)
                    ->where('categoria', 'evidencia_car')
                    ->exists();

            if (! $photo instanceof UploadedFile && ! $hasExistingCarEvidence) {
                throw ValidationException::withMessages([
                    'fabricationPhotoFile' => 'Adjunta la fotografía o ficha PDF del modelo terminado o reparado para enviarlo a Calidad.',
                ]);
            }

            $trimmedNotes = trim((string) $notes);
            $attendedCar = $this->cars->markAttended($order, $carSolution, $user);

            if ($photo instanceof UploadedFile) {
                $category = $attendedCar ? 'evidencia_car' : 'acreditacion_visual';
                $this->attachments->store($photo, Order::class, $order->id, $category, $user, $trimmedNotes !== '' ? $trimmedNotes : null);
            }

            $fabNote = $attendedCar
                ? "{$attendedCar->tipo} {$attendedCar->codigo} corregido: {$attendedCar->solucion_aplicada}"
                : ($trimmedNotes !== '' ? $trimmedNotes : 'Modelo fabricado y acreditado para validación de Ingeniería');

            $order->update([
                'modelo_origen' => $origin,
                'modelo_estado' => 'acreditado',
                'modelo_acreditado_en' => now(),
            ]);

            $this->checklist->updateStep($order->id, 2, 'completado', $user, $fabNote);

            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 3)
                ->update([
                    'estado' => 'omitido',
                    'responsable_id' => $user->id,
                    'notas' => 'Almacén desacoplado del flujo principal',
                ]);

            ProcessChecklistStep::query()
                ->where('pedido_id', $order->id)
                ->where('numero', 4)
                ->update([
                    'estado' => 'en_curso',
                    'responsable_id' => $user->id,
                    'completado_en' => null,
                    'notas' => $attendedCar
                        ? "Reenvío tras {$attendedCar->tipo} {$attendedCar->codigo}: {$attendedCar->solucion_aplicada}"
                        : 'Pendiente de liberación por Calidad',
                ]);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'modelo.fabricacion_enviada_calidad',
                'entidad' => 'pedidos',
                'entidad_id' => $order->id,
                'detalles' => [
                    'codigo' => $order->codigo,
                    'origen' => $origin,
                    'car' => $attendedCar?->codigo,
                ],
            ]);

            return $order->refresh();
        }, 3);
    }

    /**
     * Evalúa dinámicamente qué falta en un pedido y qué paso sigue en el flujo secuencial.
     *
     * @return array{
     *     current_stage: string,
     *     stage_label: string,
     *     stage_badge: string,
     *     missing_summary: string,
     *     open_car: CarRequest|null,
     *     steps_state: array<string, string>
     * }
     */
    public function evaluateOrder(Order $order): array
    {
        $steps = $order->relationLoaded('checklistSteps')
            ? $order->checklistSteps
            : $order->checklistSteps()->get();

        $step4 = $steps->firstWhere('numero', 4)?->estado ?? 'pendiente';
        $step5 = $steps->firstWhere('numero', 5)?->estado ?? 'pendiente';
        $openCar = $order->relationLoaded('carRequests')
            ? $order->carRequests->firstWhere('estado', 'abierto')
            : $order->carRequests()->where('estado', 'abierto')->latest('id')->first();

        $needsDrawing = $order->flujo_entrada === 'sin_modelo';
        $hasDrawing = $order->hasAccreditedDrawing();
        $isReleased = $step4 === 'completado' || $order->modelo_estado === 'liberado' || $order->modelo_recibido;
        $hasProcessSheet = $order->hoja_proceso_generada_en !== null || $step5 === 'completado';
        $isQualityPending = $step4 === 'en_curso' || $order->modelo_estado === 'acreditado';
        $needsEngineeringFirstRelease = $isQualityPending
            && ! $order->hasEngineeringModelRelease();

        $currentStage = match (true) {
            $needsDrawing && ! $hasDrawing && $order->dibujo_estado === 'levantamiento_ingenieria' => 'levantamiento_ingenieria',
            $needsDrawing && ! $hasDrawing => 'dibujo',
            $openCar !== null => 'modelo',
            $isReleased && $order->isModelOnlyRoute() => 'cerrado',
            $isReleased && $hasProcessSheet => 'listo_planeacion',
            $isReleased => 'hoja_proceso',
            $needsEngineeringFirstRelease => 'liberacion_ingenieria',
            $isQualityPending => 'calidad',
            default => 'modelo',
        };

        [$stageLabel, $stageBadge, $missingSummary] = match ($currentStage) {
            'levantamiento_ingenieria' => ['Levantamiento en Ingeniería', 'info', 'Ingeniería debe cargar el dibujo'],
            'dibujo' => ['Falta dibujo', 'warn', 'Acreditar dibujo o enviar a Ingeniería'],
            'modelo' => $openCar !== null
                ? ["{$openCar->tipo} {$openCar->codigo} abierto", 'bad', "Atender {$openCar->tipo} y reenviar a Calidad"]
                : ($needsDrawing
                    ? ['Fabricación de modelo', 'ember', 'Completar fabricación de modelo']
                    : ['Falta foto de modelo', 'warn', 'Subir foto de acreditación del modelo']),
            'liberacion_ingenieria' => ['1ª Validación Ingeniería', 'ember', 'Ingeniería debe realizar la 1ª validación técnica antes de enviar a Calidad'],
            'calidad' => ['2ª Validación Calidad', 'info', 'Calidad debe liberar o rechazar el modelo'],
            'hoja_proceso' => ['Puerta: Hoja de Proceso', 'ok', 'Listo para Hoja de Proceso en Ingeniería'],
            'listo_planeacion' => ['Listo para Planeación', 'ok', 'Hoja de Proceso aprobada'],
            default => ['Cerrado · Solo Modelo', 'ok', 'Flujo concluido al liberar Calidad'],
        };

        $stepsState = [
            'oc_interna' => trim((string) $order->purchaseOrder?->numero_interno) !== '' ? 'done' : 'pending',
            'dibujo' => match (true) {
                $hasDrawing => 'done',
                ! $needsDrawing => 'skipped',
                $order->dibujo_estado === 'levantamiento_ingenieria' => 'blocked',
                default => 'current',
            },
            'modelo' => match (true) {
                $needsDrawing && ! $hasDrawing => 'pending',
                $openCar !== null => 'blocked',
                $isReleased || $isQualityPending => 'done',
                default => 'current',
            },
            'ingenieria_val' => match (true) {
                $isReleased || ($isQualityPending && $order->hasEngineeringModelRelease()) => 'done',
                $openCar !== null => 'blocked',
                $needsEngineeringFirstRelease => 'current',
                default => 'pending',
            },
            'calidad' => match (true) {
                $isReleased => 'done',
                $openCar !== null => 'blocked',
                $isQualityPending && $order->hasEngineeringModelRelease() => 'current',
                default => 'pending',
            },
            'hoja_proceso' => match (true) {
                $order->isModelOnlyRoute() => 'skipped',
                $hasProcessSheet => 'done',
                $isReleased => 'current',
                default => 'pending',
            },
        ];

        return [
            'current_stage' => $currentStage,
            'stage_label' => $stageLabel,
            'stage_badge' => $stageBadge,
            'missing_summary' => $missingSummary,
            'open_car' => $openCar,
            'steps_state' => $stepsState,
        ];
    }

    private function orderHasDrawing(Order $order): bool
    {
        if ($order->hasAccreditedDrawing()) {
            return true;
        }

        return Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $order->id)
            ->whereIn('categoria', ['dibujo_bosquejo', 'plano'])
            ->exists();
    }
}

