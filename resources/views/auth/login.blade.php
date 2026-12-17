@extends('layouts.guest')

@section('title', 'SSMF · SFS | Iniciar sesión')

@section('content')
    <section class="glass-modal max-w-md w-full p-6 sm:p-8 space-y-6">
        <div class="flex items-center gap-4">
            <img src="{{ asset('Imagenes/Logo.png') }}" alt="SS Metal Foundry" class="h-12 w-auto object-contain shrink-0">
            <div class="min-w-0">
                <div class="text-label text-ember-400">Acceso al sistema</div>
                <h1 class="text-h1">SSMF · SFS</h1>
                <p class="text-meta">Control de producción</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-bad/15 border border-bad/35 px-4 py-3 text-sm text-bad space-y-1" role="alert">
                <div class="font-semibold flex items-center gap-2">
                    <x-ui.icon name="state.error" size="sm" />
                    <span>No se pudo iniciar sesión</span>
                </div>
                <ul class="list-disc list-inside text-slate-200 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf

            <x-ui.field
                name="usuario"
                label="Usuario"
                :required="true"
                autocomplete="username"
                autofocus
                placeholder="Ingresa tu usuario"
            />

            <div x-data="{ show: false }" class="min-w-0">
                <label for="f-contrasena" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                    Contraseña <span class="text-ember-400" aria-hidden="true">*</span>
                </label>
                <div class="relative">
                    <input
                        id="f-contrasena"
                        :type="show ? 'text' : 'password'"
                        name="contrasena"
                        required
                        autocomplete="current-password"
                        class="{{ \App\Support\Ui\Presets::cls('field.control') . ($errors->has('contrasena') ? ' ' . \App\Support\Ui\Presets::get('field.invalid') : '') }} pr-12"
                    >
                    <button
                        type="button"
                        x-on:click="show = !show"
                        :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                        class="absolute inset-y-0 right-0 flex items-center justify-center px-3 text-slate-400 hover:text-slate-100 cursor-pointer"
                    >
                        <span x-show="!show"><x-ui.icon name="action.view" size="sm" /></span>
                        <span x-show="show" x-cloak><x-ui.icon name="action.hide" size="sm" /></span>
                    </button>
                </div>
                @error('contrasena')
                    <p class="{{ \App\Support\Ui\Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex items-center gap-2.5 text-sm text-slate-300 cursor-pointer select-none min-h-11">
                <input
                    type="checkbox"
                    name="recordar"
                    value="1"
                    class="h-4 w-4 rounded border-white/20 bg-ink-900/90 text-ember-500 focus:ring-ember-500/40"
                >
                <span>Mantener sesión iniciada</span>
            </label>

            <x-ui.btn type="submit" variant="primary" icon="action.login" class="w-full justify-center">
                Ingresar
            </x-ui.btn>
        </form>

        <p class="text-meta text-center pt-2 border-t border-white/10">
            Acceso exclusivo para personal autorizado de Steel Fused Solutions y SS Metal Foundry.
        </p>
    </section>
@endsection
