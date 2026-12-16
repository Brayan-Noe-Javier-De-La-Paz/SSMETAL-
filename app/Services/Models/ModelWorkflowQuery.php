<?php

namespace App\Services\Models;

use App\Models\Attachment;
use App\Models\Company;
use App\Models\Order;
use App\Services\Floor\ChecklistService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Consulta paginada/filtrada para la vista dinámica de Flujo de Modelos.
 */
class ModelWorkflowQuery
{
    public function __construct(
        private readonly ModelWorkflowService $workflow,
        private readonly ChecklistService $checklist,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(
        string $search,
        string $stageFilter,
        string $companyId,
        ?int $selectedOrderId,
    ): array {
        $like = trim($search) !== '' ? '%'.trim($search).'%' : null;

        $orders = Order::query()
            ->with([
                'purchaseOrder.company:id,codigo,nombre',
                'purchaseOrder.client:id,nombre',
                'product:id,codigo_interno,codigo_cliente,nombre',
                'material:id,nombre,familia_carga',
                'castingLevel:id,nivel,nombre',
                'checklistSteps',
                'carRequests.creator:id,nombre',
                'carRequests.handler:id,nombre',
                'carRequests.closer:id,nombre',
            ])
            ->whereNull('pedido_padre_id')
            ->when(is_numeric($companyId), fn (Builder $q) => $q->whereHas(
                'purchaseOrder',
                fn (Builder $po) => $po->where('empresa_id', (int) $companyId),
            ))
            ->when($like, function (Builder $q) use ($like): void {
                $q->where(function (Builder $sub) use ($like): void {
                    $sub->whereLike('codigo', $like)
                        ->orWhereHas('product', fn (Builder $p) => $p->whereLike('nombre', $like)
                            ->orWhereLike('codigo_interno', $like))
                        ->orWhereHas('purchaseOrder', fn (Builder $po) => $po->whereLike('numero_interno', $like)
                            ->orWhereLike('numero_externo', $like)
                            ->orWhereHas('client', fn (Builder $c) => $c->whereLike('nombre', $like)));
                });
            })
            ->orderByDesc('actualizado_en')
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        $counts = [
            'all' => 0,
            'missing_drawing' => 0,
            'engineering_survey' => 0,
            'pending_model' => 0,
            'uploaded' => 0,
            'engineering_validation' => 0,
            'quality_gate' => 0,
            'open_car' => 0,
            'ready_process_sheet' => 0,
        ];

        $evaluatedRows = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $eval = $this->workflow->evaluateOrder($order);
            $stage = $eval['current_stage'];

            if (in_array($stage, ['dibujo', 'levantamiento_ingenieria', 'modelo'], true)) {
                $counts['all']++;
            } else {
                $counts['uploaded']++;
            }

            if ($stage === 'dibujo') {
                $counts['missing_drawing']++;
            } elseif ($stage === 'levantamiento_ingenieria') {
                $counts['engineering_survey']++;
            } elseif ($stage === 'modelo') {
                $counts['pending_model']++;
                if ($eval['open_car'] !== null) {
                    $counts['open_car']++;
                }
            } elseif ($stage === 'liberacion_ingenieria') {
                $counts['engineering_validation']++;
            } elseif ($stage === 'calidad') {
                $counts['quality_gate']++;
            } elseif (in_array($stage, ['hoja_proceso', 'listo_planeacion', 'cerrado'], true)) {
                $counts['ready_process_sheet']++;
            }

            if (! $this->matchesStageFilter($stageFilter, $eval)) {
                continue;
            }

            $evaluatedRows[] = [
                'order' => $order,
                'eval' => $eval,
            ];
        }

        $selectedRow = null;
        if ($selectedOrderId !== null) {
            foreach ($evaluatedRows as $row) {
                if ((int) $row['order']->id === $selectedOrderId) {
                    $selectedRow = $row;
                    break;
                }
            }

            if ($selectedRow === null) {
                $directOrder = Order::query()
                    ->with([
                        'purchaseOrder.company:id,codigo,nombre',
                        'purchaseOrder.client:id,nombre',
                        'product:id,codigo_interno,codigo_cliente,nombre',
                        'material:id,nombre,familia_carga',
                        'castingLevel:id,nivel,nombre',
                        'checklistSteps',
                        'carRequests.creator:id,nombre',
                        'carRequests.handler:id,nombre',
                        'carRequests.closer:id,nombre',
                    ])
                    ->find($selectedOrderId);

                if ($directOrder) {
                    $selectedRow = [
                        'order' => $directOrder,
                        'eval' => $this->workflow->evaluateOrder($directOrder),
                    ];
                }
            }
        }

        if ($selectedRow === null && $evaluatedRows !== []) {
            $selectedRow = $evaluatedRows[0];
        }

        $selectedAttachments = collect();
        if ($selectedRow !== null) {
            /** @var Order $selOrder */
            $selOrder = $selectedRow['order'];
            if ($selOrder->checklistSteps->count() < 13) {
                $this->checklist->ensureForOrder($selOrder);
                $selOrder->load('checklistSteps');
                $selectedRow['eval'] = $this->workflow->evaluateOrder($selOrder);
            }

            $selectedAttachments = Attachment::query()
                ->where('entidad_tipo', Order::class)
                ->where('entidad_id', $selOrder->id)
                ->orderByDesc('creado_en')
                ->get();
        }

        return [
            'rows' => $evaluatedRows,
            'selectedRow' => $selectedRow,
            'selectedAttachments' => $selectedAttachments,
            'counts' => $counts,
            'companies' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
            'companyList' => Company::query()->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
        ];
    }

    /** @param array{current_stage: string, open_car: mixed} $eval */
    private function matchesStageFilter(string $filter, array $eval): bool
    {
        $stage = $eval['current_stage'];

        return match ($filter) {
            'missing_drawing' => $stage === 'dibujo',
            'engineering_survey' => $stage === 'levantamiento_ingenieria',
            'pending_model' => $stage === 'modelo',
            'uploaded' => ! in_array($stage, ['dibujo', 'levantamiento_ingenieria', 'modelo'], true),
            'engineering_validation' => $stage === 'liberacion_ingenieria',
            'quality_gate' => $stage === 'calidad',
            'open_car' => $eval['open_car'] !== null,
            'ready_process_sheet' => in_array($stage, ['hoja_proceso', 'listo_planeacion', 'cerrado'], true),
            default => in_array($stage, ['dibujo', 'levantamiento_ingenieria', 'modelo'], true),
        };
    }
}

