@php
    use App\Support\Format;
@endphp

<section class="space-y-4">
    @if ($shippingOrders->isEmpty())
        <x-ui.empty
            icon="nav.logistics"
            title="Sin lotes listos para embarque"
            hint="Aparecerán aquí los pedidos cuya Inspección Final de Calidad (etapa 12) haya sido liberada."
        />
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($shippingOrders as $order)
                @php
                    $shipStep = $order->checklistSteps->firstWhere('numero', 13);
                    $shipped = $shipStep?->estado === 'completado';
                @endphp
                <x-ui.card wire:key="ship-order-{{ $order->id }}" variant="solid" class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-body font-bold text-slate-50 num">{{ $order->codigo }}</div>
                            <div class="text-meta truncate">
                                {{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }} · {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                            </div>
                            <div class="text-sm text-slate-200 truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <x-ui.badge group="checklist_status" :value="$shipStep?->estado ?? 'pendiente'" />
                    </div>

                    @if ($order->warehouseModel)
                        <div class="text-meta flex items-center gap-1.5">
                            <x-ui.icon name="nav.warehouse" size="sm" class="text-ember-400" />
                            <span>Modelo {{ $order->warehouseModel->codigo_interno }}</span>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
                        <x-ui.btn size="sm" variant="ghost" icon="misc.rules" x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })">
                            Ver ficha 360°
                        </x-ui.btn>

                        @if ($canManageWarehouse && ! $shipped)
                            <x-ui.btn size="sm" variant="primary" icon="phase.shipping" wire:click="completeShipping({{ $order->id }})">
                                Registrar envío / entrega
                            </x-ui.btn>
                        @endif
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</section>

