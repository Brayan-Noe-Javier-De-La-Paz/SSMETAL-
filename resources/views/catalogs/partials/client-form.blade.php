@php
    use App\Support\Ui\Presets;

    $hasExtended = $editing->exists && (
        filled($editing->razon_social)
        || filled($editing->rfc)
        || filled($editing->contacto_nombre)
        || filled($editing->contacto_puesto)
        || filled($editing->direccion_fiscal)
        || filled($editing->direccion_entrega)
        || filled($editing->ciudad_estado)
        || filled($editing->condiciones_pago)
        || filled($editing->notas)
    );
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
        autocomplete="off"
        required
    />

    <div class="grid gap-3 sm:grid-cols-2">
        <x-ui.field
            name="telefono"
            label="Teléfono"
            :value="$editing->telefono"
            placeholder="Ej. 81 1234 5678"
            autocomplete="off"
        />
        <x-ui.field
            name="correo"
            label="Correo"
            type="email"
            :value="$editing->correo"
            placeholder="compras@cliente.com"
            autocomplete="off"
        />
    </div>

    <div x-show="clientMode === 'extenso'" x-cloak class="space-y-3 pt-2 border-t border-white/10">
        <div class="text-section text-ember-400">Datos fiscales y comerciales</div>
        <x-ui.field
            name="razon_social"
            label="Razón social"
            :value="$editing->razon_social"
            placeholder="Ej. Bombas Industriales SA de CV"
            autocomplete="off"
        />
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.field
                name="rfc"
                label="RFC"
                :value="$editing->rfc"
                placeholder="Ej. BIN010203ABC"
                autocomplete="off"
            />
            <x-ui.field
                name="condiciones_pago"
                label="Condiciones de pago"
                :value="$editing->condiciones_pago"
                placeholder="Ej. Crédito 30 días"
                autocomplete="off"
            />
        </div>

        <div class="text-section text-ember-400 pt-1">Contacto principal y entrega</div>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.field
                name="contacto_nombre"
                label="Nombre de contacto"
                :value="$editing->contacto_nombre"
                placeholder="Ej. Ing. Carlos Garza"
                autocomplete="off"
            />
            <x-ui.field
                name="contacto_puesto"
                label="Puesto / área"
                :value="$editing->contacto_puesto"
                placeholder="Ej. Compras / Ingeniería"
                autocomplete="off"
            />
        </div>
        <x-ui.field
            name="ciudad_estado"
            label="Ciudad y Estado"
            :value="$editing->ciudad_estado"
            placeholder="Ej. Monterrey, Nuevo León"
            autocomplete="off"
        />
        <x-ui.field
            name="direccion_fiscal"
            label="Dirección fiscal"
            :value="$editing->direccion_fiscal"
            placeholder="Calle, número, colonia y CP…"
            autocomplete="off"
        />
        <x-ui.field
            name="direccion_entrega"
            label="Dirección de entrega / planta"
            :value="$editing->direccion_entrega"
            placeholder="Andén, nave o domicilio de entrega…"
            autocomplete="off"
        />
        <x-ui.field
            name="notas"
            label="Notas comerciales o requisitos"
            type="textarea"
            :value="$editing->notas"
            placeholder="Ej. Certificado de calidad o empaque especial…"
            autocomplete="off"
        />
    </div>
</div>

