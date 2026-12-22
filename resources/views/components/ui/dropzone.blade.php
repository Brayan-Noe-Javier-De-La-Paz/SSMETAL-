@props([
    'name',
    'label',
    'wireModel',
    'file' => null,
    'accept' => '.pdf,.dwg,.jpg,.jpeg,.png,.webp',
    'hint' => null,
    'required' => false,
    'clearAction' => null,
    'multiple' => false,
    'compact' => false,
])
@php
    use App\Support\Ui\Presets;
    use Illuminate\Support\Facades\URL;
    use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

    $id = $attributes->get('id', 'dz-' . str_replace('.', '-', $name));
    $fileList = $multiple && is_array($file)
        ? array_values(array_filter($file, static fn ($f): bool => $f instanceof \Illuminate\Http\UploadedFile))
        : [];
    $hasMultipleFiles = $multiple && $fileList !== [];
    $hasFile = ! $multiple && $file instanceof \Illuminate\Http\UploadedFile;
    $ext = $hasFile
        ? strtolower((string) (pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension()))
        : '';
    $isImage = $hasFile && in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    $canOpenInBrowser = $hasFile && in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true);

    $viewUrl = null;
    if ($canOpenInBrowser && $file instanceof TemporaryUploadedFile) {
        try {
            $viewUrl = URL::temporarySignedRoute(
                'attachments.preview-temp',
                now()->addMinutes(30),
                ['filename' => $file->getFilename()],
            );
        } catch (\Throwable) {
            $viewUrl = null;
        }
    }
    $previewUrl = $isImage ? $viewUrl : null;

    $bytes = 0;
    if ($hasFile) {
        try {
            $bytes = (int) ($file->getSize() ?? 0);
        } catch (\Throwable) {
            $bytes = 0;
        }
    }
    $sizeLabel = $bytes >= 1_048_576
        ? number_format($bytes / 1_048_576, 1) . ' MB'
        : max(1, (int) round($bytes / 1024)) . ' KB';

    $normalizedAccept = collect(explode(',', $accept))
        ->map(fn (string $item): string => trim($item))
        ->filter()
        ->flatMap(fn (string $item): array => str_starts_with($item, '.') ? [strtolower($item), strtoupper($item)] : [$item])
        ->unique()
        ->implode(',');
@endphp

<div
    x-data="{ dragging: false, uploading: false, progress: 0, uploadError: false, replaceIndex: null }"
    x-on:livewire-upload-start="uploading = true; uploadError = false; progress = 0"
    x-on:livewire-upload-finish="uploading = false; progress = 100"
    x-on:livewire-upload-cancel="uploading = false; progress = 0"
    x-on:livewire-upload-error="uploading = false; uploadError = true; progress = 0"
    x-on:livewire-upload-progress="progress = $event.detail.progress"
    class="min-w-0 space-y-1.5"
>
    <label for="{{ $id }}" class="{{ Presets::get('field.label') }}">
        {{ $label }}@if ($required)
            <span class="text-ember-400" aria-hidden="true"> *</span>
        @endif
    </label>

    <input
        id="{{ $id }}"
        x-ref="fileInput"
        type="file"
        wire:model="{{ $wireModel }}"
        accept="{{ $normalizedAccept }}"
        @if ($multiple) multiple @endif
        class="sr-only"
    />

    @if ($multiple)
        <input
            x-ref="replaceInput"
            type="file"
            accept="{{ $normalizedAccept }}"
            class="sr-only"
            x-on:change="
                const selectedFile = $event.target.files?.[0];
                if (!selectedFile || replaceIndex === null) return;
                const targetIndex = replaceIndex;
                uploading = true;
                uploadError = false;
                progress = 0;
                $wire.upload(
                    '{{ $wireModel }}.' + targetIndex,
                    selectedFile,
                    () => { uploading = false; progress = 100; replaceIndex = null; },
                    () => { uploading = false; uploadError = true; progress = 0; replaceIndex = null; },
                    (event) => { progress = event.detail.progress; }
                );
            "
        />
    @endif

    @if ($hasMultipleFiles)
        <div class="rounded-xl border border-ember-500/40 bg-white/5 p-3 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-semibold text-ember-300">{{ count($fileList) }} {{ count($fileList) === 1 ? 'archivo seleccionado' : 'archivos seleccionados' }}</span>
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    <x-ui.btn size="sm" variant="ghost" icon="action.upload_file" x-on:click="uploadError = false; $refs.fileInput.value = ''; $refs.fileInput.click()" class="min-h-8 px-2.5 text-xs border-info/40 bg-info/12 text-info hover:bg-info/22">
                        Reemplazar todos
                    </x-ui.btn>
                    @if ($clearAction)
                        <x-ui.btn size="sm" variant="danger" icon="action.delete" wire:click="{{ $clearAction }}" class="min-h-8 px-2.5 text-xs">
                            Vaciar carga
                        </x-ui.btn>
                    @endif
                </div>
            </div>
            @if ($compact)
                <div class="flex flex-wrap items-center justify-center gap-1.5 text-[11px] text-slate-300 border-t border-white/10 pt-2">
                    <span class="font-medium text-slate-400 mr-0.5">Nomenclatura:</span>
                    <span class="inline-flex items-center gap-1 rounded-full border border-ember-500/40 bg-ember-500/12 px-2 py-0.5 text-ember-400">
                        <x-ui.icon name="action.view" size="sm" />
                        <strong>V</strong> = Ver
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full border border-info/40 bg-info/12 px-2 py-0.5 text-info">
                        <x-ui.icon name="action.upload_file" size="sm" />
                        <strong>R</strong> = Reemplazar
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full border border-bad/40 bg-bad/12 px-2 py-0.5 text-bad">
                        <x-ui.icon name="action.delete" size="sm" />
                        <strong>E</strong> = Eliminar
                    </span>
                </div>
            @endif
            <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                @foreach ($fileList as $idx => $itemFile)
                    @php
                        $itemExt = strtolower((string) (pathinfo($itemFile->getClientOriginalName(), PATHINFO_EXTENSION) ?: $itemFile->getClientOriginalExtension()));
                        $itemCanPreview = in_array($itemExt, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true);
                        $itemTempName = $itemFile instanceof TemporaryUploadedFile ? $itemFile->getFilename() : null;
                        $itemViewUrl = null;
                        if ($itemCanPreview && $itemTempName) {
                            try {
                                $itemViewUrl = URL::temporarySignedRoute(
                                    'attachments.preview-temp',
                                    now()->addMinutes(30),
                                    ['filename' => $itemTempName],
                                );
                            } catch (\Throwable) {
                                $itemViewUrl = null;
                            }
                        }
                    @endphp
                    <div wire:key="{{ $id }}-f-{{ $idx }}-{{ $itemTempName ?? $itemFile->getClientOriginalName() }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-white/10 bg-ink-950/50 px-2.5 py-1.5 text-xs">
                        <div class="flex items-center gap-2 min-w-0 flex-1">
                            <x-ui.badge variant="info">{{ strtoupper($itemExt ?: 'DOC') }}</x-ui.badge>
                            <span class="text-slate-100 truncate" title="{{ $itemFile->getClientOriginalName() }}">{{ $itemFile->getClientOriginalName() }}</span>
                            <span class="text-meta num shrink-0">{{ number_format(((int) ($itemFile->getSize() ?? 0)) / 1024, 0) }} KB</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1 shrink-0">
                            @if ($itemViewUrl)
                                <x-ui.btn
                                    size="sm"
                                    variant="secondary"
                                    icon="action.view"
                                    :href="$itemViewUrl"
                                    target="_blank"
                                    title="Ver"
                                    aria-label="Ver"
                                    class="{{ $compact ? 'min-h-7 px-2 text-xs' : 'min-h-7 px-2.5 text-xs' }}"
                                >
                                    {{ $compact ? 'V' : 'Ver' }}
                                </x-ui.btn>
                            @endif
                            <x-ui.btn
                                size="sm"
                                variant="ghost"
                                icon="action.upload_file"
                                title="Reemplazar"
                                aria-label="Reemplazar"
                                x-on:click="uploadError = false; replaceIndex = {{ $idx }}; $refs.replaceInput.value = ''; $refs.replaceInput.click()"
                                class="{{ $compact ? 'min-h-7 px-2 text-xs' : 'min-h-7 px-2.5 text-xs' }} border-info/40 bg-info/12 text-info hover:bg-info/22"
                            >
                                {{ $compact ? 'R' : 'Reemplazar' }}
                            </x-ui.btn>
                            @if ($itemTempName)
                                <x-ui.btn
                                    size="sm"
                                    variant="danger"
                                    icon="action.delete"
                                    title="Eliminar"
                                    aria-label="Eliminar"
                                    x-on:click="uploadError = false; $wire.removeUpload('{{ $wireModel }}', @js($itemTempName))"
                                    class="{{ $compact ? 'min-h-7 px-2 text-xs' : 'min-h-7 px-2.5 text-xs' }}"
                                >
                                    {{ $compact ? 'E' : 'Eliminar' }}
                                </x-ui.btn>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($hasFile)
        <div class="rounded-xl border border-ember-500/40 bg-white/5 p-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                @if ($previewUrl)
                    <img src="{{ $previewUrl }}" alt="Vista previa" class="h-12 w-12 rounded-lg object-cover border border-white/15 shrink-0" />
                @else
                    <div class="h-12 w-12 rounded-lg border border-white/15 bg-white/5 flex items-center justify-center shrink-0">
                        <x-ui.icon name="field.attachment" size="md" class="text-ember-400" />
                    </div>
                @endif
                <div class="min-w-0">
                    <div class="text-sm font-medium text-slate-100 truncate">{{ $file->getClientOriginalName() }}</div>
                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                        <x-ui.badge variant="info">{{ strtoupper($ext ?: 'ARCHIVO') }}</x-ui.badge>
                        <span class="text-meta num">{{ $sizeLabel }}</span>
                        @if ($ext === 'dwg')
                            <x-ui.badge variant="neutral">CAD · DWG</x-ui.badge>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if ($viewUrl)
                    <x-ui.btn size="sm" variant="secondary" icon="action.view" :href="$viewUrl" target="_blank">
                        Ver
                    </x-ui.btn>
                @endif
                <x-ui.btn size="sm" variant="ghost" x-on:click="uploadError = false; $refs.fileInput.value = ''; $refs.fileInput.click()">
                    Cambiar
                </x-ui.btn>
                @if ($clearAction)
                    <x-ui.btn size="sm" variant="danger" wire:click="{{ $clearAction }}">
                        Quitar
                    </x-ui.btn>
                @endif
            </div>
        </div>
    @else
        <div
            role="button"
            tabindex="0"
            x-on:click="uploadError = false; $refs.fileInput.value = ''; $refs.fileInput.click()"
            x-on:keydown.enter.prevent="uploadError = false; $refs.fileInput.value = ''; $refs.fileInput.click()"
            x-on:keydown.space.prevent="uploadError = false; $refs.fileInput.value = ''; $refs.fileInput.click()"
            x-on:dragover.prevent="dragging = true"
            x-on:dragleave.prevent="dragging = false"
            x-on:drop.prevent="
                dragging = false;
                uploadError = false;
                if ($event.dataTransfer?.files?.length) {
                    $refs.fileInput.files = $event.dataTransfer.files;
                    $refs.fileInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            "
            :class="dragging ? 'border-ember-500 bg-ember-500/15' : 'border-white/15 bg-white/3 hover:border-ember-500/45 hover:bg-white/5'"
            class="rounded-xl border border-dashed p-4 text-center cursor-pointer transition select-none"
        >
            <div class="flex flex-col items-center gap-2">
                <span class="h-12 w-12 rounded-xl border border-ember-500/30 bg-ember-500/12 flex items-center justify-center text-ember-400">
                    <x-ui.icon name="action.upload_file" size="xl" />
                </span>
                <div class="text-sm font-medium text-slate-200">
                    Arrastra tu archivo aquí o <span class="text-ember-400 underline underline-offset-2">haz clic para explorar</span>
                </div>
                <div class="text-meta">
                    {{ $hint ?? 'Formatos permitidos: ' . strtoupper(str_replace('.', '', str_replace(',', ', ', $accept))) }}
                </div>
            </div>
        </div>
    @endif

    <div x-show="uploading" x-cloak class="space-y-1">
        <div class="flex items-center justify-between text-xs text-ember-400">
            <span>Subiendo archivo…</span>
            <span class="num" x-text="progress + '%'"></span>
        </div>
        <div class="h-1.5 rounded-full bg-white/10 overflow-hidden">
            <div class="h-full bg-ember-500 transition-[width] duration-150" :style="'width: ' + progress + '%'"></div>
        </div>
    </div>

    <p x-show="uploadError" x-cloak class="{{ Presets::get('field.error') }}" role="alert">
        No se pudo subir el archivo. Verifica que pese máximo 20 MB y sea de un formato permitido.
    </p>

    @if (isset($errors) && $errors->has($name))
        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $errors->first($name) }}</p>
    @endif
</div>
