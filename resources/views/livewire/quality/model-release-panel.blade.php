@php
    use App\Services\Quality\CarService;
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;
@endphp

<div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="space-y-0.5 min-w-0">
            <div class="text-label text-slate-100">Dictamen y liberación de modelo · Control de Calidad</div>
            <p class="text-xs text-slate-300">
                Aprueba y libera el modelo una vez cargado el formato F-CCL-RDM firmado, o rechaza generando un reporte CAR / SCAR.
            </p>
        </div>
        @if ($released)
            <x-ui.badge variant="ok">Modelo liberado</x-ui.badge>
        @elseif ($openCar !== null)
            <x-ui.badge variant="bad">Incidencia abierta</x-ui.badge>
        @elseif ($waitingSignedForm)
            <x-ui.badge variant="warn">Falta formato firmado</x-ui.badge>
        @elseif ($isReadyForQuality)
            <x-ui.badge variant="ember">Listo para dictaminar</x-ui.badge>
        @endif
    </div>

    @if ($errors->any())
        <x-ui.alert variant="bad" title="No se pudo registrar el dictamen">
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($order->hasEngineeringModelRelease() || $waitingEngValidation)
        <div class="rounded-xl border {{ ! $order->hasEngineeringModelRelease() ? 'border-warn/40 bg-warn/10 text-warn' : 'border-ok/35 bg-ok/10 text-slate-100' }} px-3 py-2.5 text-xs space-y-1.5">
            @if ($order->requiresDoubleModelRelease() && ! $hasModelDrawing)
                <div><strong>Falta Dibujo de modelo:</strong> Calidad requiere el plano de modelo con contracción y sobrematerial para inspeccionar.</div>
            @endif
            @if (! $order->hasEngineeringModelRelease())
                <div><strong>Bloqueado por paso anterior pendiente:</strong> Ingeniería debe completar primero la 1ª validación técnica antes de que Calidad pueda dictaminar.</div>
            @else
                <div>
                    <strong class="text-ok">1ª Validación de Ingeniería aprobada</strong>
                    por {{ $order->engineeringModelReleasedBy?->nombre ?? 'Ingeniería' }}
                    ({{ Format::dateTime($order->modelo_ingenieria_liberado_en) }})
                </div>
            @endif
        </div>
    @endif

    @if ($isMaster && ! $released && ! $isReadyForQuality)
        <x-ui.master-override-check
            wire-model="masterOverride"
            :pending-label="$pendingPrevLabel"
        />
    @endif

    @if ($canShowQualityForm)
        <div
            class="space-y-3 pt-2 border-t border-white/10"
            x-data="{
                mode: 'approve',
                notes: $wire.entangle('notes'),
                action: $wire.entangle('carAction')
            }"
        >
            {{-- Selector exclusivo: Aprobar vs Rechazar --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <button
                    type="button"
                    x-on:click="mode = 'approve'"
                    class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors duration-150 cursor-pointer flex items-center justify-center gap-1.5"
                    :class="mode === 'approve' ? 'border-ok/60 bg-ok/15 text-ok' : 'border-white/10 bg-white/3 text-slate-300 hover:bg-white/6'"
                >
                    <x-ui.icon name="state.approved" size="sm" />
                    <span>Aprobar y liberar</span>
                </button>
                <button
                    type="button"
                    x-on:click="mode = 'reject'"
                    class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors duration-150 cursor-pointer flex items-center justify-center gap-1.5"
                    :class="mode === 'reject' ? 'border-bad/60 bg-bad/15 text-bad' : 'border-white/10 bg-white/3 text-slate-300 hover:bg-white/6'"
                >
                    <x-ui.icon name="state.car" size="sm" />
                    <span>Rechazar (CAR / SCAR)</span>
                </button>
            </div>

            {{-- Formulario 1: Aprobar y liberar (respaldado por F-CCL-RDM firmado + Acta de liberación firmada) --}}
            <div x-show="mode === 'approve'" class="rounded-xl border border-ok/30 bg-ink-950/55 p-4 space-y-3.5">
                <x-ui.field
                    name="notes"
                    label="Observaciones de liberación de Calidad (opcional)"
                    wire:model="notes"
                    placeholder="Observaciones finales que aparecerán en el acta de liberación…"
                />

                {{-- Paso 1: Generar y descargar Acta de liberación --}}
                <div class="rounded-xl border {{ $releaseGeneratedAtt ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-3 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-label text-slate-100">1. Acta de liberación (PDF)</span>
                            <x-ui.badge :variant="$releaseGeneratedAtt ? 'ok' : 'neutral'">
                                {{ $releaseGeneratedAtt ? 'PDF generado' : 'Pendiente' }}
                            </x-ui.badge>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.btn size="sm" variant="secondary" icon="action.save" wire:click="generateReleasePdf" wire:target="generateReleasePdf" wire:loading.attr="disabled">
                                {{ $releaseGeneratedAtt ? 'Regenerar PDF de liberación' : 'Generar PDF de liberación' }}
                            </x-ui.btn>
                            <a
                                href="{{ route('exports.pdf.model-release', $order) }}"
                                target="_blank"
                                rel="noopener"
                                class="{{ Presets::cls('btn.base') }} {{ Presets::get('btn.secondary') }} min-h-10 px-3 text-xs"
                            >
                                <x-ui.icon name="action.download" size="sm" />
                                <span>Descargar PDF</span>
                            </a>
                        </div>
                    </div>
                    @if ($releaseGeneratedAtt)
                        <x-ui.attachment-row :attachment="$releaseGeneratedAtt" />
                    @endif
                </div>

                {{-- Paso 2: Subir Acta de liberación firmada (se habilita al generar el PDF del paso 1) --}}
                <div class="rounded-xl border {{ $releaseSignedAtt ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-3 space-y-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-label {{ $releaseSignedAtt ? 'text-ok' : 'text-ember-300' }}">2. Acta de liberación firmada (obligatorio)</span>
                        <x-ui.badge :variant="$releaseSignedAtt ? 'ok' : ($releaseGeneratedAtt ? 'warn' : 'neutral')">
                            {{ $releaseSignedAtt ? 'Firmada y cargada' : ($releaseGeneratedAtt ? 'Falta firmada' : 'Bloqueado · Genera el PDF primero') }}
                        </x-ui.badge>
                    </div>
                    @if ($releaseSignedAtt)
                        <x-ui.attachment-row
                            :attachment="$releaseSignedAtt"
                            :can-delete="true"
                            :delete-action="'deleteSignedRelease(' . $releaseSignedAtt->id . ')'"
                        />
                    @endif
                    @if ($releaseGeneratedAtt)
                        <x-ui.dropzone
                            name="releaseSignedFile"
                            id="dz-rel-signed-{{ $order->id }}"
                            label="{{ $releaseSignedAtt ? 'Reemplazar acta de liberación firmada (.pdf, .jpg, .png)' : 'Subir acta de liberación firmada (.pdf, .jpg, .png)' }}"
                            wire-model="releaseSignedFile"
                            :file="$releaseSignedFile"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            :compact="true"
                            :required="! $releaseSignedAtt"
                            clear-action="$set('releaseSignedFile', null)"
                        />
                        @error('releaseSignedFile')
                            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                        @enderror
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <input
                                type="text"
                                wire:model.blur="releaseSignedNotes"
                                placeholder="Nota del acta firmada (opcional)…"
                                class="{{ Presets::cls('field.control') }} text-xs flex-1 min-w-44"
                            />
                            <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadSignedRelease" wire:target="uploadSignedRelease" wire:loading.attr="disabled" :disabled="! $releaseSignedFile">
                                Subir acta firmada
                            </x-ui.btn>
                        </div>
                    @else
                        <div class="rounded-lg border border-white/10 bg-ink-950/50 px-3 py-2 text-xs text-slate-400">
                            Genera primero el PDF de liberación en el paso 1 para descargar, recabar firmas y habilitar la carga del documento firmado.
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
                    @if (! $canApproveQuality)
                        <span class="text-xs text-warn">Genera el PDF de liberación, recaba firmas y súbelo escaneado para habilitar el envío.</span>
                    @else
                        <span class="text-xs text-ok">Acta de liberación y F-CCL-RDM firmados. Listo para liberar.</span>
                    @endif
                    <x-ui.btn
                        variant="primary"
                        icon="state.approved"
                        wire:click="releaseModel(true)"
                        wire:target="releaseModel(true)"
                        wire:loading.attr="disabled"
                        :disabled="! $canApproveQuality"
                    >
                        {{ $order->isModelOnlyRoute() ? 'Liberar y finalizar pedido' : 'Liberar y enviar a Ingeniería' }}
                    </x-ui.btn>
                </div>
            </div>

            {{-- Formulario 2: Formato completo de Rechazo (CAR / SCAR) --}}
            <div x-show="mode === 'reject'" x-cloak class="rounded-xl border border-bad/30 bg-ink-950/55 p-4 space-y-4">
                {{-- Cabecera fija heredada del pedido y del reporte (solo lectura) --}}
                <div class="space-y-2.5 pb-3 border-b border-white/10">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge variant="bad">{{ $carType === 'SCAR' ? 'SCAR · Proveedor externo' : 'CAR · Acción correctiva interna' }}</x-ui.badge>
                            <x-ui.badge variant="neutral">Ciclo #{{ $nextCycle }}</x-ui.badge>
                            <span class="text-xs font-semibold text-slate-200">Reporte de rechazo de modelo</span>
                        </div>
                        <span class="text-[11px] text-slate-400">Datos del pedido y reporte en solo lectura</span>
                    </div>

                    <div class="grid gap-2.5 grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 rounded-xl border border-white/10 bg-white/3 px-3.5 py-2.5">
                        <div class="min-w-0">
                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Pedido</div>
                            <div class="text-xs font-mono font-semibold text-ember-300 truncate mt-0.5">{{ $order->codigo }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Cliente</div>
                            <div class="text-xs font-semibold text-slate-100 truncate mt-0.5">{{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Pieza</div>
                            <div class="text-xs font-semibold text-slate-100 truncate mt-0.5">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Material</div>
                            <div class="text-xs font-semibold text-slate-200 truncate mt-0.5">{{ $order->material?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Inspector (Calidad)</div>
                            <div class="text-xs font-semibold text-slate-100 truncate mt-0.5">{{ $inspectorName ?: Format::EMPTY }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Ref. Verificación</div>
                            <div class="text-xs font-mono font-semibold text-slate-200 truncate mt-0.5">{{ $cclRdmForm?->folio ?? 'Sin guardar' }}</div>
                        </div>
                    </div>

                    @if ($outOfToleranceSummary !== '')
                        <div class="rounded-xl border border-warn/40 bg-warn/10 px-3 py-2 text-xs text-warn flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <strong class="block">Cotas fuera de tolerancia detectadas en F-CCL-RDM:</strong>
                                <span>{{ $outOfToleranceSummary }}</span>
                            </div>
                            <x-ui.btn size="sm" variant="secondary" icon="action.edit" wire:click="copyOutOfToleranceToReason">
                                Copiar al motivo
                            </x-ui.btn>
                        </div>
                    @endif
                </div>

                {{-- Fila 1: Tipo, Origen / Proveedor y Severidad --}}
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="min-w-0 space-y-1">
                        <label for="mrp-car-type" class="{{ Presets::get('field.label') }}">Tipo de incidencia</label>
                        <select id="mrp-car-type" wire:model.live="carType" class="{{ Presets::cls('field.control') }} text-xs">
                            @foreach (Labels::options('car_type') as $typeKey => $typeLabel)
                                <option wire:key="mrp-type-{{ $typeKey }}" value="{{ $typeKey }}">{{ $typeLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($carType === 'SCAR')
                        <div class="min-w-0 space-y-1">
                            <label for="mrp-car-supplier" class="{{ Presets::get('field.label') }}">Proveedor externo responsable <span class="text-ember-400" aria-hidden="true">*</span></label>
                            <input
                                id="mrp-car-supplier"
                                type="text"
                                wire:model="carSupplier"
                                placeholder="Nombre del proveedor externo…"
                                class="{{ Presets::cls('field.control') }} text-sm"
                            />
                            @error('proveedor_externo')
                                <p class="text-xs text-bad">{{ $message }}</p>
                            @enderror
                        </div>
                    @else
                        <div class="min-w-0 space-y-1">
                            <label for="mrp-car-origin" class="{{ Presets::get('field.label') }}">Origen de la no conformidad</label>
                            <select id="mrp-car-origin" wire:model="carOrigin" class="{{ Presets::cls('field.control') }} text-xs">
                                @foreach (CarService::CAR_ORIGIN_CATEGORIES as $originKey)
                                    <option wire:key="mrp-origin-{{ $originKey }}" value="{{ $originKey }}">
                                        {{ Labels::get('car_origin_category', $originKey) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="min-w-0 space-y-1">
                        <label for="mrp-car-severity" class="{{ Presets::get('field.label') }}">Severidad</label>
                        <select id="mrp-car-severity" wire:model="carSeverity" class="{{ Presets::cls('field.control') }} text-xs">
                            @foreach ($severityOptions as $sevKey => $sevLabel)
                                <option wire:key="mrp-sev-{{ $sevKey }}" value="{{ $sevKey }}">{{ $sevLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Fila 2: Detectado en, Disposición del modelo y Fecha compromiso --}}
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="min-w-0 space-y-1">
                        <label for="mrp-car-detected" class="{{ Presets::get('field.label') }}">Detectado en</label>
                        <select id="mrp-car-detected" wire:model="carDetectedAt" class="{{ Presets::cls('field.control') }} text-xs">
                            @foreach ($detectedAtOptions as $detKey => $detLabel)
                                <option wire:key="mrp-det-{{ $loop->index }}" value="{{ $detKey }}">{{ $detLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0 space-y-1">
                        <label for="mrp-car-disposition" class="{{ Presets::get('field.label') }}">Disposición del modelo</label>
                        <select id="mrp-car-disposition" wire:model="carDisposition" class="{{ Presets::cls('field.control') }} text-xs">
                            @foreach ($dispositionOptions as $dispKey => $dispLabel)
                                <option wire:key="mrp-disp-{{ $loop->index }}" value="{{ $dispKey }}">{{ $dispLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0 space-y-1">
                        <label for="mrp-car-target-date" class="{{ Presets::get('field.label') }}">Fecha compromiso de corrección (opcional)</label>
                        <input
                            id="mrp-car-target-date"
                            type="date"
                            wire:model="carTargetDate"
                            class="{{ Presets::cls('field.control') }} text-sm"
                        />
                    </div>
                </div>

                {{-- Fila 3: Motivo técnico, contención/causa raíz y acción correctiva --}}
                <div class="space-y-3">
                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <label for="mrp-car-notes" class="{{ Presets::get('field.label') }}">Motivo técnico del rechazo <span class="text-ember-400" aria-hidden="true">*</span></label>
                            <span class="text-[11px] text-slate-400" x-text="(notes || '').trim().length + ' caracteres (mín. 5)'"></span>
                        </div>
                        <textarea
                            id="mrp-car-notes"
                            rows="3"
                            wire:model="notes"
                            placeholder="Describe las desviaciones dimensionales, defectos geométricos, ángulos de salida o daños detectados…"
                            class="{{ Presets::cls('field.control') }} text-sm"
                        ></textarea>
                        @error('notas')
                            <p class="text-xs text-bad">{{ $message }}</p>
                        @enderror
                    </div>

                    <div
                        class="space-y-2"
                        x-data="{ followUpType: $wire.entangle('carFollowUpType') }"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label
                                for="mrp-car-followup"
                                class="{{ Presets::get('field.label') }}"
                                x-text="followUpType === 'causa_raiz' ? 'Causa raíz preliminar (opcional)' : 'Contención inmediata (opcional)'"
                            >
                                Contención inmediata (opcional)
                            </label>
                            <div class="inline-flex rounded-xl border border-white/10 bg-ink-950/70 p-0.5 gap-0.5" role="group" aria-label="Elegir entre contención inmediata o causa raíz preliminar">
                                @foreach ($followUpTypes as $fKey => $fLabel)
                                    <button
                                        type="button"
                                        wire:key="mrp-fu-{{ $fKey }}"
                                        x-on:click="followUpType = '{{ $fKey }}'"
                                        :aria-pressed="followUpType === '{{ $fKey }}' ? 'true' : 'false'"
                                        class="min-h-9 rounded-lg px-3 py-1 text-xs font-semibold transition-colors duration-150 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ember-400"
                                        :class="followUpType === '{{ $fKey }}' ? 'bg-ember-500/20 text-ember-300 border border-ember-400/50' : 'text-slate-400 hover:text-slate-200 border border-transparent'"
                                    >
                                        {{ $fLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <input
                            id="mrp-car-followup"
                            type="text"
                            wire:model="carFollowUpText"
                            :placeholder="followUpType === 'causa_raiz'
                                ? 'Ej. Desgaste en caja de corazones o lectura incorrecta de plano rev. vigente…'
                                : 'Ej. Identificar modelo como no conforme y retener en área de cuarentena…'"
                            class="{{ Presets::cls('field.control') }} text-sm"
                        />
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <label for="mrp-car-action" class="{{ Presets::get('field.label') }}">Acción correctiva requerida <span class="text-ember-400" aria-hidden="true">*</span></label>
                            <span class="text-[11px] text-slate-400" x-text="(action || '').trim().length + ' caracteres (mín. 5)'"></span>
                        </div>
                        <textarea
                            id="mrp-car-action"
                            rows="3"
                            wire:model="carAction"
                            placeholder="Especifica qué corrección debe aplicar Modelos o el proveedor antes de reenviar a verificación…"
                            class="{{ Presets::cls('field.control') }} text-sm"
                        ></textarea>
                        @error('accion_requerida')
                            <p class="text-xs text-bad">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Paso 1: Generar PDF de apertura del CAR/SCAR --}}
                <div class="rounded-xl border {{ $rejectionGeneratedAtt ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-3 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-label text-slate-100">1. Formato oficial de apertura {{ $carType }} (PDF)</span>
                            <x-ui.badge :variant="$rejectionGeneratedAtt ? 'ok' : 'neutral'">
                                {{ $rejectionGeneratedAtt ? 'PDF generado' : 'Pendiente' }}
                            </x-ui.badge>
                        </div>
                        <x-ui.btn
                            size="sm"
                            variant="secondary"
                            icon="action.save"
                            wire:click="generateRejectionPdf"
                            wire:target="generateRejectionPdf"
                            wire:loading.attr="disabled"
                            x-bind:disabled="(notes || '').trim().length < 5 || (action || '').trim().length < 5"
                        >
                            {{ $rejectionGeneratedAtt ? "Regenerar PDF {$carType}" : "Generar PDF {$carType}" }}
                        </x-ui.btn>
                    </div>
                    @if ($rejectionGeneratedAtt)
                        <x-ui.attachment-row :attachment="$rejectionGeneratedAtt" />
                    @else
                        <p class="text-xs text-slate-300">Llena el motivo técnico y la acción correctiva, genera el PDF para recabar firmas y súbelo firmado abajo.</p>
                    @endif
                </div>

                {{-- Paso 2: Subir formato de apertura CAR/SCAR firmado (se habilita al generar el PDF del paso 1) --}}
                <div class="rounded-xl border {{ $rejectionSignedAtt ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-3 space-y-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-label {{ $rejectionSignedAtt ? 'text-ok' : 'text-ember-300' }}">2. Formato de apertura {{ $carType }} firmado (obligatorio)</span>
                        <x-ui.badge :variant="$rejectionSignedAtt ? 'ok' : ($rejectionGeneratedAtt ? 'warn' : 'neutral')">
                            {{ $rejectionSignedAtt ? 'Firmado y cargado' : ($rejectionGeneratedAtt ? 'Falta firmado' : 'Bloqueado · Genera el PDF primero') }}
                        </x-ui.badge>
                    </div>
                    @if ($rejectionSignedAtt)
                        <x-ui.attachment-row
                            :attachment="$rejectionSignedAtt"
                            :can-delete="true"
                            :delete-action="'deleteSignedRejection(' . $rejectionSignedAtt->id . ')'"
                        />
                    @endif
                    @if ($rejectionGeneratedAtt)
                        <x-ui.dropzone
                            name="rejectionSignedFile"
                            id="dz-rej-signed-{{ $order->id }}"
                            label="{{ $rejectionSignedAtt ? 'Reemplazar apertura ' . $carType . ' firmada (.pdf, .jpg, .png)' : 'Subir apertura ' . $carType . ' firmada (.pdf, .jpg, .png)' }}"
                            wire-model="rejectionSignedFile"
                            :file="$rejectionSignedFile"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            :compact="true"
                            :required="! $rejectionSignedAtt"
                            clear-action="$set('rejectionSignedFile', null)"
                        />
                        @error('rejectionSignedFile')
                            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                        @enderror
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <input
                                type="text"
                                wire:model.blur="rejectionSignedNotes"
                                placeholder="Nota del formato firmado (opcional)…"
                                class="{{ Presets::cls('field.control') }} text-xs flex-1 min-w-44"
                            />
                            <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadSignedRejection" wire:target="uploadSignedRejection" wire:loading.attr="disabled" :disabled="! $rejectionSignedFile">
                                Subir apertura firmada
                            </x-ui.btn>
                        </div>
                    @else
                        <div class="rounded-lg border border-white/10 bg-ink-950/50 px-3 py-2 text-xs text-slate-400">
                            Genera primero el PDF de apertura {{ $carType }} en el paso 1 para descargar, recabar firmas y habilitar la carga del documento firmado.
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-white/10">
                    @if (! $canRejectQuality)
                        <span class="text-xs text-warn">
                            Genera el PDF de apertura {{ $carType }}, recaba firmas y súbelo escaneado para confirmar el rechazo.
                        </span>
                    @else
                        <span class="text-xs text-ok">
                            Formato de apertura {{ $carType }} firmado listo. Al confirmar se enviará a Incidencias CAR y SCAR (Ciclo #{{ $nextCycle }}).
                        </span>
                    @endif
                    <x-ui.btn
                        variant="danger"
                        icon="state.car"
                        wire:click="releaseModel(false)"
                        wire:target="releaseModel(false)"
                        wire:loading.attr="disabled"
                        :disabled="! $canRejectQuality"
                        x-bind:disabled="{{ $canRejectQuality ? 'false' : 'true' }} || (notes || '').trim().length < 5 || (action || '').trim().length < 5"
                    >
                        Rechazar y generar {{ $carType }}
                    </x-ui.btn>
                </div>
            </div>
        </div>
    @elseif ($waitingSignedForm)
        <div class="rounded-xl border border-warn/35 bg-warn/10 px-4 py-3 text-xs text-warn flex items-center gap-2.5">
            <x-ui.icon name="action.upload_file" size="sm" class="shrink-0" />
            <span>Sube primero el formato <strong>F-CCL-RDM</strong> firmado (escaneado) en el bloque superior para habilitar las opciones de <strong>Aprobar y liberar</strong> o <strong>Rechazar (CAR / SCAR)</strong>.</span>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
            <span class="text-meta">
                @if ($openCar !== null)
                    Incidencia abierta · En corrección en Flujo de modelos
                @elseif ($released)
                    Modelo liberado{{ $step?->notas ? ' · ' . $step->notas : '' }}
                @elseif ($waitingEngValidation)
                    En turno de 1ª validación en Validación de Ingeniería
                @else
                    En espera de envío desde Flujo de modelos
                @endif
            </span>
        </div>
    @endif
</div>
