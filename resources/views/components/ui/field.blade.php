@props(['name', 'label', 'value' => null, 'type' => 'text', 'options' => null, 'help' => null, 'required' => false])
{{-- Campo de formulario estándar (etiqueta + control + ayuda + error). Reemplazará a <x-field> al migrar.
     Texto del control siempre text-base (16 px: evita el zoom de iOS) y altura táctil de 44 px.
     Livewire: <x-ui.field name="peso_kg" label="Peso (kg)" wire:model.blur="peso" /> --}}
@php
    $control =
        \App\Support\Ui\Presets::cls('field.control') .
        ' ' .
        ($errors->has($name) ? \App\Support\Ui\Presets::get('field.invalid') : '');
    $id = $attributes->get('id', 'f-' . $name);
@endphp
<div class="min-w-0">
    <label for="{{ $id }}" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
        {{ $label }}@if ($required)
            <span class="text-ember-400" aria-hidden="true"> *</span>
        @endif
    </label>
    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" @required($required) @if ($errors->has($name)) aria-invalid="true" @endif
            {{ $attributes->twMerge($control) }}>
            <option value="">Seleccionar…</option>
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="3" @required($required) @if ($errors->has($name)) aria-invalid="true" @endif
            {{ $attributes->twMerge($control, \App\Support\Ui\Presets::get('field.textarea')) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" @required($required) @if ($errors->has($name)) aria-invalid="true" @endif
            value="{{ $type === 'password' ? '' : old($name, $value) }}" {{ $attributes->twMerge($control) }}>
    @endif
    @if ($help)
        <p class="{{ \App\Support\Ui\Presets::get('field.help') }}">{{ $help }}</p>
    @endif
    @error($name)
        <p class="{{ \App\Support\Ui\Presets::get('field.error') }}" role="alert">{{ $message }}</p>
    @enderror
</div>
