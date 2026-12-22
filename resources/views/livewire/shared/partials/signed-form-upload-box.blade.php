@php
    use App\Support\Ui\Presets;
@endphp

<div
    id="signed-upload-box"
    class="rounded-xl border {{ $form?->isSigned() ? 'border-ok/40 bg-ok/8' : 'border-ember-500/40 bg-ember-500/8' }} p-3.5 space-y-3"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="space-y-0.5 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-label {{ $form?->isSigned() ? 'text-ok' : 'text-ember-300' }}">
                    {{ $form?->isSigned() ? 'Formato firmado y cerrado · ' . $formCode : 'Paso obligatorio · Descarga, firma y sube ' . $formCode }}
                </span>
                @if ($form)
                    <x-ui.badge group="validation_form_status" :value="$form->estatus" />
                @else
                    <x-ui.badge variant="neutral">Sin guardar</x-ui.badge>
                @endif
            </div>
            <p class="text-xs text-slate-300">
                @if ($form?->isSigned())
                    Este formato ya fue firmado y cargado; queda en solo lectura y no admite correcciones.
                @else
                    1) Guarda el formato, 2) descarga el PDF oficial con espacio de firmas, 3) sube el archivo ya firmado para habilitar el siguiente proceso.
                @endif
            </p>
        </div>

        @if ($form)
            <a
                href="{{ route('exports.pdf.validation-form', $form) }}"
                target="_blank"
                rel="noopener"
                class="{{ Presets::cls('btn.base') }} {{ Presets::get('btn.secondary') }} min-h-11 floor:min-h-12 px-3.5 text-sm"
            >
                <x-ui.icon name="action.download" size="sm" />
                <span>Descargar PDF {{ $form->displayFolio() }}</span>
            </a>
        @endif
    </div>

    @if ($form?->signedAttachment)
        <div class="space-y-1.5">
            <div class="text-xs font-medium text-ok">Formato firmado registrado:</div>
            <x-ui.attachment-row :attachment="$form->signedAttachment" />
        </div>
    @endif

    @php
        $allowSignedUpload = $form && (! $form->isSigned() || ! empty($canReplaceSigned));
    @endphp
    @if ($allowSignedUpload)
        <div class="pt-2 border-t border-white/10 space-y-2.5">
            <x-ui.dropzone
                name="signedFile"
                :id="'dz-signed-' . $form->id"
                :label="$form->isSigned() ? 'Reemplazar formato ' . $formCode . ' firmado — Master (.pdf, .jpg, .png)' : 'Subir formato ' . $formCode . ' firmado (.pdf, .jpg, .png)'"
                wire-model="signedFile"
                :file="$signedFile"
                accept=".pdf,.jpg,.jpeg,.png,.webp"
                :compact="true"
                :required="! $form->isSigned()"
                clear-action="$set('signedFile', null)"
            />
            @error('signedFile')
                <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
            @enderror
            <div class="flex flex-wrap items-center justify-between gap-2">
                <input
                    type="text"
                    wire:model.blur="signedNotes"
                    placeholder="Nota del documento firmado (opcional)…"
                    class="{{ Presets::cls('field.control') }} text-xs flex-1 min-w-44"
                />
                <x-ui.btn
                    variant="primary"
                    icon="action.upload_file"
                    wire:click="uploadSigned"
                    wire:target="uploadSigned"
                    wire:loading.attr="disabled"
                    :disabled="! $signedFile"
                >
                    {{ $form->isSigned() ? 'Reemplazar firmado (Master)' : 'Subir formato firmado' }}
                </x-ui.btn>
            </div>
        </div>
    @elseif (! $form)
        <div class="rounded-lg border border-white/10 bg-ink-950/50 px-3 py-2 text-xs text-slate-400">
            Guarda primero los datos del formato para generar el folio, habilitar la descarga del PDF y subir el documento firmado.
        </div>
    @endif
</div>

