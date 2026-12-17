@php
    use App\Models\CastingLevel;
    use App\Support\Ui\Presets;

    $oldCharacteristics = old('caracteristicas');
    $rawSelected = is_array($oldCharacteristics)
        ? CastingLevel::normalizeCharacteristics($oldCharacteristics)
        : ($editing->exists ? $editing->characteristicsList() : []);

    $allOptions = [];
    $canonicalByLower = [];
    foreach (array_merge($levelCharacteristicOptions, $rawSelected) as $opt) {
        $key = mb_strtolower($opt);
        if (! isset($canonicalByLower[$key])) {
            $canonicalByLower[$key] = $opt;
            $allOptions[] = $opt;
        }
    }

    $selectedCharacteristics = [];
    foreach ($rawSelected as $item) {
        $selectedCharacteristics[] = $canonicalByLower[mb_strtolower($item)] ?? $item;
    }

    $isDefaultChecked = (bool) old('es_predeterminado', $editing->es_predeterminado);
    $inputClasses = Presets::cls('field.control');
@endphp

<div class="space-y-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <x-ui.field
            name="nivel"
            label="Número de nivel"
            type="number"
            min="1"
            max="255"
            step="1"
            inputmode="numeric"
            data-input-mask="integer"
            :value="$editing->nivel"
            placeholder="Ingresa el número de nivel"
            required
            autocomplete="off"
        />
        <x-ui.field
            name="nombre"
            label="Nombre o descripción (opcional)"
            maxlength="255"
            :value="$editing->nombre"
            placeholder="Ingresa el nombre del nivel"
            help="Si lo dejas vacío se guardará como «Nivel N»."
            autocomplete="off"
        />
    </div>

    <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
        <input type="hidden" name="es_predeterminado" value="0">
        <input
            type="checkbox"
            name="es_predeterminado"
            value="1"
            class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
            @checked($isDefaultChecked)
        >
        <span>Usar como nivel predeterminado en nuevos pedidos</span>
    </label>

    <div
        x-data="{
            options: @js($allOptions),
            selected: @js($selectedCharacteristics),
            optionModalOpen: false,
            draftOption: '',
            draftError: '',
            lastAddedOption: '',
            get canAddOption() {
                return this.normalizeText(this.draftOption) !== '';
            },
            normalizeText(raw) {
                return (raw || '').replace(/\s+/g, ' ').trim().slice(0, 120);
            },
            isSelected(label) {
                const lower = label.toLowerCase();
                return this.selected.some((item) => item.toLowerCase() === lower);
            },
            openOptionModal() {
                this.draftOption = '';
                this.draftError = '';
                this.optionModalOpen = true;
                this.$nextTick(() => this.$refs.optionInput?.focus());
            },
            closeOptionModal() {
                this.optionModalOpen = false;
                this.draftOption = '';
                this.draftError = '';
            },
            confirmOption() {
                const clean = this.normalizeText(this.draftOption);
                if (!clean) {
                    this.draftError = 'Escribe el nombre de la prueba o característica.';
                    return;
                }
                const lower = clean.toLowerCase();
                const existing = this.options.find((opt) => opt.toLowerCase() === lower);
                const resolved = existing || clean;
                if (!existing) {
                    this.options.push(resolved);
                }
                if (!this.isSelected(resolved)) {
                    this.selected.push(resolved);
                }
                this.lastAddedOption = resolved;
                this.closeOptionModal();
                window.ssmfToast?.(
                    existing
                        ? 'La característica «' + resolved + '» ya existía y quedó marcada.'
                        : 'Característica «' + resolved + '» agregada y marcada. Se guardará con el nivel.',
                    existing ? 'info' : 'success',
                );
            },
        }"
        class="space-y-2.5 rounded-xl border border-white/10 bg-ink-950/45 p-3.5"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="text-label">Pruebas y características incluidas</div>
                <p class="text-meta mt-0.5">Marca lo que incluye este nivel al seleccionarse en pedidos y PDF.</p>
            </div>
            <span class="text-meta num" x-text="selected.length + ' seleccionadas'"></span>
        </div>

        <div class="grid grid-cols-1 gap-2">
            <template x-for="option in options" :key="option">
                <label
                    class="flex min-h-11 items-center gap-2.5 rounded-xl border px-3 py-2 text-sm transition cursor-pointer"
                    :class="isSelected(option)
                        ? 'border-ember-400/50 bg-ember-500/12 text-slate-50'
                        : 'border-white/10 bg-white/3 text-slate-300 hover:border-white/20'"
                >
                    <input
                        type="checkbox"
                        name="caracteristicas[]"
                        :value="option"
                        x-model="selected"
                        class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400 shrink-0"
                    >
                    <span class="min-w-0 flex-1" x-text="option"></span>
                </label>
            </template>
        </div>

        <div
            x-show="lastAddedOption"
            x-cloak
            class="flex items-start gap-2 rounded-xl border border-ok/30 bg-ok/10 px-3 py-2 text-xs text-slate-100"
        >
            <x-ui.icon name="state.success" size="sm" class="text-ok mt-0.5 shrink-0" />
            <span>
                Opción <strong class="text-ok" x-text="lastAddedOption"></strong> añadida y marcada. Quedará disponible para otros niveles al presionar <strong>Guardar</strong>.
            </span>
        </div>

        <div class="flex justify-start pt-0.5">
            <x-ui.btn size="sm" variant="quick" icon="action.add" x-on:click="openOptionModal()">
                Nueva característica
            </x-ui.btn>
        </div>

        <template x-teleport="body">
            <div
                x-show="optionModalOpen"
                x-cloak
                role="dialog"
                aria-modal="true"
                aria-labelledby="level-option-modal-title"
                class="{{ Presets::get('modal.backdrop') }} z-60"
                x-on:click.self="closeOptionModal()"
                x-on:keydown.escape.window="if (optionModalOpen) closeOptionModal()"
            >
                <div class="{{ Presets::get('modal.panel') }} max-w-md border-ember-500/35 shadow-glow" x-on:click.stop>
                    <header class="{{ Presets::get('modal.header') }}">
                        <div class="min-w-0">
                            <h2 id="level-option-modal-title" class="text-h2 flex min-w-0 items-center gap-2">
                                <x-ui.icon name="field.level" size="md" class="text-ember-400" />
                                <span class="min-w-0 truncate">Nueva característica</span>
                            </h2>
                            <p class="text-meta mt-1">Agrega una prueba o inspección reutilizable para los niveles de fundición.</p>
                        </div>
                    </header>

                    <div class="{{ Presets::get('modal.body') }} space-y-4">
                        <div class="min-w-0">
                            <label for="f-new-level-characteristic" class="{{ Presets::get('field.label') }}">
                                Nombre de la característica <span class="text-ember-400" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="f-new-level-characteristic"
                                type="text"
                                x-ref="optionInput"
                                x-model="draftOption"
                                x-on:input="draftError = ''"
                                x-on:keydown.enter.prevent="confirmOption()"
                                placeholder="Ingresa el nombre de la característica"
                                autocomplete="off"
                                class="{{ $inputClasses }}"
                            >
                            <p x-show="draftError" x-text="draftError" class="{{ Presets::get('field.error') }}" role="alert"></p>
                        </div>

                        <div class="flex items-start gap-2 rounded-xl border border-info/25 bg-info/10 px-3.5 py-2.5 text-xs text-slate-200">
                            <x-ui.icon name="misc.tip" size="sm" class="text-info mt-0.5 shrink-0" />
                            <span>
                                Al presionar «Agregar opción», se añadirá y marcará en este nivel. Quedará guardada para futuros niveles al guardar el registro.
                            </span>
                        </div>

                        <div class="flex flex-wrap justify-end gap-2 pt-3 border-t border-white/10">
                            <x-ui.btn size="sm" variant="ghost" x-on:click="closeOptionModal()">
                                Cancelar
                            </x-ui.btn>
                            <x-ui.btn
                                size="sm"
                                variant="primary"
                                icon="action.add"
                                x-on:click="confirmOption()"
                                x-bind:disabled="!canAddOption"
                            >
                                Agregar opción
                            </x-ui.btn>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

