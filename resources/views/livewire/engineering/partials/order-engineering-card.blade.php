@php
    use App\Services\Engineering\AttachmentService;
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $order = $row['order'];
    $gateStep = $row['gateStep'];
    $sheetStep = $row['sheetStep'];
    $gateReleased = $row['gateReleased'];
    $sheetDone = $row['sheetDone'];
    $needsEngRelease = $row['needsEngRelease'] ?? false;
    $hasModelDrawing = $row['hasModelDrawing'] ?? false;
    $attachments = $row['attachments'];
    $isUploadingHere = $uploadOrderId === $order->id;
@endphp

<x-ui.card wire:key="eng-order-{{ $order->id }}" variant="solid" class="space-y-4 {{ $sheetDone ? 'row-accent-ok' : ($gateReleased ? 'row-accent-ember' : 'row-accent-warn') }} surface-interactive">
    <div class="flex flex-wrap items-start justify-between gap-2">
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
            <div class="text-sm text-slate-200 truncate">
                {{ $order->product?->nombre ?? Format::EMPTY }} · {{ $order->material?->nombre ?? Format::EMPTY }}
            </div>
        </div>

        <div class="flex flex-col items-end gap-1 shrink-0">
            <x-ui.badge :variant="$order->flujo_entrada === 'con_modelo' ? 'info' : 'warn'">
                {{ Labels::get('entry_flow', $order->flujo_entrada) }}
            </x-ui.badge>
            @if ($order->requiresDoubleModelRelease())
                <x-ui.badge variant="ember">Proyecto nuevo · Doble liberación</x-ui.badge>
            @endif
        </div>
    </div>

    {{-- Estado de liberación de Calidad y Hoja de Proceso --}}
    <div class="grid gap-2 sm:grid-cols-2 text-xs">
        <div class="rounded-xl border border-white/10 bg-white/3 px-3 py-2 flex items-center justify-between gap-2">
            <span class="text-slate-300 font-medium">Liberación de modelo</span>
            <x-ui.badge group="checklist_status" :value="$gateStep?->estado ?? 'pendiente'" icon="phase.model_release" />
        </div>
        <div class="rounded-xl border border-white/10 bg-white/3 px-3 py-2 flex items-center justify-between gap-2">
            <span class="text-slate-300 font-medium">Hoja de Proceso</span>
            <x-ui.badge group="checklist_status" :value="$sheetStep?->estado ?? 'pendiente'" icon="phase.process_sheet" />
        </div>
    </div>

    @if ($order->dibujo_estado === 'levantamiento_ingenieria')
        <div class="rounded-xl border border-info/45 bg-info/10 p-3 text-xs space-y-2">
            <div class="font-semibold text-info">Solicitud de levantamiento y dibujo técnico</div>
            @if ($order->medidas_bosquejo)
                <p class="text-slate-200">{{ $order->medidas_bosquejo }}</p>
            @endif
            @if ($canValidate)
                <div class="pt-1 space-y-2">
                    <x-ui.dropzone
                        name="archivo"
                        id="dz-survey-{{ $order->id }}"
                        label="Dibujo de levantamiento (.pdf, .dwg, .jpg, .png)"
                        wire-model="archivo"
                        :file="$archivo"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        :required="true"
                        clear-action="$set('archivo', null)"
                    />
                    <div class="flex justify-end">
                        <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadSurveyDrawing({{ $order->id }})" wire:loading.attr="disabled" :disabled="! $archivo">
                            Acreditar dibujo de levantamiento
                        </x-ui.btn>
                    </div>
                </div>
            @endif
        </div>
    @elseif ($needsEngRelease)
        <div class="rounded-xl border border-ember-500/45 bg-ember-500/10 p-3 text-xs space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-ember-400">Bloqueado: pendiente 1ª Validación de Ingeniería</span>
                @if ($order->requiresDoubleModelRelease())
                    <x-ui.badge :variant="$hasModelDrawing ? 'ok' : 'warn'">
                        {{ $hasModelDrawing ? 'Dibujo de modelo adjunto' : 'Falta Dibujo de modelo' }}
                    </x-ui.badge>
                @endif
            </div>
            <p class="text-slate-200">
                Realiza primero la 1ª validación técnica en <strong>Validación de Ingeniería</strong> y luego la 2ª validación en <strong>Control de calidad</strong> antes de capturar la Hoja de Proceso.
            </p>
        </div>
    @elseif (! $gateReleased)
        <div class="rounded-xl border border-warn/35 bg-warn/10 px-3 py-2 text-xs text-warn">
            <strong>Bloqueado por paso anterior pendiente:</strong> Control de calidad debe liberar primero el modelo antes de poder capturar o aprobar la Hoja de Proceso.
        </div>
    @endif

    {{-- Documentación técnica (planos, dibujo/bosquejo, acreditación) --}}
    <div class="rounded-xl bg-white/3 border border-white/10 p-3 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <span class="text-label">Planos y evidencias ({{ $attachments->count() }})</span>
            @if ($canValidate)
                <x-ui.btn size="sm" variant="ghost" icon="action.upload_file" wire:click="selectForUpload({{ $order->id }})">
                    {{ $isUploadingHere ? 'Cerrar carga' : 'Adjuntar archivo técnico' }}
                </x-ui.btn>
            @endif
        </div>

        @if ($attachments->isNotEmpty())
            <div class="space-y-1.5">
                @foreach ($attachments as $att)
                    @php
                        $canReplaceAtt = $canValidate
                            && in_array($att->categoria, \App\Livewire\Engineering\TechnicalValidation::OWN_ATTACHMENT_CATEGORIES, true);
                    @endphp
                    <x-ui.attachment-row
                        wire:key="att-{{ $att->id }}"
                        :attachment="$att"
                        :can-replace="$canReplaceAtt"
                        :replace-action="'selectForReplace(' . $order->id . ', ' . $att->id . ')'"
                    />
                @endforeach
            </div>
        @else
            <p class="text-meta">Sin planos adjuntos.</p>
        @endif

        @if ($isUploadingHere)
            <div class="pt-3 border-t border-white/10 space-y-3">
                @if ($replaceAttachmentId)
                    <div class="rounded-lg border border-ember-500/35 bg-ember-500/10 px-3 py-1.5 text-xs text-ember-300">
                        Reemplazando documento existente (el archivo anterior se sustituye conservando trazabilidad en bitácora).
                    </div>
                @endif
                <div class="min-w-0">
                    <label class="{{ Presets::get('field.label') }}">Categoría</label>
                    <select wire:model.live="categoria" @disabled($replaceAttachmentId !== null) class="{{ Presets::cls('field.control') }}">
                        @foreach ($categoryOptions as $k => $v)
                            <option wire:key="cat-{{ $k }}" value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($replaceAttachmentId)
                    <x-ui.dropzone
                        name="archivo"
                        id="dz-eng-rep-{{ $order->id }}"
                        label="Archivo de reemplazo (.pdf, .dwg, .jpg, .png)"
                        wire-model="archivo"
                        :file="$archivo"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        :required="true"
                        clear-action="$set('archivo', null)"
                    />
                @else
                    <x-ui.dropzone
                        name="archivos"
                        id="dz-eng-{{ $order->id }}"
                        label="Archivo(s) técnico(s) (.pdf, .dwg, .jpg, .png)"
                        wire-model="archivos"
                        :file="$archivos"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        hint="Puedes arrastrar o seleccionar varios archivos a la vez (máx. 20 MB c/u)."
                        :multiple="true"
                        :required="true"
                        clear-action="$set('archivos', [])"
                    />
                @endif
                <x-ui.field name="archivoNotas" label="Nota del plano (opcional)" wire:model.blur="archivoNotas" />
                <div class="flex justify-end">
                    <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadAttachment" wire:loading.attr="disabled" :disabled="$replaceAttachmentId ? ! $archivo : empty($archivos)">
                        {{ $replaceAttachmentId ? 'Reemplazar documento' : 'Subir documento(s)' }}
                    </x-ui.btn>
                </div>
            </div>
        @endif
    </div>

    {{-- Formulario de Hoja de Proceso (solo si Calidad ya liberó, o si Master marca el check obligatorio) --}}
    @php
        $masterSheetOverride = $isMaster && ! empty($masterOverrideByOrder[$order->id]);
        $canEditProcessSheet = $canValidate && ($gateReleased || $masterSheetOverride);
    @endphp

    @if ($isMaster && ! $gateReleased && ! $sheetDone)
        <x-ui.master-override-check
            wire-model="masterOverrideByOrder.{{ $order->id }}"
            pending-label="la 2ª validación y liberación en Control de calidad"
        />
    @endif

    @if ($canEditProcessSheet)
        <div data-dirty-guard class="space-y-2.5 pt-2 border-t border-white/10">
            <div class="text-label">Datos de Hoja de Proceso</div>
            <div class="grid gap-2 sm:grid-cols-2">
                <input
                    type="text"
                    wire:model.blur="sheetByOrder.{{ $order->id }}.alimentacion"
                    placeholder="Alimentación (mazarotas / canales)…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                />
                <input
                    type="text"
                    wire:model.blur="sheetByOrder.{{ $order->id }}.camisa"
                    placeholder="Camisa exotérmica / aislante…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                />
                <input
                    type="text"
                    wire:model.blur="sheetByOrder.{{ $order->id }}.simulacion"
                    placeholder="Simulación / solidificación…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                />
                <input
                    type="text"
                    wire:model.blur="sheetByOrder.{{ $order->id }}.metodo_moldeo"
                    placeholder="Método de moldeo (arena / resina)…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                />
                <input
                    type="text"
                    wire:model.blur="sheetByOrder.{{ $order->id }}.temperatura_vaciado"
                    placeholder="Temperatura de vaciado (°C)…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                />
                <input
                    type="text"
                    wire:model.blur="sheetByOrder.{{ $order->id }}.notas_proceso"
                    placeholder="Notas generales de proceso…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.process-sheet', $order)">
                    PDF Hoja
                </x-ui.btn>

                <div class="flex flex-wrap gap-1.5">
                    <x-ui.btn size="sm" variant="ghost" icon="action.save" wire:click="saveProcessSheet({{ $order->id }}, false)" data-dirty-submit disabled>
                        Guardar borrador
                    </x-ui.btn>
                    @if (! $sheetDone)
                        <x-ui.btn size="lg" variant="secondary" icon="action.check_off" wire:click="saveProcessSheet({{ $order->id }}, true)">
                            Aprobar y enviar a Producción
                        </x-ui.btn>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
            <span class="text-meta">
                @if ($order->dibujo_estado === 'levantamiento_ingenieria')
                    En levantamiento de dibujo técnico
                @elseif ($needsEngRelease)
                    En turno de 1ª Validación de Ingeniería
                @elseif (! $gateReleased)
                    En turno de Control de calidad
                @else
                    Hoja de Proceso en solo lectura
                @endif
            </span>
            <div>
                @if ($needsEngRelease)
                    <x-ui.btn size="sm" variant="primary" icon="nav.engineering_validation" :href="route('engineering.validation', ['filtro' => 'pending', 'q' => $order->codigo])">
                        Ir a Validación de Ingeniería
                    </x-ui.btn>
                @elseif (! $gateReleased && $order->dibujo_estado !== 'levantamiento_ingenieria')
                    <x-ui.btn size="sm" variant="primary" icon="nav.quality" :href="route('quality.center', ['q' => $order->codigo])">
                        Ir a Control de calidad
                    </x-ui.btn>
                @else
                    <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.process-sheet', $order)">
                        PDF Hoja de Proceso
                    </x-ui.btn>
                @endif
            </div>
        </div>
    @endif
</x-ui.card>
