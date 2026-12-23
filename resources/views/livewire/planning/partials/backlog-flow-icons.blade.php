@php
    use App\Support\Labels;
    use App\Support\Modules;
    use App\Support\Ui\Presets;

    $step4Status = $order->checklistSteps->firstWhere('numero', 4)?->estado ?? 'pendiente';
    $qualityReleased = $order->modelo_recibido || $step4Status === 'completado' || $order->modelo_estado === 'liberado';
    $modelReadyForQuality = $qualityReleased || $order->modelo_estado === 'acreditado';
    $engValidated = $order->hasEngineeringModelRelease() || $qualityReleased;
    $readyForEng = ! $engValidated && $openCar === null && $step4Status === 'en_curso';

    $steps = [];

    if (Modules::enabled('models_workflow')) {
        if ($order->flujo_entrada === 'sin_modelo') {
            $drawingStatus = $order->dibujo_estado ?? 'pendiente';
            if ($drawingStatus !== 'acreditado') {
                $modelsVariant = Labels::badge('drawing_status', $drawingStatus);
                $modelsDetail = Labels::get('drawing_status', $drawingStatus);
            } elseif (! $modelReadyForQuality) {
                $modelStatus = $order->modelo_estado ?? 'pendiente';
                $modelsVariant = Labels::badge('model_stage_status', $modelStatus);
                $modelsDetail = 'Dibujo acreditado · ' . Labels::get('model_stage_status', $modelStatus);
            } else {
                $modelsVariant = 'ok';
                $modelsDetail = 'Dibujo y modelo acreditados';
            }
        } elseif (! $modelReadyForQuality) {
            $modelStatus = $order->modelo_estado ?? 'pendiente';
            $modelsVariant = Labels::badge('model_stage_status', $modelStatus);
            $modelsDetail = Labels::get('model_stage_status', $modelStatus);
        } else {
            $modelsVariant = 'ok';
            $modelsDetail = 'Modelo recibido y acreditado';
        }

        $steps[] = [
            'icon' => 'nav.models_flow',
            'variant' => $modelsVariant,
            'title' => 'Dibujos y modelos: ' . $modelsDetail,
            'href' => route('models.workflow', ['pedido' => $workflowTargetOrderId]),
        ];

        if ($openCar !== null) {
            $steps[] = [
                'icon' => 'state.car',
                'variant' => 'bad',
                'title' => 'Incidencias CAR y SCAR: ' . $openCar->codigo . ' abierto',
                'href' => route('models.cars', ['car' => $openCar->id]),
            ];
        }
    }

    if (Modules::enabled('engineering_validation')) {
        $engVariant = $engValidated ? 'ok' : ($readyForEng ? 'info' : 'neutral');
        $engDetail = $engValidated ? 'Validado' : ($readyForEng ? 'Listo para validar' : 'Pendiente');

        $steps[] = [
            'icon' => 'nav.engineering_validation',
            'variant' => $engVariant,
            'title' => 'Validación de Ingeniería: ' . $engDetail,
            'href' => route('engineering.validation', [
                'filtro' => $engValidated ? 'validated' : ($readyForEng ? 'pending' : 'all'),
                'q' => $order->codigo,
            ]),
        ];
    }

    if (Modules::anyEnabled(['quality_gate1', 'quality_gate2'])) {
        $qualityVariant = $qualityReleased ? 'ok' : ($order->modelo_estado === 'acreditado' ? 'info' : 'neutral');
        $qualityDetail = $qualityReleased ? 'Modelo liberado' : ($order->modelo_estado === 'acreditado' ? 'Listo para Calidad' : 'Pendiente');

        $steps[] = [
            'icon' => 'nav.quality',
            'variant' => $qualityVariant,
            'title' => 'Control de calidad: ' . $qualityDetail,
            'href' => route('quality.center', [
                'filtro' => $qualityReleased ? 'released' : 'ready',
                'q' => $order->codigo,
            ]),
        ];
    }

    if (! $isModelTab && Modules::enabled('engineering_sheet')) {
        $steps[] = [
            'icon' => 'nav.engineering',
            'variant' => $hasProcessSheet ? 'ok' : 'warn',
            'title' => 'Hoja de proceso: ' . ($hasProcessSheet ? 'Hoja lista' : 'Sin Hoja de Proceso'),
            'href' => route('engineering.index', [
                'estado' => $hasProcessSheet ? 'completed' : 'ready',
                'q' => $order->codigo,
            ]),
        ];
    }
@endphp

<div class="flex flex-wrap items-center gap-1.5 mt-1" role="list" aria-label="Etapas del flujo secuencial">
    @foreach ($steps as $step)
        <a
            href="{{ $step['href'] }}"
            wire:navigate
            role="listitem"
            title="{{ $step['title'] }}"
            aria-label="{{ $step['title'] }}"
            class="inline-flex size-7 items-center justify-center rounded-lg border transition-[transform,filter] duration-150 ease-out hover:scale-105 hover:brightness-115 active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400 motion-reduce:transition-none motion-reduce:hover:scale-100 {{ Presets::get('badge.' . $step['variant']) }}"
        >
            <x-ui.icon :name="$step['icon']" size="sm" />
            <span class="sr-only">{{ $step['title'] }}</span>
        </a>
    @endforeach
</div>

