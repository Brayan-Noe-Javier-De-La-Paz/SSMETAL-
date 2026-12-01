@php
    use App\Support\Format;
    use App\Support\Ui\Presets;
@endphp

<section class="space-y-4">
    @if ($pendingModelOrders->isEmpty())
        <x-ui.empty
            icon="state.done"
            title="Sin pedidos esperando modelo en Almacén"
            hint="Cuando Ventas dé de alta un pedido sin modelo físico vinculado, aparecerá aquí para asignar su estante/repisa."
        />
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($pendingModelOrders as $order)
                <x-ui.card wire:key="pend-mod-{{ $order->id }}" variant="solid" class="space-y-3 row-accent-warn surface-interactive">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <button
                                type="button"
                                title="Ver ficha 360°"
                                x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })"
                                class="text-body font-bold text-slate-50 hover:text-ember-400 num cursor-pointer underline-offset-2 hover:underline text-left"
                            >
                                {{ $order->codigo }}
                            </button>
                            <div class="text-meta truncate">
                                {{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }} · {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                            </div>
                            <div class="text-sm text-slate-200 truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <x-ui.badge :variant="$order->modelo_recibido ? 'info' : 'warn'">
                            {{ $order->modelo_recibido ? 'Falta cerrar etapa 3' : 'Por recibir modelo' }}
                        </x-ui.badge>
                    </div>

                    @if ($canManageWarehouse)
                        <div class="space-y-2.5 pt-2 border-t border-white/10">
                            <div class="min-w-0">
                                <label class="{{ Presets::get('field.label') }}">Modelo físico en Almacén</label>
                                <select wire:model="selectedModelByOrder.{{ $order->id }}" class="{{ Presets::cls('field.control') }} text-sm">
                                    <option value="">Seleccionar modelo del catálogo…</option>
                                    @foreach ($allModelsOptions as $id => $label)
                                        <option value="{{ $id }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error("orderModel.{$order->id}")
                                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <button
                                    type="button"
                                    wire:click="setTab('modelos'); $set('showModelForm', true)"
                                    class="text-xs font-medium text-ember-400 hover:underline cursor-pointer"
                                >
                                    + Dar de alta modelo nuevo en catálogo
                                </button>
                                <x-ui.btn size="sm" variant="secondary" icon="action.check_off" wire:click="linkModelToOrder({{ $order->id }})">
                                    Confirmar recepción y pasar a Ingeniería
                                </x-ui.btn>
                            </div>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    @endif
</section>

