@extends('layouts.app')

@section('title', 'Proceso de fundición y modelos · SSMF · SFS')

@section('content')
    <x-ui.page-header
        eyebrow="Seguimiento de producción"
        title="Proceso de fundición y modelos"
        subtitle="Avances registrados por el personal. Temperaturas de captura manual."
        icon="view.process"
    >
        @if (auth()->user()->canOperate())
            <x-ui.btn variant="primary" icon="action.add" :href="route('work-orders.create')">
                Alta de OT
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
            OTs internas
        </a>
        <a
            href="{{ route('process', ['tipo' => 'externa']) }}"
            @class([
                \App\Support\Ui\Presets::get('chip.base'),
                \App\Support\Ui\Presets::get(request('tipo') === 'externa' ? 'chip.active' : 'chip.inactive'),
            ])
        >
            OTs externas
        </a>
    </nav>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start min-w-0">
        <section class="xl:col-span-5 space-y-4 min-w-0">
            <h2 class="flex items-center gap-2 text-h3 text-slate-100">
                <span>Órdenes en proceso</span>
                <x-ui.badge variant="ember">{{ $ots->count() }}</x-ui.badge>
            </h2>

            @forelse ($ots as $ot)
                <x-ui.card variant="raised" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <strong class="font-mono text-base text-slate-50">{{ $ot->codigo }}</strong>
                        <x-ui.badge group="work_order_kind" :value="$ot->tipo" />
                    </div>

                    <div class="space-y-1">
                        <p class="font-medium text-slate-100">{{ $ot->order->product->nombre }}</p>
                        <p class="text-sm text-slate-300">
                            {{ $ot->order->purchaseOrder->client->nombre }} · {{ $ot->order->material->nombre }} ·
                            {{ $ot->order->tipo_pedido === 'modelo'
                                ? \App\Support\Format::pieces($ot->cantidad)
                                : \App\Support\Format::kg($ot->peso_kg) }}
                        </p>
                        <p class="text-meta">
                            {{ $ot->furnace?->nombre ?? 'Pedido de modelo · sin horno' }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <x-ui.progress :value="$ot->avance" :label="'Avance de ' . $ot->codigo" />
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="text-slate-300">{{ $ot->fase }}</span>
                            <strong class="text-ember-400 num">{{ $ot->avance }}%</strong>
                        </div>
                    </div>

                    @if (auth()->user()->canOperate())
                        <form method="post" action="{{ route('work-orders.advance', $ot) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 pt-1">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-3">
                                <input
                                    aria-label="Porcentaje de avance"
                                    type="number"
                                    name="avance"
                                    min="{{ $ot->avance + 1 }}"
                                    max="100"
                                    value="{{ min(100, $ot->avance + 10) }}"
                                    required
                                    class="{{ \App\Support\Ui\Presets::get('field.control') }}"
                                >
                            </div>
                            <div class="sm:col-span-5">
                                <input
                                    name="observaciones"
                                    placeholder="Observación de avance"
                                    aria-label="Observación"
                                    class="{{ \App\Support\Ui\Presets::get('field.control') }}"
                                >
                            </div>
                            <div class="sm:col-span-4 flex">
                                <x-ui.btn type="submit" variant="ghost" size="sm" icon="action.advance" class="w-full">
                                    Registrar avance
                                </x-ui.btn>
                            </div>
                        </form>
                    @endif

                    <details class="rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs text-slate-300">
                        <summary class="cursor-pointer font-medium text-slate-200 select-none">
                            Historial de esta OT ({{ $ot->events->count() }})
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
                </x-ui.card>
            @empty
                <x-ui.card variant="flat">
                    <x-ui.empty title="No hay órdenes en proceso" hint="Asigna un pedido desde Alta de OT o desde el planificador." />
                </x-ui.card>
            @endforelse
        </section>

        <section class="xl:col-span-4 space-y-4 min-w-0">
            <h2 class="text-h3 text-slate-100">Estado de los hornos</h2>

            @foreach ($hornos as $f)
                <x-ui.card :variant="$f->estado === 'en_proceso' ? 'accent' : 'flat'" class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-base text-slate-50">{{ $f->nombre }}</strong>
                        <x-ui.badge group="furnace_status" :value="$f->estado" />
                    </div>

                    <div class="text-2xl font-bold text-slate-100 num">
                        {{ $f->temperatura_actual === null ? 'Sin lectura' : $f->temperatura_actual . ' °C' }}
                    </div>

                    <p class="text-meta num">Capacidad: {{ \App\Support\Format::kg($f->capacidad_kg, 0) }}</p>

                    @if ($f->activeWorkOrder)
                        <p class="font-mono text-sm font-semibold text-ember-400">{{ $f->activeWorkOrder->codigo }}</p>
                    @endif

                    @if (auth()->user()->canManage() && !$f->activeWorkOrder)
                        <form method="post" action="{{ route('furnaces.update', $f) }}" class="space-y-3 pt-1 border-t border-white/10">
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
                            <x-ui.btn type="submit" variant="ghost" size="sm" icon="action.save">
                                Actualizar horno
                            </x-ui.btn>
                        </form>
                    @endif
                </x-ui.card>
            @endforeach
        </section>

        <aside class="xl:col-span-3 space-y-4 min-w-0">
            <x-ui.card variant="flat" title="Reglas operativas" icon="misc.rules" eyebrow="Control de asignación" class="space-y-2 text-sm text-slate-300">
                <p>Se comprueba disponibilidad del horno, capacidad de carga y peso pendiente antes de crear una OT.</p>
                <p class="text-meta">Al completar una OT se libera el horno y se descuenta el peso trabajado. Las etapas posteriores siguen en el backlog.</p>
            </x-ui.card>

            <x-ui.card variant="flat" title="Compatibilidad metalúrgica" icon="misc.metallurgy" class="text-sm text-slate-300">
                <p class="text-meta">Las decisiones de aleación y limpieza requieren revisión del responsable de fundición. No hay reglas metalúrgicas automáticas configuradas.</p>
            </x-ui.card>
        </aside>
    </div>
@endsection
