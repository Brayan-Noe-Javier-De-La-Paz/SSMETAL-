@php
    use App\Support\Format;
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
        <x-ui.table compact>
            <table>
                <thead>
                    <tr>
                        <th class="sticky-col">Pedido</th>
                        <th>Cliente / Producto</th>
                        <th>Estado / Modelo</th>
                        <th>Programación</th>
                        <th class="num hidden @[950px]/table:table-cell">Fusión</th>
                        <th class="num">Pendiente</th>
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
                            $commitmentDate = Format::date($order->purchaseOrder?->fecha_compromiso);
                            $poNumber = $order->purchaseOrder?->numero_interno ?: ($order->purchaseOrder?->numero_externo ?: '');
                            $clientName = $order->purchaseOrder?->client?->nombre ?? Format::EMPTY;
                            $productSummary = ($order->product?->nombre ?? Format::EMPTY)
                                . ($order->material?->nombre ? ' · ' . $order->material->nombre : '');
                            $processName = $order->processStatus?->nombre ?? Format::EMPTY;
                        @endphp
                        <tr wire:key="bl-row-{{ $order->id }}">
                            <td class="sticky-col">
                                <div class="font-bold text-slate-50 text-xs sm:text-sm tabular-nums whitespace-nowrap">{{ $order->codigo }}</div>
                                <div class="text-meta flex items-center gap-1.5 mt-0.5">
                                    <x-ui.badge variant="neutral">{{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }}</x-ui.badge>
                                    @if ($poNumber !== '')
                                        <span class="tabular-nums truncate max-w-24" title="{{ $poNumber }}">{{ $poNumber }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div
                                    class="font-medium text-slate-100 truncate max-w-40 @[1020px]/table:max-w-52 @[1140px]/table:max-w-64 @[1300px]/table:max-w-80 @[1480px]/table:max-w-md"
                                    title="{{ $clientName }}"
                                >
                                    {{ $clientName }}
                                </div>
                                <div
                                    class="text-meta truncate max-w-40 @[1020px]/table:max-w-52 @[1140px]/table:max-w-64 @[1300px]/table:max-w-80 @[1480px]/table:max-w-md"
                                    title="{{ $productSummary }}"
                                >
                                    {{ $productSummary }}
                                </div>
                            </td>
                            <td>
                                <div class="text-xs font-medium text-slate-200 truncate max-w-36 @[1200px]/table:max-w-44" title="{{ $processName }}">
                                    {{ $processName }}
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <x-ui.badge :variant="$order->modelo_recibido ? 'ok' : 'bad'">
                                        {{ $order->modelo_recibido ? 'Modelo listo' : 'Modelo faltante' }}
                                    </x-ui.badge>
                                    @if ($order->warehouseModel)
                                        <span class="text-meta tabular-nums">{{ $order->warehouseModel->codigo_interno }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <div x-data="{ editing: false }" class="space-y-1">
                                    <div x-show="!editing">
                                        @if ($canManage)
                                            <button
                                                type="button"
                                                x-on:click="editing = true"
                                                title="Clic para asignar o cambiar semana"
                                                class="inline-flex cursor-pointer rounded-full transition hover:brightness-115 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400"
                                            >
                                                @if ($order->inicio_programacion)
                                                    <x-ui.badge variant="info" icon="field.week">{{ $weekLabel }}</x-ui.badge>
                                                @else
                                                    <x-ui.badge variant="warn" icon="state.unassigned">Sin asignar</x-ui.badge>
                                                @endif
                                            </button>
                                        @else
                                            @if ($order->inicio_programacion)
                                                <x-ui.badge variant="info" icon="field.week">{{ $weekLabel }}</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="warn" icon="state.unassigned">Sin asignar</x-ui.badge>
                                            @endif
                                        @endif
                                    </div>

                                    @if ($canManage)
                                        <div x-show="editing" x-cloak class="space-y-1.5">
                                            <input
                                                type="date"
                                                wire:model="weekDateByOrder.{{ $order->id }}"
                                                class="w-36 rounded-lg bg-ink-950/90 border border-ember-400/40 px-2 py-1 text-base md:text-xs text-slate-100 focus:border-ember-400 focus:outline-none"
                                                aria-label="Asignar semana a {{ $order->codigo }}"
                                            />
                                            <div class="flex items-center gap-1">
                                                <x-ui.btn
                                                    size="sm"
                                                    variant="primary"
                                                    class="min-h-8 px-2.5 text-xs"
                                                    x-on:click="$wire.assignOrderWeek({{ $order->id }}).then(() => { editing = false })"
                                                >
                                                    Fijar
                                                </x-ui.btn>
                                                <x-ui.btn
                                                    size="sm"
                                                    variant="ghost"
                                                    icon="action.close"
                                                    class="min-h-8 px-2"
                                                    aria-label="Cancelar"
                                                    x-on:click="editing = false"
                                                />
                                            </div>
                                        </div>
                                    @endif

                                    <div class="text-meta tabular-nums" title="Fecha compromiso: {{ $commitmentDate }}">
                                        Comp. {{ $commitmentDate }}
                                    </div>
                                </div>
                            </td>
                            <td class="num hidden @[950px]/table:table-cell">
                                <div class="font-semibold text-slate-100 text-xs">{{ $unscheduledPieces }} pzas libres</div>
                                <div class="text-meta">
                                    {{ $committedOpen }} en fusión ({{ $meltStats['melts'] }})
                                </div>
                            </td>
                            <td class="num">
                                @if ($order->tipo_pedido === 'fundicion')
                                    <div class="font-semibold text-ember-400">{{ Format::kg($order->peso_por_fundir_kg, 0) }}</div>
                                    <div class="text-meta">{{ $pendingPieces }} / {{ $order->cantidad }} pzas</div>
                                @else
                                    <div class="font-semibold text-info">{{ Format::pieces($pendingPieces) }}</div>
                                    <div class="text-meta">De {{ $order->cantidad }}</div>
                                @endif
                                <div class="text-meta @[950px]/table:hidden">
                                    {{ $unscheduledPieces }} lib. · {{ $committedOpen }} fus. ({{ $meltStats['melts'] }})
                                </div>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <x-ui.btn
                                        size="sm"
                                        variant="ghost"
                                        icon="misc.rules"
                                        class="px-2.5"
                                        title="Ver checklist"
                                        aria-label="Checklist {{ $order->codigo }}"
                                        wire:click="openChecklist({{ $order->id }})"
                                    />
                                    @if ($canManage)
                                        <x-ui.btn
                                            size="sm"
                                            variant="ghost"
                                            icon="action.edit"
                                            class="px-2.5"
                                            title="Editar pedido"
                                            aria-label="Editar {{ $order->codigo }}"
                                            :href="route('orders.edit', $order)"
                                        />
                                    @endif
                                    @if ($canOperate)
                                        <x-ui.btn
                                            size="sm"
                                            variant="ghost"
                                            icon="action.create_work_order"
                                            class="px-2.5"
                                            title="Alta de OT"
                                            aria-label="Alta OT {{ $order->codigo }}"
                                            :href="route('work-orders.create', ['pedido' => $order->id])"
                                        />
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
                        $weekLabel = Format::isoWeek($order->anio_programacion, $order->semana_programacion);
                        $commitmentDate = Format::date($order->purchaseOrder?->fecha_compromiso);
                    @endphp
                    <x-ui.card wire:key="bl-card-{{ $order->id }}" variant="solid" class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-50 tabular-nums">{{ $order->codigo }}</div>
                                <div class="text-meta truncate">{{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}</div>
                            </div>
                            <x-ui.badge :variant="$order->modelo_recibido ? 'ok' : 'bad'">
                                {{ $order->modelo_recibido ? 'Modelo listo' : 'Sin modelo' }}
                            </x-ui.badge>
                        </div>
                        <div class="text-sm text-slate-200 truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-meta tabular-nums">
                            <span>{{ $order->inicio_programacion ? $weekLabel : 'Sin asignar' }}</span>
                            <span>Comp. {{ $commitmentDate }}</span>
                        </div>
                        <div class="flex items-center justify-between text-meta tabular-nums border-t border-white/10 pt-2">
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
                            @if ($canOperate)
                                <x-ui.btn size="sm" variant="ghost" icon="action.create_work_order" :href="route('work-orders.create', ['pedido' => $order->id])">Alta OT</x-ui.btn>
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
