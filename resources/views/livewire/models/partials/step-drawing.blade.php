@php
    $isSurvey = $eval['current_stage'] === 'levantamiento_ingenieria';
@endphp

@if ($isSurvey)
    <div class="rounded-xl border border-info/40 bg-info/10 p-4 space-y-4">
        <div class="flex items-start gap-3">
            <span class="h-10 w-10 rounded-xl border border-info/40 bg-info/15 text-info flex items-center justify-center shrink-0">
                <x-ui.icon name="nav.engineering" size="md" />
            </span>
            <div>
                <h3 class="text-section text-slate-50">Enviado a Ingeniería para levantamiento de dibujo</h3>
                <p class="text-meta mt-0.5">
                    Este pedido está en turno de Ingeniería para levantamiento en campo y carga del dibujo técnico. Una vez acreditado regresará automáticamente a Fabricación de modelo.
                </p>
            </div>
        </div>

        @if ($order->medidas_bosquejo)
            <div class="rounded-xl border border-white/10 bg-ink-950/60 p-3 text-xs text-slate-200">
                <span class="text-meta block">Notas de levantamiento:</span>
                {{ $order->medidas_bosquejo }}
            </div>
        @endif

        <div class="flex flex-wrap gap-2">
            <x-ui.btn
                size="sm"
                variant="primary"
                icon="nav.engineering"
                :href="route('engineering.index', ['estado' => 'drawing', 'q' => $order->codigo])"
            >
                Ir a Levantamiento en Ingeniería
            </x-ui.btn>
            <x-ui.btn
                size="sm"
                variant="ghost"
                icon="misc.rules"
                :href="route('orders.progress', $order)"
            >
                Ver progreso completo
            </x-ui.btn>
        </div>
    </div>
@else
    <div class="rounded-xl border border-warn/40 bg-warn/10 p-4 space-y-4">
        <div class="flex items-start gap-3">
            <span class="h-10 w-10 rounded-xl border border-warn/40 bg-warn/15 text-warn flex items-center justify-center shrink-0">
                <x-ui.icon name="phase.drawing" size="md" />
            </span>
            <div>
                <h3 class="text-section text-slate-50">Paso requerido: Acreditación de Dibujo</h3>
                <p class="text-meta mt-0.5">
                    Regla obligatoria: para fabricar un modelo debe existir un dibujo acreditado. Si no existe dibujo, envíalo a Ingeniería para levantamiento.
                </p>
            </div>
        </div>

        @if ($order->medidas_bosquejo)
            <div class="rounded-xl border border-white/10 bg-ink-950/60 p-3 text-xs text-slate-200">
                <span class="text-meta block">Notas de levantamiento:</span>
                {{ $order->medidas_bosquejo }}
            </div>
        @endif

        @if ($canUploadDrawing)
            <div class="rounded-xl border border-white/10 bg-ink-950/60 p-3.5 space-y-3">
                <div class="text-xs font-semibold text-ember-400">
                    Sí existe dibujo: subir para acreditar y desbloquear fabricación
                </div>

                <x-ui.dropzone
                    name="drawingFile"
                    label="Archivo de dibujo o plano"
                    wire-model="drawingFile"
                    :file="$drawingFile"
                    accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                    hint="PDF, DWG, JPG, PNG o WEBP (máx. 20 MB)"
                    clear-action="clearDrawingFile"
                    required
                />

                <x-ui.field
                    name="drawingNotes"
                    label="Notas técnicas del dibujo (opcional)"
                    wire:model.blur="drawingNotes"
                    placeholder="Ej. Plano revisado con tolerancias y ángulos de salida…"
                    autocomplete="off"
                />

                <div class="flex justify-end">
                    <x-ui.btn
                        size="sm"
                        variant="primary"
                        icon="action.upload_file"
                        wire:click="uploadDrawing({{ $order->id }})"
                        wire:loading.attr="disabled"
                        :disabled="! $drawingFile"
                    >
                        Acreditar dibujo y pasar a Modelo
                    </x-ui.btn>
                </div>
            </div>

            <div class="rounded-xl border border-white/10 bg-ink-950/40 p-3.5 space-y-3">
                <div class="text-xs font-semibold text-info">
                    No existe dibujo: enviar a Ingeniería para levantamiento en campo y creación de plano
                </div>

                <x-ui.field
                    name="surveyNotes"
                    label="Indicaciones para el levantamiento de Ingeniería"
                    type="textarea"
                    wire:model.live.debounce.200ms="surveyNotes"
                    placeholder="Ej. Tomar medidas de la pieza muestra en planta…"
                    autocomplete="off"
                    required
                />

                <div class="flex justify-end">
                    <x-ui.btn
                        size="sm"
                        variant="secondary"
                        icon="nav.engineering"
                        wire:click="sendToEngineeringSurvey({{ $order->id }})"
                        wire:loading.attr="disabled"
                    >
                        Enviar a Ingeniería para levantamiento
                    </x-ui.btn>
                </div>
            </div>
        @endif
    </div>
@endif
