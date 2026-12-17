@php
    use App\Support\Ui\Presets;

    $canSaveModel = trim((string) $codigo_interno) !== ''
        && trim((string) $nombre) !== ''
        && trim((string) $propiedad) !== ''
        && trim((string) $estado) !== '';
@endphp

<x-ui.card
    :title="$editingId ? 'Editar modelo físico' : 'Alta de modelo en Almacén'"
    icon="nav.warehouse"
    variant="raised"
    class="space-y-4"
>
    @if ($errors->any())
        <div class="rounded-xl bg-bad/15 border border-bad/35 px-4 py-3 text-sm text-bad space-y-1" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid gap-3 sm:grid-cols-2">
        <x-ui.field name="codigo_interno" label="Código interno" wire:model.live.debounce.250ms="codigo_interno" placeholder="Ingresa el código interno del modelo" required />
        <x-ui.field name="nombre" label="Nombre del modelo" wire:model.live.debounce.250ms="nombre" placeholder="Ingresa el nombre del modelo" required />
        <x-ui.searchable-select
            name="cliente_id"
            label="Cliente (opcional)"
            :options="$clientOptions"
            :value="$cliente_id"
            wire-model="cliente_id"
            code-label="RFC"
            placeholder="Buscar cliente por nombre o RFC…"
            empty-text="Sin clientes coincidentes."
        />
        <x-ui.searchable-select
            name="producto_id"
            label="Producto catálogo (opcional)"
            :options="$productOptions"
            :value="$producto_id"
            wire-model="producto_id"
            code-label="Interno"
            secondary-code-label="Cliente"
            placeholder="Buscar por nombre o código…"
            empty-text="Sin productos coincidentes."
        />

        <div class="min-w-0">
            <label for="wh-prop" class="{{ Presets::get('field.label') }}">Propiedad <span class="text-ember-400">*</span></label>
            <select id="wh-prop" wire:model.live="propiedad" class="{{ Presets::cls('field.control') }}">
                <option value="">Seleccionar…</option>
                @foreach ($ownershipOptions as $k => $v)
                    <option wire:key="prop-{{ $k }}" value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
            @error('propiedad')
                <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-0">
            <label for="wh-status" class="{{ Presets::get('field.label') }}">Estado actual <span class="text-ember-400">*</span></label>
            <select id="wh-status" wire:model.live="estado" class="{{ Presets::cls('field.control') }}">
                <option value="">Seleccionar…</option>
                @foreach ($statusOptions as $k => $v)
                    <option wire:key="st-{{ $k }}" value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
            @error('estado')
                <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.field name="zona" label="Zona / Nave" wire:model.blur="zona" placeholder="Ingresa la zona o nave" />
        <x-ui.field name="estante" label="Estante / Rack" wire:model.blur="estante" placeholder="Ingresa el estante o rack" />
        <x-ui.field name="repisa" label="Repisa / Nivel" wire:model.blur="repisa" placeholder="Ingresa la repisa o nivel" />
    </div>

    <x-ui.field
        name="descripcion_ubicacion"
        label="Descripción física / señas"
        wire:model.blur="descripcion_ubicacion"
        placeholder="Describe la ubicación o notas del modelo"
    />

    <x-ui.field name="notas" label="Observaciones" type="textarea" wire:model.blur="notas" />

    <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-white/10">
        @if ($editingId)
            <x-ui.btn variant="ghost" wire:click="resetModelForm">Cancelar</x-ui.btn>
        @endif
        <x-ui.btn variant="primary" icon="action.save" wire:click="saveModel" wire:loading.attr="disabled" :disabled="! $canSaveModel">
            {{ $editingId ? 'Actualizar modelo' : 'Guardar modelo' }}
        </x-ui.btn>
    </div>
    @if (! $canSaveModel)
        <p class="text-xs text-slate-400 text-right">Completa código interno, nombre, propiedad y estado actual para guardar.</p>
    @endif
</x-ui.card>

