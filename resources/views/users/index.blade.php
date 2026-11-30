@extends('layouts.app')
@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">CONTROL DE ACCESO</div>
            <h1>Usuarios</h1>
            <p>Usuarios compartidos para ambas empresas; el rol determina sus permisos.</p>
        </div>
    </div>
    <div class="catalog-layout">
        <section class="panel">
            <h2>{{ $editing->exists ? 'Editar usuario' : 'Agregar usuario' }}</h2>
            <form method="post" action="{{ route('users.save', $editing->id) }}" class="stack">@csrf
                <x-field
                    name="nombre"
                    label="Nombre"
                    :value="$editing->nombre"
                    :required="true"
                />
                <x-field
                    name="usuario"
                    label="Usuario (para iniciar sesión)"
                    :value="$editing->usuario"
                    :required="true"
                    autocomplete="off"
                    placeholder="ej. jperez"
                    pattern="[a-z0-9._\-]+"
                    title="Minúsculas, números, punto, guion y guion bajo; sin espacios"
                />
                <x-field
                    name="correo"
                    label="Correo (opcional)"
                    type="email"
                    :value="$editing->correo"
                />
                <x-field
                    name="perfil"
                    label="Perfil"
                    :value="$editing->perfil ?? 'consulta'"
                    :options="[
                        'administrador' => 'Administrador',
                        'supervisor' => 'Supervisor',
                        'operador' => 'Operador',
                        'calidad' => 'Calidad',
                        'consulta' => 'Consulta',
                    ]"
                    :required="true"
                />
                <x-field
                    name="empresa_id"
                    label="Empresa de adscripción (opcional)"
                    :value="$editing->empresa_id"
                    :options="$empresas->pluck('nombre', 'id')->all()"
                />
                <x-field
                    name="contrasena"
                    label="Contraseña (mínimo 12 caracteres)"
                    type="password"
                    autocomplete="new-password"
                />
                <x-field
                    name="contrasena_confirmation"
                    label="Confirmar contraseña"
                    type="password"
                    autocomplete="new-password"
                />
                <label>
                    <input type="hidden" name="activo" value="0">
                    <input
                        type="checkbox"
                        name="activo"
                        value="1"
                        @checked(old('activo', $editing->exists ? $editing->activo : true))
                    >
                    Usuario activo</label>
                <p class="muted small">Al editar, deja la contraseña vacía para conservarla.</p>
                <button class="btn">Guardar usuario</button>
                @if ($editing->exists)
                    <a class="btn secondary" href="{{ route('users.index') }}">Cancelar edición</a>
                @endif
            </form>
        </section>
        <section class="panel table-panel">
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Adscripción</th>
                            <th>Acceso</th>
                            <th>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $u)
                            <tr>
                                <td>{{ $u->nombre }}</td>
                                <td>
                                    <strong>{{ $u->usuario }}</strong>
                                </td>
                                <td>{{ $u->correo ?: '—' }}</td>
                                <td>{{ ['administrador' => 'Administrador', 'supervisor' => 'Supervisor', 'operador' => 'Operador', 'calidad' => 'Calidad', 'consulta' => 'Consulta'][$u->perfil] }}
                                </td>
                                <td>{{ $u->company?->nombre ?? 'Compartida' }}</td>
                                <td>{{ $u->activo ? 'Activo' : 'Inactivo' }}</td>
                                <td>
                                    <a class="btn secondary small"
                                        href="{{ route('users.index', ['edit' => $u->id]) }}">Editar</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
