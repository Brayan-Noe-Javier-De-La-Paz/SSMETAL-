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
                    Sube la fotografía para acreditar en qué condiciones físicas llegó el modelo y enviarlo a Ingeniería.
                </p>
            </div>
        </div>

        @if ($canAccreditClientModel)
            <x-ui.dropzone
                name="modelPhotoFiles"
                label="Foto(s) del modelo entregado por el cliente"
                wire-model="modelPhotoFiles"
                :file="$modelPhotoFiles"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                hint="Puedes subir una o varias fotografías en JPG, PNG, WEBP o PDF (máx. 20 MB c/u)"
                :multiple="true"
                clear-action="$set('modelPhotoFiles', [])"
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
                    :disabled="empty($modelPhotoFiles) && ! $modelPhotoFile"
                >
                    Acreditar y enviar a Ingeniería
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
                        ? 'Calidad rechazó el modelo. Registra la solución aplicada y reenvíalo a Ingeniería.'
                        : 'El dibujo ya está acreditado. Registra la terminación del modelo para enviarlo a Ingeniería.' }}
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
                    :label="$openCar ? 'Notas de la reparación (opcional)' : 'Notas de fabricación (mín. 5 caracteres)'"
                    wire:model.live.debounce.250ms="fabricationNotes"
                    placeholder="Ej. Modelo terminado con ángulos de salida verificados"
                    autocomplete="off"
                    :required="! $openCar"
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
                :label="$openCar ? 'Evidencia fotográfica de la reparación' : 'Foto del modelo terminado'"
                wire-model="fabricationPhotoFile"
                :file="$fabricationPhotoFile"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                hint="Obligatorio: adjunta foto del modelo terminado o reparado (JPG, PNG, WEBP o PDF)."
                clear-action="clearFabricationPhotoFile"
                required
            />

            <label class="flex items-start gap-2.5 rounded-xl border border-white/10 bg-ink-950/50 p-3 text-xs text-slate-200 cursor-pointer">
                <input
                    type="checkbox"
                    wire:model.live="fabricationConfirmed"
                    class="mt-0.5 rounded border-white/25 bg-ink-900 text-ember-500 focus:ring-ember-500/40"
                />
                <span>Confirmo que el modelo cumple con medidas, ángulos de salida y acabados para revisión de Calidad.</span>
            </label>
            @error('confirmacion_fabricacion')
                <p class="text-xs text-bad">{{ $message }}</p>
            @enderror

            @php
                $hasRequiredText = $openCar
                    ? trim((string) $carSolution) !== ''
                    : mb_strlen(trim((string) $fabricationNotes)) >= 5;
                $canSendToQuality = $fabricationConfirmed && $fabricationPhotoFile && $hasRequiredText;
            @endphp

            <div class="flex justify-end">
                <x-ui.btn
                    size="sm"
                    variant="primary"
                    icon="action.check_off"
                    wire:click="sendFabricationToQuality({{ $order->id }})"
                    wire:loading.attr="disabled"
                    :disabled="! $canSendToQuality"
                >
                    {{ $openCar ? 'Corregir y enviar a Ingeniería' : 'Terminar y enviar a Ingeniería' }}
                </x-ui.btn>
            </div>
        @endif
    </div>
@endif

