@php
    use App\Support\Format;
    use App\Support\Ui\Presets;
@endphp

<section class="space-y-4">
    @if ($gate1Rows === [])
        <x-ui.empty
            icon="phase.model_release"
            title="Sin pedidos para revisión de modelo"
            hint="Los pedidos activos para liberar en Compuerta 1 aparecerán aquí."
        />
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($gate1Rows as $row)
                @php
                    $order = $row['order'];
                    $step = $row['step'];
                    $released = $step?->estado === 'completado';
                @endphp
                <x-ui.card wire:key="gate1-{{ $order->id }}" variant="solid" class="space-y-3">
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
                        <x-ui.badge group="checklist_status" :value="$step?->estado ?? 'pendiente'" />
                    </div>

                    @if ($order->warehouseModel)
                        <div class="text-meta flex items-center gap-1.5">
                            <x-ui.icon name="nav.warehouse" size="sm" class="text-ember-400" />
                            <span>
                                {{ $order->warehouseModel->codigo_interno }} ·
                                {{ collect([$order->warehouseModel->zona, $order->warehouseModel->estante, $order->warehouseModel->repisa])->filter()->implode(' / ') ?: 'Sin estante' }}
                            </span>
                        </div>
                    @endif

                    @if ($canInspect)
                        <div class="space-y-2 pt-2 border-t border-white/10">
                            <input
                                type="text"
                                wire:model.blur="notesByOrder.{{ $order->id }}"
                                placeholder="Observaciones (obligatorio si se rechaza)…"
                                class="{{ Presets::cls('field.control') }} text-sm"
                            />
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-ui.btn size="sm" variant="ghost" icon="misc.rules" x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })">
                                    Ver ficha 360°
                                </x-ui.btn>
                                <div class="flex flex-wrap gap-1.5">
                                    <x-ui.btn size="sm" variant="danger" icon="state.rejected" wire:click="releaseModel({{ $order->id }}, false)">
                                        Rechazar
                                    </x-ui.btn>
                                    @if (! $released)
                                        <x-ui.btn size="sm" variant="secondary" icon="state.approved" wire:click="releaseModel({{ $order->id }}, true)">
                                            Liberar modelo
                                        </x-ui.btn>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-white/10">
                            <span class="text-meta truncate">{{ $step?->notas ?: 'Sin observaciones' }}</span>
                            <x-ui.btn size="sm" variant="ghost" icon="misc.rules" x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })">
                                Ver ficha 360°
                            </x-ui.btn>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    @endif
</section>

