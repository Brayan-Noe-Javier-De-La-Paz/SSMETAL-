@php
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $order = $row['order'];
    $step = $row['step'];
    $attachments = $row['attachments'];
    $previousAttachments = $row['previousAttachments'] ?? collect();
    $previousByCycle = $row['previousByCycle'] ?? [];
    $cycleNumber = (int) ($row['cycleNumber'] ?? 1);
    $cclRdmForm = $row['cclRdmForm'] ?? null;
    $hasSignedCclRdm = (bool) ($row['hasSignedCclRdm'] ?? false);
    $released = $step?->estado === 'completado' || $order->modelo_estado === 'liberado';
    $openCar = $order->carRequests->firstWhere('estado', 'abierto');
    $preVerdict = $row['preVerdict'] ?? null;
    $isReadyForQuality = ! $released && $step?->estado === 'en_curso' && $openCar === null && $order->hasEngineeringModelRelease();
    $waitingEngValidation = ! $released && $step?->estado === 'en_curso' && $openCar === null && ! $order->hasEngineeringModelRelease();
    $accent = match (true) {
        $openCar !== null || $preVerdict === 'reject' => 'row-accent-bad',
        $released || $preVerdict === 'approve' => 'row-accent-ok',
        $step?->estado === 'en_curso' => 'row-accent-ember',
        default => '',
    };
@endphp

<x-ui.card wire:key="gate1-{{ $order->id }}" variant="solid" class="space-y-3 {{ $accent }}">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <a
                href="{{ route('orders.progress', $order) }}"
                title="Ver progreso del pedido"
                class="text-body font-bold text-slate-50 hover:text-ember-400 num underline-offset-2 hover:underline text-left"
            >
                {{ $order->codigo }}
            </a>
            <div class="text-meta truncate">
                {{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }} · {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
            </div>
            <div class="text-sm text-slate-200 truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
        </div>
        <div class="flex flex-col items-end gap-1 shrink-0">
            <x-ui.badge group="checklist_status" :value="$step?->estado ?? 'pendiente'" />
            @if ($preVerdict === 'reject')
                <x-ui.badge variant="bad" icon="state.car">Pre-rechazo CAR/SCAR</x-ui.badge>
            @elseif ($preVerdict === 'approve')
                <x-ui.badge variant="ok" icon="state.approved">Pre-liberación</x-ui.badge>
            @endif
            <x-ui.badge :variant="$order->flujo_entrada === 'con_modelo' ? 'info' : 'warn'">
                {{ $order->flujo_entrada === 'con_modelo' ? 'Acreditación visual' : 'Modelo fabricado' }}
            </x-ui.badge>
            @if ($order->requiresDoubleModelRelease())
                <x-ui.badge variant="ember">Proyecto nuevo · Doble liberación</x-ui.badge>
            @endif
            @if ($order->isModelOnlyRoute())
                <x-ui.badge variant="warn">Ruta corta · Solo Modelo</x-ui.badge>
            @endif
        </div>
    </div>

    @if ($order->excepcion_evidencia_motivo)
        <div class="rounded-xl border border-warn/40 bg-warn/10 px-3 py-2 text-xs text-warn">
            <strong>Ingresó sin archivo en Ventas:</strong> {{ $order->excepcion_evidencia_motivo }}
        </div>
    @endif

    @if (filled($order->modelo_ingenieria_notas))
        <div class="rounded-xl border border-ok/30 bg-ok/8 px-3 py-2 text-xs text-slate-200">
            <span class="font-semibold text-ok">Nota de Validación de Ingeniería:</span> {{ $order->modelo_ingenieria_notas }}
        </div>
    @endif

    @if ($order->warehouseModel)
        <div class="text-meta flex items-center gap-1.5">
            <x-ui.icon name="nav.warehouse" size="sm" class="text-ember-400" />
            <span>
                {{ $order->warehouseModel->codigo_interno }} ·
                {{ collect([$order->warehouseModel->zona, $order->warehouseModel->estante, $order->warehouseModel->repisa])->filter()->implode(' / ') ?: 'Sin estante' }}
            </span>
        </div>
    @endif

    @if ($attachments->isNotEmpty() || $previousAttachments->isNotEmpty())
        <div class="space-y-2">
            @if ($attachments->isNotEmpty())
                <div x-data="{ open: false }" class="rounded-xl border border-white/10 bg-white/3 overflow-hidden">
                    <button
                        type="button"
                        x-on:click="open = !open"
                        :aria-expanded="open.toString()"
                        class="w-full flex items-center justify-between gap-2 px-3 py-2.5 text-left hover:bg-white/5 transition-colors cursor-pointer"
                    >
                        <span class="flex flex-wrap items-center gap-2 min-w-0">
                            <x-ui.icon name="field.attachment" size="sm" class="text-ember-400 shrink-0" />
                            <span class="text-xs font-semibold text-slate-200 truncate">
                                {{ $cycleNumber > 1 ? "Carpeta · Ciclo #{$cycleNumber}" : 'Documentos y planos' }}
                            </span>
                            <x-ui.count-pill :value="$attachments->count()" />
                            @if ($cycleNumber > 1)
                                <x-ui.badge variant="ember">Ciclo #{{ $cycleNumber }}</x-ui.badge>
                            @endif
                        </span>
                        <span class="flex items-center gap-1.5 text-xs text-slate-400 shrink-0">
                            <span x-text="open ? 'Ocultar' : 'Ver'">Ver</span>
                            <x-ui.icon name="action.expand_down" size="sm" class="transition-transform duration-150" ::class="open ? 'rotate-180' : ''" />
                        </span>
                    </button>

                    <div x-show="open" x-cloak x-transition class="px-3 pb-3 pt-2 border-t border-white/10 space-y-1.5">
                        @foreach ($attachments as $att)
                            <x-ui.attachment-row wire:key="g1-att-{{ $att->id }}" :attachment="$att" />
                        @endforeach
                    </div>
                </div>
            @endif
            <x-ui.previous-cycles-history
                :previous-attachments="$previousAttachments"
                :previous-by-cycle="$previousByCycle"
                :key-prefix="'g1-prev-' . $order->id"
            />
        </div>
    @endif

    @if ($order->carRequests->isNotEmpty())
        <div x-data="{ open: false }" class="rounded-xl border border-white/10 bg-white/4 overflow-hidden">
            <button
                type="button"
                x-on:click="open = !open"
                :aria-expanded="open.toString()"
                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 text-left hover:bg-white/5 transition-colors cursor-pointer"
            >
                <span class="flex items-center gap-2 min-w-0">
                    <x-ui.icon name="state.car" size="sm" class="text-ember-400 shrink-0" />
                    <span class="text-xs font-semibold text-slate-200 truncate">Historial de incidencias</span>
                    <x-ui.count-pill :value="$order->carRequests->count()" />
                </span>
                <span class="flex items-center gap-1.5 text-xs text-slate-400 shrink-0">
                    <span x-text="open ? 'Ocultar' : 'Ver'">Ver</span>
                    <x-ui.icon name="action.expand_down" size="sm" class="transition-transform duration-150" ::class="open ? 'rotate-180' : ''" />
                </span>
            </button>

            <div x-show="open" x-cloak x-transition class="px-3 pb-3 pt-1 border-t border-white/10 space-y-2 text-xs">
                @foreach ($order->carRequests->take(3) as $car)
                    <div wire:key="g1-car-{{ $car->id }}" class="rounded-lg border border-white/10 bg-ink-950/50 p-2.5 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <x-ui.badge group="car_type" :value="$car->tipo ?: 'CAR'" />
                                <span class="font-mono font-semibold text-slate-100">{{ $car->codigo }} · Ciclo #{{ $car->numero_ciclo }}</span>
                            </div>
                            <x-ui.badge group="car_status" :value="$car->estado" />
                        </div>
                        <div class="text-meta">
                            {{ Labels::get('car_origin_category', $car->categoria_origen ?? 'fabricacion_interna') }}
                            @if ($car->proveedor_externo)
                                · Proveedor: <strong class="text-slate-200">{{ $car->proveedor_externo }}</strong>
                            @endif
                        </div>
                        <x-ui.car-summary compact :motivo="$car->motivo" :accion="$car->accion_requerida" />
                        @if ($car->solucion_aplicada)
                            <div class="rounded-lg border border-ok/25 bg-ok/6 px-2.5 py-1.5 space-y-0.5">
                                <div class="text-xs font-semibold uppercase tracking-wider text-ok">Corrección aplicada</div>
                                <p class="text-slate-200 leading-relaxed">{{ \App\Support\CarDetailFormatter::parseSolution($car->solucion_aplicada)['texto_limpio'] }}</p>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Formato de verificación de Calidad (obligatorio firmado para liberar modelo) --}}
    @php
        $isUploadingSignedHere = $cclRdmForm && ! $hasSignedCclRdm && $signedUploadFormId === $cclRdmForm->id;
    @endphp
    <div
        x-data="{ hasLocalDraft: Boolean(localStorage.getItem('ssmf_draft_F-CCL-RDM_order_{{ $order->id }}')) }"
        x-on:validation-form-updated.window="hasLocalDraft = Boolean(localStorage.getItem('ssmf_draft_F-CCL-RDM_order_{{ $order->id }}'))"
        class="rounded-xl border {{ $hasSignedCclRdm ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-3 space-y-2.5"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="text-label text-slate-200">Formato de verificación de Calidad</span>
                @if ($cclRdmForm)
                    <x-ui.badge group="validation_form_status" :value="$cclRdmForm->estatus" />
                    @if ($cclRdmForm->fuera_de_tolerancia)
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
                @if ($cclRdmForm)
                    <a
                        href="{{ route('exports.pdf.validation-form', $cclRdmForm) }}"
                        target="_blank"
                        rel="noopener"
                        class="{{ Presets::cls('btn.base') }} {{ Presets::get('btn.secondary') }} min-h-11 px-3 text-xs"
                    >
                        <x-ui.icon name="action.download" size="sm" />
                        <span>Descargar PDF</span>
                    </a>
                @endif
                @if ($canInspect)
                    @if ($cclRdmForm && ! $hasSignedCclRdm)
                        <x-ui.btn
                            variant="secondary"
                            icon="action.edit"
                            wire:click="openValidationForm({{ $order->id }}, 'F-CCL-RDM', null, null, 'form')"
                            class="min-h-11 px-3 text-xs"
                            title="Corregir mediciones o datos del formato y regenerar el PDF"
                        >
                            Editar formato
                        </x-ui.btn>
                        <x-ui.btn
                            variant="primary"
                            icon="action.upload_file"
                            wire:click="toggleSignedUpload({{ $cclRdmForm->id }})"
                            class="min-h-11 px-3.5 text-xs"
                        >
                            {{ $isUploadingSignedHere ? 'Cerrar subida' : 'Subir formato firmado' }}
                        </x-ui.btn>
                    @elseif ($hasSignedCclRdm && ! $released)
                        <x-ui.btn
                            variant="primary"
                            icon="state.approved"
                            wire:click="openValidationForm({{ $order->id }}, 'F-CCL-RDM', null, null, 'form')"
                            class="min-h-11 px-3.5 text-xs"
                        >
                            Abrir verificación y dictaminar
                        </x-ui.btn>
                    @elseif ($hasSignedCclRdm)
                        <x-ui.btn
                            variant="secondary"
                            icon="action.view"
                            wire:click="openValidationForm({{ $order->id }}, 'F-CCL-RDM', null, null, 'form')"
                            class="min-h-11 px-3.5 text-xs"
                        >
                            Ver formato
                        </x-ui.btn>
                    @else
                        @php $engApproved = $order->hasEngineeringModelRelease(); @endphp
                        <x-ui.btn
                            variant="primary"
                            icon="action.inspect"
                            wire:click="openValidationForm({{ $order->id }}, 'F-CCL-RDM', null, null, 'form')"
                            :disabled="! $engApproved"
                            :title="$engApproved ? 'Abrir formato F-CCL-RDM de verificación de Calidad' : 'Bloqueado hasta que Ingeniería apruebe la 1ª validación del modelo'"
                            class="min-h-11 px-3.5 text-xs"
                        >
                            @if ($engApproved)
                                <span x-text="hasLocalDraft ? 'Continuar borrador · Verificación' : 'Llenar verificación de Calidad'"></span>
                            @else
                                <span>Requiere 1ª validación de Ingeniería</span>
                            @endif
                        </x-ui.btn>
                    @endif
                @endif
            </div>
        </div>

        @if ($isUploadingSignedHere && $canInspect)
            <div class="pt-2.5 border-t border-white/10 space-y-2.5">
                <x-ui.dropzone
                    name="signedFormFile"
                    id="dz-ccl-signed-direct-{{ $cclRdmForm->id }}"
                    label="Subir formato F-CCL-RDM firmado (.pdf, .jpg, .png)"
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

        @if ($cclRdmForm?->fuera_de_tolerancia && filled($cclRdmForm->datos_json['resumen_fuera'] ?? null))
            <p class="text-xs text-warn">{{ $cclRdmForm->datos_json['resumen_fuera'] }}</p>
        @elseif ($hasSignedCclRdm && ! $released)
            <p class="text-xs text-ok">Formato F-CCL-RDM firmado. Abre la verificación para aprobar y liberar el modelo o generar un CAR / SCAR.</p>
        @elseif ($cclRdmForm && ! $hasSignedCclRdm && ! $released && ! $isUploadingSignedHere)
            <p class="text-xs text-slate-300">Descarga el PDF para recabar firmas, usa <strong>Editar formato</strong> si hay algún error, o <strong>Subir formato firmado</strong> aquí mismo.</p>
        @elseif (! $hasSignedCclRdm && ! $released && ! $isUploadingSignedHere)
            <p class="text-xs text-slate-300" x-text="hasLocalDraft ? 'Tienes un borrador iniciado de la verificación. Retómalo para completar, subir el PDF firmado y dictaminar el modelo.' : 'Llena la verificación de Calidad, descarga el PDF, recaba firmas y dictamina el modelo dentro del formulario.'"></p>
        @endif
    </div>

    @php
        $hasModelDrawing = $attachments->contains(static fn ($a): bool => in_array($a->categoria, \App\Models\Order::TECHNICAL_DRAWING_CATEGORIES, true));
    @endphp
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

    @if (! $isReadyForQuality)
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
            <div>
                @if ($released && ! $order->isModelOnlyRoute())
                    <x-ui.btn size="sm" variant="primary" icon="nav.engineering" :href="route('engineering.index', ['q' => $order->codigo])">
                        Ir a Hoja de proceso
                    </x-ui.btn>
                @elseif ($waitingEngValidation)
                    <x-ui.btn size="sm" variant="primary" icon="nav.engineering_validation" :href="route('engineering.validation', ['filtro' => 'pending', 'q' => $order->codigo])">
                        Ir a Validación de Ingeniería
                    </x-ui.btn>
                @elseif (! $released)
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

