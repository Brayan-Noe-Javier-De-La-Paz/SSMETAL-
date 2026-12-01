@extends('layouts.app')

@section('title', 'Catálogos · ' . $title . ' · SSMF · SFS')

@section('content')
    <x-ui.page-header
        eyebrow="Administración"
        :title="'Catálogos · ' . $title"
        subtitle="Clientes, materiales, productos, órdenes de compra y niveles de fundición."
        icon="view.catalogs"
    />

    @php
        $tabs = [
            'clientes' => 'Clientes',
            'materiales' => 'Materiales',
            'productos' => 'Productos',
            'purchases' => 'Órdenes de compra',
            'levels' => 'Niveles de fundición',
        ];
    @endphp

    <nav aria-label="Catálogos disponibles" class="flex flex-wrap gap-2">
        @foreach ($tabs as $key => $tabLabel)
            <a
                href="{{ route('catalogs.index', $key) }}"
                @class([
                    \App\Support\Ui\Presets::get('chip.base'),
                    \App\Support\Ui\Presets::get($catalog === $key ? 'chip.active' : 'chip.inactive'),
                ])
            >
                {{ $tabLabel }}
            </a>
        @endforeach
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start min-w-0">
        <div class="lg:col-span-4 min-w-0">
            <x-ui.card
                variant="raised"
                :title="$editing->exists ? 'Editar registro' : 'Nuevo registro'"
                :icon="$editing->exists ? 'action.edit' : 'action.add'"
            >
                <form class="space-y-4" method="post" action="{{ route('catalogs.save', [$catalog, $editing->id]) }}">
                    @csrf
                    @foreach ($fields as $nombre => $label)
                        @php
                            $options = match ($nombre) {
                                'empresa_id' => $empresas->pluck('nombre', 'id')->all(),
                                'cliente_id' => $clientes->pluck('nombre', 'id')->all(),
                                'material_id' => $materiales->pluck('nombre', 'id')->all(),
                                default => null,
                            };
                            $value = $editing->$nombre;
                            if ($value instanceof \DateTimeInterface) {
                                $value = $value->format('Y-m-d');
                            }
                            $tipo = in_array($nombre, ['fecha_compra', 'fecha_compromiso'], true)
                                ? 'date'
                                : (in_array($nombre, ['nivel', 'peso_unitario_kg'], true)
                                    ? 'number'
                                    : ($nombre === 'correo' ? 'email' : 'text'));
                        @endphp

                        @if ($nombre === 'requiere_maquinado')
                            <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
                                <input type="hidden" name="requiere_maquinado" value="0">
                                <input
                                    type="checkbox"
                                    name="requiere_maquinado"
                                    value="1"
                                    class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
                                    @checked(old('requiere_maquinado', $editing->requiere_maquinado))
                                >
                                <span>{{ $label }}</span>
                            </label>
                        @else
                            <x-ui.field
                                :name="$nombre"
                                :label="$label"
                                :value="$value"
                                :type="$tipo"
                                :options="$options"
                                :step="$nombre === 'peso_unitario_kg' ? '0.001' : null"
                            />
                        @endif
                    @endforeach

                    <div class="flex flex-wrap items-center gap-2.5 pt-2">
                        <x-ui.btn type="submit" variant="primary" icon="action.save">
                            Guardar
                        </x-ui.btn>
                        @if ($editing->exists)
                            <x-ui.btn variant="ghost" icon="action.close" :href="route('catalogs.index', $catalog)">
                                Cancelar edición
                            </x-ui.btn>
                        @endif
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-8 min-w-0 space-y-4">
            @if ($records->isEmpty())
                <x-ui.card variant="flat">
                    <x-ui.empty title="Sin registros en este catálogo" hint="Usa el formulario lateral para dar de alta el primer registro." />
                </x-ui.card>
            @else
                <x-ui.table>
                    <table>
                        <thead>
                            <tr>
                                @foreach ($fields as $label)
                                    <th>{{ $label }}</th>
                                @endforeach
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    @foreach ($fields as $nombre => $label)
                                        <td @class(['num' => $nombre === 'peso_unitario_kg'])>
                                            @if ($nombre === 'requiere_maquinado')
                                                <x-ui.badge :variant="$record->$nombre ? 'ember' : 'neutral'">
                                                    {{ $record->$nombre ? 'Sí' : 'No' }}
                                                </x-ui.badge>
                                            @elseif ($nombre === 'empresa_id')
                                                {{ $empresas->firstWhere('id', $record->$nombre)?->nombre ?? \App\Support\Format::EMPTY }}
                                            @elseif ($nombre === 'cliente_id')
                                                {{ $clientes->firstWhere('id', $record->$nombre)?->nombre ?? \App\Support\Format::EMPTY }}
                                            @elseif ($nombre === 'material_id')
                                                {{ $materiales->firstWhere('id', $record->$nombre)?->nombre ?? \App\Support\Format::EMPTY }}
                                            @elseif ($record->$nombre instanceof \DateTimeInterface)
                                                {{ \App\Support\Format::date($record->$nombre) }}
                                            @elseif ($nombre === 'peso_unitario_kg')
                                                {{ \App\Support\Format::kg($record->$nombre, 3) }}
                                            @else
                                                {{ $record->$nombre ?? \App\Support\Format::EMPTY }}
                                            @endif
                                        </td>
                                    @endforeach
                                    <td>
                                        <x-ui.btn
                                            variant="ghost"
                                            size="sm"
                                            icon="action.edit"
                                            :href="route('catalogs.index', [$catalog, 'edit' => $record->id])"
                                        >
                                            Editar
                                        </x-ui.btn>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <x-slot:cards>
                        @foreach ($records as $record)
                            <x-ui.card variant="solid" class="space-y-2">
                                <dl class="grid grid-cols-1 gap-1.5 text-sm">
                                    @foreach ($fields as $nombre => $label)
                                        <div class="flex items-baseline justify-between gap-2 border-b border-white/5 pb-1 last:border-0">
                                            <dt class="text-meta">{{ $label }}</dt>
                                            <dd class="text-right text-slate-100 font-medium min-w-0 truncate">
                                                @if ($nombre === 'requiere_maquinado')
                                                    {{ $record->$nombre ? 'Sí' : 'No' }}
                                                @elseif ($nombre === 'empresa_id')
                                                    {{ $empresas->firstWhere('id', $record->$nombre)?->nombre ?? \App\Support\Format::EMPTY }}
                                                @elseif ($nombre === 'cliente_id')
                                                    {{ $clientes->firstWhere('id', $record->$nombre)?->nombre ?? \App\Support\Format::EMPTY }}
                                                @elseif ($nombre === 'material_id')
                                                    {{ $materiales->firstWhere('id', $record->$nombre)?->nombre ?? \App\Support\Format::EMPTY }}
                                                @elseif ($record->$nombre instanceof \DateTimeInterface)
                                                    {{ \App\Support\Format::date($record->$nombre) }}
                                                @elseif ($nombre === 'peso_unitario_kg')
                                                    {{ \App\Support\Format::kg($record->$nombre, 3) }}
                                                @else
                                                    {{ $record->$nombre ?? \App\Support\Format::EMPTY }}
                                                @endif
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                                <div class="pt-1">
                                    <x-ui.btn
                                        variant="ghost"
                                        size="sm"
                                        icon="action.edit"
                                        :href="route('catalogs.index', [$catalog, 'edit' => $record->id])"
                                    >
                                        Editar
                                    </x-ui.btn>
                                </div>
                            </x-ui.card>
                        @endforeach
                    </x-slot:cards>
                </x-ui.table>

                <div class="glass-1 px-4 py-3">
                    {{ $records->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
