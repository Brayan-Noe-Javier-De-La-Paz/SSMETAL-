@php
    use App\Support\Format;
    use App\Support\Modules;

    $blockedOrders = $attention['blocked_orders'];
    $openCars = $attention['open_cars'];
    $hasAttentionItems = $blockedOrders->isNotEmpty() || $openCars->isNotEmpty();

    $gateRows = array_values(array_filter([
        ['key' => 'unscheduled', 'label' => 'Sin programar en agenda', 'count' => $gates['unscheduled_orders'], 'route' => route('backlog'), 'icon' => 'kpi.unscheduled', 'visible' => Modules::enabled('backlog')],
        ['key' => 'gate1', 'label' => 'Liberación de modelo', 'count' => $gates['gate1_quality'], 'route' => route('quality.center'), 'icon' => 'nav.quality', 'visible' => Modules::enabled('quality_gate1')],
        ['key' => 'engineering', 'label' => 'Hojas de proceso', 'count' => $gates['engineering_pending'], 'route' => route('engineering.index'), 'icon' => 'nav.engineering', 'visible' => Modules::enabled('engineering_sheet')],
        ['key' => 'machining', 'label' => 'Cola de Maquinados', 'count' => $gates['machining_queue'], 'route' => route('machining.queue'), 'icon' => 'nav.machining', 'visible' => Modules::enabled('machining')],
        ['key' => 'shipping', 'label' => 'Pendientes de embarque', 'count' => $gates['shipping_pending'], 'route' => route('warehouse.models'), 'icon' => 'nav.logistics', 'visible' => Modules::enabled('warehouse_shipping')],
    ], fn (array $row): bool => $row['visible']));
@endphp

<section class="grid gap-5 grid-cols-1 xl:grid-cols-2">
    {{-- Bloqueos y CARs por destrabar --}}
    <x-ui.card title="Bloqueos y CARs por destrabar" icon="state.car" variant="solid" class="space-y-4">
        @if (! $hasAttentionItems)
            <x-ui.empty
                icon="state.done"
                title="Sin bloqueos ni CARs activos"
                hint="No hay pedidos detenidos manualmente ni solicitudes CAR abiertas en este momento."
            />
        @else
            <div class="space-y-2.5">
                @foreach ($blockedOrders as $order)
                    <div wire:key="blk-{{ $order->id }}" class="rounded-xl border border-bad/25 bg-bad/6 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-slate-100 num whitespace-nowrap">{{ $order->codigo }}</span>
                                <x-ui.badge variant="bad" icon="action.block">Detenido</x-ui.badge>
                                @if ($order->purchaseOrder?->company?->codigo)
                                    <x-ui.badge icon="state.company">{{ $order->purchaseOrder->company->codigo }}</x-ui.badge>
                                @endif
                            </div>
                            <p class="text-body text-slate-200 truncate" title="{{ $order->bloqueo_motivo }}">
                                {{ $order->bloqueo_motivo }}
                            </p>
                            <p class="text-meta truncate" title="{{ $order->purchaseOrder?->client?->nombre }} · {{ $order->product?->nombre }}">
                                {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }} · {{ $order->product?->nombre ?? Format::EMPTY }}
                            </p>
                        </div>
                        <x-ui.btn
                            size="sm"
                            variant="secondary"
                            icon="action.view"
                            class="shrink-0"
                            :href="route('orders.progress', $order)"
                        >
                            Ver progreso
                        </x-ui.btn>
                    </div>
                @endforeach

                @foreach ($openCars as $car)
                    <div wire:key="car-{{ $car->id }}" class="rounded-xl border border-warn/25 bg-warn/6 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-slate-100 num whitespace-nowrap">{{ $car->codigo }}</span>
                                <x-ui.badge group="car_status" :value="$car->estado" />
                                @if ($car->order?->codigo)
                                    <span class="text-meta num whitespace-nowrap">{{ $car->order->codigo }}</span>
                                @endif
                            </div>
                            @php $cleanCarReason = \App\Support\CarDetailFormatter::shortReason($car->motivo); @endphp
                            <p class="text-body text-slate-200 truncate" title="{{ $cleanCarReason }}">
                                {{ $cleanCarReason }}
                            </p>
                            <p class="text-meta truncate" title="{{ $car->order?->purchaseOrder?->client?->nombre }} · {{ $car->order?->product?->nombre }}">
                                {{ $car->order?->purchaseOrder?->client?->nombre ?? Format::EMPTY }} · {{ $car->order?->product?->nombre ?? Format::EMPTY }}
                            </p>
                        </div>
                        @if ($car->pedido_id)
                            <x-ui.btn
                                size="sm"
                                variant="secondary"
                                icon="action.view"
                                class="shrink-0"
                                :href="route('orders.progress', $car->pedido_id)"
                            >
                                Ver progreso
                            </x-ui.btn>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    {{-- Pendientes de liberación y almacén de modelos --}}
    <x-ui.card title="Pendientes de liberación y almacén de modelos" icon="nav.warehouse" variant="solid" class="space-y-4">
        <div class="space-y-2">
            @foreach ($gateRows as $row)
                <a
                    href="{{ $row['route'] }}"
                    wire:key="gate-{{ $row['key'] }}"
                    class="flex items-center justify-between gap-3 rounded-xl border border-white/10 bg-white/3 px-3.5 py-2.5 min-h-11 transition-colors hover:border-white/20 hover:bg-white/6"
                >
                    <span class="flex items-center gap-2.5 min-w-0 text-body text-slate-200">
                        <x-ui.icon :name="$row['icon']" size="sm" class="text-ember-400" />
                        <span class="truncate">{{ $row['label'] }}</span>
                    </span>
                    <x-ui.badge :variant="$row['count'] > 0 ? 'ember' : 'neutral'">
                        {{ Format::number($row['count']) }}
                    </x-ui.badge>
                </a>
            @endforeach
        </div>

        <div class="pt-3 border-t border-white/10 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-label">Inventario en almacén de modelos</span>
                <x-ui.btn size="sm" variant="ghost" icon="nav.warehouse" :href="route('warehouse.models')" class="min-h-8 px-2.5 text-xs">
                    Ir al almacén
                </x-ui.btn>
            </div>
            <div class="grid gap-3 grid-cols-3">
                <div class="rounded-xl bg-white/3 border border-white/5 p-3 space-y-0.5 min-w-0">
                    <div class="text-label truncate">Registrados</div>
                    <div class="text-h3 num">{{ Format::number($gates['models_total']) }}</div>
                </div>
                <div class="rounded-xl bg-white/3 border border-white/5 p-3 space-y-0.5 min-w-0">
                    <div class="text-label truncate">En resguardo</div>
                    <div class="text-h3 num text-ok">{{ Format::number($gates['models_stored']) }}</div>
                </div>
                <div class="rounded-xl bg-white/3 border border-white/5 p-3 space-y-0.5 min-w-0">
                    <div class="text-label truncate">En planta / ing.</div>
                    <div class="text-h3 num text-ember-400">{{ Format::number($gates['models_in_use']) }}</div>
                </div>
            </div>
        </div>
    </x-ui.card>
</section>
