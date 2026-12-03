@extends('layouts.app')

@section('title', 'Proceso de fundición · SSMF · SFS')

@section('content')
    <x-ui.page>
        <x-ui.page-header
            eyebrow="03 · Producción"
            title="Proceso de fundición"
            subtitle="Supervisa las órdenes activas y registra su avance sin ruido visual. Temperaturas de captura manual."
            icon="view.process"
            :help-steps="[
                'Filtra arriba entre todas las OTs, internas (OTI) o externas (OTE).',
                'Presiona «Registrar avance» en cualquier tarjeta para abrir el panel rápido con +10 %, +25 % o Terminar 100 %.',
                'Al terminar una OT al 100 % se libera su horno automáticamente y se descuenta el saldo del backlog.',
            ]"
        >
            @if (auth()->user()->canOperate())
                <x-ui.btn variant="primary" icon="action.add" :href="route('work-orders.create')">
                    Nueva orden de trabajo
                </x-ui.btn>
            @endif
        </x-ui.page-header>

        <nav aria-label="Filtrar órdenes de trabajo" class="flex flex-wrap gap-2">
            <a
                href="{{ route('process') }}"
                @class([
                    \App\Support\Ui\Presets::get('chip.base'),
                    \App\Support\Ui\Presets::get(!request('tipo') ? 'chip.active' : 'chip.inactive'),
                ])
            >
                Todas las OTs
            </a>
            <a
                href="{{ route('process', ['tipo' => 'interna']) }}"
                @class([
                    \App\Support\Ui\Presets::get('chip.base'),
                    \App\Support\Ui\Presets::get(request('tipo') === 'interna' ? 'chip.active' : 'chip.inactive'),
                ])
            >
                OTs internas (OTI)
            </a>
            <a
                href="{{ route('process', ['tipo' => 'externa']) }}"
                @class([
                    \App\Support\Ui\Presets::get('chip.base'),
                    \App\Support\Ui\Presets::get(request('tipo') === 'externa' ? 'chip.active' : 'chip.inactive'),
                ])
            >
                OTs externas (OTE)
            </a>
        </nav>

        <div
            class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start min-w-0"
            x-data="{
                actionUrl: '',
                otCode: '',
                otProduct: '',
                currentProgress: 0,
                nextProgress: 10,
                openAdvance(url, code, product, progress) {
                    this.actionUrl = url;
                    this.otCode = code;
                    this.otProduct = product;
                    this.currentProgress = progress;
                    this.nextProgress = Math.min(100, progress + 10);
                    $dispatch('open-drawer', 'advance-ot');
                }
            }"
        >
            <section class="xl:col-span-7 space-y-4 min-w-0">
                <h2 class="flex items-center gap-2 text-h3 text-slate-100">
                    <span>Órdenes en proceso</span>
                    <x-ui.badge variant="ember">{{ $ots->count() }}</x-ui.badge>
                </h2>

                @forelse ($ots as $ot)
                    <x-ui.card variant="raised" class="space-y-3 row-accent-ember surface-interactive">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <strong class="font-mono text-base text-slate-50">{{ $ot->codigo }}</strong>
                                <x-ui.badge group="work_order_kind" :value="$ot->tipo" />
                            </div>
                            <span class="text-meta">
                                {{ $ot->furnace?->nombre ?? ($ot->order->tipo_pedido === 'modelo' ? 'Modelo · sin horno' : 'Horno por programar en Fusiones') }}
                            </span>
                        </div>

                        <div class="space-y-1">
                            <p class="font-medium text-slate-100">{{ $ot->order->product->nombre }}</p>
                            <p class="text-sm text-slate-300">
                                {{ $ot->order->purchaseOrder->client->nombre }} · {{ $ot->order->material->nombre }} ·
                                <strong class="text-slate-100 num">
                                    {{ $ot->order->tipo_pedido === 'modelo'
                                        ? \App\Support\Format::pieces($ot->cantidad)
                                        : \App\Support\Format::kg($ot->peso_kg) }}
                                </strong>
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <x-ui.progress :value="$ot->avance" :label="'Avance de ' . $ot->codigo" />
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="text-slate-300">{{ $ot->fase }}</span>
                                <strong class="text-ember-400 num">{{ $ot->avance }}%</strong>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
                            <details class="text-xs text-slate-300 flex-1 min-w-44">
                                <summary class="cursor-pointer font-medium text-slate-200 select-none inline-flex items-center gap-1.5">
                                    <x-ui.icon name="misc.history" size="sm" class="text-slate-400" />
                                    <span>Historial ({{ $ot->events->count() }})</span>
                                </summary>
                                <div class="mt-2 space-y-1 border-t border-white/10 pt-2">
                                    @forelse ($ot->events->sortByDesc('id') as $event)
                                        <p class="text-meta">
                                            {{ \App\Support\Format::dateTime($event->creado_en) }} · {{ $event->avance }}% ·
                                            {{ $event->user->nombre }} · {{ $event->observaciones ?: \App\Support\Format::EMPTY }}
                                        </p>
                                    @empty
                                        <p class="text-meta">Sin eventos registrados.</p>
                                    @endforelse
                                </div>
                            </details>

                            @if (auth()->user()->canOperate())
                                <x-ui.btn
                                    size="sm"
                                    variant="secondary"
                                    icon="action.advance"
                                    x-on:click="openAdvance('{{ route('work-orders.advance', $ot) }}', '{{ $ot->codigo }}', '{{ addslashes($ot->order->product->nombre) }}', {{ (int) $ot->avance }})"
                                >
                                    Registrar avance
                                </x-ui.btn>
                            @endif
                        </div>
                    </x-ui.card>
                @empty
                    <x-ui.card variant="flat">
                        <x-ui.empty title="No hay órdenes en proceso" hint="Asigna un pedido desde Nueva orden de trabajo para comenzar." />
                    </x-ui.card>
                @endforelse
            </section>

            <section class="xl:col-span-5 space-y-4 min-w-0">
                <h2 class="text-h3 text-slate-100">Estado de los hornos</h2>

                @foreach ($hornos as $f)
                    @php
                        $fAccent = match ($f->estado) {
                            'en_proceso' => 'row-accent-ember',
                            'mantenimiento' => 'row-accent-warn',
                            default => 'row-accent-ok',
                        };
                    @endphp
                    <x-ui.card :variant="$f->estado === 'en_proceso' ? 'accent' : 'flat'" class="space-y-3 {{ $fAccent }}" x-data="{ editFurnace: false }">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                @if ($f->estado === 'en_proceso')
                                    <span class="size-2.5 rounded-full bg-ember-400 animate-pulse-soft shrink-0" aria-hidden="true"></span>
                                @endif
                                <strong class="text-base text-slate-50 truncate">{{ $f->nombre }}</strong>
                            </div>
                            <x-ui.badge group="furnace_status" :value="$f->estado" />
                        </div>

                        <div class="flex items-baseline justify-between gap-2">
                            <div class="text-2xl font-bold text-slate-100 num">
                                {{ $f->temperatura_actual === null ? 'Sin lectura' : $f->temperatura_actual . ' °C' }}
                            </div>
                            <p class="text-meta num">Capacidad: {{ \App\Support\Format::kg($f->capacidad_kg, 0) }}</p>
                        </div>

                        @if ($f->activeWorkOrder)
                            <p class="font-mono text-sm font-semibold text-ember-400">OT activa: {{ $f->activeWorkOrder->codigo }}</p>
                        @endif

                        @if (auth()->user()->canManage() && !$f->activeWorkOrder)
                            <div class="pt-1 border-t border-white/10">
                                <button
                                    type="button"
                                    x-on:click="editFurnace = !editFurnace"
                                    class="inline-flex items-center gap-1.5 text-xs font-medium text-ember-400 hover:underline cursor-pointer"
                                >
                                    <x-ui.icon name="action.edit" size="sm" />
                                    <span x-text="editFurnace ? 'Ocultar ajuste' : 'Ajustar disponibilidad o temperatura'"></span>
                                </button>

                                <form
                                    x-show="editFurnace"
                                    x-cloak
                                    x-transition
                                    method="post"
                                    action="{{ route('furnaces.update', $f) }}"
                                    class="space-y-3 pt-3"
                                >
                                    @csrf
                                    @method('PUT')
                                    <x-ui.field
                                        name="estado"
                                        label="Disponibilidad"
                                        :value="$f->estado"
                                        :options="['disponible' => 'Disponible', 'mantenimiento' => 'Mantenimiento']"
                                        :required="true"
                                    />
                                    <x-ui.field
                                        name="temperatura_actual"
                                        label="Temperatura medida (°C)"
                                        type="number"
                                        min="0"
                                        max="3000"
                                        :value="$f->temperatura_actual"
                                    />
                                    <x-ui.btn type="submit" variant="secondary" size="sm" icon="action.save">
                                        Actualizar horno
                                    </x-ui.btn>
                                </form>
                            </div>
                        @endif
                    </x-ui.card>
                @endforeach
            </section>

            @include('work-orders.partials.advance-drawer')
        </div>
    </x-ui.page>
@endsection
