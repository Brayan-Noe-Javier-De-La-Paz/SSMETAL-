@php
    use App\Support\Ui\Presets;

    $tipoValue = old('tipo', $editing->exists ? $editing->tipo : '');
    $familiaValue = old('familia_carga', $editing->familia_carga);
    $nuevoGrupo = old('nuevo_grupo_carga', '');
@endphp

<div class="space-y-3.5" x-data="{ addingGroup: {{ $nuevoGrupo !== '' ? 'true' : 'false' }} }">
    <x-ui.field
        name="nombre"
        label="Nombre del material"
        :value="$editing->nombre"
        placeholder="Ingresa el nombre del material"
        required
        maxlength="255"
        autocomplete="off"
    />

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
        <div class="space-y-1.5 min-w-0">
            <label for="f-tipo" class="{{ Presets::get('field.label') }}">
                Tipo <span class="text-ember-400">*</span>
            </label>
            <select
                id="f-tipo"
                name="tipo"
                required
                class="{{ Presets::get('field.control') }}"
            >
                <option value="">Seleccionar tipo…</option>
                @foreach ($materialKindOptions as $optKey => $optLabel)
                    <option value="{{ $optKey }}" @selected((string) $tipoValue === (string) $optKey)>{{ $optLabel }}</option>
                @endforeach
            </select>
            @error('tipo')
                <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5 min-w-0">
            <label for="f-familia_carga" class="{{ Presets::get('field.label') }}">Grupo de carga</label>

            <div x-show="!addingGroup">
                <select
                    id="f-familia_carga"
                    name="familia_carga"
                    class="{{ Presets::get('field.control') }}"
                >
                    <option value="">Seleccionar grupo…</option>
                    @foreach ($materialLoadFamilyOptions as $optKey => $optLabel)
                        <option value="{{ $optKey }}" @selected((string) $familiaValue === (string) $optKey)>{{ $optLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div x-show="addingGroup" x-cloak>
                <input
                    type="text"
                    name="nuevo_grupo_carga"
                    value="{{ $nuevoGrupo }}"
                    maxlength="60"
                    placeholder="Ingresa el nombre del nuevo grupo"
                    autocomplete="off"
                    class="{{ Presets::get('field.control') }}"
                >
            </div>

            <div class="pt-1">
                <button
                    type="button"
                    @click="addingGroup = !addingGroup"
                    class="inline-flex min-h-8 w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-ember-400/35 bg-ember-500/12 px-3 text-xs font-semibold text-ember-200 transition hover:bg-ember-500/22"
                >
                    <x-ui.icon name="action.add" size="sm" x-show="!addingGroup" />
                    <x-ui.icon name="action.close" size="sm" x-show="addingGroup" x-cloak />
                    <span x-text="addingGroup ? 'Usar grupo existente' : 'Nuevo grupo de carga'"></span>
                </button>
            </div>
        </div>
    </div>

    <div class="space-y-1.5">
        <label for="f-descripcion" class="{{ Presets::get('field.label') }}">Descripción / Norma</label>
        <textarea
            id="f-descripcion"
            name="descripcion"
            rows="2"
            placeholder="Agrega una descripción o norma técnica del material"
            class="{{ Presets::get('field.control') }} resize-none"
        >{{ old('descripcion', $editing->descripcion) }}</textarea>
        @error('descripcion')
            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div
        class="space-y-2"
        x-data="{
            dragging: false,
            fileName: '',
            fileSize: '',
            pick(files) {
                if (!files || !files.length) return;
                const f = files[0];
                this.fileName = f.name;
                this.fileSize = f.size >= 1048576
                    ? (f.size / 1048576).toFixed(1) + ' MB'
                    : Math.max(1, Math.round(f.size / 1024)) + ' KB';
            },
            clear() {
                this.fileName = '';
                this.fileSize = '';
                if (this.$refs.pdfInput) this.$refs.pdfInput.value = '';
            }
        }"
    >
        <div class="flex items-center justify-between gap-2">
            <label for="ficha_tecnica_pdf" class="{{ Presets::get('field.label') }}">
                Ficha técnica (PDF · opcional)
            </label>
            @if ($editingMaterialPdf)
                <x-ui.btn
                    size="sm"
                    variant="secondary"
                    icon="action.view"
                    :href="route('attachments.preview', $editingMaterialPdf)"
                    target="_blank"
                    class="min-h-7 px-2.5 text-xs shrink-0"
                >
                    Ver PDF actual
                </x-ui.btn>
            @endif
        </div>

        @if ($editingMaterialPdf)
            <div class="flex items-center justify-between gap-2 rounded-lg border border-emerald-500/25 bg-emerald-500/8 px-3 py-2 text-xs">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="rounded bg-emerald-500/20 px-1.5 py-0.5 text-[10px] font-bold uppercase text-emerald-300 shrink-0">PDF</span>
                    <span class="truncate text-slate-200 font-medium">{{ $editingMaterialPdf->nombre_original }}</span>
                </div>
                <span class="text-[11px] text-emerald-300 shrink-0">Actual</span>
            </div>
        @endif

        <div
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="dragging = false; $refs.pdfInput.files = $event.dataTransfer.files; pick($event.dataTransfer.files)"
            @click="$refs.pdfInput.click()"
            :class="dragging ? 'border-ember-400 bg-ember-500/12' : 'border-white/15 bg-ink-950/45 hover:border-ember-400/50 hover:bg-ember-500/6'"
            class="group relative cursor-pointer rounded-xl border border-dashed px-4 py-4 text-center transition"
        >
            <input
                x-ref="pdfInput"
                id="ficha_tecnica_pdf"
                type="file"
                name="ficha_tecnica_pdf"
                accept=".pdf,application/pdf"
                class="sr-only"
                @change="pick($event.target.files)"
            >

            <template x-if="!fileName">
                <div class="flex flex-col items-center gap-1.5">
                    <span class="flex size-9 items-center justify-center rounded-xl border border-ember-400/35 bg-ember-500/15 text-ember-300 transition group-hover:scale-105">
                        <x-ui.icon name="action.upload_file" size="md" />
                    </span>
                    <p class="text-xs font-medium text-slate-200">
                        Arrastra tu PDF aquí o <span class="text-ember-400 underline underline-offset-2">haz clic para explorar</span>
                    </p>
                    <p class="text-[11px] text-slate-400">
                        {{ $editingMaterialPdf ? 'Subir un nuevo PDF reemplazará la ficha actual · Máx. 20 MB' : 'Formato PDF · Máx. 20 MB' }}
                    </p>
                </div>
            </template>

            <template x-if="fileName">
                <div class="flex items-center justify-between gap-2 text-left" @click.stop>
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="flex size-8 items-center justify-center rounded-lg border border-ember-400/35 bg-ember-500/15 text-ember-300 shrink-0">
                            <x-ui.icon name="action.download_pdf" size="sm" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-slate-100" x-text="fileName"></p>
                            <p class="text-[11px] text-slate-400" x-text="fileSize"></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="$refs.pdfInput.click()"
                            class="rounded-lg border border-white/15 bg-white/5 px-2.5 py-1 text-xs font-medium text-slate-200 hover:bg-white/10 cursor-pointer"
                        >
                            Cambiar
                        </button>
                        <button
                            type="button"
                            @click="clear()"
                            class="rounded-lg border border-rose-400/30 bg-rose-500/10 px-2.5 py-1 text-xs font-medium text-rose-200 hover:bg-rose-500/20 cursor-pointer"
                        >
                            Quitar
                        </button>
                    </div>
                </div>
            </template>
        </div>

        @error('ficha_tecnica_pdf')
            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
        @enderror
    </div>
</div>
