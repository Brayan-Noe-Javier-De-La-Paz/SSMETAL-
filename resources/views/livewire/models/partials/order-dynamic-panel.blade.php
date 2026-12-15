@php
    use App\Services\Engineering\AttachmentService;
    use App\Support\Format;
    use App\Support\Labels;

    $order = $selectedRow['order'] ?? null;
    $eval = $selectedRow['eval'] ?? null;
@endphp

@if (! $order || ! $eval)
    <x-ui.card variant="solid">
        <x-ui.empty
            icon="view.models_flow"
            title="Selecciona una orden de trabajo"
            hint="Haz clic en una orden de la lista para ver sus archivos, su estado y lo que falta por completar."
        />
    </x-ui.card>
@else
    @php
        $po = $order->purchaseOrder;
        $stepsState = $eval['steps_state'];
        $stage = $eval['current_stage'];
        $openCar = $eval['open_car'];
        $milestones = [
            ['key' => 'oc_interna', 'label' => 'OC Interna'],
            ['key' => 'dibujo', 'label' => 'Dibujo'],
            ['key' => 'modelo', 'label' => 'Modelo'],
            ['key' => 'calidad', 'label' => 'Calidad'],
            ['key' => 'hoja_proceso', 'label' => 'Hoja Proceso'],
        ];
    @endphp

    <x-ui.card wire:key="mwf-panel-{{ $order->id }}" variant="raised" class="space-y-5">
        {{-- Cabecera de la orden seleccionada --}}
        <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-white/10">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-h2 text-slate-50 num">{{ $order->codigo }}</h2>
                    <x-ui.badge variant="neutral">{{ $po?->company?->codigo ?? Format::EMPTY }}</x-ui.badge>
                    @if ($po?->numero_interno)
                        <x-ui.badge variant="info" icon="field.purchase_number">OC Int: {{ $po->numero_interno }}</x-ui.badge>
                    @endif
                    @if ($order->isModelOnlyRoute())
                        <x-ui.badge variant="warn">Solo Modelo</x-ui.badge>
                    @endif
                </div>
                <div class="text-sm text-slate-200 mt-1">
                    <strong>{{ $order->product?->nombre ?? Format::EMPTY }}</strong>
                    @if ($order->material)
                        · {{ $order->material->nombre }}
                    @endif
                </div>
                <div class="text-meta">
                    Cliente: {{ $po?->client?->nombre ?? Format::EMPTY }}
                    @if ($po?->numero_externo)
                        · OC Ext: {{ $po->numero_externo }}
                    @endif
                    · Flujo: {{ Labels::get('entry_flow', $order->flujo_entrada) }}
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.internal-po', $order)" target="_blank">
                    PDF OC
                </x-ui.btn>
                <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">
                    Progreso
                </x-ui.btn>
            </div>
        </div>

        {{-- Línea de hitos secuenciales --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
            @foreach ($milestones as $m)
                @php
                    $st = $stepsState[$m['key']] ?? 'pending';
                    $cls = match ($st) {
                        'done' => 'border-ok/40 bg-ok/12 text-ok',
                        'current' => 'border-ember-500/50 bg-ember-500/15 text-ember-400',
                        'blocked' => 'border-bad/45 bg-bad/12 text-bad',
                        'skipped' => 'border-white/10 bg-white/3 text-slate-400',
                        default => 'border-white/10 bg-white/3 text-slate-400',
                    };
                    $stText = match ($st) {
                        'done' => 'Listo',
                        'current' => 'En turno',
                        'blocked' => 'Atención',
                        'skipped' => 'No aplica',
                        default => 'Bloqueado',
                    };
                @endphp
                <div class="rounded-xl border px-2.5 py-2 text-center {{ $cls }}">
                    <div class="text-xs font-semibold truncate">{{ $m['label'] }}</div>
                    <div class="text-[11px] opacity-90 mt-0.5">{{ $stText }}</div>
                </div>
            @endforeach
        </div>

        {{-- Panel dinámico según lo que falte --}}
        @if (in_array($stage, ['dibujo', 'levantamiento_ingenieria'], true))
            @include('livewire.models.partials.step-drawing')
        @elseif ($stage === 'modelo')
            @include('livewire.models.partials.step-model')
        @elseif (in_array($stage, ['calidad', 'liberacion_ingenieria'], true))
            @include('livewire.models.partials.step-quality')
        @else
            @include('livewire.models.partials.step-process-gate')
        @endif

        {{-- Archivos cargados del pedido --}}
        <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-2">
            <div class="text-label">Documentos y evidencias del pedido ({{ $selectedAttachments->count() }})</div>
            @if ($selectedAttachments->isEmpty())
                <p class="text-meta">Aún no hay archivos adjuntos.</p>
            @else
                <ul class="space-y-1.5">
                    @foreach ($selectedAttachments as $att)
                        <li wire:key="mwf-att-{{ $att->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-white/10 bg-white/3 px-2.5 py-1.5 text-xs">
                            <div class="min-w-0 flex items-center gap-2">
                                <x-ui.badge variant="info">{{ strtoupper($att->extension) }}</x-ui.badge>
                                <span class="truncate text-slate-200">{{ Labels::get('attachment_category', $att->categoria) }} · {{ $att->nombre_original }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if (in_array(strtolower($att->extension), array_merge(AttachmentService::IMAGE_EXTENSIONS, ['pdf']), true))
                                    <a href="{{ route('attachments.preview', $att) }}" target="_blank" class="text-ember-400 hover:underline font-medium">Ver</a>
                                @endif
                                <a href="{{ route('attachments.download', $att) }}" class="text-slate-300 hover:underline">Descargar</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Historial de incidencias --}}
        @if ($order->carRequests->isNotEmpty())
            <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-2">
                <div class="text-label">Historial de incidencias ({{ $order->carRequests->count() }})</div>
                <div class="space-y-2">
                    @foreach ($order->carRequests as $car)
                        <div wire:key="mwf-car-{{ $car->id }}" class="rounded-lg border border-white/10 bg-ink-950/60 p-2.5 text-xs space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-ui.badge group="car_type" :value="$car->tipo ?: 'CAR'" />
                                    <span class="font-mono font-semibold text-slate-100">{{ $car->codigo }} · Ciclo #{{ $car->numero_ciclo }}</span>
                                </div>
                                <x-ui.badge group="car_status" :value="$car->estado" />
                            </div>
                            <div class="text-meta">
                                Origen: {{ Labels::get('car_origin_category', $car->categoria_origen) }}
                                @if ($car->proveedor_externo)
                                    · Proveedor: <strong class="text-slate-200">{{ $car->proveedor_externo }}</strong>
                                @endif
                            </div>
                            <p class="text-slate-200"><strong>Motivo:</strong> {{ $car->motivo }}</p>
                            @if ($car->accion_requerida)
                                <p class="text-slate-300"><strong>Acción requerida:</strong> {{ $car->accion_requerida }}</p>
                            @endif
                            @if ($car->solucion_aplicada)
                                <p class="text-ok"><strong>Solución aplicada:</strong> {{ $car->solucion_aplicada }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-ui.card>
@endif

