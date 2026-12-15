@php
    use App\Support\Ui\Presets;

    $isMaster = auth()->user()?->isMaster() ?? false;
@endphp

<x-ui.card variant="flat" class="space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="min-w-0">
            <div class="text-section text-ember-400">Ficha técnica de material (.md · F-CCL-EST)</div>
            <p class="text-meta">
                Sube una ficha en formato Markdown para dar de alta un material completo o proponer una nueva versión con historial. Solo <strong>Master</strong> puede autorizar versiones vigentes.
            </p>
        </div>
        @if ($isMaster)
            <x-ui.badge variant="ember">Autorización Master activa</x-ui.badge>
        @endif
    </div>

    <form
        method="post"
        enctype="multipart/form-data"
        action="{{ route('catalogs.materials.import-spec') }}"
        class="grid gap-2.5 md:grid-cols-12 items-end pt-2 border-t border-white/10"
    >
        @csrf
        <div class="md:col-span-5 min-w-0">
            <label for="f-material-spec-md" class="{{ Presets::get('field.label') }}">Archivo de ficha técnica (.md)</label>
            <input
                id="f-material-spec-md"
                type="file"
                name="archivo_ficha"
                accept=".md,.txt"
                required
                class="{{ Presets::get('field.control') }} py-2 text-sm file:mr-3 file:rounded-lg file:border file:border-ember-500/35 file:bg-ember-500/15 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-ember-300 hover:file:bg-ember-500/25 cursor-pointer"
            />
        </div>
        <div class="md:col-span-4 min-w-0">
            <x-ui.field
                name="motivo_cambio"
                label="Motivo de alta o cambio (opcional)"
                maxlength="500"
                placeholder="Ej. Ajuste de %C / %Si autorizado por Producción"
                autocomplete="off"
            />
        </div>
        <div class="md:col-span-3 flex justify-end">
            <x-ui.btn type="submit" size="sm" variant="primary" icon="action.upload_file" class="w-full md:w-auto">
                {{ $isMaster ? 'Cargar y autorizar' : 'Subir ficha (.md)' }}
            </x-ui.btn>
        </div>
    </form>

    @error('archivo_ficha')
        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
    @enderror

    @if (($pendingMaterialSpecs ?? collect())->isNotEmpty())
        <div class="rounded-xl border border-warn/40 bg-warn/10 p-3 space-y-2">
            <div class="text-xs font-semibold text-warn">
                Versiones pendientes de autorización por Master ({{ $pendingMaterialSpecs->count() }})
            </div>
            <div class="space-y-1.5">
                @foreach ($pendingMaterialSpecs as $pendingSpec)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-white/10 bg-ink-950/60 px-3 py-2 text-xs">
                        <div class="min-w-0">
                            <strong class="text-slate-100">{{ $pendingSpec->material?->nombre ?? 'Material' }}</strong>
                            <span class="text-slate-300">· v{{ $pendingSpec->numero_version }} ({{ $pendingSpec->norma ?? 'Sin norma' }})</span>
                            @if ($pendingSpec->motivo_cambio)
                                <span class="text-meta block truncate">{{ $pendingSpec->motivo_cambio }}</span>
                            @endif
                        </div>
                        @if ($isMaster)
                            <form method="post" action="{{ route('catalogs.materials.authorize-spec', $pendingSpec) }}">
                                @csrf
                                <x-ui.btn type="submit" size="sm" variant="secondary" icon="state.approved">
                                    Autorizar versión
                                </x-ui.btn>
                            </form>
                        @else
                            <x-ui.badge variant="warn">Esperando Master</x-ui.badge>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-ui.card>

