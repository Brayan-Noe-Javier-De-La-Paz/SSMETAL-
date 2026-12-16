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
    $attachments = $row['attachments'];
    $isUploadingHere = $uploadOrderId === $order->id;
    $requiresModelDrawing = $order->requiresDoubleModelRelease();
    $missingRequiredDrawing = $requiresModelDrawing && ! $hasModelDrawing;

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

    @if ($order->acreditacion_visual_notas || $order->medidas_bosquejo)
        <div class="rounded-xl border border-white/10 bg-white/3 px-3 py-2 text-xs text-slate-200 space-y-0.5">
            @if ($order->acreditacion_visual_notas)
                <div><span class="text-meta">Acreditación:</span> {{ $order->acreditacion_visual_notas }}</div>
            @endif
            @if ($order->medidas_bosquejo)
                <div><span class="text-meta">Medidas de referencia:</span> {{ $order->medidas_bosquejo }}</div>
            @endif
        </div>
    @endif

    {{-- Documentos y carga de planos --}}
    <div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-label">Documentos y planos ({{ $attachments->count() }})</span>
            @if ($canValidate)
                <x-ui.btn size="sm" variant="secondary" icon="action.upload_file" wire:click="selectForUpload({{ $order->id }}, 'dibujo_modelo')" class="min-h-9 px-3 text-xs">
                    {{ $isUploadingHere ? 'Cerrar carga' : 'Adjuntar plano / dibujo' }}
                </x-ui.btn>
            @endif
        </div>

        @if ($attachments->isNotEmpty())
            <div class="space-y-1.5">
                @foreach ($attachments as $att)
                    <x-ui.attachment-row
                        wire:key="engval-att-{{ $att->id }}"
                        :attachment="$att"
                        :can-delete="$canValidate && ! $qualityReleased"
                        :delete-action="'deleteAttachment(' . $att->id . ')'"
                    />
                @endforeach
            </div>
        @else
            <p class="text-meta">Sin archivos adjuntos todavía.</p>
        @endif

        @if ($isUploadingHere)
            <div class="pt-2.5 border-t border-white/10 space-y-2.5">
                <div class="grid gap-2 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label class="{{ Presets::get('field.label') }}">Categoría</label>
                        <select wire:model.live="categoria" class="{{ Presets::cls('field.control') }}">
                            @foreach ($categoryOptions as $k => $v)
                                <option wire:key="ev-cat-{{ $order->id }}-{{ $k }}" value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label class="{{ Presets::get('field.label') }}">Archivo (.pdf, .dwg, .jpg, .png)</label>
                        <input type="file" wire:model="archivo" accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp" class="{{ Presets::cls('field.control') }} text-sm" />
                    </div>
                </div>
                @error('archivo')
                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                @enderror
                <x-ui.field name="archivoNotas" label="Nota técnica del documento (opcional)" wire:model.blur="archivoNotas" />
                <div class="flex justify-end">
                    <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadAttachment" wire:loading.attr="disabled" :disabled="! $archivo">
                        Guardar documento
                    </x-ui.btn>
                </div>
            </div>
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
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span><strong>Proyecto nuevo:</strong> adjunta primero el <strong>Dibujo de modelo</strong> (contracción y sobrematerial) para habilitar la validación.</span>
                    @if (! $isUploadingHere)
                        <x-ui.btn size="sm" variant="secondary" icon="action.upload_file" wire:click="selectForUpload({{ $order->id }}, 'dibujo_modelo')" class="min-h-8 px-2.5 text-xs">
                            Subir Dibujo de modelo
                        </x-ui.btn>
                    @endif
                </div>
                @if ($isMaster && $readyForEng)
                    <x-ui.master-override-check
                        wire-model="masterOverrideByOrder.{{ $order->id }}"
                        pending-label="el Dibujo de modelo de proyecto nuevo"
                    />
                @endif
            </div>
        @endif

        <div class="space-y-2.5 pt-2 border-t border-white/10">
            <div class="rounded-xl border border-white/10 bg-ink-950/50 p-2.5 space-y-1.5">
                <div class="text-label text-slate-300">1ª Validación técnica obligatoria de Ingeniería</div>
                @foreach (QualityGateService::REQUIRED_ENGINEERING_CHECKS as $checkKey => $checkLabel)
                    <label wire:key="eng-chk-{{ $order->id }}-{{ $checkKey }}" class="flex items-start gap-2 text-xs text-slate-200 cursor-pointer">
                        <input
                            type="checkbox"
                            wire:model.live="checksByOrder.{{ $order->id }}.{{ $checkKey }}"
                            class="mt-0.5 rounded border-white/25 bg-ink-900 text-ember-500 focus:ring-ember-500/40"
                        />
                        <span>{{ $checkLabel }}</span>
                    </label>
                @endforeach
            </div>

            <input
                type="text"
                wire:model.blur="notesByOrder.{{ $order->id }}"
                placeholder="Observaciones técnicas de Ingeniería para Calidad (contracción, sobrematerial, cajas)…"
                class="{{ Presets::cls('field.control') }} text-sm"
            />

            <div class="flex justify-end">
                <x-ui.btn
                    size="sm"
                    variant="primary"
                    icon="state.approved"
                    wire:click="validateAndSendToQuality({{ $order->id }})"
                    :disabled="! $allChecksConfirmed || $effectiveMissingDrawing"
                >
                    Aprobar y enviar a Calidad
                </x-ui.btn>
            </div>
        </div>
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

