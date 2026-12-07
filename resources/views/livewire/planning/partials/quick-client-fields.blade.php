@php
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap gap-2" role="group" aria-label="Formato de captura de cliente">
        <button
            type="button"
            wire:click="setClientMode('simple')"
            class="{{ Presets::get('chip.base') }} py-1.5 px-3 text-xs {{ $clientMode === 'simple' ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
        >
            Formato simple
        </button>
        <button
            type="button"
            wire:click="setClientMode('extenso')"
            class="{{ Presets::get('chip.base') }} py-1.5 px-3 text-xs {{ $clientMode === 'extenso' ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
        >
            Formato extenso
        </button>
    </div>

    @if ($clientMode === 'simple')
        <x-ui.field
            name="client_nombre"
            label="Nombre comercial"
            wire:model.live.debounce.150ms="client_nombre"
            placeholder="Ej. Bombas Industriales del Norte"
            autocomplete="off"
            required
        />
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.field
                name="client_telefono"
                label="Teléfono (opcional)"
                wire:model.blur="client_telefono"
                placeholder="Ej. 81 1234 5678"
                autocomplete="off"
            />
            <x-ui.field
                name="client_correo"
                label="Correo (opcional)"
                type="email"
                wire:model.blur="client_correo"
                placeholder="compras@cliente.com"
                autocomplete="off"
            />
        </div>
    @else
        <div class="space-y-4 max-h-96 overflow-y-auto pr-1">
            <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-3">
                <div class="text-section text-ember-400">Datos básicos y fiscales</div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field
                        name="client_nombre"
                        label="Nombre comercial"
                        wire:model.live.debounce.150ms="client_nombre"
                        placeholder="Ej. Bombas Industriales"
                        autocomplete="off"
                        required
                    />
                    <x-ui.field
                        name="client_razon_social"
                        label="Razón social"
                        wire:model.blur="client_razon_social"
                        placeholder="Ej. Bombas Industriales SA de CV"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_rfc"
                        label="RFC"
                        wire:model.blur="client_rfc"
                        placeholder="Ej. BIN010203ABC"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_condiciones_pago"
                        label="Condiciones de pago"
                        wire:model.blur="client_condiciones_pago"
                        placeholder="Ej. Crédito 30 días / Contado"
                        autocomplete="off"
                    />
                </div>
            </div>

            <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-3">
                <div class="text-section text-ember-400">Contacto principal</div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field
                        name="client_contacto_nombre"
                        label="Nombre de contacto"
                        wire:model.blur="client_contacto_nombre"
                        placeholder="Ej. Ing. Carlos Garza"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_contacto_puesto"
                        label="Puesto o área"
                        wire:model.blur="client_contacto_puesto"
                        placeholder="Ej. Compras / Ingeniería"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_telefono"
                        label="Teléfono"
                        wire:model.blur="client_telefono"
                        placeholder="Ej. 81 1234 5678"
                        autocomplete="off"
                    />
                    <x-ui.field
                        name="client_correo"
                        label="Correo"
                        type="email"
                        wire:model.blur="client_correo"
                        placeholder="compras@cliente.com"
                        autocomplete="off"
                    />
                </div>
            </div>

            <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-3">
                <div class="text-section text-ember-400">Ubicación y entrega</div>
                <x-ui.field
                    name="client_ciudad_estado"
                    label="Ciudad y Estado"
                    wire:model.blur="client_ciudad_estado"
                    placeholder="Ej. Monterrey, Nuevo León"
                    autocomplete="off"
                />
                <x-ui.field
                    name="client_direccion_fiscal"
                    label="Dirección fiscal"
                    wire:model.blur="client_direccion_fiscal"
                    placeholder="Calle, número, colonia y código postal…"
                    autocomplete="off"
                />
                <x-ui.field
                    name="client_direccion_entrega"
                    label="Dirección de entrega / planta"
                    wire:model.blur="client_direccion_entrega"
                    placeholder="Andén, nave o domicilio de entrega…"
                    autocomplete="off"
                />
                <x-ui.field
                    name="client_notas"
                    label="Notas comerciales o requisitos especiales"
                    type="textarea"
                    wire:model.blur="client_notas"
                    placeholder="Ej. Requiere certificado de calidad y empaque en tarima tratada…"
                    autocomplete="off"
                />
            </div>
        </div>
    @endif
</div>

