@php
    use App\Support\Ui\Presets;

    $fiscalAddr = $editing->resolvedFiscalAddress();
    $deliveryAddr = $editing->resolvedDeliveryAddress();
    $sameAddressDefault = old('misma_direccion_entrega') ? true : false;
    $postalEndpointBase = url('/codigos-postales');

    $labelCls = Presets::get('field.label');
    $controlCls = Presets::get('field.control');
    $helpCls = Presets::get('field.help');
    $errorCls = Presets::get('field.error');
@endphp

<div x-data="{ sameAsFiscal: {{ $sameAddressDefault ? 'true' : 'false' }} }" class="space-y-4">
    <div
        x-data="window.ssmfPostalLookup({
            endpointBase: @js($postalEndpointBase),
            initialCp: @js(old('direccion_fiscal_datos.codigo_postal', $fiscalAddr['codigo_postal'])),
            initialColonia: @js(old('direccion_fiscal_datos.colonia', $fiscalAddr['colonia'])),
            initialCiudad: @js(old('direccion_fiscal_datos.ciudad', $fiscalAddr['ciudad'])),
            initialEstado: @js(old('direccion_fiscal_datos.estado', $fiscalAddr['estado'])),
        })"
        class="space-y-3 pt-1"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="text-section text-ember-400">Dirección fiscal</div>
            <span x-show="loading" x-cloak class="text-xs text-ember-300">Buscando CP…</span>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div class="min-w-0">
                <label for="f-fiscal-cp" class="{{ $labelCls }}">Código postal</label>
                <input
                    id="f-fiscal-cp"
                    name="direccion_fiscal_datos[codigo_postal]"
                    type="text"
                    maxlength="10"
                    x-model="cp"
                    x-on:input.debounce.250ms="onCpInput()"
                    placeholder="Ingresa el código postal"
                    autocomplete="off"
                    class="{{ $controlCls }} @if($errors->has('direccion_fiscal_datos.codigo_postal')) {{ Presets::get('field.invalid') }} @endif"
                >
                <p x-show="hint" x-cloak x-text="hint" class="{{ $helpCls }}"></p>
                <p x-show="!hint" class="{{ $helpCls }}">Al escribir 5 dígitos se sugieren colonia, ciudad y estado.</p>
                @error('direccion_fiscal_datos.codigo_postal')
                    <p class="{{ $errorCls }}" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <label for="f-fiscal-colonia" class="{{ $labelCls }}">Colonia</label>
                    <button
                        type="button"
                        x-show="customColonia && colonias.length > 0"
                        x-cloak
                        x-on:click="useSuggestedColonias()"
                        class="mb-1 text-xs font-medium text-ember-400 hover:text-ember-300 cursor-pointer"
                    >
                        Ver opciones
                    </button>
                </div>
                <input type="hidden" name="direccion_fiscal_datos[colonia]" :value="colonia">
                <select
                    x-show="!customColonia && colonias.length > 0"
                    x-cloak
                    x-on:change="onColoniaSelect($event.target.value)"
                    :value="colonia"
                    aria-label="Colonia fiscal"
                    class="{{ $controlCls }}"
                >
                    <template x-for="item in colonias" :key="item">
                        <option :value="item" x-text="item" :selected="item === colonia"></option>
                    </template>
                    <option value="__otra__">Otra colonia…</option>
                </select>
                <input
                    id="f-fiscal-colonia"
                    x-show="customColonia || colonias.length === 0"
                    type="text"
                    maxlength="120"
                    x-model="colonia"
                    placeholder="Ingresa la colonia"
                    autocomplete="off"
                    class="{{ $controlCls }}"
                >
            </div>

            <div class="min-w-0">
                <label for="f-fiscal-ciudad" class="{{ $labelCls }}">Ciudad</label>
                <input
                    id="f-fiscal-ciudad"
                    name="direccion_fiscal_datos[ciudad]"
                    type="text"
                    maxlength="100"
                    x-model="ciudad"
                    placeholder="Ingresa la ciudad o municipio"
                    autocomplete="off"
                    class="{{ $controlCls }}"
                >
            </div>

            <div class="min-w-0">
                <label for="f-fiscal-estado" class="{{ $labelCls }}">Estado</label>
                <input
                    id="f-fiscal-estado"
                    name="direccion_fiscal_datos[estado]"
                    type="text"
                    maxlength="100"
                    x-model="estado"
                    placeholder="Ingresa el estado"
                    autocomplete="off"
                    class="{{ $controlCls }}"
                >
            </div>

            <x-ui.field
                name="direccion_fiscal_datos[calle]"
                label="Calle"
                maxlength="160"
                :value="old('direccion_fiscal_datos.calle', $fiscalAddr['calle'])"
                placeholder="Ingresa la calle"
                autocomplete="off"
            />
            <x-ui.field
                name="direccion_fiscal_datos[numero]"
                label="Número"
                maxlength="40"
                :value="old('direccion_fiscal_datos.numero', $fiscalAddr['numero'])"
                placeholder="Ingresa el número exterior e interior"
                autocomplete="off"
            />
        </div>
    </div>

    <div
        x-data="window.ssmfPostalLookup({
            endpointBase: @js($postalEndpointBase),
            initialCp: @js(old('direccion_entrega_datos.codigo_postal', $deliveryAddr['codigo_postal'])),
            initialColonia: @js(old('direccion_entrega_datos.colonia', $deliveryAddr['colonia'])),
            initialCiudad: @js(old('direccion_entrega_datos.ciudad', $deliveryAddr['ciudad'])),
            initialEstado: @js(old('direccion_entrega_datos.estado', $deliveryAddr['estado'])),
        })"
        class="space-y-3 pt-2 border-t border-white/10"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <div class="text-section text-ember-400">Dirección de entrega</div>
                <span x-show="loading" x-cloak class="text-xs text-ember-300">Buscando CP…</span>
            </div>
            <label class="inline-flex min-h-9 items-center gap-2 text-xs text-slate-200 cursor-pointer select-none">
                <input
                    type="checkbox"
                    name="misma_direccion_entrega"
                    value="1"
                    x-model="sameAsFiscal"
                    class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
                >
                <span>Usar la misma dirección fiscal</span>
            </label>
        </div>

        <div x-show="!sameAsFiscal" x-cloak class="grid gap-3 sm:grid-cols-2">
            <div class="min-w-0">
                <label for="f-entrega-cp" class="{{ $labelCls }}">Código postal</label>
                <input
                    id="f-entrega-cp"
                    name="direccion_entrega_datos[codigo_postal]"
                    type="text"
                    maxlength="10"
                    x-model="cp"
                    x-on:input.debounce.250ms="onCpInput()"
                    placeholder="Ingresa el código postal"
                    autocomplete="off"
                    class="{{ $controlCls }} @if($errors->has('direccion_entrega_datos.codigo_postal')) {{ Presets::get('field.invalid') }} @endif"
                >
                <p x-show="hint" x-cloak x-text="hint" class="{{ $helpCls }}"></p>
                <p x-show="!hint" class="{{ $helpCls }}">Al escribir 5 dígitos se sugieren colonia, ciudad y estado.</p>
                @error('direccion_entrega_datos.codigo_postal')
                    <p class="{{ $errorCls }}" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <label for="f-entrega-colonia" class="{{ $labelCls }}">Colonia</label>
                    <button
                        type="button"
                        x-show="customColonia && colonias.length > 0"
                        x-cloak
                        x-on:click="useSuggestedColonias()"
                        class="mb-1 text-xs font-medium text-ember-400 hover:text-ember-300 cursor-pointer"
                    >
                        Ver opciones
                    </button>
                </div>
                <input type="hidden" name="direccion_entrega_datos[colonia]" :value="colonia">
                <select
                    x-show="!customColonia && colonias.length > 0"
                    x-cloak
                    x-on:change="onColoniaSelect($event.target.value)"
                    :value="colonia"
                    aria-label="Colonia de entrega"
                    class="{{ $controlCls }}"
                >
                    <template x-for="item in colonias" :key="item">
                        <option :value="item" x-text="item" :selected="item === colonia"></option>
                    </template>
                    <option value="__otra__">Otra colonia…</option>
                </select>
                <input
                    id="f-entrega-colonia"
                    x-show="customColonia || colonias.length === 0"
                    type="text"
                    maxlength="120"
                    x-model="colonia"
                    placeholder="Ingresa la colonia"
                    autocomplete="off"
                    class="{{ $controlCls }}"
                >
            </div>

            <div class="min-w-0">
                <label for="f-entrega-ciudad" class="{{ $labelCls }}">Ciudad</label>
                <input
                    id="f-entrega-ciudad"
                    name="direccion_entrega_datos[ciudad]"
                    type="text"
                    maxlength="100"
                    x-model="ciudad"
                    placeholder="Ingresa la ciudad o municipio"
                    autocomplete="off"
                    class="{{ $controlCls }}"
                >
            </div>

            <div class="min-w-0">
                <label for="f-entrega-estado" class="{{ $labelCls }}">Estado</label>
                <input
                    id="f-entrega-estado"
                    name="direccion_entrega_datos[estado]"
                    type="text"
                    maxlength="100"
                    x-model="estado"
                    placeholder="Ingresa el estado"
                    autocomplete="off"
                    class="{{ $controlCls }}"
                >
            </div>

            <x-ui.field
                name="direccion_entrega_datos[calle]"
                label="Calle"
                maxlength="160"
                :value="old('direccion_entrega_datos.calle', $deliveryAddr['calle'])"
                placeholder="Ingresa la calle"
                autocomplete="off"
            />
            <x-ui.field
                name="direccion_entrega_datos[numero]"
                label="Número"
                maxlength="40"
                :value="old('direccion_entrega_datos.numero', $deliveryAddr['numero'])"
                placeholder="Ingresa el número o nave"
                autocomplete="off"
            />
        </div>

        <p x-show="sameAsFiscal" x-cloak class="text-meta">
            Se copiará automáticamente la dirección fiscal al guardar.
        </p>

        <x-ui.field
            name="direccion_entrega_datos[referencias]"
            label="Referencias de entrega"
            maxlength="255"
            :value="old('direccion_entrega_datos.referencias', $deliveryAddr['referencias'])"
            placeholder="Indica referencias y horarios de recepción"
            autocomplete="off"
        />

        <x-ui.field
            name="notas"
            label="Notas comerciales"
            type="textarea"
            maxlength="3000"
            :value="$editing->notas"
            placeholder="Indica requisitos especiales de entrega o empaque"
            autocomplete="off"
        />
    </div>
</div>
