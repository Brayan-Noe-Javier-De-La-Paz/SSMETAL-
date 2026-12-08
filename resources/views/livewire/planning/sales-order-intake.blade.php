<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Nuevo pedido"
            eyebrow="01 · Comercial y Planeación"
            icon="view.order_new"
            subtitle="Registra la Orden de Compra Interna obligatoria, el tipo de pedido, si existe modelo y los datos de partida"
            :help-steps="[
                '1. Orden de Compra Interna: es obligatoria y única en todo el sistema; al guardar se genera el PDF de respaldo automáticamente.',
                '2. Tipo de pedido: elige Fundición (piezas) o Solo Fabricación de Modelo (concluye al liberar Calidad).',
                '3. Modelo y dibujo: puedes adjuntar el dibujo o foto aquí mismo, o subirlo después paso a paso en Flujo de modelos.',
                '4. Flujo estricto: ningún pedido puede avanzar a fabricación sin dibujo ni planearse sin Hoja de Proceso.',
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

                @if ($createdOrderCode && $createdOrderId)
                    <x-ui.alert variant="ok" title="Pedido y PDF de OC Interna generados" dismissible>
                        <p>
                            El pedido <strong class="num">{{ $createdOrderCode }}</strong> quedó registrado en el Backlog y su PDF de Orden de Compra Interna ya está disponible en la columna <strong>Archivos</strong>.
                        </p>
                        <div class="flex flex-wrap gap-2 mt-2.5">
                            <x-ui.btn size="sm" variant="primary" icon="action.download_pdf" :href="route('exports.pdf.internal-po', $createdOrderId)" target="_blank">
                                Imprimir PDF OC Interna
                            </x-ui.btn>
                            <x-ui.btn size="sm" variant="secondary" icon="nav.models_flow" :href="route('models.workflow', ['pedido' => $createdOrderId])">
                                Continuar en Flujo de modelos
                            </x-ui.btn>
                            <x-ui.btn size="sm" variant="ghost" icon="nav.orders" :href="route('backlog', ['q' => $createdOrderCode])">
                                Ver en Backlog
                            </x-ui.btn>
                        </div>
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

    <livewire:planning.quick-catalog-modal :key="'quick-catalog-modal'" />
</div>
