@php
    use App\Support\Labels;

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
                    <p class="text-sm text-slate-300 mt-1">Este pedido aún no tiene un modelo físico asignado en Almacén.</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($model)
                    <x-ui.badge group="model_status" :value="$model->estado" />
                    <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.model-receipt', $model)">PDF</x-ui.btn>
                @endif
                <x-ui.btn size="sm" variant="secondary" icon="nav.warehouse" :href="route('warehouse.models', ['vista' => $model ? 'modelos' : 'pendientes'])">
                    Ir a Almacén →
                </x-ui.btn>
            </div>
        </div>
    </div>

    {{-- Planos PDF / DWG --}}
    <div class="rounded-xl border border-white/10 bg-white/4 p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="text-label">Planos y archivos técnicos ({{ $attachments->count() }})</div>
            <x-ui.btn size="sm" variant="secondary" icon="nav.engineering" :href="route('engineering.index', ['q' => $order->codigo])">
                Ir a Ingeniería →
            </x-ui.btn>
        </div>

        @if ($attachments->isEmpty())
            <x-ui.empty
                icon="field.attachment"
                title="Aún no hay planos cargados para este pedido"
                hint="Los planos PDF o DWG y su validación técnica se gestionan directamente en Ingeniería."
            >
                <x-ui.btn size="sm" variant="secondary" icon="nav.engineering" :href="route('engineering.index', ['q' => $order->codigo])">
                    Abrir en Ingeniería
                </x-ui.btn>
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
