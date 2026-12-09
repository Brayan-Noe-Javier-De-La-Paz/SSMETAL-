@props([
    'name',
    'label',
    'options' => [],
    'value' => '',
    'wireModel' => null,
    'placeholder' => 'Buscar...',
    'emptyText' => 'Sin coincidencias.',
    'help' => null,
    'required' => false,
    'maxVisible' => 50,
    'codeLabel' => '',
    'secondaryCodeLabel' => '',
])
{{-- Selector con alternancia de modo: Lista clásica (select SSR) o Buscar (filtro instantáneo). --}}
@php
    use App\Support\Ui\Presets;
    use Illuminate\Support\Str;

    $id = $attributes->get('id', 'f-' . str_replace('.', '-', $name));
    $hasError = isset($errors) && $errors->has($name);
    $controlCls = Presets::cls('field.control') . ($hasError ? ' ' . Presets::get('field.invalid') : '');
    $initialValue = (string) old($name, $value ?? '');
    $codePrefix = trim((string) $codeLabel) !== '' ? trim((string) $codeLabel) . ': ' : '';
    $secondaryCodePrefix = trim((string) $secondaryCodeLabel) !== '' ? trim((string) $secondaryCodeLabel) . ': ' : '';

    $normalizedOptions = collect($options)->map(static function ($item, $key): array {
        if (is_array($item)) {
            return [
                'id' => (string) ($item['id'] ?? $key),
                'label' => (string) ($item['label'] ?? ''),
                'code' => isset($item['code']) && $item['code'] !== '' ? (string) $item['code'] : '',
                'secondaryCode' => isset($item['secondaryCode']) && $item['secondaryCode'] !== '' ? (string) $item['secondaryCode'] : '',
                'keywords' => isset($item['keywords']) && $item['keywords'] !== '' ? (string) $item['keywords'] : '',
            ];
        }

        return [
            'id' => (string) $key,
            'label' => (string) $item,
            'code' => '',
            'secondaryCode' => '',
            'keywords' => '',
        ];
    })->values()->all();
@endphp

<div
    x-ref="optionsHost"
    x-data="ssmfSearchableSelect({
        wireModel: @js($wireModel),
        initialValue: @js($initialValue),
        maxVisible: @js((int) $maxVisible),
    })"
    data-options="{{ json_encode($normalizedOptions, JSON_UNESCAPED_UNICODE) }}"
    x-on:click.outside="closeDropdown()"
    {{ $attributes->except('id')->class(['min-w-0']) }}
>
    <div class="relative mb-1.5">
        <label :for="mode === 'search' ? '{{ $id }}-search' : '{{ $id }}'" class="block truncate pr-28 text-label" title="{{ $label }}">
            {{ $label }}@if ($required)
                <span class="text-ember-400" aria-hidden="true"> *</span>
            @endif
        </label>

        <div
            role="group"
            aria-label="Modo de selección para {{ $label }}"
            class="absolute right-0 top-1/2 -translate-y-1/2 inline-flex shrink-0 items-center rounded-lg border border-white/10 bg-ink-950/70 p-0.5 text-[11px]"
        >
            <button
                type="button"
                x-on:click="setMode('select')"
                :class="mode === 'select' ? 'bg-ember-500/20 text-ember-300 border-ember-400/40' : 'border-transparent text-slate-400 hover:text-slate-200'"
                class="inline-flex items-center rounded-md border px-2 py-0.5 font-medium transition cursor-pointer"
            >
                Lista
            </button>
            <button
                type="button"
                x-on:click="setMode('search')"
                :class="mode === 'search' ? 'bg-ember-500/20 text-ember-300 border-ember-400/40' : 'border-transparent text-slate-400 hover:text-slate-200'"
                class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 font-medium transition cursor-pointer"
            >
                <x-ui.icon name="action.search" size="sm" class="size-3" />
                <span>Buscar</span>
            </button>
        </div>
    </div>

    <div x-show="mode === 'select'">
        <select
            x-ref="nativeSelect"
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($wireModel) wire:model.live="{{ $wireModel }}" @endif
            @if ($required) required @endif
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-err" @elseif ($help) aria-describedby="{{ $id }}-help" @endif
            x-on:change="selected = $event.target.value"
            class="{{ $controlCls }}"
        >
            <option value="">Seleccionar…</option>
            @foreach ($normalizedOptions as $opt)
                @php
                    $codes = array_filter([
                        $opt['code'],
                        $opt['secondaryCode'] !== '' ? Str::limit($opt['secondaryCode'], 42) : '',
                    ]);
                    $optionText = $codes !== [] ? $opt['label'] . ' · ' . implode(' / ', $codes) : $opt['label'];
                @endphp
                <option value="{{ $opt['id'] }}" @selected($initialValue === $opt['id'])>{{ $optionText }}</option>
            @endforeach
        </select>
    </div>

    <div x-show="mode === 'search'" x-cloak class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
            <x-ui.icon name="action.search" size="sm" />
        </span>

        <input
            x-ref="searchInput"
            id="{{ $id }}-search"
            type="text"
            role="combobox"
            aria-label="Buscar {{ $label }}"
            aria-autocomplete="list"
            aria-controls="{{ $id }}-listbox"
            :aria-expanded="open ? 'true' : 'false'"
            x-model="query"
            x-on:focus="openDropdown()"
            x-on:click="openDropdown()"
            x-on:input="onQueryInput()"
            x-on:keydown.arrow-down.prevent="moveHighlight(1)"
            x-on:keydown.arrow-up.prevent="moveHighlight(-1)"
            x-on:keydown.enter.prevent="confirmHighlighted()"
            x-on:keydown.escape.prevent="closeDropdown()"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            class="{{ $controlCls }} pl-10 pr-10"
        />

        <button
            type="button"
            x-show="query !== ''"
            x-cloak
            x-on:click="clearSearch()"
            aria-label="Limpiar búsqueda"
            class="absolute inset-y-0 right-1.5 my-auto flex size-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white/10 hover:text-slate-100 cursor-pointer"
        >
            <x-ui.icon name="action.close" size="sm" />
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition.opacity.duration.100ms
            id="{{ $id }}-listbox"
            role="listbox"
            aria-label="{{ $label }}"
            class="absolute left-0 right-0 z-40 mt-1.5 max-h-64 overflow-y-auto rounded-xl border border-white/15 bg-ink-900 p-1.5 shadow-glass"
        >
            <template x-if="filteredOptions.length === 0">
                <div class="px-3 py-3 text-xs text-slate-400">{{ $emptyText }}</div>
            </template>

            <template x-for="(opt, idx) in filteredOptions" :key="opt.id">
                <button
                    type="button"
                    role="option"
                    :aria-selected="selected === opt.id ? 'true' : 'false'"
                    x-on:click="selectOption(opt)"
                    x-on:mouseenter="highlightedIndex = idx"
                    :class="selected === opt.id
                        ? 'bg-ember-500/20 border-ember-400/40 text-slate-50'
                        : (highlightedIndex === idx ? 'bg-white/10 border-white/10 text-slate-100' : 'border-transparent text-slate-200 hover:bg-white/8')"
                    class="flex min-h-11 w-full flex-col items-start justify-center gap-0.5 rounded-lg border px-3 py-2 text-left transition cursor-pointer"
                >
                    <span class="w-full truncate text-sm font-medium" x-text="opt.label"></span>
                    <span
                        x-show="opt.code || opt.secondaryCode"
                        class="flex flex-wrap items-center gap-1.5 text-xs text-slate-400"
                    >
                        <span
                            x-show="opt.code"
                            class="rounded border border-white/10 bg-white/5 px-1.5 py-0.5 text-[11px] font-medium text-slate-300 num"
                            x-text="@js($codePrefix) + opt.code"
                        ></span>
                        <span
                            x-show="opt.secondaryCode"
                            class="rounded border border-info/30 bg-info/10 px-1.5 py-0.5 text-[11px] font-medium text-sky-300 num"
                            x-text="@js($secondaryCodePrefix) + opt.secondaryCode"
                        ></span>
                    </span>
                </button>
            </template>

            <div
                x-show="totalMatches > maxVisible"
                class="border-t border-white/10 px-3 py-1.5 text-[11px] text-slate-400"
                x-text="`Mostrando ${filteredOptions.length} de ${totalMatches} coincidencias · sigue escribiendo para acotar`"
            ></div>
        </div>
    </div>

    @if ($help && ! $hasError)
        <p id="{{ $id }}-help" class="{{ Presets::get('field.help') }}">{{ $help }}</p>
    @endif

    @if ($hasError)
        <p id="{{ $id }}-err" class="{{ Presets::get('field.error') }}" role="alert">{{ $errors->first($name) }}</p>
    @endif
</div>
