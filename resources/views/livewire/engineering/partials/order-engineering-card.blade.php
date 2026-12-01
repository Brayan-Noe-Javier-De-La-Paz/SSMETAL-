@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $order = $row['order'];
    $drawingStep = $row['drawingStep'];
    $techStep = $row['techStep'];
    $attachments = $row['attachments'];
    $isUploadingHere = $uploadOrderId === $order->id;
    $techDone = ($techStep?->estado ?? 'pendiente') === 'completado';
@endphp

<x-ui.card wire:key="eng-order-{{ $order->id }}" variant="solid" class="space-y-4 {{ $techDone ? 'row-accent-ok' : 'row-accent-ember' }} surface-interactive">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div class="min-w-0">
            <button
                type="button"
                title="Ver ficha 360°"
                x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })"
                class="text-body font-bold text-slate-50 hover:text-ember-400 num cursor-pointer underline-offset-2 hover:underline text-left"
            >
                {{ $order->codigo }}
            </button>
            <div class="text-meta truncate">
                {{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }} · {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
            </div>
            <div class="text-sm text-slate-200 truncate">
                {{ $order->product?->nombre ?? Format::EMPTY }} · {{ $order->material?->nombre ?? Format::EMPTY }}
            </div>
        </div>

        @if ($order->warehouseModel)
            <x-ui.badge variant="ok" icon="nav.warehouse">
                {{ $order->warehouseModel->codigo_interno }}
                @if ($order->warehouseModel->estante || $order->warehouseModel->repisa)
                    · {{ collect([$order->warehouseModel->estante, $order->warehouseModel->repisa])->filter()->implode('/') }}
                @endif
            </x-ui.badge>
        @else
            <x-ui.badge variant="warn" icon="state.model_pending">Modelo pendiente en Almacén</x-ui.badge>
        @endif
    </div>

    {{-- Estado claro de los 2 pasos de Ingeniería --}}
    <div class="grid gap-2 sm:grid-cols-2 text-xs">
        <div class="rounded-xl border border-white/10 bg-white/3 px-3 py-2 flex items-center justify-between gap-2">
            <span class="text-slate-300 font-medium">Paso A · Dibujo (2)</span>
            <x-ui.badge group="checklist_status" :value="$drawingStep?->estado ?? 'pendiente'" icon="phase.drawing" />
        </div>
        <div class="rounded-xl border border-white/10 bg-white/3 px-3 py-2 flex items-center justify-between gap-2">
            <span class="text-slate-300 font-medium">Paso B · Validación (4)</span>
            <x-ui.badge group="checklist_status" :value="$techStep?->estado ?? 'pendiente'" icon="view.engineering" />
        </div>
    </div>

    {{-- Paso A: Adjuntos PDF / DWG --}}
    <div class="rounded-xl bg-white/3 border border-white/10 p-3 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <span class="text-label">Planos y documentación ({{ $attachments->count() }})</span>
            @if ($canValidate)
                <x-ui.btn size="sm" variant="ghost" icon="action.upload_file" wire:click="selectForUpload({{ $order->id }})">
                    {{ $isUploadingHere ? 'Cerrar carga' : 'Adjuntar PDF / DWG' }}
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
                        <div class="flex items-center gap-1.5 shrink-0">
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
                        <label class="{{ Presets::get('field.label') }}">Archivo (.pdf o .dwg)</label>
                        <input type="file" wire:model="archivo" accept=".pdf,.dwg" class="{{ Presets::cls('field.control') }} text-sm" />
                    </div>
                </div>
                @error('archivo')
                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                @enderror
                <x-ui.field name="archivoNotas" label="Nota del plano (opcional)" wire:model.blur="archivoNotas" />
                <div class="flex justify-end">
                    <x-ui.btn size="sm" variant="primary" icon="action.upload_file" wire:click="uploadAttachment" wire:loading.attr="disabled">
                        Subir documento
                    </x-ui.btn>
                </div>
            </div>
        @endif
    </div>

    {{-- Paso B: Validación técnica --}}
    @if ($canValidate)
        <div class="space-y-2 pt-1 border-t border-white/10">
            <input
                type="text"
                wire:model.blur="notesByOrder.{{ $order->id }}"
                placeholder="Notas de alimentación, camisa o simulación…"
                class="{{ Presets::cls('field.control') }} text-sm"
            />
            <div class="flex flex-wrap items-center justify-between gap-2">
                <x-ui.btn size="sm" variant="ghost" icon="misc.rules" x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })">
                    Ver ficha 360°
                </x-ui.btn>
                <div class="flex flex-wrap gap-1.5">
                    @if (! in_array($drawingStep?->estado, ['completado', 'omitido'], true))
                        <x-ui.btn size="sm" variant="ghost" icon="phase.drawing" wire:click="markStep({{ $order->id }}, 2, 'completado')">
                            Cerrar dibujo
                        </x-ui.btn>
                    @endif
                    @if (! $techDone)
                        <x-ui.btn size="sm" variant="secondary" icon="action.check_off" wire:click="markStep({{ $order->id }}, 4, 'completado')">
                            Validar y pasar a Calidad G1
                        </x-ui.btn>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="flex justify-end pt-1 border-t border-white/10">
            <x-ui.btn size="sm" variant="ghost" icon="misc.rules" x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })">
                Ver ficha 360°
            </x-ui.btn>
        </div>
    @endif
</x-ui.card>
