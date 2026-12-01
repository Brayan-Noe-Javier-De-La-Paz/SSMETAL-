<aside class="lg:col-span-4 space-y-5 min-w-0 lg:sticky lg:top-22">
    <x-ui.card variant="accent" title="Vista previa de la OT" icon="view.work_order_new" class="space-y-4">
        <template x-if="!selectedOrder">
            <x-ui.empty
                icon="nav.orders"
                title="Elige un pedido"
                hint="Aquí verás en vivo qué folio se generará y cuánto saldo quedará pendiente en el backlog."
            />
        </template>

        <template x-if="selectedOrder">
            <div class="space-y-3.5 text-sm">
                <div class="rounded-xl border border-white/10 bg-white/4 p-3 space-y-1">
                    <div class="text-label">Serie estimada</div>
                    <div class="font-mono text-base font-bold text-ember-400" x-text="previewSeries"></div>
                    <div class="text-meta" x-text="selectedOrder.cliente + ' · ' + selectedOrder.producto"></div>
                </div>

                <dl class="space-y-2 rounded-xl border border-white/10 bg-white/3 p-3">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-meta">Tipo de OT</dt>
                        <dd class="font-semibold text-slate-100" x-text="kind === 'interna' ? 'Interna (OTI)' : (kind === 'externa' ? 'Externa (OTE)' : 'Sin elegir')"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-meta" x-text="isModel ? 'Piezas a trabajar' : 'Carga de esta OT'"></dt>
                        <dd class="font-bold text-ember-400 num" x-text="isModel ? (qtyValue + ' pzas') : (weightValue.toFixed(1) + ' kg')"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-white/10 pt-2">
                        <dt class="text-meta">Saldo que queda en Backlog</dt>
                        <dd class="font-semibold num" :class="remainingAfter > 0 ? 'text-warn' : 'text-ok'"
                            x-text="isModel ? (remainingAfter + ' pzas') : (remainingAfter.toFixed(1) + ' kg')">
                        </dd>
                    </div>
                </dl>
            </div>
        </template>
    </x-ui.card>

    <x-ui.card variant="flat" title="Siguiente paso: programar horno" icon="nav.melting_planner" class="space-y-3 text-sm text-slate-300">
        <p class="text-meta">
            Una vez levantada la OT, asigna qué día, franja horaria (Verde/Naranja/Roja) y horno(s) la van a fundir desde el Armador de fusiones.
        </p>
        <x-ui.btn size="sm" variant="secondary" icon="nav.melting_planner" :href="route('melts.planner')">
            Abrir Armador de fusiones
        </x-ui.btn>
    </x-ui.card>
</aside>
