@php
    use App\Support\Format;
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-4 min-w-0 w-full">
    @if ($orders->isEmpty())
        <x-ui.empty
            icon="nav.orders"
            title="Sin pedidos con estos filtros"
            hint="Ajusta los filtros de búsqueda o da de alta un nuevo pedido comercial."
        >
            @if ($hasFilters)
                <x-ui.btn variant="ghost" icon="action.filter_clear" wire:click="clearFilters">Limpiar filtros</x-ui.btn>
            @endif
        </x-ui.empty>
    @else
        <x-ui.table>
            <table>
                <thead>
                    <tr>
                        <th class="sticky-col">Pedido</th>
                        <th>Cliente / Producto</th>
                        <th>Flujo / Modelo</th>
                        <th>Estado</th>
                        <th>Semana</th>
                        <th class="text-right">Restantes / Fusión</th>
                        <th class="text-right">Pendiente</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        @php
                            $meltStats = $meltProgressByOrder[$order->id] ?? ['programmed' => 0, 'molded' => 0, 'poured' => 0, 'melts' => 0];
                            $pendingPieces = (int) $order->cantidad_pendiente;
                            $committedOpen = max(0, $meltStats['programmed'] - $meltStats['poured']);
                            $unscheduledPieces = max(0, $pendingPieces - $committedOpen);
                            $weekLabel = Format::isoWeek($order->anio_programacion, $order->semana_programacion);
                        @endphp
                        <tr wire:key="bl-row-{{ $order->id }}">
                            <td class="sticky-col">
                                <div class="font-bold text-slate-50 num whitespace-nowrap">{{ $order->codigo }}</div>
                                <div class="text-meta flex items-center gap-1.5 mt-0.5">
                                    <x-ui.badge variant="neutral">{{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }}</x-ui.badge>
                                    <span class="num">{{ $order->purchaseOrder?->numero_interno ?: ($order->purchaseOrder?->numero_externo ?: '') }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="font-medium text-slate-100 truncate max-w-52 lg:max-w-xs 2xl:max-w-md" title="{{ $order->purchaseOrder?->client?->nombre }}">
                                    {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                                </div>
                                <div class="text-meta truncate max-w-52 lg:max-w-xs 2xl:max-w-md" title="{{ $order->product?->nombre }}">
                                    {{ $order->product?->nombre ?? Format::EMPTY }} · {{ $order->material?->nombre ?? '' }}
                                </div>
                            </td>
                            <td>
                                <div class="flex flex-col gap-1 items-start">
                                    <x-ui.badge :variant="$order->modelo_recibido ? 'ok' : 'bad'">
                                        {{ $order->modelo_recibido ? 'Modelo listo' : 'Modelo faltante' }}
                                    </x-ui.badge>
                                    @if ($order->warehouseModel)
                                        <span class="text-meta num">{{ $order->warehouseModel->codigo_interno }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="text-sm text-slate-200">{{ $order->processStatus?->nombre ?? Format::EMPTY }}</div>
                                <div class="text-meta">Compromiso: <span class="num">{{ Format::date($order->purchaseOrder?->fecha_compromiso) }}</span></div>
                            </td>
                            <td>
                                @if ($order->inicio_programacion)
                                    <span class="text-meta num text-slate-200">{{ $weekLabel }}</span>
                                @else
                                    <x-ui.badge variant="warn" icon="state.unassigned">Sin asignar</x-ui.badge>
                                @endif
                                @if ($canManage)
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                        <input
                                            type="date"
                                            wire:model.blur="weekDateByOrder.{{ $order->id }}"
                                            class="rounded-lg bg-ink-900/90 border border-white/10 px-2 py-1 text-base md:text-xs text-slate-200"
                                            aria-label="Asignar semana a {{ $order->codigo }}"
                                        />
                                        <x-ui.btn size="sm" variant="ghost" wire:click="assignOrderWeek({{ $order->id }})">Fijar</x-ui.btn>
                                    </div>
                                @endif
                            </td>
                            <td class="text-right num whitespace-nowrap">
                                <div class="font-semibold text-slate-100">{{ $unscheduledPieces }} pzas libres</div>
                                <div class="text-meta">
                                    {{ $committedOpen }} en fusión ({{ $meltStats['melts'] }})
                                </div>
                            </td>
                            <td class="text-right num whitespace-nowrap">
                                @if ($order->tipo_pedido === 'fundicion')
                                    <div class="font-semibold text-ember-400">{{ Format::kg($order->peso_por_fundir_kg, 0) }}</div>
                                    <div class="text-meta">{{ $pendingPieces }} / {{ $order->cantidad }} pzas</div>
                                @else
                                    <div class="font-semibold text-info">{{ Format::pieces($pendingPieces) }}</div>
                                    <div class="text-meta">De {{ $order->cantidad }}</div>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <x-ui.btn size="sm" variant="ghost" icon="misc.rules" aria-label="Checklist {{ $order->codigo }}" wire:click="openChecklist({{ $order->id }})" />
                                    @if ($canManage)
                                        <x-ui.btn size="sm" variant="ghost" icon="action.edit" aria-label="Editar {{ $order->codigo }}" :href="route('orders.edit', $order)" />
                                    @endif
                                    @if ($canOperate)
                                        <x-ui.btn size="sm" variant="ghost" icon="action.create_work_order" aria-label="Alta OT {{ $order->codigo }}" :href="route('work-orders.create', ['pedido' => $order->id])" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <x-slot:cards>
                @foreach ($orders as $order)
                    @php
                        $meltStats = $meltProgressByOrder[$order->id] ?? ['programmed' => 0, 'molded' => 0, 'poured' => 0, 'melts' => 0];
                        $pendingPieces = (int) $order->cantidad_pendiente;
                        $committedOpen = max(0, $meltStats['programmed'] - $meltStats['poured']);
                        $unscheduledPieces = max(0, $pendingPieces - $committedOpen);
                    @endphp
                    <x-ui.card wire:key="bl-card-{{ $order->id }}" variant="solid" class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-50 num">{{ $order->codigo }}</div>
                                <div class="text-meta">{{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}</div>
                            </div>
                            <x-ui.badge :variant="$order->modelo_recibido ? 'ok' : 'bad'">
                                {{ $order->modelo_recibido ? 'Modelo listo' : 'Sin modelo' }}
                            </x-ui.badge>
                        </div>
                        <div class="text-sm text-slate-200 truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                        <div class="flex items-center justify-between text-meta num border-t border-white/10 pt-2">
                            <span>{{ $unscheduledPieces }} pzas libres · {{ $committedOpen }} en fusión</span>
                            <strong class="text-ember-400">
                                {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : Format::pieces($pendingPieces) }}
                            </strong>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <x-ui.btn size="sm" variant="ghost" icon="misc.rules" wire:click="openChecklist({{ $order->id }})">Checklist</x-ui.btn>
                            @if ($canManage)
                                <x-ui.btn size="sm" variant="ghost" icon="action.edit" :href="route('orders.edit', $order)">Editar</x-ui.btn>
                            @endif
                        </div>
                    </x-ui.card>
                @endforeach
            </x-slot:cards>
        </x-ui.table>

        <div class="pt-2">
            {{ $orders->links() }}
        </div>
    @endif
</div>

