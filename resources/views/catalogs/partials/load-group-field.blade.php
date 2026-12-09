@php
    use App\Models\Material;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $initialGroups = [];
    foreach ($options as $key => $text) {
        $initialGroups[] = ['key' => (string) $key, 'label' => (string) $text];
    }

    $oldRawGroup = trim((string) old('nuevo_grupo_carga', ''));
    $selectedKey = $oldRawGroup !== ''
        ? (Material::normalizeLoadGroup($oldRawGroup) ?? '')
        : (string) old('familia_carga', $value ?? '');

    $newlyAddedKey = '';
    $newlyAddedLabel = '';
    if ($selectedKey !== '' && ! array_key_exists($selectedKey, $options)) {
        $customLabel = Labels::get('material_load_family', $selectedKey);
        $initialGroups[] = ['key' => $selectedKey, 'label' => $customLabel];
        $newlyAddedKey = $selectedKey;
        $newlyAddedLabel = $customLabel;
    }

    $selectClasses = Presets::cls('field.control') . ' ' . ($errors->has('familia_carga') ? Presets::get('field.invalid') : '');
    $inputClasses = Presets::cls('field.control');
@endphp

<div
    x-data="{
        groups: @js($initialGroups),
        selected: @js($selectedKey),
        newlyAddedKey: @js($newlyAddedKey),
        newlyAddedLabel: @js($newlyAddedLabel),
        modalOpen: false,
        draftName: '',
        draftError: '',
        get canConfirm() {
            return this.slugify(this.draftName) !== '';
        },
        slugify(raw) {
            return (raw || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '_')
                .replace(/^_+|_+$/g, '')
                .slice(0, 60);
        },
        formatLabel(slug) {
            const clean = slug.replace(/_/g, ' ');
            return clean.charAt(0).toUpperCase() + clean.slice(1);
        },
        openModal() {
            this.draftName = '';
            this.draftError = '';
            this.modalOpen = true;
            this.$nextTick(() => this.$refs.groupInput?.focus());
        },
        closeModal() {
            this.modalOpen = false;
            this.draftName = '';
            this.draftError = '';
        },
        confirmGroup() {
            const slug = this.slugify(this.draftName);
            if (!slug) {
                this.draftError = 'Escribe un nombre válido para el nuevo grupo de carga.';
                return;
            }
            const existing = this.groups.find((g) => g.key === slug);
            if (existing) {
                this.selected = existing.key;
                this.$nextTick(() => {
                    if (this.$refs.groupSelect) {
                        this.$refs.groupSelect.value = existing.key;
                    }
                });
                this.closeModal();
                window.ssmfToast?.('El grupo «' + existing.label + '» ya existía y fue seleccionado.', 'info');
                return;
            }
            const label = this.formatLabel(slug);
            this.groups.push({ key: slug, label });
            this.newlyAddedKey = slug;
            this.newlyAddedLabel = label;
            this.selected = slug;
            this.$nextTick(() => {
                if (this.$refs.groupSelect) {
                    this.$refs.groupSelect.value = slug;
                }
            });
            this.closeModal();
            window.ssmfToast?.('Grupo «' + label + '» agregado y seleccionado. Se guardará al presionar Guardar.', 'success');
        },
    }"
    class="min-w-0 space-y-2"
>
    <div class="min-w-0">
        <label for="f-familia_carga" class="{{ Presets::get('field.label') }}">
            {{ $label }}
        </label>
        <select
            id="f-familia_carga"
            name="familia_carga"
            x-ref="groupSelect"
            x-model="selected"
            x-init="$nextTick(() => { if (selected) $el.value = selected; })"
            class="{{ $selectClasses }}"
            @if ($errors->has('familia_carga')) aria-invalid="true" @endif
        >
            <option value="">Seleccionar…</option>
            <template x-for="group in groups" :key="group.key">
                <option :value="group.key" :selected="group.key === selected" x-text="group.label"></option>
            </template>
        </select>
        <p class="{{ Presets::get('field.help') }}">
            Define con qué otras aleaciones puede fundirse en una misma carga de horno.
        </p>
        @error('familia_carga')
            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div
        x-show="newlyAddedKey && selected === newlyAddedKey"
        x-cloak
        class="flex items-start gap-2 rounded-xl border border-ok/30 bg-ok/10 px-3 py-2 text-xs text-slate-100"
    >
        <x-ui.icon name="state.success" size="sm" class="text-ok mt-0.5 shrink-0" />
        <span>
            Grupo nuevo <strong class="text-ok" x-text="newlyAddedLabel"></strong> agregado y seleccionado. Quedará guardado en la lista al presionar <strong>Guardar</strong>.
        </span>
    </div>

    <div class="flex justify-start pt-0.5">
        <x-ui.btn size="sm" variant="quick" icon="action.add" x-on:click="openModal()">
            Nuevo grupo de carga
        </x-ui.btn>
    </div>

    <template x-teleport="body">
        <div
            x-show="modalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="catalog-load-group-modal-title"
            class="{{ Presets::get('modal.backdrop') }} z-60"
            x-on:click.self="closeModal()"
            x-on:keydown.escape.window="if (modalOpen) closeModal()"
        >
            <div class="{{ \TailwindMerge\Laravel\Facades\TailwindMerge::merge(Presets::get('modal.panel'), 'max-w-lg border-ember-500/35 shadow-glow') }}" x-on:click.stop>
                <header class="{{ Presets::get('modal.header') }}">
                    <div class="min-w-0">
                        <h2 id="catalog-load-group-modal-title" class="text-h2 flex min-w-0 items-center gap-2">
                            <x-ui.icon name="field.furnace" size="md" class="text-ember-400" />
                            <span class="min-w-0 truncate">Nuevo grupo de carga</span>
                        </h2>
                        <p class="text-meta mt-1">Agrupa aleaciones compatibles para fundirse en una misma carga de horno.</p>
                    </div>
                </header>

                <div class="{{ Presets::get('modal.body') }} space-y-4">
                    <div class="min-w-0">
                        <label for="f-catalog-new-load-group" class="{{ Presets::get('field.label') }}">
                            Nombre del grupo de carga <span class="text-ember-400" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="f-catalog-new-load-group"
                            type="text"
                            x-ref="groupInput"
                            x-model="draftName"
                            x-on:input="draftError = ''"
                            x-on:keydown.enter.prevent="confirmGroup()"
                            placeholder="Ej. Hierro nodular, Bronce o Aluminio"
                            autocomplete="off"
                            class="{{ $inputClasses }}"
                        >
                        <p x-show="draftError" x-text="draftError" class="{{ Presets::get('field.error') }}" role="alert"></p>
                    </div>

                    <div class="flex items-start gap-2 rounded-xl border border-info/25 bg-info/10 px-3.5 py-2.5 text-xs text-slate-200">
                        <x-ui.icon name="misc.tip" size="sm" class="text-info mt-0.5 shrink-0" />
                        <span>
                            Al presionar «Agregar grupo», se añadirá y seleccionará de inmediato en el formulario del material. Se guardará de forma permanente al presionar Guardar.
                        </span>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-3 border-t border-white/10">
                        <x-ui.btn size="sm" variant="ghost" x-on:click="closeModal()">
                            Cancelar
                        </x-ui.btn>
                        <x-ui.btn
                            size="sm"
                            variant="primary"
                            icon="action.add"
                            x-on:click="confirmGroup()"
                            x-bind:disabled="!canConfirm"
                        >
                            Agregar grupo
                        </x-ui.btn>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
