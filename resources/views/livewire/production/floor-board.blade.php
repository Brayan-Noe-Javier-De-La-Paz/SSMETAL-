@php
    use App\Support\Format;
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-5 min-w-0 w-full">
    <x-ui.page>
        <x-ui.page-header
            title="Moldeo y Vaciado"
            eyebrow="03 · Producción"
            icon="nav.molding"
            subtitle="Tacha con un toque cada pieza moldeada o vaciada según las fusiones programadas"
            :help-steps="[
                'Elige arriba entre «Moldeo (tachado)» o «Vaciado (tachado)» según la actividad que estés realizando.',
                'Usa +1 o Completar en cada tarjeta; el avance se suma al pedido y descuenta del backlog al vaciar.',
                'Las tarjetas con borde amarillo vacían hoy y piden motivo si necesitas moldear el mismo día.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="nav.melting_planner" :href="route('melts.planner')">
                Armador de fusiones
            </x-ui.btn>
            @if ($canOperate)
                <x-ui.btn variant="primary" icon="view.work_order_new" :href="route('work-orders.create')">
                    Nueva orden de trabajo
                </x-ui.btn>
            @endif
        </x-ui.page-header>

        @if ($errors->any())
            <x-ui.alert variant="bad" title="No se pudo registrar el tachado" data-validation-alert>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- KPIs del piso --}}
        <section class="grid gap-5 grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]">
            <x-ui.kpi
                label="Pedidos en agenda"
                icon="nav.orders"
                :value="Format::number($kpis['active_items'])"
                :hint="Format::number($kpis['programmed']) . ' pzas programadas'"
            />
            <x-ui.kpi
                label="Piezas moldeadas"
                icon="nav.molding"
                :value="Format::number($kpis['molded'])"
                :hint="'De ' . Format::number($kpis['programmed']) . ' pzas'"
            />
            <x-ui.kpi
                label="Listas para vaciar"
                icon="phase.prepared"
                :value="Format::number($kpis['ready_to_pour'])"
                hint="Moldeadas sin vaciar"
            />
            <x-ui.kpi
                label="Piezas vaciadas"
                icon="nav.pouring"
                :value="Format::number($kpis['poured'])"
                hint="Descontadas del backlog"
            />
        </section>

        {{-- Selector Moldeo / Vaciado y filtros --}}
        <x-ui.card variant="flat">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="{{ Presets::get('tabs.list') }}" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $tab === 'moldeo' ? 'true' : 'false' }}"
                        wire:click="setTab('moldeo')"
                        class="{{ Presets::get('tabs.tab') }} {{ $tab === 'moldeo' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                    >
                        <x-ui.icon name="nav.molding" size="sm" />
                        <span>Moldeo (tachado)</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $tab === 'vaciado' ? 'true' : 'false' }}"
                        wire:click="setTab('vaciado')"
                        class="{{ Presets::get('tabs.tab') }} {{ $tab === 'vaciado' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                    >
                        <x-ui.icon name="nav.pouring" size="sm" />
                        <span>Vaciado (tachado)</span>
                    </button>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 flex-1 lg:max-w-xl">
                    <div class="min-w-0">
                        <label for="f-scope" class="{{ Presets::get('field.label') }}">Periodo</label>
                        <select id="f-scope" wire:model.live="scope" class="{{ Presets::cls('field.control') }}">
                            <option value="today">Solo hoy</option>
                            <option value="week">Esta semana</option>
                            <option value="all">Todas las programadas</option>
                        </select>
                    </div>
                    <x-ui.field
                        name="search"
                        label="Buscar pedido, fusión o pieza"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Buscar por folio de fusión o pieza…"
                    />
                </div>
            </div>
        </x-ui.card>

        <div wire:loading.grid wire:target="setTab,scope,search" class="gap-4 md:grid-cols-2 xl:grid-cols-3" aria-busy="true" role="status">
            <x-ui.skeleton variant="floor-card" />
            <x-ui.skeleton variant="floor-card" />
            <x-ui.skeleton variant="floor-card" />
            <x-ui.skeleton variant="floor-card" />
            <x-ui.skeleton variant="floor-card" />
            <x-ui.skeleton variant="floor-card" />
        </div>

        <div wire:loading.remove wire:target="setTab,scope,search">
        @if ($items->isEmpty())
            <x-ui.empty
                icon="nav.molding"
                title="Sin pedidos programados en este rango"
                hint="Programa fusiones en el Armador de fusiones o amplía el periodo de filtro."
            />
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($items as $item)
                    @include('livewire.production.partials.floor-item-card', [
                        'item' => $item,
                        'tab' => $tab,
                        'canOperate' => $canOperate,
                    ])
                @endforeach
            </div>
        @endif
        </div>
    </x-ui.page>

    <div x-on:confirmed-same-day-molding-warning.window="$wire.confirmSameDayMolding($event.detail.reason)">
        <x-ui.confirm-warning
            name="same-day-molding-warning"
            title="Regla de moldeo: mismo día"
            message="No moldear hoy lo que se vacía hoy. Este pedido está programado para vaciarse el día de hoy; confirma únicamente si existe una urgencia operativa."
            confirmLabel="Autorizar moldeo hoy"
            reasonPlaceholder="Indica el motivo de la autorización"
        />
    </div>

    <x-ui.drawer-skeleton wire:loading.flex wire:target="openChecklist" label="Cargando checklist de 13 etapas…" />

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-floor-' . $checklistOrderId" />
    @endif
</div>

