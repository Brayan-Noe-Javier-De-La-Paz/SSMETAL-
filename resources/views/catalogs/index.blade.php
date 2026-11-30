@extends('layouts.app')
@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">ADMINISTRACIÓN</div>
            <h1>Catálogos · {{ $title }}</h1>
        </div>
    </div>
    <div class="pills">
        @foreach (['clientes' => 'Clientes', 'materiales' => 'Materiales', 'productos' => 'Productos', 'purchases' => 'Órdenes de compra', 'levels' => 'Niveles de fundición'] as $key => $label)
            <a class="{{ $catalog === $key ? 'selected' : '' }}"
                href="{{ route('catalogs.index', $key) }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="catalog-layout">
        <section class="panel">
            <h2>{{ $editing->exists ? 'Editar registro' : 'Nuevo registro' }}</h2>
            <form class="stack" method="post" action="{{ route('catalogs.save', [$catalog, $editing->id]) }}">@csrf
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
                        $tipo = in_array($nombre, ['fecha_compra', 'fecha_compromiso'])
                            ? 'date'
                            : (in_array($nombre, ['nivel', 'peso_unitario_kg'])
                                ? 'number'
                                : ($nombre === 'correo'
                                    ? 'email'
                                    : 'text'));
                    @endphp
                    @if ($nombre === 'requiere_maquinado')
                        <label>
                            <input type="hidden" name="requiere_maquinado" value="0">
                            <input
                                type="checkbox"
                                name="requiere_maquinado"
                                value="1"
                                @checked(old('requiere_maquinado', $editing->requiere_maquinado))
                            >
                            {{ $label }}</label>
                    @else
                        <x-field
                            :name="$nombre"
                            :label="$label"
                            :value="$value"
                            :type="$tipo"
                            :options="$options"
                            :step="$nombre === 'peso_unitario_kg' ? '0.001' : null"
                        />
                    @endif
                @endforeach
                <div class="actions">
                    <button class="btn">Guardar</button>
                    @if ($editing->exists)
                        <a class="btn secondary" href="{{ route('catalogs.index', $catalog) }}">Cancelar edición</a>
                    @endif
                </div>
            </form>
        </section>
        <section class="panel table-panel">
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            @foreach ($fields as $label)
                                <th>{{ $label }}</th>
                            @endforeach
                            <th>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr>
                                @foreach ($fields as $nombre => $label)
                                    <td class="{{ $nombre === 'nombre' ? 'description' : '' }}">
                                        @if ($nombre === 'requiere_maquinado')
                                            {{ $record->$nombre ? 'Sí' : 'No' }}
                                        @elseif($nombre === 'empresa_id')
                                            {{ $empresas->firstWhere('id', $record->$nombre)?->nombre }}
                                        @elseif($nombre === 'cliente_id')
                                            {{ $clientes->firstWhere('id', $record->$nombre)?->nombre }}
                                        @elseif($nombre === 'material_id')
                                            {{ $materiales->firstWhere('id', $record->$nombre)?->nombre }}
                                        @elseif($record->$nombre instanceof \DateTimeInterface)
                                            {{ $record->$nombre->format('d/m/Y') }}@else{{ $record->$nombre ?? '—' }}
                                        @endif
                                    </td>
                                @endforeach
                                <td>
                                    <a class="btn secondary small"
                                        href="{{ route('catalogs.index', [$catalog, 'edit' => $record->id]) }}"
                                    >Editar</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>{{ $records->links('components.pagination') }}
        </section>
    </div>
@endsection
