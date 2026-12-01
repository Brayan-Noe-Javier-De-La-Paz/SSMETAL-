@php
    use App\Support\Format;

    $canManage = auth()->user()?->canManage() ?? false;
@endphp

<section class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <x-ui.card title="Sin programar" icon="kpi.unscheduled" variant="solid" class="space-y-3">
        @if ($unscheduledOrders->isEmpty())
            <x-ui.empty icon="state.done" title="Todo programado" hint="No hay partidas pendientes sin fecha asignada." />
        @else
            <div class="divide-y divide-white/10">
                @foreach ($unscheduledOrders as $order)
                    <a
                        wire:key="unscheduled-{{ $order->id }}"
                        href="{{ $canManage ? route('orders.edit', $order) : route('backlog', ['q' => $order->codigo]) }}"
                        class="flex items-center justify-between gap-3 py-2.5 hover:bg-white/5 rounded-lg px-2 -mx-2 transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="text-body font-semibold text-slate-100 num truncate">{{ $order->codigo }}</div>
                            <div class="text-meta truncate" title="{{ $order->product?->nombre }}">
                                {{ $order->purchaseOrder?->client?->nombre ?? 'Cliente' }} · {{ $order->product?->nombre ?? 'Pieza' }}
                            </div>
                        </div>
                        <span class="text-meta num shrink-0">
                            {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : Format::pieces($order->cantidad_pendiente) }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    <x-ui.card title="Modelos faltantes" icon="kpi.missing_models" variant="solid" class="space-y-3">
        @if ($missingModelOrders->isEmpty())
            <x-ui.empty icon="state.done" title="Modelos listos" hint="Todas las partidas de fundición tienen modelo recibido." />
        @else
            <div class="divide-y divide-white/10">
                @foreach ($missingModelOrders as $order)
                    <a
                        wire:key="missing-model-{{ $order->id }}"
                        href="{{ $canManage ? route('orders.edit', $order) : route('backlog', ['q' => $order->codigo]) }}"
                        class="flex items-center justify-between gap-3 py-2.5 hover:bg-white/5 rounded-lg px-2 -mx-2 transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="text-body font-semibold text-bad num truncate">{{ $order->codigo }}</div>
                            <div class="text-meta truncate" title="{{ $order->product?->nombre }}">
                                {{ $order->purchaseOrder?->client?->nombre ?? 'Cliente' }} · {{ $order->product?->nombre ?? 'Pieza' }}
                            </div>
                        </div>
                        <x-ui.badge variant="bad" icon="state.model_pending">Falta</x-ui.badge>
                    </a>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    <x-ui.card title="OTs con retraso" icon="state.late" variant="solid" class="space-y-3">
        @if ($delayedWos->isEmpty())
            <x-ui.empty icon="state.done" title="Sin OTs retrasadas" hint="Las órdenes activas cumplen su tiempo estimado." />
        @else
            <div class="divide-y divide-white/10">
                @foreach ($delayedWos as $wo)
                    <a
                        wire:key="delayed-wo-{{ $wo->id }}"
                        href="{{ route('process') }}"
                        class="flex items-center justify-between gap-3 py-2.5 hover:bg-white/5 rounded-lg px-2 -mx-2 transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="text-body font-semibold text-warn num truncate">{{ $wo->codigo }}</div>
                            <div class="text-meta truncate">
                                {{ $wo->furnace?->nombre ?? 'Sin horno' }} · {{ $wo->fase ?: 'En curso' }}
                            </div>
                        </div>
                        <span class="text-meta num shrink-0">{{ Format::percent($wo->avance) }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </x-ui.card>
</section>

