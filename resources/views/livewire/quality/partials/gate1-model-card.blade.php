@php
    use App\Services\Quality\CarService;
    use App\Services\Quality\QualityGateService;
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $order = $row['order'];
    $step = $row['step'];
    $attachments = $row['attachments'];
    $cclRdmForm = $row['cclRdmForm'] ?? null;
    $hasSignedCclRdm = (bool) ($row['hasSignedCclRdm'] ?? false);
    $released = $step?->estado === 'completado';
    $openCar = $order->carRequests->firstWhere('estado', 'abierto');
    $accent = match (true) {
        $openCar !== null => 'row-accent-bad',
        $step?->estado === 'en_curso' => 'row-accent-ember',
        $released => 'row-accent-ok',
        default => '',
    };

    $hasPreviousNotes = filled($order->observaciones)
        || filled($order->acreditacion_visual_notas)
        || filled($order->medidas_bosquejo)
        || filled($order->modelo_ingenieria_notas);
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

    @if ($attachments->isNotEmpty())
        <div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-2">
            <div class="text-label">Documentos y planos ({{ $attachments->count() }})</div>
            <div class="space-y-1.5 max-h-60 overflow-y-auto pr-1">
                @foreach ($attachments as $att)
                    <x-ui.attachment-row wire:key="g1-att-{{ $att->id }}" :attachment="$att" />
                @endforeach
            </div>
        </div>
    @endif

    @if ($order->carRequests->isNotEmpty())
        <div class="rounded-xl border border-white/10 bg-white/4 p-2.5 text-xs space-y-1.5">
            <div class="text-meta font-semibold">Historial de incidencias ({{ $order->carRequests->count() }})</div>
            @foreach ($order->carRequests->take(3) as $car)
                <div wire:key="g1-car-{{ $car->id }}" class="rounded-lg border border-white/10 bg-ink-950/50 p-2 space-y-1">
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
                    <p class="text-slate-300"><strong>Motivo:</strong> {{ $car->motivo }}</p>
                    @if ($car->solucion_aplicada)
                        <p class="text-ok/90"><strong>Corrección aplicada:</strong> {{ $car->solucion_aplicada }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Formato de verificación de Calidad (obligatorio firmado para liberar modelo) + rechazo interno --}}
    <div
        x-data="{ hasLocalDraft: Boolean(localStorage.getItem('ssmf_draft_F-CCL-RDM_order_{{ $order->id }}')) }"
        x-on:validation-form-updated.window="hasLocalDraft = Boolean(localStorage.getItem('ssmf_draft_F-CCL-RDM_order_{{ $order->id }}'))"
        class="rounded-xl border {{ $hasSignedCclRdm ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} p-3 space-y-2"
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
                            wire:click="openValidationForm({{ $order->id }}, 'F-CCL-RDM', null, null, 'signed')"
                            class="min-h-11 px-3.5 text-xs"
                        >
                            Subir formato firmado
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
                        <x-ui.btn
                            variant="primary"
                            icon="action.inspect"
                            wire:click="openValidationForm({{ $order->id }}, 'F-CCL-RDM', null, null, 'form')"
                            class="min-h-11 px-3.5 text-xs"
                        >
                            <span x-text="hasLocalDraft ? 'Continuar borrador · Verificación' : 'Llenar verificación de Calidad'"></span>
                        </x-ui.btn>
                    @endif
                    <x-ui.btn variant="ghost" wire:click="openValidationForm({{ $order->id }}, 'F-CCL-RRI')" class="min-h-11 px-3 text-xs text-bad">
                        Rechazo interno
                    </x-ui.btn>
                @endif
            </div>
        </div>
        @if ($cclRdmForm?->fuera_de_tolerancia && filled($cclRdmForm->datos_json['resumen_fuera'] ?? null))
            <p class="text-xs text-warn">{{ $cclRdmForm->datos_json['resumen_fuera'] }}</p>
        @elseif ($cclRdmForm && ! $hasSignedCclRdm && ! $released)
            <p class="text-xs text-slate-300">Si detectas algún error, usa <strong>Editar formato</strong> para corregirlo y regenerar el PDF antes de subirlo firmado.</p>
        @elseif (! $hasSignedCclRdm && ! $released)
            <p class="text-xs text-slate-300" x-text="hasLocalDraft ? 'Tienes un borrador iniciado de la verificación. Retómalo, descarga el PDF y súbelo firmado.' : 'Llena la verificación de Calidad, descarga el PDF, recaba firmas y súbelo para poder liberar el modelo.'"></p>
        @endif
    </div>

    @php
        $isReadyForQuality = $step?->estado === 'en_curso' && $openCar === null && $order->hasEngineeringModelRelease();
        $waitingEngValidation = $step?->estado === 'en_curso' && $openCar === null && ! $order->hasEngineeringModelRelease();
        $hasModelDrawing = $attachments->contains(static fn ($a): bool => in_array($a->categoria, \App\Models\Order::TECHNICAL_DRAWING_CATEGORIES, true));
        $masterOverrideChecked = $isMaster && ! empty($masterOverrideByOrder[$order->id]);
        $canShowQualityForm = $canInspect && ($isReadyForQuality || $masterOverrideChecked);
        $doubleReleaseBlocked = ! $masterOverrideChecked && (
            ! $order->hasEngineeringModelRelease()
            || ($order->requiresDoubleModelRelease() && ! $hasModelDrawing)
        );
        $pendingPrevLabel = $openCar !== null
            ? 'la corrección de incidencia CAR/SCAR en Flujo de modelos'
            : ($waitingEngValidation
                ? 'la 1ª validación de Ingeniería'
                : 'el paso previo en Flujo de modelos');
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

    @if ($isMaster && ! $released && ! $isReadyForQuality)
        <x-ui.master-override-check
            wire-model="masterOverrideByOrder.{{ $order->id }}"
            :pending-label="$pendingPrevLabel"
        />
    @endif

    @if ($canShowQualityForm)
        @php
            $selectedCarType = $carTypeByOrder[$order->id] ?? 'CAR';
            $canApproveQuality = ! $doubleReleaseBlocked && ($hasSignedCclRdm || $masterOverrideChecked);
        @endphp
        <div
            class="space-y-3 pt-2 border-t border-white/10"
            x-data="{
                mode: 'approve',
                notes: @js((string) ($notesByOrder[$order->id] ?? '')),
                action: @js((string) ($carActionByOrder[$order->id] ?? ''))
            }"
        >
            {{-- Selector exclusivo: Aprobar vs Rechazar --}}
            <div class="grid grid-cols-2 gap-2">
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

            {{-- Formulario 1: Aprobar y liberar (respaldado por F-CCL-RDM firmado) --}}
            <div x-show="mode === 'approve'" class="space-y-2.5">
                <input
                    type="text"
                    wire:model="notesByOrder.{{ $order->id }}"
                    placeholder="Observaciones de liberación de Calidad (opcional)…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                />

                <div class="flex flex-wrap items-center justify-between gap-2">
                    @if (! $canApproveQuality)
                        <span class="text-xs text-warn">Sube primero el formato F-CCL-RDM firmado para habilitar la liberación.</span>
                    @else
                        <span class="text-xs text-ok">Formato F-CCL-RDM firmado listo para liberar.</span>
                    @endif
                    <x-ui.btn
                        variant="primary"
                        icon="state.approved"
                        wire:click="releaseModel({{ $order->id }}, true)"
                        wire:target="releaseModel({{ $order->id }}, true)"
                        wire:loading.attr="disabled"
                        :disabled="! $canApproveQuality"
                    >
                        {{ $order->isModelOnlyRoute() ? 'Liberar y finalizar pedido' : 'Liberar y enviar a Ingeniería' }}
                    </x-ui.btn>
                </div>
            </div>

            {{-- Formulario 2: Rechazar y levantar CAR / SCAR --}}
            <div x-show="mode === 'reject'" x-cloak class="space-y-2.5">
                <div class="grid gap-2 sm:grid-cols-2">
                    <select wire:model.live="carTypeByOrder.{{ $order->id }}" class="{{ Presets::cls('field.control') }} text-xs">
                        @foreach (Labels::options('car_type') as $typeKey => $typeLabel)
                            <option wire:key="g1-type-{{ $order->id }}-{{ $typeKey }}" value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    @if ($selectedCarType === 'SCAR')
                        <input
                            type="text"
                            wire:model="carSupplierByOrder.{{ $order->id }}"
                            placeholder="Nombre del proveedor externo…"
                            class="{{ Presets::cls('field.control') }} text-sm"
                        />
                    @else
                        <select wire:model="carOriginByOrder.{{ $order->id }}" class="{{ Presets::cls('field.control') }} text-xs">
                            @foreach (CarService::CAR_ORIGIN_CATEGORIES as $originKey)
                                <option wire:key="g1-origin-{{ $order->id }}-{{ $originKey }}" value="{{ $originKey }}">
                                    {{ Labels::get('car_origin_category', $originKey) }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <input
                    type="text"
                    wire:model="notesByOrder.{{ $order->id }}"
                    x-model="notes"
                    placeholder="Motivo técnico del rechazo (mín. 5 caracteres)…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                />
                @error('notas')
                    <p class="text-xs text-bad">{{ $message }}</p>
                @enderror
                <input
                    type="text"
                    wire:model="carActionByOrder.{{ $order->id }}"
                    x-model="action"
                    placeholder="Acción correctiva requerida (mín. 5 caracteres)…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                />
                @error('accion_requerida')
                    <p class="text-xs text-bad">{{ $message }}</p>
                @enderror
                <div class="flex justify-end">
                    <x-ui.btn
                        size="sm"
                        variant="danger"
                        icon="state.car"
                        wire:click="releaseModel({{ $order->id }}, false)"
                        wire:loading.attr="disabled"
                        x-bind:disabled="notes.trim().length < 5 || action.trim().length < 5"
                    >
                        Rechazar y devolver a Modelos
                    </x-ui.btn>
                </div>
            </div>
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

