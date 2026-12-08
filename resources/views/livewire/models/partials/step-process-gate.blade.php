@php
    $stage = $eval['current_stage'];
@endphp

<div class="rounded-xl border border-ok/40 bg-ok/10 p-4 space-y-3">
    <div class="flex items-start gap-3">
        <span class="h-10 w-10 rounded-xl border border-ok/40 bg-ok/15 text-ok flex items-center justify-center shrink-0">
            <x-ui.icon name="state.done" size="md" />
        </span>
        <div>
            <h3 class="text-section text-slate-50">
                @if ($stage === 'cerrado')
                    Modelo liberado · Pedido Solo Modelo concluido
                @elseif ($stage === 'listo_planeacion')
                    Hoja de Proceso aprobada · Listo para Planeación
                @else
                    Modelo liberado por Calidad · Listo en puerta de Hoja de Proceso
                @endif
            </h3>
            <p class="text-meta mt-0.5">
                @if ($stage === 'cerrado')
                    Calidad liberó este herramental y el pedido quedó cerrado correctamente.
                @elseif ($stage === 'listo_planeacion')
                    Ingeniería completó la Hoja de Proceso; Samuel ya puede programar este pedido en Planeación.
                @else
                    La cadena Dibujo → Modelo → Calidad ya quedó liberada. Ingeniería debe cargar la Hoja de Proceso para habilitar Planeación.
                @endif
            </p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @if ($stage === 'hoja_proceso')
            <x-ui.btn size="sm" variant="primary" icon="nav.engineering" :href="route('engineering.index', ['q' => $order->codigo])">
                Ir a Hoja de Proceso
            </x-ui.btn>
        @elseif ($stage === 'listo_planeacion')
            <x-ui.btn size="sm" variant="primary" icon="nav.orders" :href="route('backlog', ['q' => $order->codigo])">
                Ir al Backlog
            </x-ui.btn>
        @endif
        <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">
            Ver progreso completo
        </x-ui.btn>
    </div>
</div>

