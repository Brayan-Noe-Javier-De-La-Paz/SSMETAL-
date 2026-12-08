@php
    use App\Support\Labels;
@endphp

<div class="rounded-xl border border-info/40 bg-info/10 p-4 space-y-4">
    <div class="flex items-start gap-3">
        <span class="h-10 w-10 rounded-xl border border-info/40 bg-info/15 text-info flex items-center justify-center shrink-0">
            <x-ui.icon name="phase.model_release" size="md" />
        </span>
        <div>
            <h3 class="text-section text-slate-50">Enviado a Control de calidad</h3>
            <p class="text-meta mt-0.5">
                El modelo ya fue turnado al área de Calidad. La liberación o el rechazo con incidencia CAR o SCAR se realiza exclusivamente en la vista Control de calidad.
            </p>
        </div>
    </div>

    <div class="rounded-xl border border-white/10 bg-ink-950/60 px-3 py-2 text-xs text-slate-200 flex flex-wrap gap-x-4 gap-y-1">
        <span><strong class="text-slate-400">Origen:</strong> {{ Labels::get('model_origin', $order->modelo_origen) }}</span>
        @if ($order->acreditacion_visual_notas)
            <span><strong class="text-slate-400">Condición física:</strong> {{ $order->acreditacion_visual_notas }}</span>
        @endif
    </div>

    <div class="flex flex-wrap gap-2">
        <x-ui.btn
            size="sm"
            variant="primary"
            icon="nav.quality"
            :href="route('quality.center', ['compuerta' => 'modelos', 'filtro' => 'ready', 'q' => $order->codigo])"
        >
            Ir a Control de calidad
        </x-ui.btn>
        <x-ui.btn
            size="sm"
            variant="ghost"
            icon="misc.rules"
            :href="route('orders.progress', $order)"
        >
            Ver progreso completo
        </x-ui.btn>
    </div>
</div>
