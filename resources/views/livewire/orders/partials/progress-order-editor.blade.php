@php
    use App\Support\Format;
    use App\Support\Modules;
    use App\Support\Ui\Presets;
@endphp

{{-- 4 métricas clave del pedido --}}
<x-ui.card variant="solid" title="Resumen del pedido" icon="view.orders" class="space-y-3">
    <div class="grid grid-cols-2 gap-2.5 text-xs">
        <div class="rounded-xl border border-white/10 bg-white/4 p-3 min-w-0">
            <span class="text-meta block">Material</span>
            <strong class="text-slate-100 truncate block mt-0.5" title="{{ $order->material?->nombre ?? Format::EMPTY }}">
                {{ $order->material?->nombre ?? Format::EMPTY }}
            </strong>
        </div>
        <div class="rounded-xl border border-white/10 bg-white/4 p-3 num">
            <span class="text-meta block">Piezas pendientes</span>
            <strong class="text-slate-100 block mt-0.5">{{ $order->cantidad_pendiente }} / {{ $order->cantidad }} pzas</strong>
        </div>
        <div class="rounded-xl border border-white/10 bg-white/4 p-3 num">
            <span class="text-meta block">Peso pendiente</span>
            <strong class="text-ember-400 block mt-0.5">
                {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : 'Por piezas' }}
            </strong>
        </div>
        <div class="rounded-xl border border-white/10 bg-white/4 p-3 num">
            <span class="text-meta block">Semana asignada</span>
            <strong class="text-slate-100 block mt-0.5">
                {{ $order->inicio_programacion ? Format::isoWeek($order->anio_programacion, $order->semana_programacion) : 'Sin asignar' }}
            </strong>
        </div>
    </div>

    @if (($canViewFinancials ?? false) && $order->tipo_pago)
        <div class="rounded-xl border border-ember-500/25 bg-ink-950/55 p-3 space-y-2 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-meta">Condición de pago (Confidencial Ventas)</span>
                <x-ui.badge group="payment_terms" :value="$order->tipo_pago" />
            </div>
            <dl class="grid grid-cols-3 gap-2 num">
                <div>
                    <dt class="text-meta">Total</dt>
                    <dd class="font-semibold text-slate-100">{{ Format::money($order->monto_total) }}</dd>
                </div>
                <div>
                    <dt class="text-meta">Abonado</dt>
                    <dd class="font-semibold text-ok">{{ Format::money($order->monto_anticipo) }}</dd>
                </div>
                <div>
                    <dt class="text-meta">Resta</dt>
                    <dd class="font-semibold {{ (float) $order->saldo_pendiente > 0 ? 'text-ember-400' : 'text-ok' }}">
                        {{ Format::money($order->saldo_pendiente) }}
                    </dd>
                </div>
            </dl>
            <div class="pt-1.5 border-t border-white/10 flex flex-wrap items-center justify-between gap-2">
                @if ($order->fecha_proximo_pago && (float) $order->saldo_pendiente > 0)
                    <span class="text-slate-300 num">
                        Próximo pago: <strong class="text-ember-400">{{ Format::date($order->fecha_proximo_pago) }}</strong>
                    </span>
                @else
                    <span class="text-meta">Respaldo para Finanzas</span>
                @endif
                <x-ui.btn size="sm" variant="secondary" icon="action.download_pdf" :href="route('exports.pdf.finance', $order)" target="_blank">
                    PDF Finanzas
                </x-ui.btn>
            </div>
        </div>
    @endif
</x-ui.card>

{{-- Datos editables del pedido --}}
<x-ui.card variant="solid" title="Datos editables del pedido" icon="action.edit" class="space-y-4">
    @if ($canManage)
        <form data-dirty-guard wire:submit="saveOrderDetails" class="space-y-3.5">
            <x-ui.field
                name="editStatusId"
                label="Estatus de proceso"
                :options="$statuses"
                wire:model="editStatusId"
                :required="true"
            />

            @if ($order->tipo_pedido === 'fundicion')
                <div class="space-y-2">
                    <x-ui.field
                        name="editCastingLevelId"
                        label="Nivel de fundición"
                        :options="$castingLevels"
                        wire:model.live="editCastingLevelId"
                    />
                    <x-ui.casting-level-spec :level="$selectedCastingLevel" :total-characteristics="$totalLevelCharacteristics" />
                </div>
            @endif

            <x-ui.field
                name="editScheduledWeek"
                label="Semana de programación"
                type="date"
                wire:model="editScheduledWeek"
                help="Selecciona cualquier día de la semana objetivo o deja vacío para quitar programación."
            />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-ui.field
                    name="editQuantity"
                    label="Cantidad (pzas)"
                    type="number"
                    min="1"
                    wire:model="editQuantity"
                    :disabled="$hasWorkOrders"
                />
                <x-ui.field
                    name="editUnitWeight"
                    label="Peso unitario (kg)"
                    type="number"
                    step="0.001"
                    min="0"
                    wire:model="editUnitWeight"
                    :disabled="$hasWorkOrders"
                />
            </div>

            @if ($hasWorkOrders)
                <p class="text-xs text-meta">
                    Este pedido ya tiene OTs registradas: cantidad y peso unitario quedan protegidos.
                </p>
            @endif

            @if ($order->tipo_pedido === 'fundicion')
                <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
                    <input
                        type="checkbox"
                        wire:model="editModelReceived"
                        class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
                    >
                    <span>Modelo físico recibido en planta</span>
                </label>
            @endif

            <x-ui.field
                name="editObservations"
                label="Observaciones del pedido"
                type="textarea"
                wire:model="editObservations"
                placeholder="Notas comerciales o técnicas visibles para toda la planta…"
            />

            <x-ui.btn
                type="submit"
                variant="primary"
                icon="action.save"
                loadingTarget="saveOrderDetails"
                wire:loading.attr="disabled"
                wire:target="saveOrderDetails"
                class="w-full"
                data-dirty-submit
                disabled
            >
                Guardar cambios del pedido
            </x-ui.btn>
            <p data-dirty-hint class="text-xs text-slate-400 text-center">Sin cambios pendientes por guardar.</p>
        </form>
    @else
        <dl class="space-y-2 text-xs">
            <div class="flex items-baseline justify-between gap-2">
                <dt class="text-meta">Estatus</dt>
                <dd class="font-medium text-slate-100">{{ $order->processStatus?->nombre ?? Format::EMPTY }}</dd>
            </div>
            @if ($order->castingLevel)
                <div class="flex items-baseline justify-between gap-2">
                    <dt class="text-meta">Nivel</dt>
                    <dd class="font-medium text-slate-100">{{ \App\Models\CastingLevel::formatLabel((int) $order->castingLevel->nivel, (string) $order->castingLevel->nombre) }}</dd>
                </div>
                <x-ui.casting-level-spec :level="$order->castingLevel" :total-characteristics="$totalLevelCharacteristics" />
            @endif
            <div class="flex items-baseline justify-between gap-2">
                <dt class="text-meta">Peso unitario</dt>
                <dd class="font-medium text-slate-100 num">{{ Format::kg($order->peso_unitario_kg, 2) }}</dd>
            </div>
            @if ($order->observaciones)
                <div class="pt-2 border-t border-white/10">
                    <dt class="text-meta mb-1">Observaciones</dt>
                    <dd class="text-slate-200">{{ $order->observaciones }}</dd>
                </div>
            @endif
        </dl>
    @endif
</x-ui.card>

{{-- Decisión explícita de Maquinados --}}
@if (Modules::enabled('machining'))
    <x-ui.card variant="solid" class="space-y-3 border-ember-500/25">
        <div class="space-y-1">
            <div class="text-sm font-semibold text-slate-100">¿Esta pieza pasa a Maquinados?</div>
            <p class="text-meta">Define si la etapa 11 aplica o se omite antes de Calidad final.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($order->maquinado_confirmado === true)
                <x-ui.badge variant="ember" icon="phase.machining">Sí pasa</x-ui.badge>
            @elseif ($order->maquinado_confirmado === false)
                <x-ui.badge variant="neutral">Omitido</x-ui.badge>
            @else
                <x-ui.badge variant="warn">Por definir</x-ui.badge>
            @endif

            @if ($canDecideMachining)
                <x-ui.btn size="sm" variant="ghost" wire:click="decideMachining(true)" wire:loading.attr="disabled" wire:target="decideMachining">
                    Sí pasa
                </x-ui.btn>
                <x-ui.btn size="sm" variant="ghost" wire:click="decideMachining(false)" wire:loading.attr="disabled" wire:target="decideMachining">
                    Omitir
                </x-ui.btn>
            @endif
        </div>
    </x-ui.card>
@endif

{{-- Último movimiento --}}
<x-ui.card variant="solid" class="space-y-1.5 text-xs">
    <div class="flex items-center gap-2 text-slate-200">
        <x-ui.icon name="misc.history" size="sm" class="text-ember-400 shrink-0" />
        @if ($lastStepActivity)
            <span>Último movimiento: <strong>{{ $lastStepActivity->nombre }}</strong> por {{ $lastStepActivity->responsible?->nombre ?? 'Equipo' }}</span>
        @elseif ($lastAudit)
            <span>Último movimiento por {{ $lastAudit->user?->nombre ?? 'Equipo' }}</span>
        @else
            <span>Pedido recién ingresado al sistema.</span>
        @endif
    </div>
    <div class="text-meta num">
        {{ Format::dateTime($lastStepActivity?->actualizado_en ?? $lastAudit?->creado_en ?? $order->creado_en) }}
    </div>
</x-ui.card>

