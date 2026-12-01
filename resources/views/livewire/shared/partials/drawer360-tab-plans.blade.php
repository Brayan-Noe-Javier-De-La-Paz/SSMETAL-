@php
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $model = $order->warehouseModel;
@endphp

<div class="space-y-4">
    {{-- Ubicación física del modelo --}}
    <div class="rounded-xl border border-white/10 bg-white/4 p-4 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <div class="text-label">Modelo físico en Almacén</div>
                @if ($model)
                    <div class="text-body font-bold text-slate-50 num mt-0.5">{{ $model->codigo_interno }} · {{ $model->nombre }}</div>
                    <div class="text-meta flex items-center gap-1.5 mt-1">
                        <x-ui.icon name="field.location" size="sm" class="text-ember-400" />
                        <span>{{ collect([$model->zona, $model->estante, $model->repisa])->filter()->implode(' / ') ?: 'Sin ubicación asignada' }}</span>
                    </div>
                @else
                    <p class="text-sm text-slate-300 mt-1">Este pedido aún no tiene un modelo físico vinculado en Almacén.</p>
                @endif
            </div>
            @if ($model)
                <div class="flex items-center gap-2">
                    <x-ui.badge group="model_status" :value="$model->estado" />
                    <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.model-receipt', $model)">PDF</x-ui.btn>
                </div>
            @else
                <x-ui.btn size="sm" variant="secondary" icon="nav.warehouse" :href="route('warehouse.models')">Ir a Almacén</x-ui.btn>
            @endif
        </div>

        @if ($model && $canManageWarehouse)
            <div class="grid gap-2 sm:grid-cols-4 items-end pt-2 border-t border-white/10">
                <x-ui.field name="modelZone" label="Zona" wire:model.blur="modelZone" placeholder="Nave A" />
                <x-ui.field name="modelRack" label="Estante" wire:model.blur="modelRack" placeholder="E-04" />
                <x-ui.field name="modelShelf" label="Repisa" wire:model.blur="modelShelf" placeholder="R-02" />
                <x-ui.btn size="sm" variant="secondary" icon="action.save" wire:click="updateModelLocation">Actualizar ubicación</x-ui.btn>
            </div>
        @endif
    </div>

    {{-- Planos PDF / DWG --}}
    <div class="rounded-xl border border-white/10 bg-white/4 p-4 space-y-3" x-data="{ showUpload: false }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="text-label">Planos y archivos técnicos ({{ $attachments->count() }})</div>
            @if ($canUploadDocs)
                <x-ui.btn size="sm" variant="secondary" icon="action.upload_file" x-on:click="showUpload = !showUpload">
                    Subir plano PDF/DWG
                </x-ui.btn>
            @endif
        </div>

        @if ($canUploadDocs)
            <div x-show="showUpload" x-cloak x-transition class="rounded-xl border border-ember-500/30 bg-white/4 p-3 space-y-3">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="{{ Presets::get('field.label') }}">Archivo (.pdf o .dwg)</label>
                        <input type="file" accept=".pdf,.dwg" wire:model="archivo" class="{{ Presets::cls('field.control') }} py-2 text-xs" />
                        @error('archivo')
                            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-ui.field name="categoria" label="Categoría" :options="$categoryOptions" wire:model="categoria" />
                </div>
                <div class="flex flex-col sm:flex-row gap-2 items-end">
                    <div class="flex-1 w-full">
                        <x-ui.field name="archivoNotas" label="Nota del plano (opcional)" wire:model="archivoNotas" placeholder="Ej. Revisión B con tolerancias…" />
                    </div>
                    <x-ui.btn size="sm" variant="primary" icon="action.save" wire:click="uploadAttachment">Guardar archivo</x-ui.btn>
                </div>
            </div>
        @endif

        @if ($attachments->isEmpty())
            <x-ui.empty
                icon="field.attachment"
                title="Aún no hay planos cargados para este pedido"
                hint="Cuando Ingeniería o Almacén suban planos PDF o DWG aparecerán aquí listos para descargar."
            >
                @if ($canUploadDocs)
                    <x-ui.btn size="sm" variant="secondary" icon="action.upload_file" x-on:click="showUpload = true">
                        Subir primer plano
                    </x-ui.btn>
                @endif
            </x-ui.empty>
        @else
            <ul class="space-y-2">
                @foreach ($attachments as $att)
                    <li wire:key="d360-att-{{ $att->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-white/10 bg-white/3 px-3.5 py-2.5 text-xs">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-100 truncate">{{ $att->nombre_original }}</div>
                            <div class="text-meta">
                                {{ Labels::get('attachment_category', $att->categoria) }} · {{ strtoupper($att->extension) }} ·
                                {{ number_format($att->tamano_bytes / 1024, 0) }} KB · {{ $att->uploader?->nombre ?? 'Equipo' }}
                            </div>
                        </div>
                        <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('attachments.download', $att)">
                            Descargar
                        </x-ui.btn>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

