@php
    use App\Services\Quality\QualityGateService;
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $order = $row['order'];
    $step = $row['step'];
    $readyForEng = $row['readyForEng'];
    $engValidated = $row['engValidated'];
    $qualityReleased = $row['qualityReleased'];
    $hasOpenCar = $row['hasOpenCar'];
    $hasModelDrawing = $row['hasModelDrawing'];
    $hasTechnicalDrawing = $row['hasTechnicalDrawing'];
    $attachments = $row['attachments'];
    $previousAttachments = $row['previousAttachments'] ?? collect();
    $cycleNumber = (int) ($row['cycleNumber'] ?? 1);
    $ingRdmForm = $row['ingRdmForm'] ?? null;
    $hasSignedIngRdm = (bool) ($row['hasSignedIngRdm'] ?? false);
    $isUploadingHere = $uploadOrderId === $order->id;
    $isModelOnly = $order->isModelOnlyRoute();
    $requiresModelDrawing = $order->requiresDoubleModelRelease();
    $missingRequiredDrawing = $isModelOnly ? ! $hasModelDrawing : ! $hasTechnicalDrawing;

    $accent = match (true) {
        $hasOpenCar => 'row-accent-bad',
        $readyForEng => 'row-accent-ember',
        $engValidated => 'row-accent-ok',
        default => 'row-accent-warn',
    };
@endphp

<x-ui.card wire:key="engval-{{ $order->id }}" variant="solid" class="space-y-3.5 {{ $accent }}">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <a
                href="{{ route('orders.progress', $order) }}"
                title="Ver progreso del pedido"
                class="text-body font-bold text-slate-50 hover:text-ember-400 num text-left transition-colors"
            >
                {{ $order->codigo }}
            </a>
            <div class="text-meta truncate">
                {{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }} · {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
            </div>
            <div class="text-sm text-slate-200 truncate">
                {{ $order->product?->nombre ?? Format::EMPTY }}
                @if ($order->material?->nombre)
                    · {{ $order->material->nombre }}
                @endif
            </div>
        </div>

        <div class="flex flex-col items-end gap-1 shrink-0">
            @if ($qualityReleased)
                <x-ui.badge variant="ok" icon="state.approved">2ª Validación Calidad lista</x-ui.badge>
            @elseif ($engValidated)
                <x-ui.badge variant="info" icon="state.approved">Enviado a 2ª validación Calidad</x-ui.badge>
            @elseif ($readyForEng)
                <x-ui.badge variant="ember" icon="nav.engineering_validation">En turno · 1ª Validación</x-ui.badge>
            @elseif ($hasOpenCar)
                <x-ui.badge variant="bad" icon="state.car">CAR / SCAR en corrección</x-ui.badge>
            @else
                <x-ui.badge variant="neutral">En Flujo de modelos</x-ui.badge>
            @endif

            <x-ui.badge :variant="$order->flujo_entrada === 'con_modelo' ? 'info' : 'warn'">
                {{ $order->flujo_entrada === 'con_modelo' ? 'Acreditación visual' : 'Modelo fabricado' }}
            </x-ui.badge>
            @if ($requiresModelDrawing)
                <x-ui.badge variant="ember">Proyecto nuevo · Exige Dibujo de modelo</x-ui.badge>
            @endif
        </div>
    </div>

    @if (filled($order->acreditacion_visual_notas))
        <div class="rounded-xl border border-info/25 bg-info/8 px-3 py-2 text-xs text-slate-200">
            <span class="font-semibold text-info">Nota de Flujo de modelos:</span> {{ $order->acreditacion_visual_notas }}
        </div>
    @elseif (filled($order->medidas_bosquejo))
        <div class="rounded-xl border border-info/25 bg-info/8 px-3 py-2 text-xs text-slate-200">
            <span class="font-semibold text-info">Medidas de referencia (Flujo de modelos):</span> {{ $order->medidas_bosquejo }}
        </div>
    @elseif (filled($order->observaciones))
        <div class="rounded-xl border border-info/25 bg-info/8 px-3 py-2 text-xs text-slate-200">
            <span class="font-semibold text-info">Nota de Nuevo pedido:</span> {{ $order->observaciones }}
        </div>
    @endif

    {{-- Documentos y carga de planos --}}
    @php
        $hasSelectedFiles = $isUploadingHere && ($replaceAttachmentId
            ? (bool) $archivo
            : (! empty($planosFiles) || ! empty($dibujosFiles) || (bool) $archivo));
    @endphp
    <div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="text-label">
                    {{ $cycleNumber > 1 ? "Carpeta · Ciclo #{$cycleNumber} ({$attachments->count()})" : "Documentos y planos ({$attachments->count()})" }}
                </span>
                @if ($cycleNumber > 1)
                    <x-ui.badge variant="ember">Ciclo #{{ $cycleNumber }}</x-ui.badge>
                @endif
            </div>
            @if ($canValidate && ($missingRequiredDrawing || $isUploadingHere) && ((! $engValidated && ! $qualityReleased) || $isUploadingHere) && ! ($isUploadingHere && $hasSelectedFiles))
                <x-ui.btn size="sm" variant="secondary" icon="action.upload_file" wire:click="selectForUpload({{ $order->id }}, '{{ $isModelOnly ? 'dibujo_modelo' : 'plano' }}')" class="min-h-9 px-3 text-xs">
                    {{ $isUploadingHere ? 'Cerrar carga' : ($isModelOnly ? 'Adjuntar dibujo de modelo' : 'Adjuntar plano / dibujo') }}
                </x-ui.btn>
            @endif
        </div>

        @if ($attachments->isNotEmpty())
            <div class="space-y-1.5 max-h-60 overflow-y-auto pr-1">
                @foreach ($attachments as $att)
                    @php
                        $isOwnCategory = in_array($att->categoria, \App\Livewire\Engineering\EngineeringModelValidation::OWN_ATTACHMENT_CATEGORIES, true);
                        $canReplaceAtt = $canValidate && ! $qualityReleased && $isOwnCategory;
                        $canDeleteAtt = $canValidate && ! $engValidated && ! $qualityReleased && $isOwnCategory;
                    @endphp
                    <x-ui.attachment-row
                        wire:key="engval-att-{{ $att->id }}"
                        :attachment="$att"
                        :can-replace="$canReplaceAtt"
                        :replace-action="'selectForReplace(' . $order->id . ', ' . $att->id . ')'"
                        :can-delete="$canDeleteAtt"
                        :delete-action="'deleteAttachment(' . $order->id . ', ' . $att->id . ')'"
                    />
                @endforeach
            </div>
        @else
            <p class="text-meta">Sin archivos adjuntos todavía.</p>
        @endif

        @if ($previousAttachments->isNotEmpty())
            <details class="pt-2 border-t border-white/10">
                <summary class="text-xs font-medium text-slate-400 hover:text-slate-200 cursor-pointer select-none">
                    Historial de ciclos anteriores ({{ $previousAttachments->count() }})
                </summary>
                <div class="mt-2 space-y-1.5 max-h-44 overflow-y-auto pr-1">
                    @foreach ($previousAttachments as $prevAtt)
                        <x-ui.attachment-row wire:key="engval-prev-att-{{ $prevAtt->id }}" :attachment="$prevAtt" />
                    @endforeach
                </div>
            </details>
        @endif

        @if ($isUploadingHere)
            @php
                $hasSelectedFiles = $replaceAttachmentId
                    ? (bool) $archivo
                    : (! empty($planosFiles) || ! empty($dibujosFiles) || (bool) $archivo);
            @endphp
            <div class="pt-3 border-t border-white/10 space-y-3">
                @if ($replaceAttachmentId)
                    <div class="rounded-lg border border-ember-500/35 bg-ember-500/10 px-3 py-1.5 text-xs text-ember-300">
                        Reemplazando documento existente (el archivo anterior se sustituye conservando trazabilidad en bitácora).
                    </div>
                    <x-ui.dropzone
                        name="archivo"
                        id="dz-engval-rep-{{ $order->id }}"
                        label="Archivo de reemplazo (.pdf, .dwg, .jpg, .png)"
                        wire-model="archivo"
                        :file="$archivo"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        :required="true"
                        clear-action="$set('archivo', null)"
                    />
                @elseif ($isModelOnly)
                    <x-ui.dropzone
                        name="dibujosFiles"
                        id="dz-engval-dib-{{ $order->id }}"
                        label="Dibujo(s) de modelo (.pdf, .dwg, .jpg, .png)"
                        wire-model="dibujosFiles"
                        :file="$dibujosFiles"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        hint="Puedes seleccionar uno o varios archivos de dibujo a la vez (máx. 20 MB c/u)."
                        :multiple="true"
                        :required="true"
                        clear-action="$set('dibujosFiles', [])"
                    />
                @else
                    <div class="grid gap-3 xl:grid-cols-2">
                        <x-ui.dropzone
                            name="planosFiles"
                            id="dz-engval-pla-{{ $order->id }}"
                            label="Plano(s) de pieza (.pdf, .dwg, .jpg, .png)"
                            wire-model="planosFiles"
                            :file="$planosFiles"
                            accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                            hint="Uno o varios planos de pieza (opcional si subes dibujo)."
                            :multiple="true"
                            :compact="true"
                            clear-action="$set('planosFiles', [])"
                        />
                        <x-ui.dropzone
                            name="dibujosFiles"
                            id="dz-engval-dib-{{ $order->id }}"
                            label="Dibujo(s) de modelo (.pdf, .dwg, .jpg, .png)"
                            wire-model="dibujosFiles"
                            :file="$dibujosFiles"
                            accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                            hint="Uno o varios dibujos de modelo (opcional si subes plano)."
                            :multiple="true"
                            :compact="true"
                            clear-action="$set('dibujosFiles', [])"
                        />
                    </div>
                @endif
                @error('archivo')
                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                @enderror
                <x-ui.field name="archivoNotas" label="Nota técnica del documento (opcional)" wire:model.blur="archivoNotas" />
                <div class="flex justify-end">
                    <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadAttachment" wire:loading.attr="disabled" :disabled="! $hasSelectedFiles">
                        {{ $replaceAttachmentId ? 'Reemplazar documento' : 'Guardar documento(s)' }}
                    </x-ui.btn>
                </div>
            </div>
        @endif
    </div>

    {{-- Formato de validación de Ingeniería (obligatorio firmado para aprobar 1ª validación) --}}
    @php
        $isUploadingSignedHere = $ingRdmForm && ! $hasSignedIngRdm && $signedUploadFormId === $ingRdmForm->id;
    @endphp
    <div
        x-data="{ hasLocalDraft: Boolean(localStorage.getItem('ssmf_draft_F-ING-RDM_order_{{ $order->id }}')) }"
        x-on:validation-form-updated.window="hasLocalDraft = Boolean(localStorage.getItem('ssmf_draft_F-ING-RDM_order_{{ $order->id }}'))"
        class="rounded-xl border {{ $hasSignedIngRdm ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-3 space-y-2.5"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="text-label text-slate-200">Formato de validación de Ingeniería</span>
                @if ($ingRdmForm)
                    <x-ui.badge group="validation_form_status" :value="$ingRdmForm->estatus" />
                    @if ($ingRdmForm->fuera_de_tolerancia)
                        <x-ui.badge variant="warn">Cotas fuera de tol.</x-ui.badge>
                    @endif
                @else
                    <span x-show="hasLocalDraft" x-cloak>
                        <x-ui.badge variant="warn">Borrador pendiente</x-ui.badge>
                    </span>
                    <span x-show="!hasLocalDraft">
                        <x-ui.badge variant="neutral">Pendiente</x-ui.badge>
                    </span>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @if ($ingRdmForm)
                    <a
                        href="{{ route('exports.pdf.validation-form', $ingRdmForm) }}"
                        target="_blank"
                        rel="noopener"
                        class="{{ Presets::cls('btn.base') }} {{ Presets::get('btn.secondary') }} min-h-11 px-3 text-xs"
                    >
                        <x-ui.icon name="action.download" size="sm" />
                        <span>Descargar PDF</span>
                    </a>
                @endif
                @if ($canValidate)
                    @if ($ingRdmForm && ! $hasSignedIngRdm)
                        <x-ui.btn
                            variant="secondary"
                            icon="action.edit"
                            wire:click="openDimensionalForm({{ $order->id }}, 'form')"
                            class="min-h-11 px-3 text-xs"
                            title="Corregir datos o cotas del formato y regenerar el PDF"
                        >
                            Editar formato
                        </x-ui.btn>
                        <x-ui.btn
                            variant="primary"
                            icon="action.upload_file"
                            wire:click="toggleSignedUpload({{ $ingRdmForm->id }})"
                            class="min-h-11 px-3.5 text-xs"
                        >
                            {{ $isUploadingSignedHere ? 'Cerrar subida' : 'Subir formato firmado' }}
                        </x-ui.btn>
                    @elseif ($hasSignedIngRdm)
                        <x-ui.btn
                            variant="secondary"
                            icon="action.view"
                            wire:click="openDimensionalForm({{ $order->id }}, 'form')"
                            class="min-h-11 px-3.5 text-xs"
                        >
                            Ver formato
                        </x-ui.btn>
                    @else
                        <x-ui.btn
                            variant="primary"
                            icon="action.inspect"
                            wire:click="openDimensionalForm({{ $order->id }}, 'form')"
                            class="min-h-11 px-3.5 text-xs"
                        >
                            <span x-text="hasLocalDraft ? 'Continuar borrador · Validación' : 'Llenar formato de validación'"></span>
                        </x-ui.btn>
                    @endif
                @endif
            </div>
        </div>

        @if ($isUploadingSignedHere && $canValidate)
            <div class="pt-2.5 border-t border-white/10 space-y-2.5">
                <x-ui.dropzone
                    name="signedFormFile"
                    id="dz-eng-signed-direct-{{ $ingRdmForm->id }}"
                    label="Subir formato F-ING-RDM firmado (.pdf, .jpg, .png)"
                    wire-model="signedFormFile"
                    :file="$signedFormFile"
                    accept=".pdf,.jpg,.jpeg,.png,.webp"
                    :compact="true"
                    :required="true"
                    clear-action="$set('signedFormFile', null)"
                />
                @error('signedFormFile')
                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                @enderror
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <input
                        type="text"
                        wire:model.blur="signedFormNotes"
                        placeholder="Nota del documento firmado (opcional)…"
                        class="{{ Presets::cls('field.control') }} text-xs flex-1 min-w-44"
                    />
                    <x-ui.btn
                        variant="primary"
                        icon="action.upload_file"
                        wire:click="uploadSignedFormDirect"
                        wire:target="uploadSignedFormDirect"
                        wire:loading.attr="disabled"
                        :disabled="! $signedFormFile"
                    >
                        Guardar formato firmado
                    </x-ui.btn>
                </div>
            </div>
        @endif

        @if ($ingRdmForm?->fuera_de_tolerancia && filled($ingRdmForm->datos_json['resumen_fuera'] ?? null))
            <p class="text-xs text-warn">{{ $ingRdmForm->datos_json['resumen_fuera'] }}</p>
        @elseif ($hasSignedIngRdm)
            <p class="text-xs text-ok/90">Formato firmado y cerrado (solo lectura, no admite modificaciones).</p>
        @elseif ($ingRdmForm && ! $hasSignedIngRdm && $readyForEng && ! $isUploadingSignedHere)
            <p class="text-xs text-slate-300">Descarga el PDF para recabar firmas, usa <strong>Editar formato</strong> si hay algún error, o <strong>Subir formato firmado</strong> aquí mismo.</p>
        @elseif (! $hasSignedIngRdm && $readyForEng && ! $isUploadingSignedHere)
            <p class="text-xs text-slate-300" x-text="hasLocalDraft ? 'Tienes un borrador iniciado de este formato. Retómalo, descarga el PDF y súbelo firmado.' : 'Llena el formato de validación de Ingeniería, descarga el PDF, recaba firmas y súbelo para poder aprobar.'"></p>
        @endif
    </div>

    @php
        $masterOverrideChecked = $isMaster && ! empty($masterOverrideByOrder[$order->id]);
        $canShowEngValidationForm = $canValidate && ($readyForEng || ($isMaster && ! $engValidated && $masterOverrideChecked));
        $effectiveMissingDrawing = $missingRequiredDrawing && ! $masterOverrideChecked;
        $pendingPrevLabel = $hasOpenCar
            ? 'la corrección de incidencia CAR/SCAR en Flujo de modelos'
            : 'la acreditación o fabricación del modelo en Flujo de modelos';
    @endphp

    @if ($isMaster && ! $engValidated && ! $readyForEng)
        <x-ui.master-override-check
            wire-model="masterOverrideByOrder.{{ $order->id }}"
            :pending-label="$pendingPrevLabel"
        />
    @endif

    @if ($canShowEngValidationForm)
        @php
            $orderChecks = $checksByOrder[$order->id] ?? [];
            $allChecksConfirmed = collect(array_keys(QualityGateService::REQUIRED_ENGINEERING_CHECKS))
                ->every(static fn (string $key): bool => ! empty($orderChecks[$key]));
        @endphp

        @if ($missingRequiredDrawing)
            <div class="rounded-xl border border-warn/45 bg-warn/10 px-3 py-2 text-xs text-warn space-y-2">
                @if ($isModelOnly)
                    <p><strong>Documento obligatorio para validar:</strong> adjunta el <strong>Dibujo de modelo</strong> usando el botón superior para habilitar las verificaciones de Ingeniería.</p>
                @else
                    <p><strong>Documento obligatorio para validar:</strong> adjunta al menos 1 archivo (<strong>Plano de pieza</strong> o <strong>Dibujo de modelo</strong>) usando el botón superior para habilitar las verificaciones de Ingeniería.</p>
                @endif
                @if ($isMaster && $readyForEng)
                    <x-ui.master-override-check
                        wire-model="masterOverrideByOrder.{{ $order->id }}"
                        :pending-label="$isModelOnly ? 'el Dibujo de modelo' : 'el Plano de pieza o Dibujo de modelo'"
                    />
                @endif
            </div>
        @endif

        @if (! $effectiveMissingDrawing)
        @php
            $canApproveEng = $hasSignedIngRdm || $masterOverrideChecked;
        @endphp
        <div class="space-y-2.5 pt-2 border-t border-white/10">
            <input
                type="text"
                wire:model="notesByOrder.{{ $order->id }}"
                placeholder="Observaciones técnicas de Ingeniería para Calidad (opcional)…"
                class="{{ Presets::cls('field.control') }} text-sm"
            />

            <div class="flex flex-wrap items-center justify-between gap-2">
                @if (! $canApproveEng)
                    <span class="text-xs text-warn">Sube primero el formato F-ING-RDM firmado para habilitar la aprobación.</span>
                @else
                    <span class="text-xs text-ok">Formato F-ING-RDM firmado listo para turnar a Calidad.</span>
                @endif
                <x-ui.btn
                    variant="primary"
                    icon="state.approved"
                    wire:click="validateAndSendToQuality({{ $order->id }})"
                    wire:target="validateAndSendToQuality({{ $order->id }})"
                    wire:loading.attr="disabled"
                    :disabled="! $canApproveEng"
                >
                    Aprobar y enviar a Calidad
                </x-ui.btn>
            </div>
        </div>
        @endif
    @else
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
            <div class="text-meta min-w-0">
                @if ($qualityReleased)
                    Validado por Ingeniería y liberado definitivamente por Calidad
                @elseif ($engValidated)
                    <span class="text-ok font-medium">1ª validación aprobada</span>
                    por {{ $order->engineeringModelReleasedBy?->nombre ?? 'Ingeniería' }}
                    ({{ Format::dateTime($order->modelo_ingenieria_liberado_en) }}) · En turno de Control de calidad
                @elseif ($hasOpenCar)
                    Incidencia CAR/SCAR abierta · Al corregirse en Flujo de modelos volverá a 1ª validación
                @elseif ($readyForEng)
                    En espera de 1ª validación por el área de Ingeniería
                @else
                    Pendiente de acreditación o fabricación en Flujo de modelos
                @endif
            </div>
            <div>
                @if ($qualityReleased && ! $order->isModelOnlyRoute())
                    <x-ui.btn size="sm" variant="primary" icon="nav.engineering" :href="route('engineering.index', ['q' => $order->codigo])">
                        Ir a Hoja de proceso
                    </x-ui.btn>
                @elseif ($engValidated && ! $qualityReleased)
                    <x-ui.btn size="sm" variant="primary" icon="nav.quality" :href="route('quality.center', ['filtro' => 'ready', 'q' => $order->codigo])">
                        Ir a Control de calidad
                    </x-ui.btn>
                @elseif (! $readyForEng && ! $qualityReleased)
                    <x-ui.btn size="sm" variant="primary" icon="nav.models_flow" :href="route('models.workflow', ['pedido' => $order->id])">
                        Ir a Flujo de modelos
                    </x-ui.btn>
                @else
                    <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">
                        Ver progreso
                    </x-ui.btn>
                @endif
            </div>
        </div>
    @endif
</x-ui.card>

