@php
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Ventas y Compras · Alta de Pedido"
            eyebrow="Comercial"
            icon="view.order_new"
            subtitle="Flujo con modelo (alta inmediata en Almacén) o flujo sin modelo (cotización y fabricación interna)"
        >
            <x-ui.btn variant="ghost" icon="nav.orders" :href="route('backlog')">
                Ver Backlog
            </x-ui.btn>
        </x-ui.page-header>

        @if ($createdOrderCode)
            <div class="glass-1 border-ok/35 px-4 py-3 text-sm text-ok flex flex-wrap items-center justify-between gap-2" role="status">
                <span>Pedido <strong class="num">{{ $createdOrderCode }}</strong> registrado con checklist de 13 etapas inicializado.</span>
                <a href="{{ route('backlog', ['q' => $createdOrderCode]) }}" class="underline font-semibold">Ver en Backlog</a>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-bad/15 border border-bad/35 px-4 py-3 text-sm text-bad space-y-1" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <x-ui.card variant="flat">
            <div class="{{ Presets::get('tabs.list') }}" role="tablist">
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $tab === 'pedido' ? 'true' : 'false' }}"
                    wire:click="setTab('pedido')"
                    class="{{ Presets::get('tabs.tab') }} {{ $tab === 'pedido' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                >
                    <x-ui.icon name="view.order_new" size="sm" />
                    <span>Alta de pedido (Con / Sin modelo)</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $tab === 'compra' ? 'true' : 'false' }}"
                    wire:click="setTab('compra')"
                    class="{{ Presets::get('tabs.tab') }} {{ $tab === 'compra' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                >
                    <x-ui.icon name="nav.purchases" size="sm" />
                    <span>Nueva Orden de Compra</span>
                </button>
            </div>
        </x-ui.card>

        @if ($tab === 'compra')
            @include('livewire.planning.partials.purchase-form')
        @else
            <x-ui.card title="Datos del pedido" icon="view.order_new" variant="raised" class="space-y-5">
                {{-- Selector visual del flujo de entrada --}}
                <div class="grid gap-3 sm:grid-cols-2">
                    <button
                        type="button"
                        wire:click="$set('flujo_entrada', 'con_modelo')"
                        class="text-left rounded-xl border p-4 transition cursor-pointer {{ $flujo_entrada === 'con_modelo' ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/5' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-50">Con modelo (cliente entrega modelo)</span>
                            <x-ui.badge variant="ok">Flujo directo</x-ui.badge>
                        </div>
                        <p class="text-meta mt-1">Vincula un modelo existente o da de alta el código y ubicación física en Almacén al momento.</p>
                    </button>

                    <button
                        type="button"
                        wire:click="$set('flujo_entrada', 'sin_modelo')"
                        class="text-left rounded-xl border p-4 transition cursor-pointer {{ $flujo_entrada === 'sin_modelo' ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/5' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-50">Sin modelo (cotizar / desarrollar)</span>
                            <x-ui.badge variant="warn">Requiere modelo</x-ui.badge>
                        </div>
                        <p class="text-meta mt-1">Inicia en Desarrollo de pieza → Dibujo → Fabricación de modelo (puede generar pedido PM automático).</p>
                    </button>
                </div>

                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    <div class="md:col-span-2 xl:col-span-1">
                        <x-ui.field name="orden_compra_id" label="Orden de compra" :options="$purchases" wire:model.live="orden_compra_id" required />
                    </div>
                    <x-ui.field name="producto_id" label="Producto" :options="$products" wire:model.live="producto_id" required />
                    <x-ui.field name="material_id" label="Material requerido" :options="$materials" wire:model.live="material_id" required />
                    <x-ui.field name="tipo_pedido" label="Tipo de pedido" :options="$orderTypes" wire:model.live="tipo_pedido" required />
                    <x-ui.field name="cantidad" label="Cantidad (piezas)" type="number" min="1" wire:model.live="cantidad" required />
                    <x-ui.field name="peso_unitario_kg" label="Peso unitario (kg)" type="number" step="0.001" wire:model.live="peso_unitario_kg" required />
                    <x-ui.field name="nivel_fundicion_id" label="Nivel de fundición (opcional)" :options="$levels" wire:model.live="nivel_fundicion_id" />
                    <x-ui.field name="fecha_semana" label="Cualquier día de la semana ISO (opcional)" type="date" wire:model.blur="fecha_semana" />
                    <div class="flex items-end">
                        <label class="inline-flex items-center gap-2.5 text-sm text-slate-200 cursor-pointer min-h-11">
                            <input type="checkbox" wire:model.live="requiere_maquinado" class="h-4 w-4 rounded border-white/20 bg-ink-900">
                            <span>Requiere maquinado posterior</span>
                        </label>
                    </div>
                </div>

                @if ($flujo_entrada === 'con_modelo')
                    <div class="rounded-xl bg-white/5 border border-white/10 p-4 space-y-3">
                        <div class="text-label text-ember-400">Modelo físico del cliente en Almacén</div>
                        <x-ui.field name="modelo_almacen_id" label="Seleccionar modelo existente (opcional si das de alta uno nuevo abajo)" :options="$models" wire:model.live="modelo_almacen_id" />

                        @if ($modelo_almacen_id === '')
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 pt-2 border-t border-white/10">
                                <x-ui.field name="nuevo_modelo_codigo" label="Código nuevo modelo" wire:model.blur="nuevo_modelo_codigo" placeholder="Ej. MOD-CLI-01" />
                                <x-ui.field name="nuevo_modelo_nombre" label="Nombre modelo" wire:model.blur="nuevo_modelo_nombre" placeholder="Ej. Carcasa bomba" />
                                <x-ui.field name="nuevo_modelo_zona" label="Zona" wire:model.blur="nuevo_modelo_zona" placeholder="Almacén" />
                                <x-ui.field name="nuevo_modelo_estante" label="Estante" wire:model.blur="nuevo_modelo_estante" placeholder="E-04" />
                                <x-ui.field name="nuevo_modelo_repisa" label="Repisa" wire:model.blur="nuevo_modelo_repisa" placeholder="R-03" />
                            </div>
                        @endif
                    </div>
                @else
                    <div class="rounded-xl bg-white/5 border border-ember-500/25 p-4 space-y-3">
                        <div class="text-label text-ember-400">Cotización y desarrollo de modelo</div>
                        <x-ui.field name="cotizacion_modelo" label="Detalle de cotización / alcance de modelo" wire:model.blur="cotizacion_modelo" placeholder="Ej. Modelo en madera con 2 corazones, entrega estimada 5 días" />
                        <label class="inline-flex items-center gap-2.5 text-sm text-slate-200 cursor-pointer min-h-11">
                            <input type="checkbox" wire:model.live="generar_pedido_modelo" class="h-4 w-4 rounded border-white/20 bg-ink-900">
                            <span>Generar automáticamente pedido gemelo de fabricación de modelo (PM) en esta compra</span>
                        </label>
                    </div>
                @endif

                <x-ui.field name="observaciones" label="Observaciones del pedido" type="textarea" wire:model.blur="observaciones" />

                <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-white/10">
                    <x-ui.btn variant="primary" icon="action.save" wire:click="createOrder" wire:loading.attr="disabled">
                        Crear pedido
                    </x-ui.btn>
                </div>
            </x-ui.card>
        @endif
    </x-ui.page>
</div>

