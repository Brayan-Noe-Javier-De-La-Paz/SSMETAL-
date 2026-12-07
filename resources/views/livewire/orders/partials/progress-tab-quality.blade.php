@php
    use App\Support\Format;

    $g1Step = $steps->firstWhere('numero', 4);
    $cars = $order->carRequests ?? collect();
@endphp

<div class="space-y-4">
    {{-- Compuerta 1 --}}
    <x-ui.card variant="solid" class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-section text-slate-100">Compuerta 1 · Liberación de modelo</div>
            <p class="text-meta">Aprobación de Calidad antes de generar la Hoja de proceso.</p>
        </div>
        <div class="flex items-center gap-2">
            @if ($g1Step)
                <x-ui.badge group="checklist_status" :value="$g1Step->estado" />
            @endif
            <x-ui.btn size="sm" variant="secondary" icon="nav.quality" :href="route('quality.center', ['q' => $order->codigo])">
                Ir a Calidad →
            </x-ui.btn>
        </div>
    </x-ui.card>

    {{-- Historial de CARs --}}
    @if ($cars->isNotEmpty())
        <x-ui.card variant="solid" title="Solicitudes de Acción Correctiva · CAR ({{ $cars->count() }})" icon="state.car" class="space-y-2.5 border-bad/30">
            <ul class="space-y-2">
                @foreach ($cars as $car)
                    <li wire:key="op-car-{{ $car->id }}" class="rounded-xl border border-white/10 bg-white/4 p-3 text-xs space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono font-bold text-slate-100">{{ $car->codigo }} · Ciclo #{{ $car->numero_ciclo }}</span>
                            <x-ui.badge group="car_status" :value="$car->estado" />
                        </div>
                        <p class="text-slate-200"><strong>Motivo:</strong> {{ $car->motivo }}</p>
                        @if ($car->accion_requerida)
                            <p class="text-meta"><strong>Acción requerida:</strong> {{ $car->accion_requerida }}</p>
                        @endif
                        @if ($car->solucion_aplicada)
                            <p class="text-ok/90"><strong>Solución aplicada:</strong> {{ $car->solucion_aplicada }}</p>
                        @endif
                        <div class="text-meta">
                            Abierto por {{ $car->creator?->nombre ?? 'Calidad' }} · {{ Format::dateTime($car->creado_en) }}
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    {{-- Historial de Compuerta 2 --}}
    <x-ui.card variant="solid" title="Compuerta 2 · Inspección final ({{ $inspections->count() }})" icon="view.quality" class="space-y-3">
        <div class="flex justify-end">
            <x-ui.btn size="sm" variant="ghost" icon="action.inspect" :href="route('quality.center', ['compuerta' => 'inspecciones', 'q' => $order->codigo])">
                Ir a Compuerta 2 →
            </x-ui.btn>
        </div>

        @if ($inspections->isEmpty())
            <x-ui.empty
                icon="view.quality"
                title="Sin inspecciones finales registradas"
                hint="La inspección química, porosidad y dictamen final se registran en el módulo de Calidad una vez terminada la OT."
            >
                <x-ui.btn size="sm" variant="secondary" icon="nav.quality" :href="route('quality.center', ['compuerta' => 'inspecciones', 'q' => $order->codigo])">
                    Abrir en Calidad
                </x-ui.btn>
            </x-ui.empty>
        @else
            <ul class="space-y-2">
                @foreach ($inspections as $ins)
                    <li wire:key="op-ins-{{ $ins->id }}" class="rounded-xl border border-white/10 bg-white/3 p-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex items-center gap-2">
                                <strong class="font-mono text-slate-100">{{ $ins->workOrder?->codigo ?? Format::EMPTY }}</strong>
                                <x-ui.badge group="verdict" :value="$ins->dictamen" />
                            </div>
                            <div class="text-meta">
                                {{ $ins->user?->nombre ?? 'Calidad' }} · {{ Format::dateTime($ins->creado_en) }}
                                @if ($ins->observaciones)
                                    · {{ $ins->observaciones }}
                                @endif
                            </div>
                        </div>
                        @if ($ins->workOrder)
                            <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.quality', $ins->workOrder)">
                                PDF Calidad
                            </x-ui.btn>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>

