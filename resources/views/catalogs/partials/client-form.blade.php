@php
    use App\Support\Ui\Presets;

    $hasExtended = $editing->exists && (
        filled($editing->razon_social)
        || filled($editing->rfc)
        || filled($editing->uso_cfdi)
        || filled($editing->correo_empresa)
        || filled($editing->fecha_constancia_fiscal)
        || $editing->fiscalCertificates->isNotEmpty()
        || filled($editing->contacto_titulo)
        || filled($editing->contacto_nombres)
        || filled($editing->contacto_apellido_paterno)
        || filled($editing->contacto_apellido_materno)
        || filled($editing->contacto_nombre)
        || filled($editing->contacto_puesto)
        || filled($editing->direccion_fiscal)
        || filled($editing->direccion_fiscal_datos)
        || filled($editing->direccion_entrega)
        || filled($editing->direccion_entrega_datos)
        || filled($editing->ciudad_estado)
        || filled($editing->notas)
    );
    $contactParts = $editing->resolvedContactParts();
@endphp

<div x-data="{ clientMode: '{{ $hasExtended ? 'extenso' : 'simple' }}' }" class="space-y-4">
    <div class="flex flex-wrap gap-2" role="group" aria-label="Formato de registro de cliente">
        <button
            type="button"
            x-on:click="clientMode = 'simple'"
            :class="clientMode === 'simple'
                ? '{{ Presets::get('chip.base') }} py-1.5 px-3 text-xs {{ Presets::get('chip.active') }}'
                : '{{ Presets::get('chip.base') }} py-1.5 px-3 text-xs {{ Presets::get('chip.inactive') }}'"
        >
            Formato simple
        </button>
        <button
            type="button"
            x-on:click="clientMode = 'extenso'"
            :class="clientMode === 'extenso'
                ? '{{ Presets::get('chip.base') }} py-1.5 px-3 text-xs {{ Presets::get('chip.active') }}'
                : '{{ Presets::get('chip.base') }} py-1.5 px-3 text-xs {{ Presets::get('chip.inactive') }}'"
        >
            Formato extenso
        </button>
    </div>

    <x-ui.field
        name="nombre"
        label="Nombre comercial"
        :value="$editing->nombre"
        placeholder="Ej. Bombas Industriales del Norte"
        maxlength="255"
        autocomplete="off"
        required
    />

    <x-ui.phone-field
        name="telefono"
        label="Teléfono"
        :value="old('telefono', $editing->telefono)"
        help="Elige el país de la LADA y captura los dígitos locales."
    />

    <x-ui.field
        name="correo"
        label="Correo"
        type="email"
        inputmode="email"
        maxlength="255"
        data-input-mask="email"
        :value="$editing->correo"
        placeholder="compras@cliente.com"
        autocomplete="off"
    />

    <div x-show="clientMode === 'extenso'" x-cloak class="space-y-3 pt-2 border-t border-white/10">
        <div class="text-section text-ember-400">Datos fiscales y constancia</div>
        <x-ui.field
            name="razon_social"
            label="Razón social"
            maxlength="255"
            :value="$editing->razon_social"
            placeholder="Ej. Bombas Industriales SA de CV"
            autocomplete="off"
        />
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.field
                name="rfc"
                label="RFC"
                maxlength="13"
                data-input-mask="rfc"
                class="uppercase placeholder:normal-case"
                :value="$editing->rfc"
                placeholder="Ej. BIN010203ABC"
                help="12 caracteres para empresa o 13 para persona física (sin espacios)."
                autocomplete="off"
            />
            <x-ui.searchable-select
                name="uso_cfdi"
                label="Uso de CFDI"
                :options="$cfdiUseOptions"
                :value="$editing->uso_cfdi"
                placeholder="Buscar clave (ej. G03) o concepto…"
                empty-text="Sin usos de CFDI coincidentes."
                help="Clave SAT para facturación (CFDI 4.0)."
            />
        </div>

        <x-ui.field
            name="correo_empresa"
            label="Correo de la empresa"
            type="email"
            inputmode="email"
            maxlength="255"
            data-input-mask="email"
            :value="$editing->correo_empresa"
            placeholder="facturacion@empresa.com"
            help="Correo corporativo o de facturación de la empresa."
            autocomplete="off"
        />

        <div
            x-data="{
                hasNewFile: false,
                hasExistingCsf: {{ $editing->exists && $editing->fiscalCertificates->isNotEmpty() ? 'true' : 'false' }},
                get canEditDate() { return this.hasNewFile || this.hasExistingCsf; }
            }"
            class="space-y-3"
        >
            <div class="min-w-0 space-y-1.5">
                <label for="f-constancia-fiscal" class="{{ Presets::get('field.label') }}">
                    Subir o renovar Constancia de Situación Fiscal
                </label>
                <input
                    id="f-constancia-fiscal"
                    name="constancia_fiscal"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png,.webp"
                    x-on:change="hasNewFile = ($event.target.files?.length ?? 0) > 0"
                    class="{{ Presets::get('field.control') }} py-2 file:mr-3 file:rounded-lg file:border file:border-ember-500/35 file:bg-ember-500/15 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-ember-300 hover:file:bg-ember-500/25 cursor-pointer"
                />
                <p class="{{ Presets::get('field.help') }}">PDF, JPG, PNG o WEBP (máx. 20 MB). Al renovar se conserva el historial anterior.</p>
                @if ($errors->has('constancia_fiscal'))
                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $errors->first('constancia_fiscal') }}</p>
                @endif
            </div>

            <x-ui.field
                name="fecha_constancia_fiscal"
                label="Fecha de emisión de la constancia"
                type="date"
                max="{{ today()->toDateString() }}"
                :value="$editing->fecha_constancia_fiscal?->format('Y-m-d')"
                x-bind:disabled="!canEditDate"
                help="Necesaria para calcular la vigencia (3 meses) y enviar avisos automáticos de vencimiento."
                autocomplete="off"
            />
            <p x-show="!canEditDate" x-cloak class="text-xs text-slate-400">
                Sube primero el archivo de la constancia para habilitar la fecha de emisión.
            </p>
        </div>

        @if ($editing->exists)
            @include('catalogs.partials.client-fiscal-history', ['client' => $editing])
        @endif

        <div class="text-section text-ember-400 pt-1">Contacto principal y entrega</div>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.field
                name="contacto_titulo"
                label="Cargo"
                :options="$contactTitleOptions"
                :value="$contactParts['titulo']"
                help="Se muestra el nombre completo; se guarda la sigla."
                autocomplete="off"
            />
            <x-ui.field
                name="contacto_nombres"
                label="Nombre(s)"
                maxlength="120"
                data-input-mask="person-name"
                :value="$contactParts['nombres']"
                placeholder="Ej. Carlos Alberto"
                autocomplete="off"
            />
            <x-ui.field
                name="contacto_apellido_paterno"
                label="Apellido paterno"
                maxlength="80"
                data-input-mask="person-name"
                :value="$contactParts['apellido_paterno']"
                placeholder="Ej. Garza"
                autocomplete="off"
            />
            <x-ui.field
                name="contacto_apellido_materno"
                label="Apellido materno"
                maxlength="80"
                data-input-mask="person-name"
                :value="$contactParts['apellido_materno']"
                placeholder="Ej. Treviño"
                autocomplete="off"
            />
            <div class="sm:col-span-2">
                <x-ui.field
                    name="contacto_puesto"
                    label="Puesto"
                    maxlength="120"
                    :value="$editing->contacto_puesto"
                    placeholder="Ej. Compras"
                    autocomplete="off"
                />
            </div>
        </div>
        @include('catalogs.partials.client-address-fields')
    </div>
</div>

