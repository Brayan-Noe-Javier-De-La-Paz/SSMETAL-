@php
    use App\Services\Quality\CarService;
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $staticBorder = match (true) {
        $engValidated => 'border-ok/45 border-l-ok',
        $openCar !== null => 'border-bad/45 border-l-bad',
        default => 'border-ember-500/45 border-l-ember-500',
    };
    $orderProduct = $order->product?->nombre ?: 'Modelo sin descripción';
    $orderClient = $order->purchaseOrder?->client?->nombre ?: '';
    $orderPo = $order->purchaseOrder?->numero_interno ?: '';
@endphp

<div
    class="rounded-2xl border border-l-4 bg-ink-900/90 p-5 sm:p-6 space-y-5 shadow-xl shadow-black/35 transition-colors duration-200 {{ ! $canShowEngForm ? $staticBorder : '' }}"
    @if ($canShowEngForm)
        x-data="{
            mode: $wire.entangle('mode'),
            notes: $wire.entangle('notes'),
            action: $wire.entangle('carAction'),
            targetDate: $wire.entangle('carTargetDate'),
            containment: $wire.entangle('carContainment'),
            rootCause: $wire.entangle('carRootCause'),
            carType: $wire.entangle('carType'),
            carOrigin: $wire.entangle('carOrigin'),
            carSeverity: $wire.entangle('carSeverity'),
            carDetectedAt: $wire.entangle('carDetectedAt'),
            carDisposition: $wire.entangle('carDisposition'),
            carSupplier: $wire.entangle('carSupplier'),
            rejectionReady() {
                return (this.carType === 'CAR' || this.carType === 'SCAR')
                    && (this.carType !== 'CAR' || (this.carOrigin || '').trim() !== '')
                    && (this.carType !== 'SCAR' || (this.carSupplier || '').trim() !== '')
                    && (this.carSeverity || '').trim() !== ''
                    && (this.carDetectedAt || '').trim() !== ''
                    && (this.carDisposition || '').trim() !== ''
                    && (this.targetDate || '').trim() !== ''
                    && (this.notes || '').trim().length >= 5
                    && (this.containment || '').trim().length >= 5
                    && (this.rootCause || '').trim().length >= 5
                    && (this.action || '').trim().length >= 5;
            }
        }"
        :class="mode === 'approve'
            ? 'border-ok/45 border-l-ok bg-linear-to-br from-ok/8 via-ink-900/95 to-ink-900/95'
            : (mode === 'reject'
                ? 'border-bad/50 border-l-bad bg-linear-to-br from-bad/10 via-ink-900/95 to-ink-900/95'
                : 'border-ember-500/45 border-l-ember-500')"
    @endif
>
    <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-white/10">
        <div class="space-y-2 min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <h3 class="text-h2 text-slate-50 flex items-center gap-2.5">
                    <x-ui.icon name="nav.engineering_validation" size="md" class="text-ember-400 shrink-0" />
                    <span>Liberación técnica de modelo</span>
                </h3>
                @if ($canShowEngForm)
                    <span
                        x-show="mode === ''"
                        class="inline-flex items-center gap-1.5 rounded-full border border-ember-500/40 bg-ember-500/12 px-3 py-0.5 text-xs font-semibold text-ember-300"
                    >
                        <x-ui.icon name="action.view" size="sm" />
                        Selecciona un dictamen
                    </span>
                    <span
                        x-show="mode === 'approve'"
                        x-cloak
                        class="inline-flex items-center gap-1.5 rounded-full border border-ok/45 bg-ok/15 px-3 py-0.5 text-xs font-semibold text-ok"
                    >
                        <x-ui.icon name="state.approved" size="sm" />
                        Aprobando para Calidad
                    </span>
                    <span
                        x-show="mode === 'reject'"
                        x-cloak
                        class="inline-flex items-center gap-1.5 rounded-full border border-bad/50 bg-bad/15 px-3 py-0.5 text-xs font-semibold text-bad"
                    >
                        <x-ui.icon name="state.car" size="sm" />
                        Rechazando modelo
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-200">
                <span class="font-mono font-semibold text-ember-300 whitespace-nowrap">{{ $order->codigo }}</span>
                @if ($orderPo !== '')
                    <span class="text-slate-500">·</span>
                    <span class="font-mono text-xs text-slate-300 whitespace-nowrap">{{ $orderPo }}</span>
                @endif
                <span class="text-slate-500">·</span>
                <span class="font-semibold text-slate-100">{{ $orderProduct }}</span>
                @if ($orderClient !== '')
                    <span class="text-slate-500">·</span>
                    <span class="text-slate-300">{{ $orderClient }}</span>
                @endif
            </div>

            <p class="text-body text-slate-300 leading-relaxed">
                Aprueba la 1ª validación técnica una vez cargado el formato F-ING-RDM firmado para turnar el modelo a Control de calidad, o recházalo levantando un reporte CAR o SCAR para repetir el ciclo desde Ingeniería.
            </p>
        </div>

        <div class="shrink-0">
            @if ($qualityReleased)
                <x-ui.badge variant="ok">Liberado por Calidad</x-ui.badge>
            @elseif ($engValidated)
                <x-ui.badge variant="ok">Enviado a Calidad</x-ui.badge>
            @elseif ($openCar !== null)
                <x-ui.badge variant="bad">Incidencia abierta</x-ui.badge>
            @elseif ($waitingSignedForm)
                <x-ui.badge variant="warn">Falta formato firmado</x-ui.badge>
            @elseif ($readyForEng)
                <x-ui.badge variant="ember">Listo para dictaminar</x-ui.badge>
            @endif
        </div>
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

    @if ($missingRequiredDrawing && ! $engValidated)
        <div class="rounded-xl border border-warn/45 bg-warn/10 px-4 py-3 text-sm text-warn">
            @if ($isModelOnly)
                <strong>Documento obligatorio para aprobar:</strong> adjunta el <strong>Dibujo de modelo</strong> desde la tarjeta del tablero para habilitar la aprobación y envío a Calidad.
            @else
                <strong>Documento obligatorio para aprobar:</strong> adjunta al menos 1 archivo (<strong>Plano de pieza</strong> o <strong>Dibujo de modelo</strong>) desde la tarjeta del tablero para habilitar la aprobación y envío a Calidad.
            @endif
        </div>
    @endif

    @if ($isMaster && ! $engValidated && (! $readyForEng || $missingRequiredDrawing))
        <x-ui.master-override-check
            wire-model="masterOverride"
            :pending-label="$missingRequiredDrawing ? ($isModelOnly ? 'el Dibujo de modelo' : 'el Plano de pieza o Dibujo de modelo') : $pendingPrevLabel"
        />
    @endif

    @if ($canShowEngForm)
        <div class="space-y-4">
            {{-- Selector exclusivo: Aprobar vs Rechazar --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <button
                    type="button"
                    x-on:click="mode = 'approve'"
                    class="min-h-13 rounded-xl border-2 px-4 py-3 text-sm sm:text-base font-bold transition-colors duration-150 cursor-pointer flex items-center justify-center gap-2"
                    :class="mode === 'approve' ? 'border-ok/70 bg-ok/18 text-ok' : 'border-white/12 bg-white/4 text-slate-200 hover:bg-white/8'"
                >
                    <x-ui.icon name="state.approved" size="md" />
                    <span>Aprobar y enviar a Calidad</span>
                </button>
                <button
                    type="button"
                    x-on:click="mode = 'reject'"
                    class="min-h-13 rounded-xl border-2 px-4 py-3 text-sm sm:text-base font-bold transition-colors duration-150 cursor-pointer flex items-center justify-center gap-2"
                    :class="mode === 'reject' ? 'border-bad/70 bg-bad/18 text-bad' : 'border-white/12 bg-white/4 text-slate-200 hover:bg-white/8'"
                >
                    <x-ui.icon name="state.car" size="md" />
                    <span>Rechazar y levantar CAR o SCAR</span>
                </button>
            </div>

            {{-- Guía inicial antes de elegir dictamen --}}
            <div x-show="mode === ''" class="space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="rounded-xl border border-ok/25 bg-ok/6 p-4 space-y-2">
                        <div class="flex items-center gap-2 text-section text-ok">
                            <x-ui.icon name="state.approved" size="sm" />
                            <span>¿Qué hace «Aprobar y enviar a Calidad»?</span>
                        </div>
                        <p class="text-body text-slate-300 leading-relaxed">
                            Úsala cuando el modelo cumple con las cotas, contracción, ángulos y sobrematerial del formato <strong class="text-slate-100">F-ING-RDM</strong>.
                        </p>
                        <ol class="list-decimal list-inside space-y-1 text-body text-slate-300">
                            <li>Genera y descarga el <strong class="text-slate-100">Acta de liberación de Ingeniería en PDF</strong>.</li>
                            <li>Recaba las firmas requeridas y sube el acta firmada.</li>
                            <li>Aprueba la 1ª validación y envía el pedido a <strong class="text-slate-100">Control de calidad</strong>.</li>
                        </ol>
                    </div>

                    <div class="rounded-xl border border-bad/25 bg-bad/6 p-4 space-y-2">
                        <div class="flex items-center gap-2 text-section text-bad">
                            <x-ui.icon name="state.car" size="sm" />
                            <span>¿Qué hace «Rechazar y levantar CAR o SCAR»?</span>
                        </div>
                        <p class="text-body text-slate-300 leading-relaxed">
                            Úsala cuando existan desviaciones técnicas, daños o ajustes pendientes que impidan pasar el modelo a Calidad.
                        </p>
                        <ol class="list-decimal list-inside space-y-1 text-xs text-slate-300">
                            <li>Llena el dictamen técnico (<strong class="text-slate-100">CAR</strong> interno o <strong class="text-slate-100">SCAR</strong> para proveedor externo).</li>
                            <li>Genera el <strong class="text-slate-100">PDF de apertura</strong>, recaba firmas y súbelo escaneado.</li>
                            <li>Turna la incidencia a <strong class="text-slate-100">Incidencias CAR y SCAR</strong>; al corregirse volverá aquí para repetir el ciclo desde Ingeniería.</li>
                        </ol>
                    </div>
                </div>
                <p class="text-xs text-slate-400 text-center">
                    Selecciona una opción arriba para comenzar. Una vez que generes el PDF de liberación o de apertura CAR/SCAR, esa opción quedará fijada automáticamente para este ciclo.
                </p>
            </div>

            {{-- Formulario 1: Aprobar y enviar a Calidad --}}
            <div x-show="mode === 'approve'" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="rounded-xl border border-ok/30 bg-ink-950/55 p-4 space-y-3.5">
                <x-ui.field
                    name="notes"
                    label="Observaciones técnicas de Ingeniería para Calidad (opcional)"
                    wire:model="notes"
                    placeholder="Notas técnicas de contracción, ángulos o sobrematerial que aparecerán en el acta…"
                />

                {{-- Paso 1: Generar y descargar Acta de liberación de Ingeniería --}}
                <div class="rounded-xl border {{ $releaseGeneratedAtt ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm sm:text-base font-bold text-slate-100">1. Acta de liberación de Ingeniería en PDF</span>
                            <x-ui.badge :variant="$releaseGeneratedAtt ? 'ok' : 'neutral'">
                                {{ $releaseGeneratedAtt ? 'PDF generado' : 'Pendiente' }}
                            </x-ui.badge>
                        </div>
                        <x-ui.btn size="sm" :variant="$releaseGeneratedAtt ? 'secondary' : 'primary'" icon="action.save" wire:click="generateReleasePdf" wire:target="generateReleasePdf" wire:loading.attr="disabled">
                            {{ $releaseGeneratedAtt ? 'Regenerar PDF de liberación' : 'Generar PDF de liberación' }}
                        </x-ui.btn>
                    </div>
                    <div wire:loading.block wire:target="generateReleasePdf" class="rounded-xl border border-white/10 bg-ink-950/60 p-3 space-y-2" aria-busy="true">
                        <div class="h-3.5 w-48 rounded ssmf-skeleton"></div>
                        <div class="h-3 w-32 rounded ssmf-skeleton"></div>
                    </div>
                    <div wire:loading.remove wire:target="generateReleasePdf">
                        @if ($releaseGeneratedAtt)
                            <x-ui.attachment-row :attachment="$releaseGeneratedAtt" />
                        @endif
                    </div>
                </div>

                {{-- Paso 2: Subir Acta de liberación de Ingeniería firmada --}}
                <div class="rounded-xl border {{ $releaseSignedAtt ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-4 space-y-2.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-sm sm:text-base font-bold {{ $releaseSignedAtt ? 'text-ok' : 'text-ember-300' }}">2. Acta de liberación de Ingeniería firmada · Obligatorio</span>
                        <x-ui.badge :variant="$releaseSignedAtt ? 'ok' : ($releaseGeneratedAtt ? 'warn' : 'neutral')">
                            {{ $releaseSignedAtt ? 'Firmada y cargada' : ($releaseGeneratedAtt ? 'Falta firmada' : 'Bloqueado · Genera el PDF primero') }}
                        </x-ui.badge>
                    </div>
                    @if ($releaseSignedAtt)
                        <x-ui.attachment-row
                            :attachment="$releaseSignedAtt"
                            :can-replace="true"
                            replace-action="$set('replacingReleaseSigned', true)"
                            :can-delete="true"
                            :delete-action="'deleteSignedRelease(' . $releaseSignedAtt->id . ')'"
                        />
                    @endif
                    @if ($releaseGeneratedAtt && (! $releaseSignedAtt || $replacingReleaseSigned))
                        <x-ui.dropzone
                            name="releaseSignedFile"
                            id="dz-eng-rel-signed-{{ $order->id }}"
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
                            <div class="flex items-center gap-2">
                                @if ($replacingReleaseSigned)
                                    <x-ui.btn size="sm" variant="ghost" wire:click="$set('replacingReleaseSigned', false)">
                                        Cancelar
                                    </x-ui.btn>
                                @endif
                                <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadSignedRelease" wire:target="uploadSignedRelease" wire:loading.attr="disabled" :disabled="! $releaseSignedFile">
                                    {{ $releaseSignedAtt ? 'Reemplazar acta firmada' : 'Subir acta firmada' }}
                                </x-ui.btn>
                            </div>
                        </div>
                    @elseif (! $releaseGeneratedAtt)
                        <div class="rounded-lg border border-white/10 bg-ink-950/50 px-3 py-2 text-xs text-slate-400">
                            Genera primero el PDF de liberación en el paso 1 para descargar, recabar firmas y habilitar la carga del documento firmado.
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
                    @if ($missingRequiredDrawing)
                        <span class="text-xs text-warn">Adjunta primero el plano o dibujo obligatorio desde la tarjeta del pedido.</span>
                    @elseif (! $canApproveEng)
                        <span class="text-xs text-warn">Genera el PDF de liberación, recaba firmas y súbelo escaneado para habilitar el envío a Calidad.</span>
                    @else
                        <span class="text-xs text-ok">Acta de liberación de Ingeniería y F-ING-RDM firmados. Listo para enviar a Calidad.</span>
                    @endif
                    <x-ui.btn
                        size="lg"
                        variant="primary"
                        icon="state.approved"
                        wire:click="submitVerdict(true)"
                        wire:target="submitVerdict(true)"
                        wire:loading.attr="disabled"
                        :disabled="! $canApproveEng"
                    >
                        Aprobar y enviar a Calidad
                    </x-ui.btn>
                </div>
            </div>

            {{-- Formulario 2: Rechazo desde Ingeniería (CAR / SCAR) --}}
            <div x-show="mode === 'reject'" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="rounded-xl border border-bad/30 bg-ink-950/55 p-4 space-y-4">
                <div class="space-y-2.5 pb-3 border-b border-white/10">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge variant="bad">{{ $carType === 'SCAR' ? 'SCAR · Proveedor externo' : 'CAR · Acción correctiva interna' }}</x-ui.badge>
                            <x-ui.badge variant="neutral">Ciclo #{{ $nextCycle }}</x-ui.badge>
                            <span class="text-xs font-semibold text-slate-200">Reporte de rechazo de modelo · Ingeniería</span>
                        </div>
                        <span class="text-xs text-slate-400">Datos del pedido y reporte en solo lectura</span>
                    </div>

                    <div class="grid gap-2.5 grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 rounded-xl border border-white/10 bg-white/3 px-3.5 py-2.5">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pedido</div>
                            <div class="text-xs font-mono font-semibold text-ember-300 truncate mt-0.5">{{ $order->codigo }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Cliente</div>
                            <div class="text-xs font-semibold text-slate-100 truncate mt-0.5">{{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pieza</div>
                            <div class="text-xs font-semibold text-slate-100 truncate mt-0.5">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Material</div>
                            <div class="text-xs font-semibold text-slate-200 truncate mt-0.5">{{ $order->material?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Responsable (Ing.)</div>
                            <div class="text-xs font-semibold text-slate-100 truncate mt-0.5">{{ $engineerName ?: Format::EMPTY }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Ref. F-ING-RDM</div>
                            <div class="text-xs font-mono font-semibold text-slate-200 truncate mt-0.5">{{ $ingRdmForm?->folio ?? 'Sin guardar' }}</div>
                        </div>
                    </div>

                    @if ($outOfToleranceSummary !== '')
                        <div class="rounded-xl border border-warn/40 bg-warn/10 px-3 py-2 text-xs text-warn flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <strong class="block">Cotas fuera de tolerancia detectadas en F-ING-RDM:</strong>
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
                        <label for="eng-car-type" class="{{ Presets::get('field.label') }}">Tipo de incidencia <span class="text-ember-400" aria-hidden="true">*</span></label>
                        <select id="eng-car-type" required wire:model.live="carType" class="{{ Presets::cls('field.control') }} text-xs">
                            <option value="">Selecciona tipo de incidencia…</option>
                            @foreach (Labels::options('car_type') as $typeKey => $typeLabel)
                                <option wire:key="eng-type-{{ $typeKey }}" value="{{ $typeKey }}">{{ $typeLabel }}</option>
                            @endforeach
                        </select>
                        @error('carType')
                            <p class="text-xs text-bad">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($carType === 'SCAR')
                        <div class="min-w-0 space-y-1">
                            <label for="eng-car-supplier" class="{{ Presets::get('field.label') }}">Proveedor externo responsable <span class="text-ember-400" aria-hidden="true">*</span></label>
                            <input
                                id="eng-car-supplier"
                                type="text"
                                required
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
                            <label for="eng-car-origin" class="{{ Presets::get('field.label') }}">Origen de la no conformidad <span class="text-ember-400" aria-hidden="true">*</span></label>
                            <select id="eng-car-origin" required wire:model="carOrigin" class="{{ Presets::cls('field.control') }} text-xs">
                                <option value="">Selecciona origen…</option>
                                @foreach (CarService::CAR_ORIGIN_CATEGORIES as $originKey)
                                    <option wire:key="eng-origin-{{ $originKey }}" value="{{ $originKey }}">
                                        {{ Labels::get('car_origin_category', $originKey) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('carOrigin')
                                <p class="text-xs text-bad">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="min-w-0 space-y-1">
                        <label for="eng-car-severity" class="{{ Presets::get('field.label') }}">Severidad <span class="text-ember-400" aria-hidden="true">*</span></label>
                        <select id="eng-car-severity" required wire:model="carSeverity" class="{{ Presets::cls('field.control') }} text-xs">
                            <option value="">Selecciona severidad…</option>
                            @foreach ($severityOptions as $sevKey => $sevLabel)
                                <option wire:key="eng-sev-{{ $sevKey }}" value="{{ $sevKey }}">{{ $sevLabel }}</option>
                            @endforeach
                        </select>
                        @error('carSeverity')
                            <p class="text-xs text-bad">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Fila 2: Detectado en, Disposición del modelo y Fecha compromiso --}}
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="min-w-0 space-y-1">
                        <label for="eng-car-detected" class="{{ Presets::get('field.label') }}">Detectado en <span class="text-ember-400" aria-hidden="true">*</span></label>
                        <select id="eng-car-detected" required wire:model="carDetectedAt" class="{{ Presets::cls('field.control') }} text-xs">
                            <option value="">Selecciona etapa o punto…</option>
                            @foreach ($detectedAtOptions as $detKey => $detLabel)
                                <option wire:key="eng-det-{{ $loop->index }}" value="{{ $detKey }}">{{ $detLabel }}</option>
                            @endforeach
                        </select>
                        @error('carDetectedAt')
                            <p class="text-xs text-bad">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="min-w-0 space-y-1">
                        <label for="eng-car-disposition" class="{{ Presets::get('field.label') }}">Disposición del modelo <span class="text-ember-400" aria-hidden="true">*</span></label>
                        <select id="eng-car-disposition" required wire:model="carDisposition" class="{{ Presets::cls('field.control') }} text-xs">
                            <option value="">Selecciona disposición…</option>
                            @foreach ($dispositionOptions as $dispKey => $dispLabel)
                                <option wire:key="eng-disp-{{ $loop->index }}" value="{{ $dispKey }}">{{ $dispLabel }}</option>
                            @endforeach
                        </select>
                        @error('carDisposition')
                            <p class="text-xs text-bad">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="min-w-0 space-y-1">
                        <label for="eng-car-target-date" class="{{ Presets::get('field.label') }}">Fecha compromiso de corrección <span class="text-ember-400" aria-hidden="true">*</span></label>
                        <input
                            id="eng-car-target-date"
                            type="date"
                            required
                            wire:model="carTargetDate"
                            class="{{ Presets::cls('field.control') }} text-sm"
                        />
                        @error('carTargetDate')
                            <p class="text-xs text-bad">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Fila 3: Motivo técnico, contención/causa raíz y acción correctiva --}}
                <div class="space-y-3">
                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <label for="eng-car-notes" class="{{ Presets::get('field.label') }}">Motivo técnico del rechazo <span class="text-ember-400" aria-hidden="true">*</span></label>
                            <span class="text-xs text-slate-400" x-text="(notes || '').trim().length + ' caracteres (mín. 5)'"></span>
                        </div>
                        <textarea
                            id="eng-car-notes"
                            rows="3"
                            wire:model="notes"
                            placeholder="Describe las desviaciones geométricas, contracción, ángulos de salida o defectos detectados por Ingeniería…"
                            class="{{ Presets::cls('field.control') }} text-sm"
                        ></textarea>
                        @error('notas')
                            <p class="text-xs text-bad">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="space-y-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <label for="eng-car-containment" class="{{ Presets::get('field.label') }}">
                                    Contención inmediata <span class="text-ember-400" aria-hidden="true">*</span>
                                </label>
                                <span class="text-xs text-slate-400" x-text="(containment || '').trim().length + ' caracteres (mín. 5)'"></span>
                            </div>
                            <input
                                id="eng-car-containment"
                                type="text"
                                required
                                wire:model="carContainment"
                                placeholder="Ej. Retener modelo en área de Ingeniería y notificar a taller…"
                                class="{{ Presets::cls('field.control') }} text-sm"
                            />
                            @error('carContainment')
                                <p class="text-xs text-bad">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <label for="eng-car-root-cause" class="{{ Presets::get('field.label') }}">
                                    Causa raíz preliminar <span class="text-ember-400" aria-hidden="true">*</span>
                                </label>
                                <span class="text-xs text-slate-400" x-text="(rootCause || '').trim().length + ' caracteres (mín. 5)'"></span>
                            </div>
                            <input
                                id="eng-car-root-cause"
                                type="text"
                                required
                                wire:model="carRootCause"
                                placeholder="Ej. Contracción mal aplicada o caja de corazones fuera de plano…"
                                class="{{ Presets::cls('field.control') }} text-sm"
                            />
                            @error('carRootCause')
                                <p class="text-xs text-bad">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <label for="eng-car-action" class="{{ Presets::get('field.label') }}">Acción correctiva requerida <span class="text-ember-400" aria-hidden="true">*</span></label>
                            <span class="text-xs text-slate-400" x-text="(action || '').trim().length + ' caracteres (mín. 5)'"></span>
                        </div>
                        <textarea
                            id="eng-car-action"
                            rows="3"
                            wire:model="carAction"
                            placeholder="Especifica qué corrección debe aplicar Modelos o el proveedor antes de regresar a validación de Ingeniería…"
                            class="{{ Presets::cls('field.control') }} text-sm"
                        ></textarea>
                        @error('accion_requerida')
                            <p class="text-xs text-bad">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Paso 1: Generar PDF de apertura del CAR/SCAR --}}
                <div class="rounded-xl border {{ $rejectionGeneratedAtt ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm sm:text-base font-bold text-slate-100">1. Formato oficial de apertura {{ $carType }} en PDF</span>
                            <x-ui.badge :variant="$rejectionGeneratedAtt ? 'ok' : 'neutral'">
                                {{ $rejectionGeneratedAtt ? 'PDF generado' : 'Pendiente' }}
                            </x-ui.badge>
                        </div>
                        <x-ui.btn
                            size="sm"
                            :variant="$rejectionGeneratedAtt ? 'secondary' : 'primary'"
                            icon="action.save"
                            wire:click="generateRejectionPdf"
                            wire:target="generateRejectionPdf"
                            wire:loading.attr="disabled"
                            x-bind:disabled="!rejectionReady()"
                        >
                            {{ $rejectionGeneratedAtt ? 'Regenerar PDF ' . ($carType ?: 'CAR/SCAR') : 'Generar PDF ' . ($carType ?: 'CAR/SCAR') }}
                        </x-ui.btn>
                    </div>
                    <div wire:loading.block wire:target="generateRejectionPdf" class="rounded-xl border border-white/10 bg-ink-950/60 p-3 space-y-2" aria-busy="true">
                        <div class="h-3.5 w-52 rounded ssmf-skeleton"></div>
                        <div class="h-3 w-36 rounded ssmf-skeleton"></div>
                    </div>
                    <div wire:loading.remove wire:target="generateRejectionPdf">
                        @if ($rejectionGeneratedAtt)
                            <x-ui.attachment-row :attachment="$rejectionGeneratedAtt" />
                        @else
                            <p class="text-xs text-slate-300">Llena el motivo técnico y la acción correctiva, genera el PDF para recabar firmas y súbelo firmado abajo.</p>
                        @endif
                    </div>
                </div>

                {{-- Paso 2: Subir formato de apertura CAR/SCAR firmado --}}
                <div class="rounded-xl border {{ $rejectionSignedAtt ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-4 space-y-2.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-sm sm:text-base font-bold {{ $rejectionSignedAtt ? 'text-ok' : 'text-ember-300' }}">2. Formato de apertura {{ $carType }} firmado · Obligatorio</span>
                        <x-ui.badge :variant="$rejectionSignedAtt ? 'ok' : ($rejectionGeneratedAtt ? 'warn' : 'neutral')">
                            {{ $rejectionSignedAtt ? 'Firmado y cargado' : ($rejectionGeneratedAtt ? 'Falta firmado' : 'Bloqueado · Genera el PDF primero') }}
                        </x-ui.badge>
                    </div>
                    @if ($rejectionSignedAtt)
                        <x-ui.attachment-row
                            :attachment="$rejectionSignedAtt"
                            :can-replace="true"
                            replace-action="$set('replacingRejectionSigned', true)"
                            :can-delete="true"
                            :delete-action="'deleteSignedRejection(' . $rejectionSignedAtt->id . ')'"
                        />
                    @endif
                    @if ($rejectionGeneratedAtt && (! $rejectionSignedAtt || $replacingRejectionSigned))
                        <x-ui.dropzone
                            name="rejectionSignedFile"
                            id="dz-eng-rej-signed-{{ $order->id }}"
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
                            <div class="flex items-center gap-2">
                                @if ($replacingRejectionSigned)
                                    <x-ui.btn size="sm" variant="ghost" wire:click="$set('replacingRejectionSigned', false)">
                                        Cancelar
                                    </x-ui.btn>
                                @endif
                                <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadSignedRejection" wire:target="uploadSignedRejection" wire:loading.attr="disabled" :disabled="! $rejectionSignedFile">
                                    {{ $rejectionSignedAtt ? 'Reemplazar apertura firmada' : 'Subir apertura firmada' }}
                                </x-ui.btn>
                            </div>
                        </div>
                    @elseif (! $rejectionGeneratedAtt)
                        <div class="rounded-lg border border-white/10 bg-ink-950/50 px-3 py-2 text-xs text-slate-400">
                            Genera primero el PDF de apertura {{ $carType }} en el paso 1 para descargar, recabar firmas y habilitar la carga del documento firmado.
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-white/10">
                    @if (! $canRejectEng)
                        <span class="text-xs text-warn">
                            Genera el PDF de apertura {{ $carType }}, recaba firmas y súbelo escaneado para confirmar el rechazo.
                        </span>
                    @else
                        <span class="text-xs text-ok">
                            Formato de apertura {{ $carType }} firmado listo. Al confirmar se enviará a Incidencias CAR y SCAR (Ciclo #{{ $nextCycle }}).
                        </span>
                    @endif
                    <x-ui.btn
                        size="lg"
                        variant="danger-solid"
                        icon="state.car"
                        wire:click="submitVerdict(false)"
                        wire:target="submitVerdict(false)"
                        wire:loading.attr="disabled"
                        :disabled="! $canRejectEng"
                        x-bind:disabled="{{ $canRejectEng ? 'false' : 'true' }} || !rejectionReady()"
                    >
                        Rechazar y generar {{ $carType }}
                    </x-ui.btn>
                </div>
            </div>
        </div>
    @elseif ($waitingSignedForm)
        <div class="rounded-xl border border-warn/35 bg-warn/10 px-4 py-3 text-xs text-warn flex items-center gap-2.5">
            <x-ui.icon name="action.upload_file" size="sm" class="shrink-0" />
            <span>Sube primero el formato <strong>F-ING-RDM</strong> firmado (escaneado) en el bloque superior para habilitar las opciones de <strong>Aprobar y enviar a Calidad</strong> o <strong>Rechazar (CAR / SCAR)</strong>.</span>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
            <span class="text-meta">
                @if ($openCar !== null)
                    Incidencia abierta · En corrección en Incidencias CAR y SCAR
                @elseif ($qualityReleased)
                    Validado por Ingeniería y liberado definitivamente por Calidad
                @elseif ($engValidated)
                    1ª validación aprobada por {{ $order->engineeringModelReleasedBy?->nombre ?? 'Ingeniería' }} ({{ Format::dateTime($order->modelo_ingenieria_liberado_en) }}) · En Control de calidad
                @else
                    En espera de envío desde Flujo de modelos
                @endif
            </span>
        </div>
    @endif
</div>

