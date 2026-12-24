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

    @php
        $nameParts = $editing->resolvedNameParts();
        $initialStep = 1;
        if ($errors->hasAny(['firma_procesada'])) {
            $initialStep = 3;
        } elseif ($errors->hasAny(['usuario', 'correo', 'perfil', 'empresa_id', 'contrasena', 'contrasena_confirmation'])) {
            $initialStep = 2;
        }
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start min-w-0 flex-1 min-h-0">
        <div class="lg:col-span-5 min-w-0 min-h-0 lg:max-h-full lg:overflow-y-auto pr-1">
            <x-ui.card
                variant="raised"
                class="relative overflow-hidden"
                :title="$editing->exists ? 'Editar usuario' : 'Agregar usuario'"
                :icon="$editing->exists ? 'action.edit' : 'action.add'"
            >
                <form
                    x-ref="userForm"
                    data-dirty-guard
                    method="post"
                    action="{{ route('users.save', $editing->id) }}"
                    x-on:keydown.escape.window="if (confirmReset) confirmReset = false"
                    x-on:input="refreshFormState()"
                    x-on:change="refreshFormState()"
                    x-on:signature-studio-changed.window="refreshFormState()"
                    x-on:submit="if (!passwordStepValid) { $event.preventDefault(); step = 2; }"
                    x-data="{
                        step: {{ $initialStep }},
                        isEditing: {{ $editing->exists ? 'true' : 'false' }},
                        confirmReset: false,
                        hasAnyInput: false,
                        step1Ready: false,
                        step2Ready: false,
                        init() {
                            this.$nextTick(() => this.refreshFormState());
                        },
                        get canAdvance() {
                            if (this.step === 1) return this.step1Ready;
                            if (this.step === 2) return this.step2Ready && this.passwordStepValid;
                            return false;
                        },
                        refreshFormState() {
                            const form = this.$refs.userForm;
                            if (!form) {
                                this.hasAnyInput = false;
                                this.step1Ready = false;
                                this.step2Ready = false;
                                return;
                            }
                            let filled = false;
                            form.querySelectorAll('input:not([type=hidden]):not([type=submit]):not([type=button]), textarea').forEach(el => {
                                if ((el.value || '').trim() !== '') filled = true;
                            });
                            const titulo = form.querySelector('select[name=titulo]');
                            if (titulo && titulo.value !== '') filled = true;
                            const empresa = form.querySelector('select[name=empresa_id]');
                            if (empresa && empresa.value !== '') filled = true;
                            const perfil = form.querySelector('select[name=perfil]');
                            if (perfil && perfil.value !== '' && perfil.value !== 'consulta') filled = true;
                            const sig = form.querySelector('input[name=firma_procesada]');
                            if (sig && (sig.value || '').trim() !== '') filled = true;
                            this.hasAnyInput = filled;

                            const checkContainer = (refName) => {
                                const box = this.$refs[refName];
                                if (!box) return false;
                                for (const el of box.querySelectorAll('input, select, textarea')) {
                                    if (!el.checkValidity()) return false;
                                }
                                return true;
                            };
                            this.step1Ready = checkContainer('step1');
                            this.step2Ready = checkContainer('step2');
                        },
                        titulo: @js(old('titulo', $nameParts['titulo'] ?? '')),
                        nombres: @js(old('nombres', $nameParts['nombres'] ?? '')),
                        paterno: @js(old('apellido_paterno', $nameParts['apellido_paterno'] ?? '')),
                        materno: @js(old('apellido_materno', $nameParts['apellido_materno'] ?? '')),
                        password: '',
                        passwordConfirm: '',
                        get fullNamePreview() {
                            return [this.titulo, this.nombres, this.paterno, this.materno]
                                .map(v => (v || '').trim())
                                .filter(Boolean)
                                .join(' ');
                        },
                        get passwordProvided() {
                            return this.password.length > 0 || this.passwordConfirm.length > 0;
                        },
                        get passwordRequired() {
                            return !this.isEditing || this.passwordProvided;
                        },
                        get passwordChecks() {
                            const p = this.password;
                            return {
                                length: p.length >= 12,
                                upper: /[A-Z]/.test(p),
                                lower: /[a-z]/.test(p),
                                number: /\d/.test(p),
                                symbol: /[^A-Za-z0-9]/.test(p),
                            };
                        },
                        get passwordScore() {
                            if (this.password.length === 0) return 0;
                            const c = this.passwordChecks;
                            if (!c.length) return 1;
                            const hasCore = c.upper && c.lower && c.number;
                            if (!hasCore) return 2;
                            return (c.symbol || this.password.length >= 16) ? 4 : 3;
                        },
                        get passwordStrengthLabel() {
                            return ['', 'Muy débil · No permitida', 'Débil · Faltan requisitos', 'Fuerte', 'Muy fuerte'][this.passwordScore] || '';
                        },
                        get passwordStrengthClass() {
                            return ['', 'text-bad', 'text-warn', 'text-ok', 'text-ok'][this.passwordScore] || 'text-slate-400';
                        },
                        get passwordTooWeak() {
                            return this.password.length > 0 && this.passwordScore < 3;
                        },
                        get passwordsMatch() {
                            return this.password.length > 0 && this.passwordConfirm.length > 0 && this.password === this.passwordConfirm;
                        },
                        get passwordsMismatch() {
                            return this.passwordConfirm.length > 0 && this.password !== this.passwordConfirm;
                        },
                        get passwordStepValid() {
                            if (!this.passwordRequired) return true;
                            return this.passwordScore >= 3 && this.passwordsMatch;
                        },
                        validateCurrentStep() {
                            const container = this.$refs['step' + this.step];
                            if (!container) return true;
                            const fields = container.querySelectorAll('input, select, textarea');
                            for (const el of fields) {
                                if (!el.checkValidity()) {
                                    el.reportValidity();
                                    return false;
                                }
                            }
                            if (this.step === 2 && !this.passwordStepValid) {
                                const target = this.passwordTooWeak
                                    ? container.querySelector('input[name=contrasena]')
                                    : container.querySelector('input[name=contrasena_confirmation]');
                                target?.focus();
                                return false;
                            }
                            return true;
                        },
                        goTo(target) {
                            if (target < this.step || this.isEditing) {
                                this.step = target;
                                return;
                            }
                            if (target === this.step + 1 && this.validateCurrentStep()) {
                                this.step = target;
                            } else if (target > this.step && this.validateCurrentStep()) {
                                this.step = target;
                            }
                        },
                        next() {
                            if (this.step < 3 && this.validateCurrentStep()) {
                                this.step++;
                            }
                        },
                        prev() {
                            if (this.step > 1) {
                                this.step--;
                            }
                        },
                        clearAllFields() {
                            this.titulo = '';
                            this.nombres = '';
                            this.paterno = '';
                            this.materno = '';
                            this.password = '';
                            this.passwordConfirm = '';
                            const form = this.$refs.userForm;
                            if (form) {
                                form.querySelectorAll('input:not([type=hidden]):not([type=submit]):not([type=button]), textarea').forEach(el => {
                                    el.value = '';
                                });
                                const perfil = form.querySelector('select[name=perfil]');
                                if (perfil) perfil.value = 'consulta';
                                const empresa = form.querySelector('select[name=empresa_id]');
                                if (empresa) empresa.value = '';
                                const titulo = form.querySelector('select[name=titulo]');
                                if (titulo) titulo.value = '';
                                form.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                            window.dispatchEvent(new CustomEvent('reset-signature-studio'));
                            this.confirmReset = false;
                            this.step = 1;
                            this.$nextTick(() => this.refreshFormState());
                        }
                    }"
                    class="space-y-4"
                >
                    @csrf

                    {{-- Indicador de pasos jerarquizado: 1 Persona -> 2 Accesos -> 3 Verificación --}}
                    <nav aria-label="Pasos del registro de usuario" class="grid grid-cols-3 gap-2">
                        @foreach ([1 => ['label' => 'Persona', 'hint' => 'Identidad'], 2 => ['label' => 'Accesos', 'hint' => 'Cuenta y rol'], 3 => ['label' => 'Verificación', 'hint' => 'Firma']] as $num => $meta)
                            <button
                                type="button"
                                x-on:click="goTo({{ $num }})"
                                :aria-current="step === {{ $num }} ? 'step' : null"
                                :class="step === {{ $num }}
                                    ? 'border-ember-400/60 bg-ember-500/15 text-slate-50 shadow-sm shadow-ember-500/10'
                                    : (step > {{ $num }}
                                        ? 'border-ok/35 bg-ok/10 text-ok hover:border-ok/50'
                                        : 'border-white/10 bg-white/3 text-slate-400 hover:border-white/20 hover:text-slate-200')"
                                class="flex items-center gap-2 rounded-xl border px-2.5 py-2 text-left transition duration-150 cursor-pointer"
                            >
                                <span
                                    :class="step === {{ $num }}
                                        ? 'bg-ember-500 text-ink-950'
                                        : (step > {{ $num }} ? 'bg-ok/25 text-ok' : 'bg-white/10 text-slate-300')"
                                    class="inline-flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold tabular-nums"
                                >
                                    {{ $num }}
                                </span>
                                <span class="min-w-0 leading-tight">
                                    <span class="block text-xs font-bold truncate">{{ $meta['label'] }}</span>
                                    <span class="block text-[10px] opacity-75 truncate">{{ $meta['hint'] }}</span>
                                </span>
                            </button>
                        @endforeach
                    </nav>

                    {{-- Paso 1: Identidad de la persona (campos separados y limpios) --}}
                    <div x-ref="step1" x-show="step === 1" x-cloak class="space-y-3 animate-panel-reveal">
                        <div class="flex items-center justify-between border-b border-white/10 pb-1.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-ember-300">1. Datos de la persona</span>
                            <span class="text-[11px] text-slate-400">Identidad oficial</span>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-12">
                            <div class="sm:col-span-4">
                                <x-ui.field
                                    name="titulo"
                                    label="Prefijo"
                                    :value="$nameParts['titulo'] ?? ''"
                                    :options="\App\Support\Labels::options('contact_title')"
                                    placeholder="Sin prefijo"
                                    x-model="titulo"
                                />
                            </div>
                            <div class="sm:col-span-8">
                                <x-ui.field
                                    name="nombres"
                                    label="Nombre(s)"
                                    maxlength="120"
                                    placeholder="Coloca el nombre o nombres"
                                    :value="$nameParts['nombres'] ?? ''"
                                    :required="true"
                                    x-model="nombres"
                                />
                            </div>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-ui.field
                                name="apellido_paterno"
                                label="Apellido paterno"
                                maxlength="80"
                                placeholder="Coloca el apellido paterno"
                                :value="$nameParts['apellido_paterno'] ?? ''"
                                :required="true"
                                x-model="paterno"
                            />
                            <x-ui.field
                                name="apellido_materno"
                                label="Apellido materno"
                                maxlength="80"
                                placeholder="Coloca el apellido materno"
                                :value="$nameParts['apellido_materno'] ?? ''"
                                x-model="materno"
                            />
                        </div>
                        <x-ui.field
                            name="puesto"
                            label="Puesto (opcional)"
                            maxlength="120"
                            placeholder="Indica el puesto o cargo"
                            :value="$editing->puesto"
                        />
                        <div
                            x-show="fullNamePreview.length > 0"
                            x-cloak
                            class="flex items-center justify-between gap-2 rounded-xl border border-white/10 bg-ink-950/60 px-3 py-2 text-xs"
                        >
                            <span class="text-slate-400">Nombre en documentos:</span>
                            <span class="font-semibold text-ember-300 truncate" x-text="fullNamePreview"></span>
                        </div>
                    </div>

                    {{-- Paso 2: Cuenta de acceso, perfil y credenciales --}}
                    <div x-ref="step2" x-show="step === 2" x-cloak class="space-y-3 animate-panel-reveal">
                        <div class="flex items-center justify-between border-b border-white/10 pb-1.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-ember-300">2. Cuenta y accesos</span>
                            <span class="text-[11px] text-slate-400">Inicio de sesión y permisos</span>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-ui.field
                                name="usuario"
                                label="Usuario (nickname)"
                                :value="$editing->usuario"
                                :required="true"
                                autocomplete="off"
                                minlength="3"
                                maxlength="50"
                                data-input-mask="username"
                                placeholder="Ingresa el nombre de usuario"
                                pattern="[a-z0-9._\-]+"
                                title="Minúsculas, números, punto, guion y guion bajo; sin espacios"
                            />
                            <x-ui.field
                                name="correo"
                                label="Correo (opcional)"
                                type="email"
                                inputmode="email"
                                maxlength="255"
                                placeholder="Ingresa el correo electrónico"
                                data-input-mask="email"
                                :value="$editing->correo"
                            />
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-ui.field
                                name="perfil"
                                label="Perfil"
                                :value="$editing->perfil ?? 'consulta'"
                                :options="\App\Support\Labels::options('profile')"
                                :required="true"
                            />
                            <x-ui.field
                                name="empresa_id"
                                label="Empresa de adscripción"
                                :value="$editing->empresa_id"
                                :options="$empresas->pluck('nombre', 'id')->all()"
                            />
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-ui.field
                                name="contrasena"
                                label="Contraseña (mín. 12)"
                                type="password"
                                minlength="12"
                                maxlength="128"
                                placeholder="Crea una contraseña segura"
                                :required="! $editing->exists"
                                autocomplete="new-password"
                                x-model="password"
                            />
                            <x-ui.field
                                name="contrasena_confirmation"
                                label="Confirmar contraseña"
                                type="password"
                                minlength="12"
                                maxlength="128"
                                placeholder="Repite la contraseña"
                                :required="! $editing->exists"
                                autocomplete="new-password"
                                x-model="passwordConfirm"
                            />
                        </div>

                        {{-- Medidor de fortaleza y coincidencia en vivo --}}
                        <div
                            x-show="passwordProvided"
                            x-cloak
                            class="rounded-xl border border-white/10 bg-ink-950/60 px-3 py-2.5 space-y-2 animate-panel-reveal"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-400">Seguridad:</span>
                                    <span class="font-semibold" :class="passwordStrengthClass" x-text="passwordStrengthLabel"></span>
                                </div>
                                <div>
                                    <span x-show="passwordsMatch" x-cloak class="inline-flex items-center gap-1 font-semibold text-ok">
                                        <x-ui.icon name="state.done" size="sm" class="size-3.5" />
                                        <span>Las contraseñas coinciden</span>
                                    </span>
                                    <span x-show="passwordsMismatch" x-cloak class="inline-flex items-center gap-1 font-semibold text-bad">
                                        <x-ui.icon name="state.error" size="sm" class="size-3.5" />
                                        <span>Tu contraseña no coincide</span>
                                    </span>
                                </div>
                            </div>

                            <div class="grid grid-cols-4 gap-1.5" aria-hidden="true">
                                <span class="h-1.5 rounded-full transition-colors duration-200" :class="passwordScore >= 1 ? (passwordScore === 1 ? 'bg-bad' : (passwordScore === 2 ? 'bg-warn' : 'bg-ok')) : 'bg-white/10'"></span>
                                <span class="h-1.5 rounded-full transition-colors duration-200" :class="passwordScore >= 2 ? (passwordScore === 2 ? 'bg-warn' : 'bg-ok') : 'bg-white/10'"></span>
                                <span class="h-1.5 rounded-full transition-colors duration-200" :class="passwordScore >= 3 ? 'bg-ok' : 'bg-white/10'"></span>
                                <span class="h-1.5 rounded-full transition-colors duration-200" :class="passwordScore >= 4 ? 'bg-ok' : 'bg-white/10'"></span>
                            </div>

                            <div x-show="passwordTooWeak" x-cloak class="flex flex-wrap gap-x-3 gap-y-1 text-[11px]">
                                <span :class="passwordChecks.length ? 'text-ok' : 'text-slate-400'">· 12+ caracteres</span>
                                <span :class="passwordChecks.upper && passwordChecks.lower ? 'text-ok' : 'text-slate-400'">· Mayúsculas y minúsculas</span>
                                <span :class="passwordChecks.number ? 'text-ok' : 'text-slate-400'">· Al menos un número</span>
                                <span :class="passwordChecks.symbol ? 'text-ok' : 'text-slate-500'">· Símbolo (recomendado)</span>
                            </div>
                        </div>

                        @if ($editing->exists)
                            <p x-show="!passwordProvided" class="text-xs text-slate-400">Deja la contraseña vacía si deseas conservar la actual.</p>
                        @endif
                    </div>

                    {{-- Paso 3: Verificación e identidad gráfica (firma digital) --}}
                    <div x-ref="step3" x-show="step === 3" x-cloak class="space-y-3 animate-panel-reveal">
                        <div class="flex items-center justify-between border-b border-white/10 pb-1.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-ember-300">3. Verificación y firma</span>
                            <span class="text-[11px] text-slate-400">Opcional</span>
                        </div>
                        @include('users.partials.signature-studio', ['editing' => $editing])
                    </div>

                    {{-- Barra de navegación del wizard --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-white/10">
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                x-show="step > 1"
                                x-cloak
                                x-on:click="prev()"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-white/15 bg-white/5 px-3.5 text-sm font-medium text-slate-200 transition hover:bg-white/10 cursor-pointer"
                            >
                                <x-ui.icon name="action.prev" size="sm" />
                                <span>Anterior</span>
                            </button>
                            @if ($editing->exists)
                                <x-ui.btn variant="ghost" size="sm" icon="action.close" :href="route('users.index')">
                                    Cancelar
                                </x-ui.btn>
                            @endif
                            <button
                                type="button"
                                :disabled="!hasAnyInput"
                                x-on:click="if (hasAnyInput) confirmReset = true"
                                title="Vaciar todos los campos del formulario"
                                :class="hasAnyInput
                                    ? 'border-bad/30 bg-bad/10 text-bad hover:border-bad/50 hover:bg-bad/20 cursor-pointer'
                                    : 'border-white/10 bg-white/3 text-slate-500 opacity-50 cursor-not-allowed'"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition"
                            >
                                <x-ui.icon name="action.filter_clear" size="sm" />
                                <span>Vaciar</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-2 ml-auto">
                            <button
                                type="button"
                                x-show="step < 3"
                                :disabled="!canAdvance"
                                x-on:click="if (canAdvance) next()"
                                :class="canAdvance
                                    ? 'border-ember-400/45 bg-ember-500/20 text-ember-100 hover:bg-ember-500/30 cursor-pointer'
                                    : 'border-white/10 bg-white/5 text-slate-500 opacity-50 cursor-not-allowed'"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border px-4 text-sm font-semibold transition"
                            >
                                <span>Siguiente</span>
                                <x-ui.icon name="action.next" size="sm" />
                            </button>

                            <div x-show="step === 3 || isEditing" x-cloak>
                                <x-ui.btn type="submit" variant="primary" icon="action.save" data-dirty-submit disabled>
                                    {{ $editing->exists ? 'Guardar cambios' : 'Guardar usuario' }}
                                </x-ui.btn>
                            </div>
                        </div>
                    </div>

                    {{-- Confirmación acotada exclusivamente al contenedor del formulario --}}
                    <div
                        x-show="confirmReset"
                        x-cloak
                        role="alertdialog"
                        aria-modal="false"
                        aria-labelledby="confirm-reset-user-title"
                        class="absolute inset-0 z-30 flex items-center justify-center rounded-glass bg-ink-950/88 backdrop-blur-sm p-5 animate-backdrop-in"
                    >
                        <div class="w-full max-w-sm rounded-2xl border border-bad/40 bg-ink-900/95 p-5 shadow-2xl shadow-black/50 space-y-4 text-center animate-modal-pop">
                            <div class="mx-auto flex size-12 items-center justify-center rounded-2xl border border-bad/35 bg-bad/15 text-bad animate-alert-icon">
                                <x-ui.icon name="state.warn" size="lg" />
                            </div>
                            <div class="space-y-1.5">
                                <h3 id="confirm-reset-user-title" class="text-base font-bold text-slate-50">
                                    ¿Vaciar todo el formulario?
                                </h3>
                                <p class="text-xs leading-relaxed text-slate-300">
                                    Se borrarán todos los datos capturados en los 3 pasos (persona, accesos y firma cargada) y volverás al paso 1.
                                </p>
                            </div>
                            <div class="flex items-center justify-center gap-2.5 pt-1">
                                <button
                                    type="button"
                                    x-on:click="confirmReset = false"
                                    class="inline-flex min-h-10 items-center justify-center rounded-xl border border-white/15 bg-white/5 px-4 text-xs font-semibold text-slate-200 transition hover:bg-white/10 cursor-pointer"
                                >
                                    No, conservar
                                </button>
                                <button
                                    type="button"
                                    x-on:click="clearAllFields()"
                                    class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-bad/50 bg-bad/20 px-4 text-xs font-bold text-bad transition hover:bg-bad/30 cursor-pointer"
                                >
                                    <x-ui.icon name="action.filter_clear" size="sm" />
                                    <span>Sí, vaciar todo</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-7 min-w-0 min-h-0 lg:h-full lg:overflow-y-auto pr-1">
            <x-ui.table>
                <table>
                    <thead>
                        <tr>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="nav.user" size="sm" class="text-ember-400" />
                                    <span>Nombre</span>
                                </span>
                            </th>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="nav.users" size="sm" class="text-ember-400" />
                                    <span>Usuario</span>
                                </span>
                            </th>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="nav.quality" size="sm" class="text-ember-400" />
                                    <span>Rol</span>
                                </span>
                            </th>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="action.edit" size="sm" class="text-ember-400" />
                                    <span>Firma</span>
                                </span>
                            </th>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="kpi.company" size="sm" class="text-ember-400" />
                                    <span>Adscripción</span>
                                </span>
                            </th>
                            <th>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="state.user_active" size="sm" class="text-ember-400" />
                                    <span>Acceso</span>
                                </span>
                            </th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $u)
                            <tr class="{{ $u->activo ? ($u->perfil === 'master' ? 'row-accent-ember' : 'row-accent-ok') : 'row-accent-bad' }}">
                                <td class="font-medium text-slate-100">
                                    <div>{{ $u->nombre }}</div>
                                    @if ($u->puesto || $u->correo)
                                        <div class="text-xs text-slate-400">{{ $u->puesto ?: $u->correo }}</div>
                                    @endif
                                </td>
                                <td class="font-mono text-xs text-ember-400">{{ $u->usuario }}</td>
                                <td>
                                    <x-ui.badge group="profile" :value="$u->perfil" />
                                </td>
                                <td>
                                    @if ($u->hasSignature())
                                        <x-ui.badge variant="ok" icon="state.approved">Registrada</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral">Sin firma</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-slate-300">{{ $u->company?->nombre ?? 'Compartida' }}</td>
                                <td>
                                    @if ($u->id === auth()->id())
                                        <x-ui.badge
                                            variant="ok"
                                            icon="state.user_active"
                                            title="Sesión actual"
                                        >
                                            Activo
                                        </x-ui.badge>
                                    @else
                                        <form method="post" action="{{ route('users.toggle-active', $u) }}" class="inline">
                                            @csrf
                                            <button
                                                type="submit"
                                                title="{{ $u->activo ? 'Clic para desactivar acceso' : 'Clic para reactivar acceso' }}"
                                                class="group inline-flex items-center gap-1.5 rounded-full cursor-pointer transition duration-150 hover:brightness-115 active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400"
                                            >
                                                <x-ui.badge
                                                    :variant="$u->activo ? 'ok' : 'bad'"
                                                    :icon="$u->activo ? 'state.user_active' : 'state.user_inactive'"
                                                >
                                                    {{ $u->activo ? 'Activo' : 'Inactivo' }}
                                                </x-ui.badge>
                                            </button>
                                        </form>
                                    @endif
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
                                <x-ui.badge group="profile" :value="$u->perfil" />
                                <span>{{ $u->company?->nombre ?? 'Compartida' }}</span>
                                @if ($u->correo)
                                    <span>· {{ $u->correo }}</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <x-ui.btn
                                    variant="ghost"
                                    size="sm"
                                    icon="action.edit"
                                    :href="route('users.index', ['edit' => $u->id])"
                                >
                                    Editar
                                </x-ui.btn>
                                @if ($u->id !== auth()->id())
                                    <form method="post" action="{{ route('users.toggle-active', $u) }}" class="inline">
                                        @csrf
                                        <x-ui.btn
                                            type="submit"
                                            variant="ghost"
                                            size="sm"
                                            :icon="$u->activo ? 'state.user_inactive' : 'state.user_active'"
                                        >
                                            {{ $u->activo ? 'Desactivar' : 'Activar' }}
                                        </x-ui.btn>
                                    </form>
                                @endif
                            </div>
                        </x-ui.card>
                    @endforeach
                </x-slot:cards>
            </x-ui.table>
        </div>
    </div>
    </div>
@endsection
