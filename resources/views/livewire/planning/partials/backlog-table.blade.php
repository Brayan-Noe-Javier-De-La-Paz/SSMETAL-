@php
    use App\Support\Format;
    use App\Support\Modules;

    $today = today();
    $soon = today()->addDays(7);
    $showOts = Modules::enabled('production_ots');
    $showMelting = Modules::enabled('melting_planner');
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
                        @if ($showMelting)
                            <th class="num hidden @[950px]/table:table-cell">Fusión</th>
                        @endif
                        <th class="num">Pendiente</th>
                        <th class="text-right">Siguiente paso</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        @php
                            $meltStats = $meltProgressByOrder[$order->id] ?? ['programmed' => 0, 'molded' => 0, 'poured' => 0, 'melts' => 0];
                            $pendingPieces = (int) $order->cantidad_pendiente;
                            $totalPieces = max(1, (int) $order->cantidad);
                            $donePct = (int) min(100, max(0, round((($totalPieces - $pendingPieces) / $totalPieces) * 100)));
                            $committedOpen = max(0, $meltStats['programmed'] - $meltStats['poured']);
                            $unscheduledPieces = max(0, $pendingPieces - $committedOpen);
                            $weekLabel = Format::isoWeek($order->anio_programacion, $order->semana_programacion);
                            $commitment = $order->purchaseOrder?->fecha_compromiso;
                            $commitmentDate = Format::date($commitment);
                            $poNumber = $order->purchaseOrder?->numero_interno ?: ($order->purchaseOrder?->numero_externo ?: '');
                            $clientName = $order->purchaseOrder?->client?->nombre ?? Format::EMPTY;
                            $productSummary = ($order->product?->nombre ?? Format::EMPTY)
                                . ($order->material?->nombre ? ' · ' . $order->material->nombre : '');
                            $processName = $order->processStatus?->nombre ?? Format::EMPTY;
                            $hasActiveOt = $order->workOrders->contains('estado', 'en_proceso');
                            $readyForOt = ($order->tipo_pedido === 'modelo' || $order->modelo_recibido) && $pendingPieces > 0;
                            $isOverdue = $commitment && $commitment->lt($today) && $pendingPieces > 0;
                            $isSoon = $commitment && $commitment->lte($soon) && $pendingPieces > 0;

                            $rowAccent = match (true) {
                                (bool) $order->bloqueo_motivo || ($order->tipo_pedido === 'fundicion' && ! $order->modelo_recibido) || $isOverdue => 'row-accent-bad',
                                ! $order->inicio_programacion || $isSoon => 'row-accent-warn',
                                $hasActiveOt => 'row-accent-info',
                                default => 'row-accent-ok',
                            };
                        @endphp
                        <tr wire:key="bl-row-{{ $order->id }}" class="{{ $rowAccent }}">
                            <td class="sticky-col">
                                <a
                                    href="{{ route('orders.progress', $order) }}"
                                    title="Ver progreso del pedido"
                                    class="font-bold text-slate-50 hover:text-ember-400 text-xs sm:text-sm tabular-nums whitespace-nowrap underline-offset-2 hover:underline transition-colors text-left"
                                >
                                    {{ $order->codigo }}
                                </a>
                                <div class="text-meta flex flex-wrap items-center gap-1.5 mt-0.5">
                                    <x-ui.badge variant="neutral">{{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }}</x-ui.badge>
                                    @if ($poNumber !== '')
                                        <span class="tabular-nums truncate max-w-24" title="{{ $poNumber }}">{{ $poNumber }}</span>
                                    @endif
                                    @if ($order->bloqueo_motivo)
                                        <x-ui.badge variant="bad" icon="action.block">{{ $order->bloqueo_motivo }}</x-ui.badge>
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
                                                class="group inline-flex items-center gap-1 cursor-pointer rounded-full transition hover:brightness-115 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400"
                                            >
                                                @if ($order->inicio_programacion)
                                                    <x-ui.badge variant="info" icon="field.week">{{ $weekLabel }}</x-ui.badge>
                                                @else
                                                    <x-ui.badge variant="warn" icon="state.unassigned">Sin asignar</x-ui.badge>
                                                @endif
                                                <x-ui.icon name="action.edit" size="sm" class="size-3.5 text-slate-500 group-hover:text-ember-400 transition-colors" />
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

                                    <div class="text-meta tabular-nums {{ $isOverdue ? 'text-bad font-semibold' : ($isSoon ? 'text-warn' : '') }}" title="Fecha compromiso: {{ $commitmentDate }}">
                                        Comp. {{ $commitmentDate }}
                                    </div>
                                </div>
                            </td>
                            @if ($showMelting)
                                <td class="num hidden @[950px]/table:table-cell">
                                    <div class="font-semibold text-slate-100 text-xs">{{ $unscheduledPieces }} pzas libres</div>
                                    <div class="text-meta">
                                        {{ $committedOpen }} en fusión ({{ $meltStats['melts'] }})
                                    </div>
                                </td>
                            @endif
                            <td class="num">
                                @if ($order->tipo_pedido === 'fundicion')
                                    <div class="font-semibold text-ember-400">{{ Format::kg($order->peso_por_fundir_kg, 0) }}</div>
                                    <div class="text-meta">{{ $pendingPieces }} / {{ $order->cantidad }} pzas</div>
                                @else
                                    <div class="font-semibold text-info">{{ Format::pieces($pendingPieces) }}</div>
                                    <div class="text-meta">De {{ $order->cantidad }}</div>
                                @endif
                                <div class="mt-1.5 ml-auto w-20">
                                    <x-ui.progress :value="$donePct" :label="'Avance de ' . $order->codigo" />
                                </div>
                                @if ($showMelting)
                                    <div class="text-meta @[950px]/table:hidden mt-0.5">
                                        {{ $unscheduledPieces }} lib. · {{ $committedOpen }} fus. ({{ $meltStats['melts'] }})
                                    </div>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($showOts && $canOperate && $readyForOt && ! $hasActiveOt)
                                        <x-ui.btn
                                            size="sm"
                                            variant="secondary"
                                            icon="action.create_work_order"
                                            :href="route('work-orders.create', ['pedido' => $order->id])"
                                        >
                                            Levantar OT
                                        </x-ui.btn>
                                    @elseif ($showOts && $hasActiveOt)
                                        <x-ui.btn
                                            size="sm"
                                            variant="secondary"
                                            icon="nav.furnaces"
                                            :href="route('process')"
                                        >
                                            Ver OT
                                        </x-ui.btn>
                                    @else
                                        <x-ui.btn
                                            size="sm"
                                            variant="ghost"
                                            icon="misc.rules"
                                            :href="route('orders.progress', $order)"
                                        >
                                            Ver progreso
                                        </x-ui.btn>
                                    @endif

                                    <div x-data="{ menu: false }" class="relative">
                                        <x-ui.btn
                                            size="sm"
                                            variant="ghost"
                                            icon="action.more"
                                            class="px-2"
                                            aria-label="Más acciones para {{ $order->codigo }}"
                                            x-on:click="menu = !menu"
                                            x-on:click.outside="menu = false"
                                        />
                                        <div
                                            x-show="menu"
                                            x-cloak
                                            x-transition.opacity.duration.150ms
                                            class="absolute right-0 mt-1.5 w-52 rounded-xl glass-modal border border-white/15 p-1.5 shadow-glass z-30 text-left space-y-1"
                                        >
                                            <a
                                                href="{{ route('orders.progress', $order) }}"
                                                class="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-200 hover:bg-white/10"
                                            >
                                                <x-ui.icon name="misc.rules" size="sm" class="text-ember-400" />
                                                <span>Progreso y Checklist</span>
                                            </a>
                                            @if ($canManage)
                                                <a
                                                    href="{{ route('orders.edit', $order) }}"
                                                    class="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-200 hover:bg-white/10"
                                                >
                                                    <x-ui.icon name="action.edit" size="sm" class="text-slate-400" />
                                                    <span>Editar pedido</span>
                                                </a>
                                            @endif
                                            @if ($showOts && $canOperate)
                                                <a
                                                    href="{{ route('work-orders.create', ['pedido' => $order->id]) }}"
                                                    class="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-200 hover:bg-white/10"
                                                >
                                                    <x-ui.icon name="action.create_work_order" size="sm" class="text-slate-400" />
                                                    <span>Nueva orden de trabajo</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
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
                        $commitment = $order->purchaseOrder?->fecha_compromiso;
                        $commitmentDate = Format::date($commitment);
                        $readyForOt = ($order->tipo_pedido === 'modelo' || $order->modelo_recibido) && $pendingPieces > 0;
                        $cardAccent = ($order->tipo_pedido === 'fundicion' && ! $order->modelo_recibido) ? 'row-accent-bad' : ($order->inicio_programacion ? 'row-accent-ok' : 'row-accent-warn');
                    @endphp
                    <x-ui.card wire:key="bl-card-{{ $order->id }}" variant="solid" class="space-y-2.5 {{ $cardAccent }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a
                                    href="{{ route('orders.progress', $order) }}"
                                    title="Ver progreso del pedido"
                                    class="font-bold text-slate-50 hover:text-ember-400 tabular-nums underline-offset-2 hover:underline text-left"
                                >
                                    {{ $order->codigo }}
                                </a>
                                <div class="text-meta truncate">{{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}</div>
                            </div>
                            <x-ui.badge :variant="$order->modelo_recibido ? 'ok' : 'bad'">
                                {{ $order->modelo_recibido ? 'Modelo listo' : 'Sin modelo' }}
                            </x-ui.badge>
                        </div>
                        @if ($order->bloqueo_motivo)
                            <x-ui.badge variant="bad" icon="action.block">{{ $order->bloqueo_motivo }}</x-ui.badge>
                        @endif
                        <div class="text-sm text-slate-200 truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-meta tabular-nums">
                            <span>{{ $order->inicio_programacion ? $weekLabel : 'Sin asignar' }}</span>
                            <span>Comp. {{ $commitmentDate }}</span>
                        </div>
                        @if ($showMelting)
                            <div class="flex items-center justify-between text-meta tabular-nums border-t border-white/10 pt-2">
                                <span>{{ $unscheduledPieces }} pzas libres · {{ $committedOpen }} en fusión</span>
                                <strong class="text-ember-400">
                                    {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : Format::pieces($pendingPieces) }}
                                </strong>
                            </div>
                        @else
                            <div class="flex items-center justify-between text-meta tabular-nums border-t border-white/10 pt-2">
                                <span>{{ $pendingPieces }} / {{ $order->cantidad }} pzas pendientes</span>
                                <strong class="text-ember-400">
                                    {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : Format::pieces($pendingPieces) }}
                                </strong>
                            </div>
                        @endif
                        <div class="flex flex-wrap gap-2 pt-1">
                            @if ($showOts && $canOperate && $readyForOt)
                                <x-ui.btn size="sm" variant="secondary" icon="action.create_work_order" :href="route('work-orders.create', ['pedido' => $order->id])">Levantar OT</x-ui.btn>
                            @endif
                            <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">Ver progreso</x-ui.btn>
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
