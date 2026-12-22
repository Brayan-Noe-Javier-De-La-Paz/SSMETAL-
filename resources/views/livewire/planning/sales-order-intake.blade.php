<div class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Nuevo pedido"
            eyebrow="01 · Comercial y Planeación"
            icon="view.order_new"
            subtitle="Registra la Orden de Compra Interna obligatoria, el producto, el tipo de pedido y los requisitos del modelo"
            :help-steps="[
                '1. Orden de Compra Interna: es obligatoria y única en todo el sistema; al guardar se genera el PDF de respaldo automáticamente.',
                '2. Producto y cantidad: selecciona la pieza (su material se toma de su ficha), las piezas y el peso unitario.',
                '3. Condiciones y monto de pago: define si es de contado, con anticipo, sin anticipo o a crédito con su fecha de pago.',
                '4. Tipo de pedido: elige Fundición de piezas o Solo Fabricación de Modelo.',
                '5. Modelo y dibujo: adjunta uno o varios archivos aquí mismo, o súbelos después en Dibujos y modelos.',
            ]"
        />

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-4 pb-4">
        @if ($canViewFinancials && ($paymentAlerts['total_count'] ?? 0) > 0)
            <x-ui.alert
                :variant="($paymentAlerts['overdue_count'] ?? 0) > 0 ? 'bad' : 'warn'"
                title="Recordatorio interno de cobros (solo visible para Ventas)"
                dismissible
            >
                <div class="space-y-1 text-xs">
                    <p>
                        Hay <strong class="num">{{ $paymentAlerts['total_count'] }}</strong> pedido(s) con saldo pendiente vencido o por vencer en los próximos 5 días. Ningún aviso se envía automáticamente al cliente.
                    </p>
                    <ul class="space-y-0.5">
                        @foreach ($paymentAlerts['items'] as $alertOrder)
                            <li wire:key="pay-alert-{{ $alertOrder->id }}">
                                <a href="{{ route('orders.progress', $alertOrder) }}" class="font-semibold text-ember-400 hover:underline num">{{ $alertOrder->codigo }}</a>
                                · {{ $alertOrder->purchaseOrder?->client?->nombre ?? \App\Support\Format::EMPTY }}
                                — Resta: <strong class="num">{{ \App\Support\Format::money($alertOrder->saldo_pendiente) }}</strong>
                                · Vence: <span class="num">{{ \App\Support\Format::date($alertOrder->fecha_proximo_pago) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </x-ui.alert>
        @endif

        @if ($clients === [] || $products === [])
            <x-ui.alert
                variant="info"
                title="Catálogo pendiente de captura"
                actionLabel="Ir a Catálogos"
                :actionHref="route('catalogs.index', 'clientes')"
            >
                Todavía faltan clientes o productos en el sistema. Puedes darlos de alta aquí mismo con los botones <strong>+ Nuevo</strong> sin salir de esta pantalla, o desde Catálogos.
            </x-ui.alert>
        @endif

        <x-ui.card title="Registro unificado de compra y pedido" icon="view.order_new" variant="raised">
            <form
                wire:submit.prevent="createOrder"
                autocomplete="off"
                class="space-y-6"
                x-data="{
                    draftKey: 'ssmf_order_intake_draft_{{ auth()->id() }}',
                    isDirty: false,
                    restored: false,
                    pendingHref: null,
                    init() {
                        try {
                            const raw = localStorage.getItem(this.draftKey);
                            if (raw) {
                                const data = JSON.parse(raw);
                                const entries = Object.entries(data || {});
                                if (entries.length > 0) {
                                    entries.forEach(([k, v]) => {
                                        if (v !== null && v !== undefined && v !== '') {
                                            $wire.set(k, v, false);
                                        }
                                    });
                                    this.isDirty = true;
                                    this.restored = true;
                                }
                            }
                        } catch (e) {}

                        this._leaveHandler = (e) => {
                            if (! this.isDirty) return;
                            const link = e.target.closest('a[href]');
                            if (! link) return;
                            const href = link.getAttribute('href');
                            if (! href || href.startsWith('#') || link.target === '_blank') return;
                            e.preventDefault();
                            e.stopPropagation();
                            e.stopImmediatePropagation();
                            window.__ssmfPendingHref = href;
                            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'confirm-leave-intake' }));
                        };
                        this._livewireNavHandler = (e) => {
                            if (! this.isDirty) return;
                            e.preventDefault();
                            window.__ssmfPendingHref = e.detail?.url?.href || e.detail?.url || null;
                            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'confirm-leave-intake' }));
                        };
                        window.addEventListener('click', this._leaveHandler, true);
                        document.addEventListener('livewire:navigate', this._livewireNavHandler);
                    },
                    destroy() {
                        if (this._leaveHandler) {
                            window.removeEventListener('click', this._leaveHandler, true);
                        }
                        if (this._livewireNavHandler) {
                            document.removeEventListener('livewire:navigate', this._livewireNavHandler);
                        }
                    },
                    saveDraft() {
                        this.isDirty = true;
                        try {
                            const payload = {};
                            this.$el.querySelectorAll('input[name], select[name], textarea[name]').forEach((el) => {
                                if (el.type === 'file' || el.name === '_token') return;
                                if (el.type === 'checkbox') {
                                    payload[el.name] = el.checked;
                                } else if (el.type === 'radio') {
                                    if (el.checked) payload[el.name] = el.value;
                                } else {
                                    payload[el.name] = el.value;
                                }
                            });
                            localStorage.setItem(this.draftKey, JSON.stringify(payload));
                        } catch (e) {}
                    },
                    clearDraft() {
                        this.isDirty = false;
                        this.restored = false;
                        try { localStorage.removeItem(this.draftKey); } catch (e) {}
                    }
                }"
                x-on:input.debounce.400ms="saveDraft()"
                x-on:change="saveDraft()"
                x-on:intake-draft-clear.window="clearDraft()"
            >
                <div
                    x-show="restored"
                    x-cloak
                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-info/35 bg-info/10 px-3.5 py-2 text-xs text-slate-200"
                >
                    <span>Se recuperó automáticamente tu borrador anterior tras recargar o perder conexión.</span>
                    <x-ui.btn size="sm" variant="ghost" icon="action.close" x-on:click="clearDraft()" class="min-h-8 px-2.5 text-xs">
                        Descartar borrador
                    </x-ui.btn>
                </div>

                @teleport('body')
                    <x-ui.modal name="confirm-leave-intake" title="Borrador sin guardar" max-width="max-w-md" :close-button="false">
                        <div class="space-y-4">
                            <p class="text-sm text-slate-200">
                                Tienes datos capturados en este pedido que aún no se han enviado. Tu borrador se conservará localmente si decides salir, pero el pedido todavía no ha sido creado.
                            </p>
                            <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-white/10">
                                <x-ui.btn type="button" variant="ghost" x-on:click="window.__ssmfPendingHref = null; $dispatch('close-modal', 'confirm-leave-intake')">
                                    Seguir editando
                                </x-ui.btn>
                                <x-ui.btn type="button" variant="primary" x-on:click="isDirty = false; if (window.__ssmfPendingHref) window.location.href = window.__ssmfPendingHref">
                                    Salir de todos modos
                                </x-ui.btn>
                            </div>
                        </div>
                    </x-ui.modal>
                @endteleport
                @include('livewire.planning.partials.purchase-section')

                @include('livewire.planning.partials.order-item-section')

                @if ($canViewFinancials)
                    @include('livewire.planning.partials.payment-section')
                @endif

                @include('livewire.planning.partials.order-type-section')

                @include('livewire.planning.partials.model-flow-section')

                @if ($tipo_pedido !== 'modelo')
                    @include('livewire.planning.partials.machining-section')
                @endif

                @if ($createdOrderCode && $createdOrderId)
                    <x-ui.alert variant="ok" title="Pedido y PDF de OC Interna generados" dismissible>
                        <p>
                            El pedido <strong class="num">{{ $createdOrderCode }}</strong> quedó registrado en el Backlog y su PDF de Orden de Compra Interna ya está disponible en la columna <strong>Archivos</strong>.
                        </p>
                        <div class="flex flex-wrap gap-2 mt-2.5">
                            <x-ui.btn size="sm" variant="primary" icon="action.download_pdf" :href="route('exports.pdf.internal-po', $createdOrderId)" target="_blank">
                                Imprimir PDF OC Interna
                            </x-ui.btn>
                            @if ($canViewFinancials)
                                <x-ui.btn size="sm" variant="secondary" icon="action.download_pdf" :href="route('exports.pdf.finance', $createdOrderId)" target="_blank">
                                    PDF Finanzas
                                </x-ui.btn>
                            @endif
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
        </div>
    </x-ui.page>

    <livewire:planning.quick-catalog-modal :key="'quick-catalog-modal'" />
</div>
