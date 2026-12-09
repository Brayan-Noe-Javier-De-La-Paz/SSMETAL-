@extends('layouts.app')

@section('title', ($order->exists ? 'Editar pedido ' . $order->codigo : 'Nuevo pedido') . ' · SSMF · SFS')

@section('content')
    <x-ui.page-header
        eyebrow="Pedidos y programación"
        :title="$order->exists ? 'Editar pedido ' . $order->codigo : 'Nuevo pedido'"
        subtitle="Compra, producto y material vinculados por catálogo."
        :icon="$order->exists ? 'view.order_edit' : 'view.order_new'"
    >
        @if ($order->exists)
            <x-ui.btn variant="secondary" icon="view.order_progress" :href="route('orders.progress', $order)">
                Ver progreso
            </x-ui.btn>
        @endif
        <x-ui.btn variant="ghost" icon="action.back" :href="route('backlog')">
            Volver al backlog
        </x-ui.btn>
    </x-ui.page-header>

    @php
        use App\Support\Ui\SearchableOptions;

        $purchaseOptions = SearchableOptions::purchaseOrders($purchases);
        $productOptions = SearchableOptions::products($productos);
        $materialOptions = SearchableOptions::materials($materiales, true);
    @endphp

    <form
        method="post"
        action="{{ $order->exists ? route('orders.update', $order) : route('orders.store') }}"
        class="space-y-5 min-w-0"
    >
        @csrf
        @if ($order->exists)
            @method('PUT')
        @endif

        <x-ui.card variant="raised" title="Datos del pedido" icon="view.orders">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <x-ui.field
                    name="tipo_pedido"
                    label="Tipo de pedido"
                    :value="$order->exists ? $order->tipo_pedido : null"
                    :options="\App\Support\Labels::options('order_type')"
                    :required="true"
                />
                <x-ui.searchable-select
                    name="orden_compra_id"
                    label="Orden de compra"
                    :value="$order->orden_compra_id"
                    :options="$purchaseOptions"
                    code-label="OCI"
                    secondary-code-label="Ext"
                    placeholder="Buscar por cliente, OC Interna o Externa…"
                    :required="true"
                />
                <x-ui.searchable-select
                    name="producto_id"
                    label="Producto / código interno"
                    :value="$order->producto_id"
                    :options="$productOptions"
                    code-label="Interno"
                    secondary-code-label="Cliente"
                    placeholder="Buscar por nombre o código…"
                    :required="true"
                />
                <x-ui.searchable-select
                    name="material_id"
                    label="Material requerido"
                    :value="$order->material_id"
                    :options="$materialOptions"
                    placeholder="Buscar material o grupo…"
                    :required="true"
                />
                <x-ui.field
                    name="nivel_fundicion_id"
                    label="Nivel de fundición"
                    :value="$order->nivel_fundicion_id"
                    :options="$levels->pluck('nombre', 'id')->all()"
                />
                <x-ui.field
                    name="estado_proceso_id"
                    label="Proceso / estatus"
                    :value="$order->exists ? $order->estado_proceso_id : null"
                    :options="$statuses->pluck('nombre', 'id')->all()"
                    :required="true"
                />
                <x-ui.field
                    name="cantidad"
                    label="Cantidad de piezas"
                    type="number"
                    min="1"
                    :value="$order->exists ? $order->cantidad : null"
                    :required="true"
                />
                <x-ui.field
                    name="peso_unitario_kg"
                    label="Peso por pieza (kg)"
                    type="number"
                    step="0.001"
                    min="0"
                    :value="$order->peso_unitario_kg"
                    :required="true"
                />
                <x-ui.field
                    name="anio_programacion"
                    label="Año de programación (opcional)"
                    type="number"
                    min="2020"
                    :value="$order->anio_programacion"
                />
                <x-ui.field
                    name="semana_programacion"
                    label="Semana de programación (manual, opcional)"
                    type="number"
                    min="1"
                    max="53"
                    :value="$order->semana_programacion"
                    help="Deja año y semana vacíos para mantener el pedido sin asignar."
                />
            </div>

            <div class="mt-5 flex flex-wrap gap-6">
                <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
                    <input type="hidden" name="requiere_maquinado" value="0">
                    <input
                        type="checkbox"
                        name="requiere_maquinado"
                        value="1"
                        class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
                        @checked(old('requiere_maquinado', $order->requiere_maquinado))
                    >
                    <span>Requiere maquinado</span>
                </label>

                <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
                    <input type="hidden" name="modelo_recibido" value="0">
                    <input
                        type="checkbox"
                        name="modelo_recibido"
                        value="1"
                        class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
                        @checked(old('modelo_recibido', $order->exists ? $order->modelo_recibido : false))
                    >
                    <span>Modelo recibido</span>
                </label>
            </div>

            <div class="mt-4">
                <x-ui.field
                    name="observaciones"
                    label="Notas / especificaciones"
                    type="textarea"
                    :value="$order->observaciones"
                />
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2.5">
                <x-ui.btn type="submit" variant="primary" icon="action.save">
                    Guardar pedido
                </x-ui.btn>
                <x-ui.btn variant="ghost" icon="action.purchases" :href="route('catalogs.index', 'purchases')">
                    Administrar compras
                </x-ui.btn>
                <x-ui.btn variant="ghost" icon="action.products" :href="route('catalogs.index', 'productos')">
                    Administrar productos
                </x-ui.btn>
            </div>
        </x-ui.card>
    </form>
@endsection
