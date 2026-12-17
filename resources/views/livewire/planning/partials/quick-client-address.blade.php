@php
    use App\Support\Ui\Presets;

    $postalEndpointBase = url('/codigos-postales');
    $fiscalLabelCls = Presets::get('field.label');
    $fiscalControlCls = Presets::get('field.control');
    $fiscalHelpCls = Presets::get('field.help');
    $fiscalErrorCls = Presets::get('field.error');
@endphp

<div
    x-data="window.ssmfPostalLookup({
        endpointBase: @js($postalEndpointBase),
        wirePrefix: 'client_fiscal_addr',
        initialCp: @js($client_fiscal_addr['codigo_postal'] ?? ''),
        initialColonia: @js($client_fiscal_addr['colonia'] ?? ''),
        initialCiudad: @js($client_fiscal_addr['ciudad'] ?? ''),
        initialEstado: @js($client_fiscal_addr['estado'] ?? ''),
    })"
    class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-3"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="text-section text-ember-400">Dirección fiscal</div>
        <span x-show="loading" x-cloak class="text-xs text-ember-300">Buscando CP…</span>
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <div class="min-w-0">
            <label for="f-client_fiscal_addr.codigo_postal" class="{{ $fiscalLabelCls }}">Código postal</label>
            <input
                id="f-client_fiscal_addr.codigo_postal"
                type="text"
                maxlength="10"
                x-model="cp"
                x-on:input.debounce.250ms="onCpInput()"
                placeholder="Ingresa el código postal"
                autocomplete="off"
                class="{{ $fiscalControlCls }} @if($errors->has('client_fiscal_addr.codigo_postal')) {{ Presets::get('field.invalid') }} @endif"
            >
            <p x-show="hint" x-cloak x-text="hint" class="{{ $fiscalHelpCls }}"></p>
            <p x-show="!hint" class="{{ $fiscalHelpCls }}">Al escribir 5 dígitos se sugieren colonia, ciudad y estado.</p>
            @error('client_fiscal_addr.codigo_postal')
                <p class="{{ $fiscalErrorCls }}" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-0">
            <div class="flex items-center justify-between gap-2">
                <label for="f-client_fiscal_addr.colonia" class="{{ $fiscalLabelCls }}">Colonia</label>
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
            <select
                x-show="!customColonia && colonias.length > 0"
                x-cloak
                x-on:change="onColoniaSelect($event.target.value)"
                :value="colonia"
                aria-label="Colonia fiscal"
                class="{{ $fiscalControlCls }}"
            >
                <template x-for="item in colonias" :key="item">
                    <option :value="item" x-text="item" :selected="item === colonia"></option>
                </template>
                <option value="__otra__">Otra colonia…</option>
            </select>
            <input
                id="f-client_fiscal_addr.colonia"
                x-show="customColonia || colonias.length === 0"
                type="text"
                maxlength="120"
                x-model="colonia"
                x-on:blur="syncField('colonia', colonia)"
                placeholder="Ingresa la colonia"
                autocomplete="off"
                class="{{ $fiscalControlCls }}"
            >
        </div>

        <div class="min-w-0">
            <label for="f-client_fiscal_addr.ciudad" class="{{ $fiscalLabelCls }}">Ciudad</label>
            <input
                id="f-client_fiscal_addr.ciudad"
                type="text"
                maxlength="100"
                x-model="ciudad"
                x-on:blur="syncField('ciudad', ciudad)"
                placeholder="Ingresa la ciudad o municipio"
                autocomplete="off"
                class="{{ $fiscalControlCls }}"
            >
        </div>

        <div class="min-w-0">
            <label for="f-client_fiscal_addr.estado" class="{{ $fiscalLabelCls }}">Estado</label>
            <input
                id="f-client_fiscal_addr.estado"
                type="text"
                maxlength="100"
                x-model="estado"
                x-on:blur="syncField('estado', estado)"
                placeholder="Ingresa el estado"
                autocomplete="off"
                class="{{ $fiscalControlCls }}"
            >
        </div>

        <x-ui.field
            name="client_fiscal_addr.calle"
            label="Calle"
            maxlength="160"
            wire:model.blur="client_fiscal_addr.calle"
            placeholder="Ingresa la calle"
            autocomplete="off"
        />
        <x-ui.field
            name="client_fiscal_addr.numero"
            label="Número"
            maxlength="40"
            wire:model.blur="client_fiscal_addr.numero"
            placeholder="Ingresa el número exterior e interior"
            autocomplete="off"
        />
    </div>
</div>

<div
    x-data="window.ssmfPostalLookup({
        endpointBase: @js($postalEndpointBase),
        wirePrefix: 'client_entrega_addr',
        initialCp: @js($client_entrega_addr['codigo_postal'] ?? ''),
        initialColonia: @js($client_entrega_addr['colonia'] ?? ''),
        initialCiudad: @js($client_entrega_addr['ciudad'] ?? ''),
        initialEstado: @js($client_entrega_addr['estado'] ?? ''),
    })"
    class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-3"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <div class="text-section text-ember-400">Dirección de entrega</div>
            <span x-show="loading" x-cloak class="text-xs text-ember-300">Buscando CP…</span>
        </div>
        <label class="inline-flex min-h-9 items-center gap-2 text-xs text-slate-200 cursor-pointer select-none">
            <input
                type="checkbox"
                wire:model.live="client_misma_direccion_entrega"
                class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
            >
            <span>Usar la misma dirección fiscal</span>
        </label>
    </div>

    @if (! $client_misma_direccion_entrega)
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="min-w-0">
                <label for="f-client_entrega_addr.codigo_postal" class="{{ $fiscalLabelCls }}">Código postal</label>
                <input
                    id="f-client_entrega_addr.codigo_postal"
                    type="text"
                    maxlength="10"
                    x-model="cp"
                    x-on:input.debounce.250ms="onCpInput()"
                    placeholder="Ingresa el código postal"
                    autocomplete="off"
                    class="{{ $fiscalControlCls }} @if($errors->has('client_entrega_addr.codigo_postal')) {{ Presets::get('field.invalid') }} @endif"
                >
                <p x-show="hint" x-cloak x-text="hint" class="{{ $fiscalHelpCls }}"></p>
                <p x-show="!hint" class="{{ $fiscalHelpCls }}">Al escribir 5 dígitos se sugieren colonia, ciudad y estado.</p>
                @error('client_entrega_addr.codigo_postal')
                    <p class="{{ $fiscalErrorCls }}" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <label for="f-client_entrega_addr.colonia" class="{{ $fiscalLabelCls }}">Colonia</label>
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
                <select
                    x-show="!customColonia && colonias.length > 0"
                    x-cloak
                    x-on:change="onColoniaSelect($event.target.value)"
                    :value="colonia"
                    aria-label="Colonia de entrega"
                    class="{{ $fiscalControlCls }}"
                >
                    <template x-for="item in colonias" :key="item">
                        <option :value="item" x-text="item" :selected="item === colonia"></option>
                    </template>
                    <option value="__otra__">Otra colonia…</option>
                </select>
                <input
                    id="f-client_entrega_addr.colonia"
                    x-show="customColonia || colonias.length === 0"
                    type="text"
                    maxlength="120"
                    x-model="colonia"
                    x-on:blur="syncField('colonia', colonia)"
                    placeholder="Ingresa la colonia"
                    autocomplete="off"
                    class="{{ $fiscalControlCls }}"
                >
            </div>

            <div class="min-w-0">
                <label for="f-client_entrega_addr.ciudad" class="{{ $fiscalLabelCls }}">Ciudad</label>
                <input
                    id="f-client_entrega_addr.ciudad"
                    type="text"
                    maxlength="100"
                    x-model="ciudad"
                    x-on:blur="syncField('ciudad', ciudad)"
                    placeholder="Ingresa la ciudad o municipio"
                    autocomplete="off"
                    class="{{ $fiscalControlCls }}"
                >
            </div>

            <div class="min-w-0">
                <label for="f-client_entrega_addr.estado" class="{{ $fiscalLabelCls }}">Estado</label>
                <input
                    id="f-client_entrega_addr.estado"
                    type="text"
                    maxlength="100"
                    x-model="estado"
                    x-on:blur="syncField('estado', estado)"
                    placeholder="Ingresa el estado"
                    autocomplete="off"
                    class="{{ $fiscalControlCls }}"
                >
            </div>

            <x-ui.field
                name="client_entrega_addr.calle"
                label="Calle"
                maxlength="160"
                wire:model.blur="client_entrega_addr.calle"
                placeholder="Ingresa la calle"
                autocomplete="off"
            />
            <x-ui.field
                name="client_entrega_addr.numero"
                label="Número"
                maxlength="40"
                wire:model.blur="client_entrega_addr.numero"
                placeholder="Ingresa el número o nave"
                autocomplete="off"
            />
        </div>
    @else
        <p class="text-meta">Se copiará automáticamente la dirección fiscal al guardar.</p>
    @endif

    <x-ui.field
        name="client_entrega_addr.referencias"
        label="Referencias de entrega"
        maxlength="255"
        wire:model.blur="client_entrega_addr.referencias"
        placeholder="Indica referencias y horarios de recepción"
        autocomplete="off"
    />

    <x-ui.field
        name="client_notas"
        label="Notas comerciales"
        type="textarea"
        maxlength="3000"
        wire:model.blur="client_notas"
        placeholder="Indica requisitos especiales de entrega o empaque"
        autocomplete="off"
    />
</div>
