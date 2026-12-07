@php
    use App\Support\Ui\Presets;

    $isModelOnly = $tipo_pedido === 'modelo';
    $effectiveFlow = $isModelOnly ? 'sin_modelo' : $flujo_entrada;
    $showExceptionBox = $confirmar_sin_evidencia || $errors->has('evidencia') || $errors->has('motivo_excepcion_evidencia');
@endphp

<div class="space-y-4">
    @if ($tipo_pedido === '')
        <div class="rounded-xl border border-white/10 bg-white/3 p-4 flex items-center gap-3 text-sm text-slate-300">
            <span class="h-10 w-10 rounded-xl border border-white/15 bg-white/5 text-ember-400 flex items-center justify-center shrink-0">
                <x-ui.icon name="phase.model_fabrication" size="md" />
            </span>
            <div>
                <span class="text-section text-ember-400 block">3. Requisitos del modelo</span>
                Selecciona primero el <strong>Tipo de pedido</strong> en el paso 2 para desplegar las opciones correspondientes.
            </div>
        </div>
    @else
        @if (! $isModelOnly)
            <div class="flex items-start gap-3">
                <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                    <x-ui.icon name="phase.model_fabrication" size="md" />
                </span>
                <div>
                    <div class="text-section text-ember-400">3. ¿Necesitan fabricar el modelo? <span aria-hidden="true">*</span></div>
                    <p class="text-meta">Indica si se debe fabricar un modelo nuevo o si ya existe un modelo físico en almacén o del cliente.</p>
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
                        <x-ui.badge variant="warn">Plano o medidas</x-ui.badge>
                    </div>
                    <p class="text-meta mt-2">Pide plano o medidas → se envía a Fabricación de Modelo → pasa a Liberación de Calidad → Hoja de Proceso.</p>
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
                            <span>No · Ya existe modelo</span>
                        </span>
                        <x-ui.badge variant="ok">Acreditación visual</x-ui.badge>
                    </div>
                    <p class="text-meta mt-2">Selecciona el modelo existente y sube su foto física → pasa a Liberación de Calidad → Hoja de Proceso.</p>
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
                        <div class="text-section text-ember-400">3. Requisitos de fabricación del modelo</div>
                        <p class="text-meta">Modo <strong>Solo Modelo</strong>: requiere plano o medidas de fabricación y concluye en Calidad.</p>
                    </div>
                </div>
                <x-ui.badge variant="warn" icon="phase.model_fabrication">Fabricación obligatoria</x-ui.badge>
            </div>
        @endif

        @if ($effectiveFlow === 'sin_modelo')
            <div class="rounded-xl bg-white/5 border border-ember-500/25 p-4 space-y-4">
                <div class="flex items-center gap-2 text-section text-ember-400">
                    <x-ui.icon name="phase.drawing" size="md" />
                    <span>Plano y especificaciones para fabricar el modelo</span>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.dropzone
                        name="evidencia_archivo"
                        label="Plano o dibujo de la pieza"
                        wire-model="evidencia_archivo"
                        :file="$evidencia_archivo"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        hint="Sube el plano técnico o croquis en PDF, DWG, JPG, PNG o WEBP (máx. 20 MB)"
                        clear-action="clearEvidenceFile"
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
                    label="Medidas y detalles de fabricación"
                    type="textarea"
                    wire:model.live.debounce.250ms="medidas_bosquejo"
                    placeholder="Ej. Diámetro ext. 320 mm, barreno central 80 mm, altura total 145 mm, tolerancias…"
                    help="Indispensable si no adjuntas plano técnico."
                    autocomplete="off"
                />
            </div>
        @elseif ($effectiveFlow === 'con_modelo')
            <div class="rounded-xl bg-white/5 border border-white/10 p-4 space-y-4">
                <div class="flex items-center gap-2 text-section text-ember-400">
                    <x-ui.icon name="nav.warehouse" size="md" />
                    <span>Concentrado de modelos y acreditación visual</span>
                </div>

                {{-- Buscador dual: inline al escribir + mini ventana modal dentro de la vista --}}
                <div class="space-y-2">
                    @if ($selectedWarehouseModel)
                        @php
                            $loc = collect([$selectedWarehouseModel->zona, $selectedWarehouseModel->estante, $selectedWarehouseModel->repisa])->filter()->implode(' · ');
                        @endphp
                        <div class="rounded-xl border border-ok/40 bg-ok/10 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="h-10 w-10 rounded-xl border border-ok/40 bg-ok/15 text-ok flex items-center justify-center shrink-0">
                                    <x-ui.icon name="nav.warehouse" size="md" />
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-slate-50 num truncate">
                                        {{ $selectedWarehouseModel->codigo_interno }} · {{ $selectedWarehouseModel->nombre }}
                                    </div>
                                    <div class="text-meta flex items-center gap-1.5">
                                        <x-ui.icon name="field.location" size="sm" class="text-ok" />
                                        <span>{{ $loc ?: 'Sin ubicación registrada en almacén' }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-ui.btn size="sm" variant="ghost" icon="action.search" x-on:click="$dispatch('open-modal', 'warehouse-model-picker')">
                                    Cambiar en ventana
                                </x-ui.btn>
                                <x-ui.btn size="sm" variant="ghost" wire:click="clearWarehouseModel">Quitar</x-ui.btn>
                            </div>
                        </div>
                    @else
                        <div class="flex flex-wrap items-end gap-2">
                            <div class="flex-1 min-w-60">
                                <x-ui.field
                                    name="modelSearch"
                                    label="Buscar en Concentrado de Modelos (Almacén)"
                                    wire:model.live.debounce.250ms="modelSearch"
                                    placeholder="Si conoces el código o nombre escríbelo aquí…"
                                    autocomplete="off"
                                />
                            </div>
                            <x-ui.btn
                                size="md"
                                variant="secondary"
                                icon="action.search"
                                x-on:click="$dispatch('open-modal', 'warehouse-model-picker')"
                            >
                                Buscar en ventana
                            </x-ui.btn>
                        </div>

                        @if (trim($modelSearch) !== '')
                            <div class="rounded-xl border border-white/15 bg-ink-950/90 overflow-hidden">
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 border-b border-white/10 bg-white/4 text-xs">
                                    <span class="text-meta num">Coincidencias: {{ $warehouseModels->count() }} de {{ $warehouseModelsTotal }}</span>
                                    <button
                                        type="button"
                                        x-on:click="$dispatch('open-modal', 'warehouse-model-picker')"
                                        class="text-ember-400 hover:underline font-medium cursor-pointer"
                                    >
                                        Ver más en ventana →
                                    </button>
                                </div>
                                @if ($warehouseModels->isNotEmpty())
                                    <div class="max-h-48 overflow-y-auto divide-y divide-white/10">
                                        @foreach ($warehouseModels as $wm)
                                            @php
                                                $wmLoc = collect([$wm->zona, $wm->estante, $wm->repisa])->filter()->implode(' / ');
                                            @endphp
                                            <button
                                                type="button"
                                                wire:key="wm-inline-{{ $wm->id }}"
                                                wire:click="selectWarehouseModel({{ $wm->id }})"
                                                class="w-full text-left px-3 py-2 text-xs hover:bg-white/8 transition flex flex-wrap items-center justify-between gap-2 cursor-pointer"
                                            >
                                                <div class="min-w-0">
                                                    <div class="font-medium text-slate-100 truncate num">
                                                        {{ $wm->codigo_interno }} · {{ $wm->nombre }}
                                                    </div>
                                                    @if ($wm->client || $wm->product)
                                                        <div class="text-meta truncate">
                                                            {{ collect([$wm->client?->nombre, $wm->product?->nombre])->filter()->implode(' · ') }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <span class="text-meta shrink-0">{{ $wmLoc ?: 'Sin ubicación' }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="p-3 text-xs text-slate-300">
                                        Sin coincidencias para «{{ $modelSearch }}». Usa <strong>Buscar en ventana</strong> para explorar por cliente o ubicación.
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.dropzone
                        name="evidencia_archivo"
                        label="Foto del modelo físico (imagen o PDF)"
                        wire-model="evidencia_archivo"
                        :file="$evidencia_archivo"
                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                        hint="Sube una fotografía del modelo o su ficha técnica en JPG, PNG, WEBP o PDF (máx. 20 MB)"
                        clear-action="clearEvidenceFile"
                        required
                    />
                    <x-ui.dropzone
                        name="dibujo_cliente_archivo"
                        label="Plano del cliente (opcional)"
                        wire-model="dibujo_cliente_archivo"
                        :file="$dibujo_cliente_archivo"
                        accept=".pdf,.dwg,.jpg,.jpeg,.png,.webp"
                        hint="Adjúntalo solo si el cliente también entregó el plano técnico de la pieza"
                        clear-action="clearClientDrawingFile"
                    />
                </div>

                <x-ui.field
                    name="acreditacion_visual_notas"
                    label="Estado físico del modelo (opcional)"
                    wire:model.blur="acreditacion_visual_notas"
                    placeholder="Ej. Modelo completo en buen estado, incluye 2 cajas de corazones"
                    autocomplete="off"
                />
            </div>
        @endif

        @if ($effectiveFlow !== '')
            <div class="rounded-xl border {{ $showExceptionBox ? 'border-warn/45 bg-warn/10' : 'border-white/10 bg-white/3' }} p-3.5 space-y-2.5">
                @error('evidencia')
                    <p class="text-sm font-medium text-bad" role="alert">{{ $message }}</p>
                @enderror

                <label class="inline-flex items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
                    <input type="checkbox" wire:model.live="confirmar_sin_evidencia" class="h-4 w-4 rounded border-white/20 bg-ink-900">
                    <x-ui.icon name="action.confirm_override" size="md" class="text-warn shrink-0" />
                    <span>
                        {{ $effectiveFlow === 'sin_modelo'
                            ? 'Registrar pedido sin plano ni medidas por el momento'
                            : 'Registrar pedido sin foto del modelo por el momento' }}
                    </span>
                </label>

                @if ($showExceptionBox)
                    <div class="text-xs text-warn flex items-start gap-2">
                        <x-ui.icon name="state.warn" size="sm" class="shrink-0 mt-0.5" />
                        <span>Advertencia: el pedido avanzará con documentación pendiente. Indica el motivo para que Fabricación y Calidad sepan qué esperar.</span>
                    </div>

                    <x-ui.field
                        name="motivo_excepcion_evidencia"
                        :label="$effectiveFlow === 'sin_modelo' ? 'Motivo para continuar sin plano ni medidas' : 'Motivo para continuar sin foto del modelo'"
                        wire:model.live.debounce.250ms="motivo_excepcion_evidencia"
                        placeholder="Ej. El cliente envía el plano mañana a primera hora…"
                        autocomplete="off"
                        required
                    />
                @endif
            </div>
        @endif
    @endif
</div>
