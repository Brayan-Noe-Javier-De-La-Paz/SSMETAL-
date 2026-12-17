@php
    use App\Support\Ui\Presets;

    $openByDefault = $errors->has('archivo_excel') || session()->has('import_errors');

    $expectedColumns = match ($catalog) {
        'clientes' => ['nombre *', 'razon_social', 'rfc', 'regimen_fiscal', 'uso_cfdi', 'contacto', 'correo', 'telefono'],
        'materiales' => ['nombre *', 'tipo * (fundicion/modelo)', 'grupo_carga', 'descripcion'],
        'productos' => ['codigo_interno *', 'nombre *', 'material *', 'peso_unitario_kg *', 'codigo_cliente', 'requiere_maquinado'],
        default => [],
    };
@endphp

<div
    x-data="{
        open: {{ $openByDefault ? 'true' : 'false' }},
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
            if (this.$refs.xlsxInput) this.$refs.xlsxInput.value = '';
        }
    }"
    @open-excel-import.window="open = true"
    @keydown.escape.window="open = false"
>
    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            x-transition.opacity.duration.150ms
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm"
            @click.self="open = false"
        >
            <div class="glass-modal relative w-full max-w-2xl overflow-hidden rounded-2xl border border-white/12 shadow-2xl">
                {{-- Franja superior decorativa --}}
                <div class="h-1 w-full bg-gradient-to-r from-ember-500 via-amber-400 to-ember-600"></div>

                <div class="p-6 space-y-5">
                    {{-- Encabezado --}}
                    <div class="flex items-start gap-3.5">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-ember-400/35 bg-ember-500/15 text-ember-300 shadow-inner">
                            <x-ui.icon name="action.download_excel" size="md" />
                        </span>
                        <div class="min-w-0 space-y-0.5">
                            <div class="text-[11px] font-bold uppercase tracking-widest text-ember-400">
                                Carga masiva por Excel
                            </div>
                            <h2 class="text-lg font-bold text-slate-50 leading-tight">
                                Importar {{ strtolower($title) }} (.xlsx)
                            </h2>
                            <p class="text-xs text-slate-400">
                                Registra nuevos elementos o actualiza los existentes en segundos siguiendo estos dos pasos.
                            </p>
                        </div>
                    </div>

                    {{-- Paso 1 --}}
                    <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full border border-ember-400/40 bg-ember-500/20 text-xs font-bold text-ember-300">
                                    1
                                </span>
                                <h3 class="text-sm font-semibold text-slate-100">
                                    Descarga y llena la plantilla oficial
                                </h3>
                            </div>
                            <x-ui.btn
                                size="sm"
                                variant="secondary"
                                icon="action.download_excel"
                                :href="route('catalogs.template', $catalog)"
                                class="shrink-0"
                            >
                                Descargar plantilla
                            </x-ui.btn>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px] text-slate-300">
                            <div class="rounded-lg border border-white/8 bg-ink-950/45 px-3 py-2">
                                <div class="font-semibold text-slate-100">2 hojas incluidas</div>
                                <p class="text-slate-400 mt-0.5">Hoja <span class="text-slate-200">Datos</span> lista para llenar y hoja <span class="text-slate-200">Instrucciones</span>.</p>
                            </div>
                            <div class="rounded-lg border border-white/8 bg-ink-950/45 px-3 py-2">
                                <div class="font-semibold text-slate-100">Encabezados fijos</div>
                                <p class="text-slate-400 mt-0.5">No renombres ni borres la fila 1 de la tabla.</p>
                            </div>
                            <div class="rounded-lg border border-white/8 bg-ink-950/45 px-3 py-2">
                                <div class="font-semibold text-slate-100">Actualización inteligente</div>
                                <p class="text-slate-400 mt-0.5">Si el nombre o código ya existe, se actualiza sin duplicar.</p>
                            </div>
                        </div>

                        @if ($expectedColumns !== [])
                            <div class="pt-1 flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 mr-1">Columnas:</span>
                                @foreach ($expectedColumns as $col)
                                    <span class="rounded-md border border-white/10 bg-ink-950/65 px-2 py-0.5 font-mono text-[11px] text-slate-200">
                                        {{ $col }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Paso 2 --}}
                    <form
                        method="post"
                        enctype="multipart/form-data"
                        action="{{ route('catalogs.import', $catalog) }}"
                        class="space-y-4"
                    >
                        @csrf
                        <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full border border-ember-400/40 bg-ember-500/20 text-xs font-bold text-ember-300">
                                        2
                                    </span>
                                    <h3 class="text-sm font-semibold text-slate-100">
                                        Sube tu archivo Excel completado
                                    </h3>
                                </div>
                                <span x-show="fileName" x-cloak class="rounded-full border border-emerald-400/35 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">
                                    Listo para importar
                                </span>
                            </div>

                            <div
                                @dragover.prevent="dragging = true"
                                @dragleave.prevent="dragging = false"
                                @drop.prevent="dragging = false; $refs.xlsxInput.files = $event.dataTransfer.files; pick($event.dataTransfer.files)"
                                @click="$refs.xlsxInput.click()"
                                :class="fileName
                                    ? 'border-emerald-400/40 bg-emerald-500/6'
                                    : (dragging ? 'border-ember-400 bg-ember-500/12' : 'border-white/15 bg-ink-950/50 hover:border-ember-400/50 hover:bg-ember-500/6')"
                                class="group cursor-pointer rounded-xl border border-dashed px-4 py-5 text-center transition"
                            >
                                <input
                                    x-ref="xlsxInput"
                                    id="f-import-xlsx"
                                    type="file"
                                    name="archivo_excel"
                                    accept=".xlsx"
                                    required
                                    class="sr-only"
                                    @change="pick($event.target.files)"
                                >

                                <template x-if="!fileName">
                                    <div class="flex flex-col items-center gap-1.5">
                                        <span class="flex size-10 items-center justify-center rounded-xl border border-ember-400/35 bg-ember-500/15 text-ember-300 transition group-hover:scale-105">
                                            <x-ui.icon name="action.upload_file" size="md" />
                                        </span>
                                        <p class="text-xs font-medium text-slate-200">
                                            Arrastra tu archivo .xlsx aquí o <span class="text-ember-400 underline underline-offset-2">haz clic para explorar</span>
                                        </p>
                                        <p class="text-[11px] text-slate-400">Formato permitido: Excel (.xlsx)</p>
                                    </div>
                                </template>

                                <template x-if="fileName">
                                    <div class="flex items-center justify-between gap-3 text-left" @click.stop>
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="flex size-10 items-center justify-center rounded-xl border border-emerald-400/35 bg-emerald-500/15 text-emerald-300 shrink-0">
                                                <x-ui.icon name="action.download_excel" size="md" />
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-100" x-text="fileName"></p>
                                                <p class="text-xs text-slate-400" x-text="fileSize + ' · Archivo Excel (.xlsx)'"></p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button
                                                type="button"
                                                @click="$refs.xlsxInput.click()"
                                                class="rounded-lg border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:bg-white/10 transition cursor-pointer"
                                            >
                                                Cambiar
                                            </button>
                                            <button
                                                type="button"
                                                @click="clear()"
                                                class="rounded-lg border border-rose-400/30 bg-rose-500/10 px-3 py-1.5 text-xs font-semibold text-rose-200 hover:bg-rose-500/20 transition cursor-pointer"
                                            >
                                                Quitar
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            @error('archivo_excel')
                                <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                            @enderror

                            @if (session('import_errors'))
                                <x-ui.alert variant="warn" title="Algunas filas del archivo se omitieron">
                                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                                        @foreach (session('import_errors') as $importErr)
                                            <li>{{ $importErr }}</li>
                                        @endforeach
                                    </ul>
                                </x-ui.alert>
                            @endif
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-1">
                            <x-ui.btn type="button" variant="ghost" @click="open = false">
                                Cancelar
                            </x-ui.btn>
                            <x-ui.btn type="submit" variant="primary" icon="action.upload_file">
                                Importar Excel
                            </x-ui.btn>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
