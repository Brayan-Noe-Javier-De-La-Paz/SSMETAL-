@extends('layouts.app')

@section('title', 'Usuarios · SSMF · SFS')

@section('content')
    <div class="min-w-0 w-full flex-1 min-h-0 flex flex-col gap-3 lg:h-full lg:overflow-hidden">
    <x-ui.page-header
        eyebrow="Control de acceso"
        title="Usuarios"
        subtitle="Usuarios compartidos para ambas empresas; el perfil determina sus permisos operativos."
        icon="view.users"
    />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start min-w-0 flex-1 min-h-0">
        <div class="lg:col-span-4 min-w-0 min-h-0 lg:max-h-full lg:overflow-y-auto pr-1">
            <x-ui.card
                variant="raised"
                :title="$editing->exists ? 'Editar usuario' : 'Agregar usuario'"
                :icon="$editing->exists ? 'action.edit' : 'action.add'"
            >
                <form data-dirty-guard method="post" action="{{ route('users.save', $editing->id) }}" class="space-y-4">
                    @csrf
                    <x-ui.field
                        name="nombre"
                        label="Nombre"
                        maxlength="255"
                        :value="$editing->nombre"
                        :required="true"
                    />
                    <x-ui.field
                        name="usuario"
                        label="Usuario (para iniciar sesión)"
                        :value="$editing->usuario"
                        :required="true"
                        autocomplete="off"
                        minlength="3"
                        maxlength="50"
                        data-input-mask="username"
                        placeholder="Ingresa tu usuario"
                        pattern="[a-z0-9._\-]+"
                        title="Minúsculas, números, punto, guion y guion bajo; sin espacios"
                    />
                    <x-ui.field
                        name="correo"
                        label="Correo (opcional)"
                        type="email"
                        inputmode="email"
                        maxlength="255"
                        data-input-mask="email"
                        :value="$editing->correo"
                    />
                    <x-ui.field
                        name="perfil"
                        label="Perfil"
                        :value="$editing->perfil ?? 'consulta'"
                        :options="\App\Support\Labels::options('profile')"
                        :required="true"
                    />
                    <x-ui.field
                        name="empresa_id"
                        label="Empresa de adscripción (opcional)"
                        :value="$editing->empresa_id"
                        :options="$empresas->pluck('nombre', 'id')->all()"
                    />
                    <x-ui.field
                        name="contrasena"
                        label="Contraseña (mínimo 12 caracteres)"
                        type="password"
                        minlength="12"
                        maxlength="128"
                        autocomplete="new-password"
                    />
                    <x-ui.field
                        name="contrasena_confirmation"
                        label="Confirmar contraseña"
                        type="password"
                        minlength="12"
                        maxlength="128"
                        autocomplete="new-password"
                    />

                    <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
                        <input type="hidden" name="activo" value="0">
                        <input
                            type="checkbox"
                            name="activo"
                            value="1"
                            class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
                            @checked(old('activo', $editing->exists ? $editing->activo : true))
                        >
                        <span>Usuario activo</span>
                    </label>

                    <p class="text-meta">Al editar, deja la contraseña vacía para conservarla.</p>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.btn type="submit" variant="primary" icon="action.save" data-dirty-submit disabled>
                            Guardar usuario
                        </x-ui.btn>
                        <span data-dirty-hint class="text-xs text-slate-400">Sin cambios pendientes por guardar.</span>
                        @if ($editing->exists)
                            <x-ui.btn variant="ghost" icon="action.close" :href="route('users.index')">
                                Cancelar edición
                            </x-ui.btn>
                        @endif
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-8 min-w-0 min-h-0 lg:h-full lg:overflow-y-auto pr-1">
            <x-ui.table>
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Adscripción</th>
                            <th>Acceso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $u)
                            <tr>
                                <td class="font-medium text-slate-100">{{ $u->nombre }}</td>
                                <td class="font-mono text-xs text-ember-400">{{ $u->usuario }}</td>
                                <td class="text-slate-300">{{ $u->correo ?: \App\Support\Format::EMPTY }}</td>
                                <td>
                                    <x-ui.badge variant="info">
                                        {{ \App\Support\Labels::get('profile', $u->perfil) }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-slate-300">{{ $u->company?->nombre ?? 'Compartida' }}</td>
                                <td>
                                    <x-ui.badge
                                        :variant="$u->activo ? 'ok' : 'neutral'"
                                        :icon="$u->activo ? 'state.user_active' : 'state.user_inactive'"
                                    >
                                        {{ $u->activo ? 'Activo' : 'Inactivo' }}
                                    </x-ui.badge>
                                </td>
                                <td>
                                    <x-ui.btn
                                        variant="ghost"
                                        size="sm"
                                        icon="action.edit"
                                        :href="route('users.index', ['edit' => $u->id])"
                                    >
                                        Editar
                                    </x-ui.btn>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <x-slot:cards>
                    @foreach ($usuarios as $u)
                        <x-ui.card variant="solid" class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-100 truncate">{{ $u->nombre }}</p>
                                    <p class="font-mono text-xs text-ember-400">{{ $u->usuario }}</p>
                                </div>
                                <x-ui.badge :variant="$u->activo ? 'ok' : 'neutral'">
                                    {{ $u->activo ? 'Activo' : 'Inactivo' }}
                                </x-ui.badge>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-300">
                                <x-ui.badge variant="info">{{ \App\Support\Labels::get('profile', $u->perfil) }}</x-ui.badge>
                                <span>{{ $u->company?->nombre ?? 'Compartida' }}</span>
                                @if ($u->correo)
                                    <span>· {{ $u->correo }}</span>
                                @endif
                            </div>
                            <div class="pt-1">
                                <x-ui.btn
                                    variant="ghost"
                                    size="sm"
                                    icon="action.edit"
                                    :href="route('users.index', ['edit' => $u->id])"
                                >
                                    Editar
                                </x-ui.btn>
                            </div>
                        </x-ui.card>
                    @endforeach
                </x-slot:cards>
            </x-ui.table>
        </div>
    </div>
    </div>
@endsection
