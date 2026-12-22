<div
    x-data
    @keydown.window.ctrl.k.prevent="$wire.openModal()"
    @keydown.window.meta.k.prevent="$wire.openModal()"
    @open-global-search.window="$wire.openModal()"
    @keydown.window.escape="if ($wire.open) $wire.closeModal()"
>
    <x-ui.modal-skeleton
        variant="search"
        max-width="max-w-2xl"
        wire:loading.flex
        wire:target="openModal"
        label="Abriendo buscador global…"
    />

    @if ($open)
        <div
            class="fixed inset-0 z-50 flex items-start justify-center p-4 sm:pt-20 bg-ink-950/75 backdrop-blur-sm"
            wire:click.self="closeModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="global-search-title"
        >
            <div class="glass-modal w-full max-w-2xl overflow-hidden flex flex-col max-h-[82dvh]">
                <div class="flex items-center gap-3 px-4 py-3 border-b border-white/10">
                    <x-ui.icon name="nav.search" size="md" class="text-ember-400" />
                    <input
                        id="global-search-title"
                        type="search"
                        wire:model.live.debounce.250ms="q"
                        x-init="$nextTick(() => $el.focus())"
                        placeholder="Buscar pedido, folio OT, cliente o modelo (mín. 2 caracteres)..."
                        class="w-full min-w-0 bg-transparent border-0 text-slate-100 placeholder:text-slate-400 focus:outline-none text-body"
                    />
                    <button
                        type="button"
                        wire:click="closeModal"
                        aria-label="Cerrar búsqueda"
                        class="inline-flex items-center justify-center rounded-lg p-2 text-slate-400 hover:text-slate-100 hover:bg-white/5 cursor-pointer"
                    >
                        <x-ui.icon name="action.close" size="sm" />
                    </button>
                </div>

                <div class="overflow-y-auto p-4 space-y-4">
                    <div wire:loading.block wire:target="q" class="space-y-3" aria-busy="true" role="status">
                        <span class="sr-only">Buscando coincidencias…</span>
                        <div class="h-3 w-20 rounded ssmf-skeleton"></div>
                        <div class="h-12 w-full rounded-xl ssmf-skeleton"></div>
                        <div class="h-12 w-full rounded-xl ssmf-skeleton"></div>
                        <div class="h-12 w-5/6 rounded-xl ssmf-skeleton"></div>
                    </div>

                    <div wire:loading.remove wire:target="q" class="space-y-4">
                    @if (! $hasQuery)
                        <p class="text-meta text-center py-6">
                            Escribe al menos 2 caracteres para buscar en pedidos, órdenes de trabajo, clientes y modelos de almacén.
                        </p>
                    @elseif ($orders->isEmpty() && $workOrders->isEmpty() && $clients->isEmpty() && $models->isEmpty())
                        <x-ui.empty
                            icon="nav.search"
                            title="Sin resultados para «{{ $q }}»"
                            description="Prueba con un folio, nombre de producto, cliente o código de modelo."
                        />
                    @else
                        @if ($orders->isNotEmpty())
                            <section class="space-y-1.5">
                                <h3 class="text-label px-2">Pedidos</h3>
                                @foreach ($orders as $order)
                                    <a
                                        href="{{ route('orders.progress', $order) }}"
                                        class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5 transition-colors"
                                    >
                                        <div class="min-w-0">
                                            <div class="text-body font-semibold num truncate">{{ $order->codigo }}</div>
                                            <div class="text-meta truncate">{{ $order->product?->nombre ?? 'Sin producto' }}</div>
                                        </div>
                                        <x-ui.badge group="order_type" :value="$order->tipo_pedido" />
                                    </a>
                                @endforeach
                            </section>
                        @endif

                        @if ($workOrders->isNotEmpty())
                            <section class="space-y-1.5">
                                <h3 class="text-label px-2">Órdenes de trabajo</h3>
                                @foreach ($workOrders as $wo)
                                    <a
                                        href="{{ $wo->estado === 'terminado' ? route('terminado') : route('process') }}"
                                        class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5 transition-colors"
                                    >
                                        <div class="min-w-0">
                                            <div class="text-body font-semibold num truncate">{{ $wo->codigo }}</div>
                                            <div class="text-meta num">Avance: {{ (int) $wo->avance }}%</div>
                                        </div>
                                        <x-ui.badge group="work_order_status" :value="$wo->estado" />
                                    </a>
                                @endforeach
                            </section>
                        @endif

                        @if ($clients->isNotEmpty())
                            <section class="space-y-1.5">
                                <h3 class="text-label px-2">Clientes</h3>
                                @foreach ($clients as $client)
                                    @php
                                        $href = auth()->user()->canManage()
                                            ? route('catalogs.index', 'clientes')
                                            : route('backlog', ['q' => $client->nombre]);
                                    @endphp
                                    <a
                                        href="{{ $href }}"
                                        class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5 transition-colors"
                                    >
                                        <div class="min-w-0">
                                            <div class="text-body font-semibold truncate">{{ $client->nombre }}</div>
                                            <div class="text-meta num truncate">{{ $client->rfc ?: 'Sin RFC' }}</div>
                                        </div>
                                        <x-ui.badge variant="neutral">Cliente</x-ui.badge>
                                    </a>
                                @endforeach
                            </section>
                        @endif

                        @if ($models->isNotEmpty())
                            <section class="space-y-1.5">
                                <h3 class="text-label px-2">Modelos de almacén</h3>
                                @foreach ($models as $model)
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl bg-white/3">
                                        <div class="min-w-0">
                                            <div class="text-body font-semibold num truncate">{{ $model->codigo_interno }} · {{ $model->nombre }}</div>
                                            <div class="text-meta truncate">
                                                {{ collect([$model->zona, $model->estante, $model->repisa])->filter()->implode(' / ') ?: 'Ubicación pendiente' }}
                                            </div>
                                        </div>
                                        <x-ui.badge group="model_status" :value="$model->estado" />
                                    </div>
                                @endforeach
                            </section>
                        @endif
                    @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
