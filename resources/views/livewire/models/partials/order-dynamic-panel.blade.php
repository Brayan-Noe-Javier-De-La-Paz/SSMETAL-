@php
    use App\Support\Format;
    use App\Support\Labels;

    $order = $selectedRow['order'] ?? null;
    $eval = $selectedRow['eval'] ?? null;
@endphp

@if (! $order || ! $eval)
    <x-ui.card variant="solid" class="flex-1 h-full flex items-center justify-center">
        <x-ui.empty
            icon="view.models_flow"
            title="Selecciona un pedido"
            hint="Haz clic en un pedido de la lista para ver sus archivos, su estado y lo que falta por completar."
        />
    </x-ui.card>
@else
    @php
        $po = $order->purchaseOrder;
        $stepsState = $eval['steps_state'];
        $stage = $eval['current_stage'];
        $openCar = $eval['open_car'];
        $milestones = [
            ['key' => 'oc_interna', 'label' => 'OC Interna'],
            ['key' => 'dibujo', 'label' => 'Dibujo'],
            ['key' => 'modelo', 'label' => 'Modelo'],
            ['key' => 'ingenieria_val', 'label' => '1ª Val. Ing.'],
            ['key' => 'calidad', 'label' => '2ª Val. Calidad'],
            ['key' => 'hoja_proceso', 'label' => 'Hoja Proceso'],
        ];
    @endphp

    <x-ui.card wire:key="mwf-panel-{{ $order->id }}" variant="raised" class="flex-1 min-h-0 h-full overflow-y-auto flex flex-col gap-3.5 p-4! sm:p-5!">
        {{-- Cabecera de la orden seleccionada --}}
        <div class="shrink-0 flex flex-wrap items-start justify-between gap-2 pb-2.5 border-b border-white/10">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-h2 text-slate-50 num">{{ $order->codigo }}</h2>
                    <x-ui.badge variant="neutral">{{ $po?->company?->codigo ?? Format::EMPTY }}</x-ui.badge>
                    @if ($po?->numero_interno)
                        <x-ui.badge variant="info" icon="field.purchase_number">OC Int: {{ $po->numero_interno }}</x-ui.badge>
                    @endif
                    @if ($order->isModelOnlyRoute())
                        <x-ui.badge variant="warn">Solo Modelo</x-ui.badge>
                    @endif
                </div>
                <div class="text-sm text-slate-200 mt-1">
                    <strong>{{ $order->product?->nombre ?? Format::EMPTY }}</strong>
                    @if ($order->material)
                        · {{ $order->material->nombre }}
                    @endif
                </div>
                <div class="text-meta">
                    Cliente: {{ $po?->client?->nombre ?? Format::EMPTY }}
                    @if ($po?->numero_externo)
                        · OC Ext: {{ $po->numero_externo }}
                    @endif
                    · Flujo: {{ Labels::get('entry_flow', $order->flujo_entrada) }}
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.internal-po', $order)" target="_blank">
                    PDF OC
                </x-ui.btn>
                <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">
                    Progreso
                </x-ui.btn>
            </div>
        </div>

        @if (filled($order->observaciones))
            <div class="shrink-0 rounded-xl border border-info/25 bg-info/8 px-3 py-2 text-xs text-slate-200">
                <span class="font-semibold text-info">Nota de Nuevo pedido:</span> {{ $order->observaciones }}
            </div>
        @endif

        {{-- Línea de hitos secuenciales --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-2">
            @foreach ($milestones as $m)
                @php
                    $st = $stepsState[$m['key']] ?? 'pending';
                    $cls = match ($st) {
                        'done' => 'border-ok/40 bg-ok/12 text-ok',
                        'current' => 'border-ember-500/50 bg-ember-500/15 text-ember-400',
                        'blocked' => 'border-bad/45 bg-bad/12 text-bad',
                        'skipped' => 'border-emerald-800/75 bg-emerald-950/65 text-emerald-300/85',
                        default => 'border-white/10 bg-white/3 text-slate-400',
                    };
                    $stText = match ($st) {
                        'done' => 'Listo',
                        'current' => 'En turno',
                        'blocked' => 'Atención',
                        'skipped' => 'No aplica',
                        default => 'Bloqueado',
                    };
                @endphp
                <div class="rounded-xl border px-2.5 py-2 text-center {{ $cls }}">
                    <div class="text-xs font-semibold truncate">{{ $m['label'] }}</div>
                    <div class="text-xs opacity-90 mt-0.5">{{ $stText }}</div>
                </div>
            @endforeach
        </div>

        {{-- Panel dinámico según lo que falte --}}
        @if (in_array($stage, ['dibujo', 'levantamiento_ingenieria'], true))
            @include('livewire.models.partials.step-drawing')
        @elseif ($stage === 'modelo')
            @include('livewire.models.partials.step-model')
        @elseif (in_array($stage, ['calidad', 'liberacion_ingenieria'], true))
            @include('livewire.models.partials.step-quality')
        @else
            @include('livewire.models.partials.step-process-gate')
        @endif

        {{-- Archivos cargados del pedido --}}
        <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-2.5">
            <div class="text-label">Documentos y evidencias del pedido ({{ $selectedAttachments->count() }})</div>
            @if ($selectedAttachments->isEmpty())
                <p class="text-meta">Aún no hay archivos adjuntos.</p>
            @else
                <div class="space-y-1.5">
                    @foreach ($selectedAttachments as $att)
                        @php
                            $canReplaceAtt = ($canReplaceModelAttachment ?? false)
                                && in_array($att->categoria, \App\Livewire\Models\ModelWorkflowBoard::OWN_ATTACHMENT_CATEGORIES, true);
                        @endphp
                        <x-ui.attachment-row
                            wire:key="mwf-att-{{ $att->id }}"
                            :attachment="$att"
                            :can-replace="$canReplaceAtt"
                            :replace-action="'selectAttachmentForReplace(' . $att->id . ')'"
                            :can-delete="$canReplaceAtt"
                            :delete-action="'deleteAttachment(' . $att->id . ')'"
                        />
                    @endforeach
                </div>
            @endif

            @if ($replaceAttachmentId)
                <div class="pt-3 border-t border-white/10 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-ember-500/35 bg-ember-500/10 px-3 py-1.5 text-xs text-ember-300">
                        <span>Reemplazando archivo de dibujo o modelo (conserva trazabilidad en bitácora).</span>
                        <button type="button" wire:click="cancelAttachmentReplace" class="underline hover:text-slate-100">Cancelar</button>
                    </div>
                    <x-ui.dropzone
                        name="replaceFile"
                        id="dz-mwf-replace-{{ $order->id }}"
                        label="Nuevo archivo (.pdf, .dwg, .jpg, .png)"
                        wire-model="replaceFile"
                        :file="$replaceFile"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        :required="true"
                        clear-action="$set('replaceFile', null)"
                    />
                    <x-ui.field name="replaceNotes" label="Nota del reemplazo (opcional)" wire:model.blur="replaceNotes" />
                    <div class="flex justify-end">
                        <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="replaceAttachment" wire:loading.attr="disabled" :disabled="! $replaceFile">
                            Reemplazar archivo
                        </x-ui.btn>
                    </div>
                </div>
            @endif
        </div>

        {{-- Historial de incidencias (desplegable) --}}
        @if ($order->carRequests->isNotEmpty())
            <div x-data="{ open: false }" class="rounded-xl border border-white/10 bg-white/3 overflow-hidden">
                <button
                    type="button"
                    x-on:click="open = !open"
                    :aria-expanded="open.toString()"
                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 text-left hover:bg-white/5 transition-colors cursor-pointer"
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

                <div x-show="open" x-cloak x-transition class="px-3.5 pb-3.5 pt-2 border-t border-white/10 space-y-2">
                    @foreach ($order->carRequests as $car)
                        <div wire:key="mwf-car-{{ $car->id }}" class="rounded-lg border border-white/10 bg-ink-950/60 p-2.5 text-xs space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-ui.badge group="car_type" :value="$car->tipo ?: 'CAR'" />
                                    <span class="font-mono font-semibold text-slate-100">{{ $car->codigo }} · Ciclo #{{ $car->numero_ciclo }}</span>
                                </div>
                                <x-ui.badge group="car_status" :value="$car->estado" />
                            </div>
                            <div class="text-meta">
                                Origen: {{ Labels::get('car_origin_category', $car->categoria_origen) }}
                                @if ($car->proveedor_externo)
                                    · Proveedor: <strong class="text-slate-200">{{ $car->proveedor_externo }}</strong>
                                @endif
                            </div>
                            <x-ui.car-summary compact :motivo="$car->motivo" :accion="$car->accion_requerida" />
                            @if ($car->solucion_aplicada)
                                <div class="rounded-lg border border-ok/25 bg-ok/6 px-2.5 py-1.5 space-y-0.5">
                                    <div class="text-xs font-semibold uppercase tracking-wider text-ok">Solución aplicada</div>
                                    <p class="text-slate-200 leading-relaxed">{{ \App\Support\CarDetailFormatter::parseSolution($car->solucion_aplicada)['texto_limpio'] }}</p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-ui.card>
@endif

