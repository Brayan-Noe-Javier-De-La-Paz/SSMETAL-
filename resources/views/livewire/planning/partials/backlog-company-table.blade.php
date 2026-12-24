@php
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Modules;

    $today = today();
    $soon = today()->addDays(7);
    $showOts = Modules::enabled('production_ots');
    $showMelting = Modules::enabled('melting_planner') && ! $isModelTab;
@endphp

<section wire:key="bl-company-{{ $company->id }}" class="space-y-3 min-w-0 w-full">
    <div class="flex flex-wrap items-center justify-between gap-3 px-1">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="h-9 w-9 rounded-xl border border-ember-500/35 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                <x-ui.icon name="kpi.company" size="md" />
            </span>
            <div class="min-w-0">
                <h2 class="text-h3 text-slate-50 truncate">
                    {{ $company->nombre }} <span class="text-meta font-mono">({{ $company->codigo }})</span>
                </h2>
                <p class="text-meta">
                    {{ Format::number($companyCount) }} {{ $isModelTab ? 'pedidos de modelo' : 'pedidos de fundición' }}
                    @if (! $isModelTab)
                        · <span class="text-ember-400 font-semibold num">{{ Format::kg($companyPendingKg, 0) }}</span> por fundir
                    @else
                        · <span class="text-info font-semibold num">{{ Format::pieces($companyPendingPieces) }}</span> pendientes
                    @endif
                </p>
            </div>
        </div>
    </div>

    @if ($orders->isEmpty())
        <x-ui.card variant="flat">
            <x-ui.empty
                icon="nav.orders"
                title="Sin pedidos de {{ $company->codigo }} con estos filtros"
                hint="Ajusta los filtros o registra un nuevo pedido para {{ $company->nombre }}."
            >
                @if ($hasFilters)
                    <x-ui.btn variant="ghost" icon="action.filter_clear" wire:click="clearFilters">Limpiar filtros</x-ui.btn>
                @endif
            </x-ui.empty>
        </x-ui.card>
    @else
        <x-ui.table compact>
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
                                <span>Cliente</span>
                            </span>
                        </th>
                        <th>
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="nav.models_flow" size="sm" class="text-ember-400" />
                                <span>Flujo secuencial</span>
                            </span>
                        </th>
                        <th>
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="field.date" size="sm" class="text-ember-400" />
                                <span>Programación</span>
                            </span>
                        </th>
                        @if ($showMelting)
                            <th class="num hidden @[950px]/table:table-cell">
                                <span class="inline-flex items-center justify-end gap-1.5">
                                    <x-ui.icon name="nav.pouring" size="sm" class="text-ember-400" />
                                    <span>Fusión</span>
                                </span>
                            </th>
                        @endif
                        <th class="num">
                            <span class="inline-flex items-center justify-end gap-1.5">
                                <x-ui.icon name="kpi.pending_kg" size="sm" class="text-ember-400" />
                                <span>Pendiente</span>
                            </span>
                        </th>
                        <th class="text-right">
                            <span class="inline-flex items-center justify-end gap-1.5">
                                <x-ui.icon name="field.attachment" size="sm" class="text-ember-400" />
                                <span>Archivos</span>
                            </span>
                        </th>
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
                            $poInternal = $order->purchaseOrder?->numero_interno ?: '';
                            $poExternal = $order->purchaseOrder?->numero_externo ?: '';
                            $clientName = $order->purchaseOrder?->client?->nombre ?? Format::EMPTY;
                            $productSummary = ($order->product?->nombre ?? Format::EMPTY)
                                . ($order->material?->nombre ? ' · ' . $order->material->nombre : '');
                            $processName = $order->processStatus?->nombre ?? Format::EMPTY;
                            $hasActiveOt = $order->workOrders->contains('estado', 'en_proceso');
                            $hasProcessSheet = $order->hasCompletedProcessSheet();
                            $canPlanOrder = $order->isReadyForPlanning();
                            $readyForOt = ($order->tipo_pedido === 'modelo' || ($order->modelo_recibido && $hasProcessSheet)) && $pendingPieces > 0;
                            $isOverdue = $commitment && $commitment->lt($today) && $pendingPieces > 0;
                            $isSoon = $commitment && $commitment->lte($soon) && $pendingPieces > 0;
                            $orderAttachments = $attachmentsByOrder[$order->id] ?? collect();
                            $poPdfAttachment = $orderAttachments->firstWhere('categoria', 'orden_compra_interna');
                            $poPdfHref = $poPdfAttachment ? route('attachments.preview', $poPdfAttachment) : route('exports.pdf.internal-po', $order);
                            $otherAttachments = $orderAttachments->where('categoria', '!=', 'orden_compra_interna');
                            $openCar = $order->carRequests->firstWhere('estado', 'abierto');
                            $workflowTargetOrderId = $order->pedido_padre_id ?: $order->id;

                            $rowAccent = match (true) {
                                (bool) $order->bloqueo_motivo || $openCar !== null || $isOverdue => 'row-accent-bad',
                                ! $canPlanOrder || ! $order->inicio_programacion || $isSoon => 'row-accent-warn',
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
                                    @if ($poInternal !== '')
                                        <span class="font-semibold text-slate-200 tabular-nums truncate max-w-28" title="OC Interna: {{ $poInternal }}">{{ $poInternal }}</span>
                                    @endif
                                    @if ($poExternal !== '')
                                        <span class="tabular-nums truncate max-w-24" title="OC Externa: {{ $poExternal }}">· {{ $poExternal }}</span>
                                    @endif
                                    @if ($order->castingLevel)
                                        <x-ui.badge variant="neutral">N{{ $order->castingLevel->nivel }}</x-ui.badge>
                                    @endif
                                    @if ($order->parentOrder)
                                        <x-ui.badge variant="info">De {{ $order->parentOrder->codigo }}</x-ui.badge>
                                    @endif
                                    @if ($order->bloqueo_motivo)
                                        <x-ui.badge variant="bad" icon="action.block">{{ $order->bloqueo_motivo }}</x-ui.badge>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div
                                    class="font-medium text-slate-100 truncate max-w-40 @[1020px]/table:max-w-52 @[1140px]/table:max-w-64 @[1300px]/table:max-w-80"
                                    title="{{ $clientName }}"
                                >
                                    {{ $clientName }}
                                </div>
                                <div
                                    class="text-meta truncate max-w-40 @[1020px]/table:max-w-52 @[1140px]/table:max-w-64 @[1300px]/table:max-w-80"
                                    title="{{ $productSummary }}"
                                >
                                    {{ $productSummary }}
                                </div>
                            </td>
                            <td>
                                <div class="text-xs font-medium text-slate-200 truncate max-w-40" title="{{ $processName }}">
                                    {{ $processName }}
                                </div>
                                @include('livewire.planning.partials.backlog-flow-icons', [
                                    'order' => $order,
                                    'isModelTab' => $isModelTab,
                                    'hasProcessSheet' => $hasProcessSheet,
                                    'openCar' => $openCar,
                                    'workflowTargetOrderId' => $workflowTargetOrderId,
                                ])
                            </td>
                            <td class="whitespace-nowrap">
                                <div x-data="{ editing: false }" class="space-y-1">
                                    @if (! $canPlanOrder)
                                        <div>
                                            <x-ui.badge variant="warn" icon="state.model_pending" title="Samuel solo puede planear hasta contar con la Hoja de Proceso">
                                                Requiere Hoja Proceso
                                            </x-ui.badge>
                                        </div>
                                    @else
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
                                @if (! $isModelTab)
                                    <div class="font-semibold text-ember-400">{{ Format::kg($order->peso_por_fundir_kg, 0) }}</div>
                                    <div class="text-meta">{{ $pendingPieces }} / {{ $order->cantidad }} pzas</div>
                                @else
                                    <div class="font-semibold text-info">{{ Format::pieces($pendingPieces) }}</div>
                                    <div class="text-meta">De {{ $order->cantidad }}</div>
                                @endif
                                <div class="mt-1.5 ml-auto w-20">
                                    <x-ui.progress :value="$donePct" :label="'Avance de ' . $order->codigo" />
                                </div>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    <x-ui.btn
                                        size="sm"
                                        variant="secondary"
                                        icon="action.download_pdf"
                                        :href="$poPdfHref"
                                        target="_blank"
                                        title="Abrir PDF de Orden de Compra Interna"
                                    >
                                        PDF OC
                                    </x-ui.btn>

                                    @if ($otherAttachments->isNotEmpty())
                                        <x-ui.badge variant="info" icon="field.attachment" title="{{ $otherAttachments->count() }} archivo(s) adjunto(s)">
                                            +{{ $otherAttachments->count() }}
                                        </x-ui.badge>
                                    @endif

                                    <div
                                        x-data="{
                                            menu: false,
                                            top: 0,
                                            left: 0,
                                            place() {
                                                const r = this.$refs.trigger.getBoundingClientRect();
                                                const w = this.$refs.panel?.offsetWidth || 224;
                                                const h = this.$refs.panel?.offsetHeight || 200;
                                                this.left = Math.max(8, Math.min(window.innerWidth - w - 8, r.right - w));
                                                const below = r.bottom + 6;
                                                this.top = (below + h > window.innerHeight - 8 && r.top - h - 6 >= 8)
                                                    ? r.top - h - 6
                                                    : Math.max(8, Math.min(window.innerHeight - h - 8, below));
                                            },
                                            toggle() {
                                                if (this.menu) { this.menu = false; return; }
                                                this.menu = true;
                                                this.$nextTick(() => this.place());
                                            }
                                        }"
                                        x-on:keydown.escape.window="menu = false"
                                        x-on:resize.window="if (menu) place()"
                                        x-on:scroll.window.capture="if (menu) menu = false"
                                        class="relative"
                                    >
                                        <span x-ref="trigger" class="inline-flex">
                                            <x-ui.btn
                                                size="sm"
                                                variant="ghost"
                                                icon="action.more"
                                                class="px-2"
                                                aria-label="Más acciones para {{ $order->codigo }}"
                                                aria-haspopup="menu"
                                                x-bind:aria-expanded="menu.toString()"
                                                x-on:click="toggle()"
                                            />
                                        </span>
                                        <template x-teleport="body">
                                            <div
                                                x-ref="panel"
                                                x-show="menu"
                                                x-cloak
                                                x-transition.opacity.duration.150ms
                                                x-on:click.outside="if (!$refs.trigger.contains($event.target)) menu = false"
                                                x-bind:style="{ top: top + 'px', left: left + 'px' }"
                                                role="menu"
                                                class="fixed w-56 rounded-xl glass-modal border border-white/15 p-1.5 shadow-glass z-50 text-left space-y-1"
                                            >
                                                @if (Modules::enabled('models_workflow'))
                                                    <a
                                                        href="{{ route('models.workflow', ['pedido' => $workflowTargetOrderId]) }}"
                                                        wire:navigate
                                                        role="menuitem"
                                                        x-on:click="menu = false"
                                                        class="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-200 hover:bg-white/10"
                                                    >
                                                        <x-ui.icon name="nav.models_flow" size="sm" class="text-ember-400" />
                                                        <span>Flujo de modelos</span>
                                                    </a>
                                                @endif
                                                <a
                                                    href="{{ route('orders.progress', $order) }}"
                                                    wire:navigate
                                                    role="menuitem"
                                                    x-on:click="menu = false"
                                                    class="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-200 hover:bg-white/10"
                                                >
                                                    <x-ui.icon name="misc.rules" size="sm" class="text-slate-400" />
                                                    <span>Progreso y Checklist</span>
                                                </a>
                                                <a
                                                    href="{{ route('exports.pdf.internal-po', ['order' => $order, 'descargar' => 1]) }}"
                                                    role="menuitem"
                                                    x-on:click="menu = false"
                                                    class="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-200 hover:bg-white/10"
                                                >
                                                    <x-ui.icon name="action.download_pdf" size="sm" class="text-slate-400" />
                                                    <span>Descargar PDF OC Interna</span>
                                                </a>
                                                @if ($canManage)
                                                    <a
                                                        href="{{ route('orders.edit', $order) }}"
                                                        wire:navigate
                                                        role="menuitem"
                                                        x-on:click="menu = false"
                                                        class="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-200 hover:bg-white/10"
                                                    >
                                                        <x-ui.icon name="action.edit" size="sm" class="text-slate-400" />
                                                        <span>Editar pedido</span>
                                                    </a>
                                                @endif
                                                @if ($showOts && $canOperate && $readyForOt && ! $hasActiveOt)
                                                    <a
                                                        href="{{ route('work-orders.create', ['pedido' => $order->id]) }}"
                                                        wire:navigate
                                                        role="menuitem"
                                                        x-on:click="menu = false"
                                                        class="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-200 hover:bg-white/10"
                                                    >
                                                        <x-ui.icon name="action.create_work_order" size="sm" class="text-slate-400" />
                                                        <span>Levantar OT</span>
                                                    </a>
                                                @endif
                                            </div>
                                        </template>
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
                        $pendingPieces = (int) $order->cantidad_pendiente;
                        $weekLabel = Format::isoWeek($order->anio_programacion, $order->semana_programacion);
                        $commitment = $order->purchaseOrder?->fecha_compromiso;
                        $commitmentDate = Format::date($commitment);
                        $hasProcessSheet = $order->hasCompletedProcessSheet();
                        $orderAttachments = $attachmentsByOrder[$order->id] ?? collect();
                        $poPdfAttachment = $orderAttachments->firstWhere('categoria', 'orden_compra_interna');
                        $poPdfHref = $poPdfAttachment ? route('attachments.preview', $poPdfAttachment) : route('exports.pdf.internal-po', $order);
                        $workflowTargetOrderId = $order->pedido_padre_id ?: $order->id;
                        $openCar = $order->carRequests->firstWhere('estado', 'abierto');
                        $cardAccent = ! $order->modelo_recibido ? 'row-accent-bad' : ($order->inicio_programacion ? 'row-accent-ok' : 'row-accent-warn');
                    @endphp
                    <x-ui.card wire:key="bl-card-{{ $order->id }}" variant="solid" class="space-y-2.5 {{ $cardAccent }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a
                                    href="{{ route('orders.progress', $order) }}"
                                    class="font-bold text-slate-50 hover:text-ember-400 tabular-nums underline-offset-2 hover:underline text-left"
                                >
                                    {{ $order->codigo }}
                                </a>
                                <div class="text-meta truncate">
                                    {{ $order->purchaseOrder?->numero_interno ?: Format::EMPTY }} · {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                                </div>
                            </div>
                            @include('livewire.planning.partials.backlog-flow-icons', [
                                'order' => $order,
                                'isModelTab' => $isModelTab,
                                'hasProcessSheet' => $hasProcessSheet,
                                'openCar' => $openCar,
                                'workflowTargetOrderId' => $workflowTargetOrderId,
                            ])
                        </div>
                        <div class="text-sm text-slate-200 truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-meta tabular-nums">
                            <span>{{ $order->inicio_programacion ? $weekLabel : ($order->isReadyForPlanning() ? 'Sin asignar' : 'Requiere Hoja Proceso') }}</span>
                            <span>Comp. {{ $commitmentDate }}</span>
                        </div>
                        <div class="flex items-center justify-between text-meta tabular-nums border-t border-white/10 pt-2">
                            <span>{{ $pendingPieces }} / {{ $order->cantidad }} pzas pendientes</span>
                            <strong class="text-ember-400">
                                {{ ! $isModelTab ? Format::kg($order->peso_por_fundir_kg, 0) : Format::pieces($pendingPieces) }}
                            </strong>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <x-ui.btn size="sm" variant="secondary" icon="action.download_pdf" :href="$poPdfHref" target="_blank">PDF OC</x-ui.btn>
                            @if (Modules::enabled('models_workflow'))
                                <x-ui.btn size="sm" variant="ghost" icon="nav.models_flow" :href="route('models.workflow', ['pedido' => $workflowTargetOrderId])">Flujo</x-ui.btn>
                            @endif
                            <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">Progreso</x-ui.btn>
                        </div>
                    </x-ui.card>
                @endforeach
            </x-slot:cards>
        </x-ui.table>

        <div class="pt-2">
            {{ $orders->links() }}
        </div>
    @endif
</section>

