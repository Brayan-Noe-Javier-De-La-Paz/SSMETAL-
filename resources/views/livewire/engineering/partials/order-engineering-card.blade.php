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
                    <input type="file" wire:model="archivo" accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp" class="{{ Presets::cls('field.control') }} text-sm" />
                    <div class="flex justify-end">
                        <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadSurveyDrawing({{ $order->id }})" wire:loading.attr="disabled" :disabled="! $archivo">
                            Acreditar dibujo de levantamiento
                        </x-ui.btn>
                    </div>
                </div>
            @endif
        </div>
    @elseif ($needsEngRelease)
        <div class="rounded-xl border border-ember-500/45 bg-ember-500/10 p-3 text-xs space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-ember-400">1ª Liberación de modelo requerida (Proyecto nuevo / prototipo)</span>
                <x-ui.badge :variant="$hasModelDrawing ? 'ok' : 'warn'">
                    {{ $hasModelDrawing ? 'Dibujo de modelo adjunto' : 'Falta Dibujo de modelo' }}
                </x-ui.badge>
            </div>
            <p class="text-slate-200">
                Adjunta obligatoriamente el <strong>Dibujo de modelo</strong> (con contracción y sobrematerial) y registra la 1ª liberación de Ingeniería para habilitar la confirmación de Calidad.
            </p>
            @if ($canValidate)
                @if (! $hasModelDrawing)
                    <div class="flex justify-end">
                        <x-ui.btn size="sm" variant="secondary" icon="action.upload_file" wire:click="selectForUpload({{ $order->id }}, 'dibujo_modelo')">
                            Subir Dibujo de modelo
                        </x-ui.btn>
                    </div>
                @else
                    <div class="space-y-2 pt-1">
                        <input
                            type="text"
                            wire:model.blur="engReleaseNotesByOrder.{{ $order->id }}"
                            placeholder="Observaciones de liberación de Ingeniería (contracción, sobrematerial)…"
                            class="{{ Presets::cls('field.control') }} text-sm"
                        />
                        <div class="flex justify-end">
                            <x-ui.btn size="sm" variant="primary" icon="state.approved" wire:click="releaseEngineeringModel({{ $order->id }})" wire:loading.attr="disabled">
                                Aprobar 1ª liberación Ingeniería → Calidad
                            </x-ui.btn>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    @elseif (! $gateReleased)
        <div class="rounded-xl border border-warn/35 bg-warn/10 px-3 py-2 text-xs text-warn">
            Pendiente de liberación de modelo en Control de calidad. Puedes adjuntar planos y preparar borrador, pero no aprobar la Hoja de Proceso hasta su liberación.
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
            <ul class="space-y-1.5">
                @foreach ($attachments as $att)
                    <li wire:key="att-{{ $att->id }}" class="flex items-center justify-between gap-2 text-xs rounded-lg bg-white/3 px-2.5 py-1.5">
                        <div class="min-w-0 flex items-center gap-2">
                            <x-ui.badge variant="info">{{ strtoupper($att->extension) }}</x-ui.badge>
                            <span class="truncate text-slate-200" title="{{ $att->nombre_original }}">{{ $att->nombre_original }}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if (in_array(strtolower($att->extension), array_merge(AttachmentService::IMAGE_EXTENSIONS, ['pdf']), true))
                                <a href="{{ route('attachments.preview', $att) }}" target="_blank" class="text-slate-200 hover:underline font-medium">Ver</a>
                            @endif
                            <a href="{{ route('attachments.download', $att) }}" class="text-ember-400 hover:underline font-medium">Descargar</a>
                            @if ($canValidate)
                                <button type="button" wire:click="deleteAttachment({{ $att->id }})" class="text-bad hover:underline cursor-pointer">
                                    Quitar
                                </button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-meta">Sin planos adjuntos.</p>
        @endif

        @if ($isUploadingHere)
            <div class="pt-2 border-t border-white/10 space-y-2.5">
                <div class="grid gap-2 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label class="{{ Presets::get('field.label') }}">Categoría</label>
                        <select wire:model.live="categoria" class="{{ Presets::cls('field.control') }}">
                            @foreach ($categoryOptions as $k => $v)
                                <option wire:key="cat-{{ $k }}" value="{{ $k }}">{{ $v }}</option>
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
                <x-ui.field name="archivoNotas" label="Nota del plano (opcional)" wire:model.blur="archivoNotas" />
                <div class="flex justify-end">
                    <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadAttachment" wire:loading.attr="disabled" :disabled="! $archivo">
                        Subir documento
                    </x-ui.btn>
                </div>
            </div>
        @endif
    </div>

    {{-- Formulario de Hoja de Proceso --}}
    @if ($canValidate)
        <div class="space-y-2.5 pt-2 border-t border-white/10">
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
                <div class="flex flex-wrap gap-1.5">
                    <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">
                        Progreso
                    </x-ui.btn>
                    <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.process-sheet', $order)">
                        PDF Hoja
                    </x-ui.btn>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <x-ui.btn size="sm" variant="ghost" icon="action.save" wire:click="saveProcessSheet({{ $order->id }}, false)">
                        Guardar borrador
                    </x-ui.btn>
                    @if (! $sheetDone)
                        <x-ui.btn size="sm" variant="secondary" icon="action.check_off" wire:click="saveProcessSheet({{ $order->id }}, true)" :disabled="! $gateReleased">
                            Aprobar Hoja de Proceso → Producción
                        </x-ui.btn>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-white/10">
            <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.process-sheet', $order)">
                PDF Hoja de Proceso
            </x-ui.btn>
            <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">
                Ver progreso
            </x-ui.btn>
        </div>
    @endif
</x-ui.card>
