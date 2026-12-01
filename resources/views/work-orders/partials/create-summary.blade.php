<aside class="lg:col-span-4 space-y-5 min-w-0 lg:sticky lg:top-22">
    <x-ui.card variant="accent" title="Vista previa de la OT" icon="view.work_order_new" class="space-y-4">
        <template x-if="!selectedOrder">
            <x-ui.empty
                icon="nav.orders"
                title="Elige un pedido"
                hint="Aquí verás en vivo qué folio se generará, la ocupación del horno y cuánto saldo quedará en el backlog."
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
                    <div class="flex items-center justify-between gap-2" x-show="!isModel">
                        <dt class="text-meta">Horno</dt>
                        <dd class="font-semibold text-slate-100" x-text="selectedFurnace ? selectedFurnace.nombre : 'Sin elegir'"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-meta" x-text="isModel ? 'Piezas a trabajar' : 'Carga de esta colada'"></dt>
                        <dd class="font-bold text-ember-400 num" x-text="isModel ? (qtyValue + ' pzas') : (weightValue.toFixed(1) + ' kg')"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-white/10 pt-2">
                        <dt class="text-meta">Saldo que queda en Backlog</dt>
                        <dd class="font-semibold num" :class="remainingAfter > 0 ? 'text-warn' : 'text-ok'"
                            x-text="isModel ? (remainingAfter + ' pzas') : (remainingAfter.toFixed(1) + ' kg')">
                        </dd>
                    </div>
                </dl>

                <template x-if="!isModel && selectedFurnace">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-300">Ocupación del horno</span>
                            <span class="font-bold num" :class="overCapacity ? 'text-bad' : 'text-ember-400'" x-text="utilizationPct.toFixed(0) + '%'"></span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-white/10">
                            <div
                                class="h-full rounded-full transition-[width] duration-200"
                                :class="overCapacity ? 'bg-bad' : 'bg-linear-to-r from-ember-500 to-fire-600'"
                                :style="'width: ' + Math.min(100, Math.max(0, utilizationPct)) + '%'"
                            ></div>
                        </div>
                        <p x-show="overCapacity" class="text-xs text-bad font-medium">
                            Excede la capacidad del horno (<span x-text="selectedFurnace.capacidad_kg"></span> kg). Reduce el peso a una colada parcial.
                        </p>
                    </div>
                </template>
            </div>
        </template>
    </x-ui.card>

    <x-ui.card variant="flat" title="Hornos disponibles" icon="kpi.furnaces" class="space-y-2.5">
        @foreach ($hornos as $f)
            <div class="flex items-center justify-between gap-2 rounded-xl border border-white/10 bg-white/5 px-3.5 py-2.5 text-sm">
                <div class="min-w-0">
                    <p class="font-semibold text-slate-100 truncate">{{ $f->nombre }}</p>
                    <p class="text-meta num">{{ \App\Support\Format::kg($f->capacidad_kg, 0) }}</p>
                </div>
                <x-ui.badge group="furnace_status" :value="$f->estado" />
            </div>
        @endforeach
    </x-ui.card>
</aside>

