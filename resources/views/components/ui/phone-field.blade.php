@props([
    'name',
    'label' => 'Teléfono',
    'value' => null,
    'wireModel' => null,
    'help' => 'Elige el país de la LADA y captura el número.',
    'required' => false,
])

@php
    use App\Support\InputRules;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $id = $attributes->get('id', 'f-' . str_replace('.', '-', $name));
    $countries = Labels::options('phone_country_codes');
    $split = InputRules::splitPhone(is_string($value) ? $value : null);
    $hasError = isset($errors) && $errors->has($name);
    $controlCls = Presets::get('field.control') . ($hasError ? ' ' . Presets::get('field.invalid') : '');
@endphp

<div
    x-data="{
        dialCode: @js($split['dial_code']),
        localNumber: @js($split['local']),
        get fullValue() {
            const clean = String(this.localNumber || '').replace(/[^\d\s\-()]/g, '').trim();
            return clean === '' ? '' : `${this.dialCode} ${clean}`;
        },
        syncToLivewire() {
            @if ($wireModel)
                if (this.$wire) {
                    this.$wire.set(@js($wireModel), this.fullValue, false);
                }
            @endif
        },
        handleLocalInput() {
            this.localNumber = String(this.localNumber || '').replace(/[^\d\s\-()]/g, '');
            this.syncToLivewire();
        }
    }"
    class="min-w-0"
>
    <label for="{{ $id }}" class="{{ Presets::get('field.label') }}">
        {{ $label }}@if ($required)
            <span class="text-ember-400" aria-hidden="true"> *</span>
        @endif
    </label>

    @if (! $wireModel)
        <input type="hidden" name="{{ $name }}" :value="fullValue">
    @endif

    <div class="flex flex-col gap-2 sm:flex-row">
        <select
            aria-label="País y LADA"
            x-model="dialCode"
            x-on:change="syncToLivewire()"
            class="{{ $controlCls }} sm:w-48 shrink-0"
        >
            @foreach ($countries as $code => $countryLabel)
                <option value="{{ $code }}">{{ $countryLabel }}</option>
            @endforeach
        </select>

        <input
            id="{{ $id }}"
            type="tel"
            inputmode="tel"
            maxlength="15"
            x-model="localNumber"
            x-on:input="handleLocalInput()"
            placeholder="Ingresa el número telefónico"
            autocomplete="off"
            @if ($required) required @endif
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-err" @elseif ($help) aria-describedby="{{ $id }}-help" @endif
            class="{{ $controlCls }} min-w-0 flex-1"
        >
    </div>

    @if ($help && ! $hasError)
        <p id="{{ $id }}-help" class="{{ Presets::get('field.help') }}">{{ $help }}</p>
    @endif

    @if ($hasError)
        <p id="{{ $id }}-err" class="{{ Presets::get('field.error') }}" role="alert">{{ $errors->first($name) }}</p>
    @endif
</div>

