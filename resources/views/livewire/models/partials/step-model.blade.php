@php
    use App\Support\Ui\Presets;

    $openCar = $eval['open_car'];
    $isClientBranch = $order->flujo_entrada === 'con_modelo' && $openCar === null;
@endphp

@if ($isClientBranch)
    <div class="rounded-xl border border-ember-500/35 bg-ember-500/10 p-4 space-y-4">
        <div class="flex items-start gap-3">
            <span class="h-10 w-10 rounded-xl border border-ember-500/40 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                <x-ui.icon name="action.view" size="md" />
            </span>
            <div>
                <h3 class="text-section text-slate-50">Paso requerido: Acreditación física del modelo del cliente</h3>
                <p class="text-meta mt-0.5">
                    Sube la fotografía para acreditar en qué condiciones físicas llegó el modelo y enviarlo a revisión de Calidad.
                </p>
            </div>
        </div>

        @if ($canAccreditClientModel)
            <x-ui.dropzone
                name="modelPhotoFile"
                label="Foto del modelo entregado por el cliente"
                wire-model="modelPhotoFile"
                :file="$modelPhotoFile"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                hint="Fotografía en JPG, PNG, WEBP o ficha PDF (máx. 20 MB)"
                clear-action="clearModelPhotoFile"
                required
            />

            <x-ui.field
                name="modelNotes"
                label="Condiciones físicas del modelo (opcional)"
                wire:model.blur="modelNotes"
                placeholder="Ej. Completo, sin fisuras, incluye 2 cajas de corazones…"
                autocomplete="off"
            />

            <div class="flex justify-end">
                <x-ui.btn
                    size="sm"
                    variant="primary"
                    icon="action.upload_file"
                    wire:click="accreditClientModel({{ $order->id }})"
                    wire:loading.attr="disabled"
                    :disabled="! $modelPhotoFile"
                >
                    Acreditar modelo y enviar a Calidad
                </x-ui.btn>
            </div>
        @endif
    </div>
@else
    <div class="rounded-xl border {{ $openCar ? 'border-bad/45 bg-bad/10' : 'border-ember-500/35 bg-ember-500/10' }} p-4 space-y-4">
        <div class="flex items-start gap-3">
            <span class="h-10 w-10 rounded-xl border {{ $openCar ? 'border-bad/45 bg-bad/15 text-bad' : 'border-ember-500/40 bg-ember-500/15 text-ember-400' }} flex items-center justify-center shrink-0">
                <x-ui.icon name="{{ $openCar ? 'state.car' : 'phase.model_fabrication' }}" size="md" />
            </span>
            <div>
                <h3 class="text-section text-slate-50">
                    {{ $openCar ? "Corrección de {$openCar->tipo} {$openCar->codigo}" : 'Paso requerido: Fabricación de modelo' }}
                </h3>
                <p class="text-meta mt-0.5">
                    {{ $openCar
                        ? 'Calidad rechazó el modelo. Registra la solución aplicada y reenvía a Liberación de Calidad.'
                        : 'El dibujo ya está acreditado. Registra la terminación de fabricación interna o de proveedor externo para pasar a Calidad.' }}
                </p>
            </div>
        </div>

        @if ($openCar)
            <div class="rounded-xl border border-bad/40 bg-ink-950/70 p-3 text-xs space-y-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold text-bad">{{ $openCar->tipo }} {{ $openCar->codigo }} · Ciclo #{{ $openCar->numero_ciclo }}</span>
                    @if ($openCar->proveedor_externo)
                        <x-ui.badge variant="warn">Proveedor: {{ $openCar->proveedor_externo }}</x-ui.badge>
                    @endif
                </div>
                <p class="text-slate-100"><strong>Motivo del rechazo:</strong> {{ $openCar->motivo }}</p>
                @if ($openCar->accion_requerida)
                    <p class="text-slate-300"><strong>Acción requerida:</strong> {{ $openCar->accion_requerida }}</p>
                @endif
            </div>
        @endif

        @if ($canFabricateModel)
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="min-w-0">
                    <label class="{{ Presets::get('field.label') }}">{{ $openCar ? 'Responsable de la corrección' : 'Quién fabricó el modelo' }}</label>
                    <select wire:model.live="fabricationOrigin" class="{{ Presets::cls('field.control') }}">
                        <option value="fabricacion_interna">{{ $openCar ? 'Reparación interna' : 'Fabricación interna' }}</option>
                        <option value="proveedor_externo">Proveedor externo</option>
                        @if ($order->flujo_entrada === 'con_modelo')
                            <option value="cliente">Modelo del cliente reparado</option>
                        @endif
                    </select>
                </div>
                <x-ui.field
                    name="fabricationNotes"
                    :label="$openCar ? 'Notas de la reparación (opcional)' : 'Notas de fabricación (opcional)'"
                    wire:model.blur="fabricationNotes"
                    placeholder="Ej. Modelo terminado con ángulos de salida verificados"
                    autocomplete="off"
                />
            </div>

            @if ($openCar)
                <x-ui.field
                    name="carSolution"
                    label="Corrección aplicada para atender {{ $openCar->tipo }}"
                    wire:model.live.debounce.200ms="carSolution"
                    placeholder="Describe exactamente qué se corrigió en el modelo…"
                    autocomplete="off"
                    required
                />
            @endif

            <x-ui.dropzone
                name="fabricationPhotoFile"
                :label="$openCar ? 'Evidencia fotográfica de la reparación (opcional)' : 'Foto del modelo terminado (opcional)'"
                wire-model="fabricationPhotoFile"
                :file="$fabricationPhotoFile"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                hint="Adjunta foto del modelo terminado o reparado (JPG, PNG, WEBP o PDF)."
                clear-action="clearFabricationPhotoFile"
            />

            <div class="flex justify-end">
                <x-ui.btn
                    size="sm"
                    variant="primary"
                    icon="action.check_off"
                    wire:click="sendFabricationToQuality({{ $order->id }})"
                    wire:loading.attr="disabled"
                >
                    {{ $openCar ? "Atender {$openCar->tipo} y reenviar a Calidad" : 'Enviar modelo a Liberación de Calidad' }}
                </x-ui.btn>
            </div>
        @endif
    </div>
@endif

