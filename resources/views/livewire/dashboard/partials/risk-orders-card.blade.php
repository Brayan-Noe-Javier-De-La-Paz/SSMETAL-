@php
    use App\Support\Format;
@endphp

<x-ui.card title="Compromisos próximos y vencidos" icon="state.late" variant="solid" class="space-y-4">
    @if ($riskOrders->isEmpty())
        <x-ui.empty
            icon="state.done"
            title="Sin compromisos en riesgo"
            hint="No hay pedidos con saldo pendiente próximos a vencer en los siguientes 7 días."
        />
    @else
        <x-ui.table>
            <table>
                <thead>
                    <tr>
                        <th class="sticky-col">
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="nav.orders" size="sm" class="text-ember-400" />
                                <span>Pedido</span>
                            </span>
                        </th>
                        <th>
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="kpi.company" size="sm" class="text-ember-400" />
                                <span>Empresa</span>
                            </span>
                        </th>
                        <th>
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="nav.users" size="sm" class="text-ember-400" />
                                <span>Cliente</span>
                            </span>
                        </th>
                        <th>
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="field.date" size="sm" class="text-ember-400" />
                                <span>Compromiso</span>
                            </span>
                        </th>
                        <th class="hidden xl:table-cell">
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="nav.models_flow" size="sm" class="text-ember-400" />
                                <span>Proceso</span>
                            </span>
                        </th>
                        <th class="num">
                            <span class="inline-flex items-center justify-end gap-1.5">
                                <x-ui.icon name="kpi.pending_kg" size="sm" class="text-ember-400" />
                                <span>Pendiente</span>
                            </span>
                        </th>
                        <th><span class="sr-only">Detalle</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riskOrders as $order)
                        @php
                            $commitment = $order->purchaseOrder?->fecha_compromiso;
                            $isOverdue = $commitment && $commitment->lt($today);
                        @endphp
                        <tr wire:key="risk-row-{{ $order->id }}" class="{{ $isOverdue ? 'row-accent-bad' : 'row-accent-warn' }}">
                            <td class="sticky-col whitespace-nowrap">
                                <a
                                    href="{{ route('orders.progress', $order) }}"
                                    class="font-semibold text-ember-400 hover:underline num"
                                >
                                    {{ $order->codigo }}
                                </a>
                                @if ($order->bloqueo_motivo)
                                    <div class="mt-1">
                                        <x-ui.badge variant="bad">Detenido</x-ui.badge>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <x-ui.badge icon="state.company">
                                    {{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }}
                                </x-ui.badge>
                            </td>
                            <td>
                                <div class="font-medium text-slate-100 truncate max-w-64" title="{{ $order->purchaseOrder?->client?->nombre }}">
                                    {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                                </div>
                                <div class="text-meta truncate max-w-64" title="{{ $order->product?->nombre }}">
                                    {{ $order->product?->nombre ?? Format::EMPTY }}
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <x-ui.badge :variant="$isOverdue ? 'bad' : 'warn'" icon="field.date">
                                    {{ Format::date($commitment) }}
                                </x-ui.badge>
                            </td>
                            <td class="hidden xl:table-cell">{{ $order->processStatus?->nombre ?? Format::EMPTY }}</td>
                            <td class="num font-semibold whitespace-nowrap">
                                {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : Format::pieces($order->cantidad_pendiente) }}
                            </td>
                            <td class="text-right">
                                <x-ui.btn
                                    size="icon"
                                    variant="ghost"
                                    icon="action.view"
                                    aria-label="Ver progreso de {{ $order->codigo }}"
                                    :href="route('orders.progress', $order)"
                                />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <x-slot:cards>
                @foreach ($riskOrders as $order)
                    @php
                        $commitment = $order->purchaseOrder?->fecha_compromiso;
                        $isOverdue = $commitment && $commitment->lt($today);
                    @endphp
                    <x-ui.card wire:key="risk-card-{{ $order->id }}" variant="solid" class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <a
                                href="{{ route('orders.progress', $order) }}"
                                class="font-semibold text-ember-400 hover:underline num"
                            >
                                {{ $order->codigo }}
                            </a>
                            <div class="flex items-center gap-1.5">
                                @if ($order->bloqueo_motivo)
                                    <x-ui.badge variant="bad">Detenido</x-ui.badge>
                                @endif
                                <x-ui.badge :variant="$isOverdue ? 'bad' : 'warn'" icon="field.date">
                                    {{ Format::date($commitment) }}
                                </x-ui.badge>
                            </div>
                        </div>
                        <div class="text-body truncate">{{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}</div>
                        <div class="flex items-center justify-between gap-2 text-meta">
                            <span class="truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</span>
                            <span class="num font-semibold text-slate-100 shrink-0">
                                {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : Format::pieces($order->cantidad_pendiente) }}
                            </span>
                        </div>
                    </x-ui.card>
                @endforeach
            </x-slot:cards>
        </x-ui.table>
    @endif
</x-ui.card>

