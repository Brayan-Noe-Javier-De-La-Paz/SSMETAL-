<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Nuevo pedido"
            eyebrow="01 · Comercial y Planeación"
            icon="view.order_new"
            subtitle="Registra la orden de compra, el tipo de pedido, el modelo, el maquinado y el producto en un solo flujo"
            :help-steps="[
                '1. Orden de compra: registra una compra nueva (con Fecha compromiso obligatoria) o selecciona una existente.',
                '2. Tipo de pedido: elige Fundición (piezas) o Solo Fabricación de Modelo (concluye al liberar Calidad).',
                '3. Modelo: sube el plano o medidas si se fabricará uno nuevo, o la foto física si ya existe el modelo.',
                '4. Maquinado: indica si las piezas requerirán maquinado después de fundición (solo aplica en Fundición).',
                '5. Producto y cantidad: elige producto, material, cantidad y peso antes de crear el pedido.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="nav.orders" :href="route('backlog')">
                Ver Backlog
            </x-ui.btn>
        </x-ui.page-header>

        @if ($clients === [] || $materials === [] || $products === [])
            <x-ui.alert
                variant="info"
                title="Catálogo pendiente de captura"
                actionLabel="Ir a Catálogos"
                :actionHref="route('catalogs.index', 'clientes')"
            >
                Todavía faltan clientes, materiales o productos en el sistema. Puedes darlos de alta aquí mismo con los botones <strong>+ Nuevo</strong> sin salir de esta pantalla, o desde Catálogos.
            </x-ui.alert>
        @endif

        <x-ui.card title="Registro unificado de compra y pedido" icon="view.order_new" variant="raised">
            <form wire:submit.prevent="createOrder" autocomplete="off" class="space-y-6">
                @include('livewire.planning.partials.purchase-section')

                @include('livewire.planning.partials.order-type-section')

                @include('livewire.planning.partials.model-flow-section')

                @if ($tipo_pedido !== 'modelo')
                    @include('livewire.planning.partials.machining-section')
                @endif

                @include('livewire.planning.partials.order-item-section')

                @if ($createdOrderCode)
                    <x-ui.alert variant="ok" title="Pedido registrado en el sistema" :actionLabel="'Ver ' . $createdOrderCode . ' en Backlog'" :actionHref="route('backlog', ['q' => $createdOrderCode])" dismissible>
                        El pedido <strong class="num">{{ $createdOrderCode }}</strong> y su compra quedaron registrados. Si deseas agregar otro pedido a la misma orden de compra, selecciona «Usar orden existente».
                    </x-ui.alert>
                @endif

                @if ($errors->any())
                    <x-ui.alert variant="bad" title="Revisa los datos del pedido" data-validation-alert>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @endif

                @include('livewire.planning.partials.intake-footer-section')
            </form>
        </x-ui.card>
    </x-ui.page>

    @include('livewire.planning.partials.model-picker-modal')

    <livewire:planning.quick-catalog-modal :key="'quick-catalog-modal'" />
</div>
