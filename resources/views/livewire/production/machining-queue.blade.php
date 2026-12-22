@php
    use App\Support\Format;
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Maquinados"
            eyebrow="03 · Producción"
            icon="view.machining"
            subtitle="Piezas marcadas para maquinado antes de su inspección final en Calidad"
            :help-steps="[
                'Usa los filtros rápidos de abajo para ver solo los maquinados pendientes o ya cerrados.',
                'Presiona «Iniciar» cuando la pieza entre a máquina y captura observaciones técnicas si aplica.',
                'Al presionar «Cerrar maquinado», el pedido queda listo para Inspección final en Calidad.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="nav.molding" :href="route('floor.board')">
                Ir a Piso
            </x-ui.btn>
        </x-ui.page-header>

        <section class="grid grid-cols-2 gap-4 max-w-xl">
            <x-ui.kpi
                label="Pendientes / En curso"
                icon="phase.machining"
                :value="Format::number($openCount)"
                hint="Requieren maquinado"
            />
            <x-ui.kpi
                label="Maquinados cerrados"
                icon="state.done"
                :value="Format::number($doneCount)"
                hint="Enviados a Calidad"
            />
        </section>

        <x-ui.card variant="flat">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar bandeja de maquinados">
                    @foreach (['open' => 'Pendientes y en curso', 'done' => 'Completados', 'all' => 'Todos'] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('statusFilter', '{{ $key }}')"
                            class="{{ Presets::get('chip.base') }} {{ $statusFilter === $key ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="flex-1 lg:max-w-sm">
                    <x-ui.field
                        name="search"
                        label="Buscar folio, cliente o producto"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Buscar por folio…"
                    />
                </div>
            </div>
        </x-ui.card>

        <div wire:loading.grid wire:target="statusFilter,search" class="gap-4 md:grid-cols-2" aria-busy="true" role="status">
            <x-ui.skeleton variant="machining-card" />
            <x-ui.skeleton variant="machining-card" />
            <x-ui.skeleton variant="machining-card" />
            <x-ui.skeleton variant="machining-card" />
        </div>

        <div wire:loading.remove wire:target="statusFilter,search">
        @if ($rows === [])
            <x-ui.empty
                icon="view.machining"
                title="Sin pedidos en bandeja de Maquinados"
                hint="Los pedidos confirmados con maquinado en el checklist de 13 etapas aparecerán aquí."
            />
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($rows as $row)
                    @php
                        $order = $row['order'];
                        $status = $row['status'];
                        $machAccent = match ($status) {
                            'completado' => 'row-accent-ok',
                            'en_curso' => 'row-accent-info',
                            default => 'row-accent-warn',
                        };
                    @endphp
                    <x-ui.card wire:key="machining-row-{{ $order->id }}" variant="solid" class="space-y-3 {{ $machAccent }} surface-interactive">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                @if ($order)
                                    <a
                                        href="{{ route('orders.progress', $order) }}"
                                        title="Ver progreso del pedido"
                                        class="text-body font-bold text-slate-50 hover:text-ember-400 num underline-offset-2 hover:underline text-left"
                                    >
                                        {{ $order->codigo }}
                                    </a>
                                @else
                                    <div class="text-body font-bold text-slate-50 num">{{ Format::EMPTY }}</div>
                                @endif
                                <div class="text-meta truncate">
                                    {{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }} · {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                                </div>
                                <div class="text-sm text-slate-300 truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                            </div>
                            <x-ui.badge group="checklist_status" :value="$status" />
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-meta border-t border-white/10 pt-2">
                            <span>Material: <strong class="text-slate-200">{{ $order->material?->nombre ?? Format::EMPTY }}</strong></span>
                            <span class="num">Cantidad: <strong class="text-slate-100">{{ Format::pieces($order->cantidad) }}</strong></span>
                        </div>

                        @if ($canMachine && $status !== 'completado')
                            <div class="space-y-2 pt-1">
                                <input
                                    type="text"
                                    wire:model.blur="notesByOrder.{{ $order->id }}"
                                    placeholder="Observación técnica o medidas de maquinado…"
                                    class="{{ Presets::cls('field.control') }} text-sm"
                                />
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">
                                        Ver progreso
                                    </x-ui.btn>
                                    <div class="flex flex-wrap gap-1.5">
                                        @if ($status !== 'en_curso')
                                            <x-ui.btn size="sm" variant="ghost" wire:click="startMachining({{ $order->id }})">
                                                Iniciar
                                            </x-ui.btn>
                                        @endif
                                        <x-ui.btn size="sm" variant="secondary" icon="action.check_off" wire:click="completeMachining({{ $order->id }})">
                                            Cerrar maquinado
                                        </x-ui.btn>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="flex items-center justify-between gap-2 pt-1">
                                <span class="text-meta truncate">{{ $row['step']?->notas ?: 'Sin observaciones' }}</span>
                                <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">
                                    Ver progreso
                                </x-ui.btn>
                            </div>
                        @endif
                    </x-ui.card>
                @endforeach
            </div>
        @endif
        </div>
    </x-ui.page>

    <x-ui.drawer-skeleton wire:loading.flex wire:target="openChecklist" label="Cargando checklist de 13 etapas…" />

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-mach-' . $checklistOrderId" />
    @endif
</div>
