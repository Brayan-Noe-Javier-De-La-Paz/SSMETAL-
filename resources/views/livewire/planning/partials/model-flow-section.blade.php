@php
    use App\Support\Ui\Presets;

    $isModelOnly = $tipo_pedido === 'modelo';
    $effectiveFlow = $isModelOnly ? 'sin_modelo' : $flujo_entrada;
@endphp

<div class="space-y-4">
    @if ($tipo_pedido === '')
        <div class="rounded-xl border border-white/10 bg-white/3 p-4 flex items-center gap-3 text-sm text-slate-300">
            <span class="h-10 w-10 rounded-xl border border-white/15 bg-white/5 text-ember-400 flex items-center justify-center shrink-0">
                <x-ui.icon name="phase.model_fabrication" size="md" />
            </span>
            <div>
                <span class="text-section text-ember-400 block">5. Requisitos del modelo</span>
                Selecciona primero el <strong>Tipo de pedido</strong> en el paso 4 para desplegar las opciones correspondientes.
            </div>
        </div>
    @else
        @if (! $isModelOnly)
            <div class="flex items-start gap-3">
                <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                    <x-ui.icon name="phase.model_fabrication" size="md" />
                </span>
                <div>
                    <div class="text-section text-ember-400">5. ¿Necesitan fabricar el modelo? <span aria-hidden="true">*</span></div>
                    <p class="text-meta">Indica si se debe fabricar un modelo nuevo o si el cliente entrega el modelo físico.</p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <button
                    type="button"
                    wire:click="$set('flujo_entrada', 'sin_modelo')"
                    class="text-left rounded-xl border p-4 transition cursor-pointer {{ $flujo_entrada === 'sin_modelo' ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/5' }}"
                >
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-semibold text-slate-50 flex items-center gap-3">
                            <span class="h-11 w-11 rounded-xl border border-warn/35 bg-warn/15 text-warn flex items-center justify-center shrink-0">
                                <x-ui.icon name="phase.drawing" size="lg" />
                            </span>
                            <span>Sí · Necesitan fabricar el modelo</span>
                        </span>
                        <x-ui.badge variant="warn">Dibujo obligatorio en flujo</x-ui.badge>
                    </div>
                    <p class="text-meta mt-2">Flujo secuencial: Dibujo o levantamiento en Ingeniería → Fabricación de modelo → Control de calidad → Hoja de Proceso.</p>
                </button>

                <button
                    type="button"
                    wire:click="$set('flujo_entrada', 'con_modelo')"
                    class="text-left rounded-xl border p-4 transition cursor-pointer {{ $flujo_entrada === 'con_modelo' ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/5' }}"
                >
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-semibold text-slate-50 flex items-center gap-3">
                            <span class="h-11 w-11 rounded-xl border border-ok/35 bg-ok/15 text-ok flex items-center justify-center shrink-0">
                                <x-ui.icon name="action.view" size="lg" />
                            </span>
                            <span>No · El cliente entrega el modelo</span>
                        </span>
                        <x-ui.badge variant="ok">Foto de acreditación</x-ui.badge>
                    </div>
                    <p class="text-meta mt-2">Flujo secuencial: Foto de condiciones físicas del modelo → Control de calidad → Hoja de Proceso.</p>
                </button>
            </div>
            @error('flujo_entrada')
                <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
            @enderror
        @else
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-start gap-3">
                    <span class="h-10 w-10 rounded-xl border border-warn/35 bg-warn/15 text-warn flex items-center justify-center shrink-0">
                        <x-ui.icon name="phase.model_fabrication" size="md" />
                    </span>
                    <div>
                        <div class="text-section text-ember-400">5. Requisitos de fabricación del modelo</div>
                        <p class="text-meta">Modo <strong>Solo Modelo</strong>: requiere dibujo acreditado antes de fabricar y concluye al liberar Calidad.</p>
                    </div>
                </div>
                <x-ui.badge variant="warn" icon="phase.model_fabrication">Fabricación obligatoria</x-ui.badge>
            </div>
        @endif

        @if ($effectiveFlow === 'sin_modelo')
            <div class="rounded-xl bg-white/5 border border-ember-500/25 p-4 space-y-4">
                <div class="flex items-center gap-2 text-section text-ember-400">
                    <x-ui.icon name="phase.drawing" size="md" />
                    <span>Dibujo y especificaciones iniciales</span>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.dropzone
                        name="evidencia_archivos"
                        label="Dibujo(s) o plano(s) de la pieza (opcional aquí)"
                        wire-model="evidencia_archivos"
                        :file="$evidencia_archivos"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        hint="Puedes subir uno o varios archivos PDF, DWG o imagen (máx. 20 MB c/u). Si aún no los tienes, se solicitarán en Dibujos y modelos."
                        :multiple="true"
                        clear-action="$set('evidencia_archivos', [])"
                    />
                    <x-ui.field
                        name="cotizacion_modelo"
                        label="Alcance del modelo (opcional)"
                        wire:model.blur="cotizacion_modelo"
                        placeholder="Ej. Modelo en madera con 2 cajas de corazones"
                        help="Describe qué incluye el herramental (material, cajas de corazones, placa o modificaciones)."
                        autocomplete="off"
                    />
                </div>

                <x-ui.field
                    name="medidas_bosquejo"
                    label="Notas o medidas de referencia (opcional)"
                    type="textarea"
                    wire:model.live.debounce.250ms="medidas_bosquejo"
                    placeholder="Ej. Diámetro ext. 320 mm, barreno central 80 mm, indicaciones para Ingeniería…"
                    autocomplete="off"
                />
            </div>
        @elseif ($effectiveFlow === 'con_modelo')
            <div class="rounded-xl bg-white/5 border border-white/10 p-4 space-y-4">
                <div class="flex items-center gap-2 text-section text-ember-400">
                    <x-ui.icon name="action.view" size="md" />
                    <span>Acreditación física del modelo entregado por cliente</span>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.dropzone
                        name="evidencia_archivos"
                        label="Foto(s) del modelo físico (opcional aquí)"
                        wire-model="evidencia_archivos"
                        :file="$evidencia_archivos"
                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                        hint="Puedes subir una o varias fotos que acrediten cómo llegó el modelo (JPG, PNG, WEBP o PDF)."
                        :multiple="true"
                        clear-action="$set('evidencia_archivos', [])"
                    />
                    <x-ui.dropzone
                        name="dibujo_cliente_archivos"
                        label="Dibujo(s) o plano(s) del cliente (opcional)"
                        wire-model="dibujo_cliente_archivos"
                        :file="$dibujo_cliente_archivos"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        hint="Puedes subir uno o varios planos o dibujos entregados por el cliente."
                        :multiple="true"
                        clear-action="$set('dibujo_cliente_archivos', [])"
                    />
                </div>

                <x-ui.field
                    name="acreditacion_visual_notas"
                    label="Condiciones físicas del modelo (opcional)"
                    wire:model.blur="acreditacion_visual_notas"
                    placeholder="Ej. Modelo completo en buen estado, incluye 2 cajas de corazones"
                    autocomplete="off"
                />
            </div>
        @endif

        @if ($effectiveFlow !== '')
            <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-3">
                <div class="text-label text-slate-200">Régimen de validación del modelo (Ingeniería → Calidad)</div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <button
                        type="button"
                        wire:click="$set('es_proyecto_nuevo', false)"
                        class="text-left rounded-xl border p-3.5 transition cursor-pointer {{ ! $es_proyecto_nuevo ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-ink-950/50 hover:bg-white/5' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-sm text-slate-50">Pieza repetitiva de línea</span>
                            <x-ui.badge variant="info">1ª Ing. → 2ª Calidad</x-ui.badge>
                        </div>
                        <p class="text-meta mt-1">Ingeniería realiza 1ª validación técnica y envía a Control de calidad para la 2ª validación.</p>
                    </button>
                    <button
                        type="button"
                        wire:click="$set('es_proyecto_nuevo', true)"
                        class="text-left rounded-xl border p-3.5 transition cursor-pointer {{ $es_proyecto_nuevo ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-ink-950/50 hover:bg-white/5' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-sm text-slate-50">Proyecto nuevo o prototipo</span>
                            <x-ui.badge variant="ember">Exige Dibujo de modelo</x-ui.badge>
                        </div>
                        <p class="text-meta mt-1">Además de la doble validación (1º Ingeniería y 2º Calidad), exige adjuntar el Dibujo de modelo con contracción y sobrematerial.</p>
                    </button>
                </div>
            </div>

            <div class="rounded-xl border border-info/30 bg-info/10 p-3.5 text-xs text-slate-200 flex items-start gap-2.5">
                <x-ui.icon name="state.info" size="md" class="text-info shrink-0 mt-0.5" />
                <span>
                    Si aún no cuentas con el dibujo o la foto del modelo, puedes registrar el pedido ahora y completarlo paso a paso en <strong>Flujo de modelos</strong>. Ningún pedido podrá fabricarse ni planearse sin cumplir la secuencia completa.
                </span>
            </div>
        @endif
    @endif
</div>
