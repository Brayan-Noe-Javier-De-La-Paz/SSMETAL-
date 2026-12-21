@php
    use App\Services\Engineering\AttachmentService;
    use App\Support\Format;
    use App\Support\Labels;

    $model = $order->warehouseModel;
    $sheet = $order->hoja_proceso_datos ?? [];
@endphp

<div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
    {{-- Hoja de Proceso (Ingeniería) --}}
    <x-ui.card variant="solid" title="Hoja de proceso · Ingeniería" icon="nav.engineering" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-meta">
                @if ($order->hoja_proceso_generada_en)
                    Aprobada el {{ Format::dateTime($order->hoja_proceso_generada_en) }}
                @else
                    Se habilita en Ingeniería tras la liberación del modelo por Calidad.
                @endif
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.process-sheet', $order)">
                    PDF Hoja de proceso
                </x-ui.btn>
                <x-ui.btn size="sm" variant="secondary" icon="nav.engineering" :href="route('engineering.index', ['q' => $order->codigo])">
                    Abrir en Ingeniería
                </x-ui.btn>
            </div>
        </div>

        @if (count(array_filter($sheet)) > 0)
            <dl class="grid gap-3 sm:grid-cols-2 text-xs pt-3 border-t border-white/10">
                @if (! empty($sheet['alimentacion']))
                    <div><dt class="text-meta">Alimentación</dt><dd class="text-slate-100 mt-0.5">{{ $sheet['alimentacion'] }}</dd></div>
                @endif
                @if (! empty($sheet['camisa']))
                    <div><dt class="text-meta">Camisa</dt><dd class="text-slate-100 mt-0.5">{{ $sheet['camisa'] }}</dd></div>
                @endif
                @if (! empty($sheet['metodo_moldeo']))
                    <div><dt class="text-meta">Método de moldeo</dt><dd class="text-slate-100 mt-0.5">{{ $sheet['metodo_moldeo'] }}</dd></div>
                @endif
                @if (! empty($sheet['temperatura_vaciado']))
                    <div><dt class="text-meta">Temperatura de vaciado</dt><dd class="text-slate-100 mt-0.5">{{ $sheet['temperatura_vaciado'] }}</dd></div>
                @endif
            </dl>
        @endif
    </x-ui.card>

    {{-- Ubicación física del modelo --}}
    <x-ui.card variant="solid" title="Modelo físico en Almacén" icon="nav.warehouse" class="space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
                @if ($model)
                    <div class="text-body font-bold text-slate-50 num">{{ $model->codigo_interno }} · {{ $model->nombre }}</div>
                    <div class="text-meta flex items-center gap-1.5 mt-1">
                        <x-ui.icon name="field.location" size="sm" class="text-ember-400" />
                        <span>{{ collect([$model->zona, $model->estante, $model->repisa])->filter()->implode(' / ') ?: 'Sin ubicación asignada' }}</span>
                    </div>
                @else
                    <p class="text-sm text-slate-300">Este pedido aún no tiene un modelo físico asignado en Almacén.</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($model)
                    <x-ui.badge group="model_status" :value="$model->estado" />
                    <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.model-receipt', $model)">PDF</x-ui.btn>
                @endif
                <x-ui.btn size="sm" variant="secondary" icon="nav.warehouse" :href="route('warehouse.models', ['vista' => $model ? 'modelos' : 'fabricacion'])">
                    Ir a Almacén
                </x-ui.btn>
            </div>
        </div>
    </x-ui.card>

    {{-- Dibujos, acreditación visual y planos PDF / DWG --}}
    <x-ui.card variant="solid" title="Dibujos, acreditación visual y planos ({{ $attachments->count() }})" icon="field.attachment" class="space-y-3 lg:col-span-2">
        <div class="flex justify-end">
            <x-ui.btn size="sm" variant="secondary" icon="nav.engineering" :href="route('engineering.index', ['q' => $order->codigo])">
                Ir a Ingeniería
            </x-ui.btn>
        </div>

        @if ($attachments->isEmpty())
            <x-ui.empty
                icon="field.attachment"
                title="Aún no hay planos cargados para este pedido"
                hint="Los dibujos, acreditaciones visuales y planos PDF/DWG se visualizan aquí."
            >
                <x-ui.btn size="sm" variant="secondary" icon="nav.engineering" :href="route('engineering.index', ['q' => $order->codigo])">
                    Abrir en Ingeniería
                </x-ui.btn>
            </x-ui.empty>
        @else
            <ul class="space-y-2">
                @foreach ($attachments as $att)
                    <li wire:key="op-att-{{ $att->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-white/10 bg-white/3 px-3.5 py-2.5 text-xs">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-100 truncate">{{ $att->nombre_original }}</div>
                            <div class="text-meta">
                                {{ Labels::get('attachment_category', $att->categoria) }} · {{ strtoupper($att->extension) }} ·
                                {{ number_format($att->tamano_bytes / 1024, 0) }} KB · {{ $att->uploader?->nombre ?? 'Equipo' }}
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            @if (in_array(strtolower($att->extension), array_merge(AttachmentService::IMAGE_EXTENSIONS, ['pdf']), true))
                                <x-ui.btn size="sm" variant="secondary" icon="action.view" :href="route('attachments.preview', $att)" target="_blank" class="min-h-9 px-3 text-xs">
                                    Ver
                                </x-ui.btn>
                            @else
                                <x-ui.btn size="sm" variant="ghost" icon="action.download" :href="route('attachments.download', $att)" class="min-h-9 px-3 text-xs border-white/20 bg-white/8 hover:bg-white/15">
                                    Descargar
                                </x-ui.btn>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>

