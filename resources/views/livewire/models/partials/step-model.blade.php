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
                placeholder="Describe el estado físico del modelo"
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
@elseif ($openCar)
    <div class="rounded-xl border border-bad/45 bg-bad/10 p-4 space-y-3">
        <div class="flex items-start gap-3">
            <span class="h-10 w-10 rounded-xl border border-bad/45 bg-bad/15 text-bad flex items-center justify-center shrink-0">
                <x-ui.icon name="state.car" size="md" />
            </span>
            <div class="min-w-0">
                <h3 class="text-section text-slate-50">Incidencia {{ $openCar->tipo }} {{ $openCar->codigo }} abierta</h3>
                <p class="text-meta mt-0.5">
                    Calidad rechazó este modelo. La corrección y evidencia se registran ahora en el apartado dedicado de <strong>Incidencias CAR y SCAR</strong> para no mezclarlo con la carga de modelos.
                </p>
            </div>
        </div>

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

        <div class="flex justify-end">
            <x-ui.btn
                variant="primary"
                icon="state.car"
                :href="route('models.cars', ['car' => $openCar->id])"
            >
                Atender en Incidencias CAR y SCAR
            </x-ui.btn>
        </div>
    </div>
@else
    <div class="rounded-xl border border-ember-500/35 bg-ember-500/10 p-3.5 space-y-3">
        <div class="flex items-start gap-3">
            <span class="h-10 w-10 rounded-xl border border-ember-500/40 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                <x-ui.icon name="phase.model_fabrication" size="md" />
            </span>
            <div>
                <h3 class="text-section text-slate-50">Paso requerido: Fabricación de modelo</h3>
                <p class="text-meta mt-0.5">
                    El dibujo ya está acreditado. Registra la terminación del modelo para enviarlo a Ingeniería.
                </p>
            </div>
        </div>

        @if ($canFabricateModel)
            @php
                $hasFabPhotos = ! empty($fabricationPhotoFiles) || (bool) $fabricationPhotoFile;
            @endphp
            <div
                class="space-y-3"
                x-data="{
                    origin: @js((string) $fabricationOrigin),
                    carSolution: @js((string) $carSolution),
                    confirmed: {{ $fabricationConfirmed ? 'true' : 'false' }},
                    needsCar: {{ $openCar ? 'true' : 'false' }}
                }"
            >
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="min-w-0">
                    <label class="{{ Presets::get('field.label') }}">
                        {{ $openCar ? 'Responsable de la corrección' : 'Quién fabricó el modelo' }}
                        <span class="text-ember-400" aria-hidden="true">*</span>
                    </label>
                    <select wire:model="fabricationOrigin" x-model="origin" required class="{{ Presets::cls('field.control') }}">
                        <option value="">Selecciona una…</option>
                        <option value="fabricacion_interna">{{ $openCar ? 'Reparación interna' : 'Fabricación interna' }}</option>
                        <option value="proveedor_externo">Proveedor externo</option>
                        @if ($order->flujo_entrada === 'con_modelo')
                            <option value="cliente">Modelo del cliente reparado</option>
                        @endif
                    </select>
                    @error('modelo_origen')
                        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <x-ui.field
                    name="fabricationNotes"
                    :label="$openCar ? 'Notas de la reparación (opcional)' : 'Notas de fabricación (opcional)'"
                    wire:model="fabricationNotes"
                    placeholder="Agrega notas de fabricación del modelo"
                    autocomplete="off"
                />
            </div>

            @if ($openCar)
                <x-ui.field
                    name="carSolution"
                    label="Corrección aplicada para atender {{ $openCar->tipo }}"
                    wire:model="carSolution"
                    x-model="carSolution"
                    placeholder="Describe exactamente qué se corrigió en el modelo…"
                    autocomplete="off"
                    required
                />
            @endif

            <x-ui.dropzone
                name="fabricationPhotoFiles"
                :label="$openCar ? 'Evidencia(s) fotográfica(s) de la reparación' : 'Foto(s) del modelo terminado'"
                wire-model="fabricationPhotoFiles"
                :file="$fabricationPhotoFiles"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                hint="Obligatorio: adjunta una o varias fotos del modelo terminado o reparado (JPG, PNG, WEBP o PDF)."
                :multiple="true"
                clear-action="$set('fabricationPhotoFiles', [])"
                required
            />

            <label class="flex items-start gap-2.5 rounded-xl border border-white/10 bg-ink-950/50 p-3 text-xs text-slate-200 cursor-pointer">
                <input
                    type="checkbox"
                    wire:model="fabricationConfirmed"
                    x-model="confirmed"
                    class="mt-0.5 rounded border-white/25 bg-ink-900 text-ember-500 focus:ring-ember-500/40"
                />
                <span>Confirmo que el modelo cumple con medidas, ángulos de salida y acabados para revisión de Calidad.</span>
            </label>
            @error('confirmacion_fabricacion')
                <p class="text-xs text-bad">{{ $message }}</p>
            @enderror

            <div class="flex justify-end">
                <x-ui.btn
                    size="sm"
                    variant="primary"
                    icon="action.check_off"
                    wire:click="sendFabricationToQuality({{ $order->id }})"
                    wire:loading.attr="disabled"
                    x-bind:disabled="origin.trim() === '' || !confirmed || {{ $hasFabPhotos ? 'false' : 'true' }} || (needsCar && carSolution.trim() === '')"
                >
                    {{ $openCar ? 'Corregir y enviar a Ingeniería' : 'Terminar y enviar a Ingeniería' }}
                </x-ui.btn>
            </div>
            </div>
        @endif
    </div>
@endif

