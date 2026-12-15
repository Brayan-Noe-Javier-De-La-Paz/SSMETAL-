@php
    use App\Support\Ui\Presets;
@endphp

<x-ui.card variant="flat" class="space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="min-w-0">
            <div class="text-section text-ember-400">Carga masiva por Excel (.xlsx)</div>
            <p class="text-meta">
                Descarga la plantilla oficial de {{ strtolower($title) }}, llena las columnas y súbela para registrar o actualizar el catálogo de golpe.
            </p>
        </div>
        <x-ui.btn
            size="sm"
            variant="secondary"
            icon="action.download_excel"
            :href="route('catalogs.template', $catalog)"
        >
            Descargar plantilla Excel
        </x-ui.btn>
    </div>

    <form
        method="post"
        enctype="multipart/form-data"
        action="{{ route('catalogs.import', $catalog) }}"
        class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-2 border-t border-white/10"
    >
        @csrf
        <div class="flex-1 min-w-0">
            <label for="f-import-xlsx" class="sr-only">Seleccionar archivo Excel (.xlsx)</label>
            <input
                id="f-import-xlsx"
                type="file"
                name="archivo_excel"
                accept=".xlsx"
                required
                class="{{ Presets::get('field.control') }} py-2 text-sm file:mr-3 file:rounded-lg file:border file:border-ember-500/35 file:bg-ember-500/15 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-ember-300 hover:file:bg-ember-500/25 cursor-pointer"
            />
        </div>
        <x-ui.btn type="submit" size="sm" variant="primary" icon="action.upload_file">
            Importar Excel
        </x-ui.btn>
    </form>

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
</x-ui.card>

