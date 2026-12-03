@php
    use App\Services\Engineering\AttachmentService;
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;
@endphp

<section class="space-y-4">
    <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar compuerta 1">
        @foreach (['all' => 'Todos', 'ready' => 'Listos para liberar', 'car' => 'Con CAR abierto', 'released' => 'Liberados'] as $key => $label)
            <button
                type="button"
                wire:click="$set('gate1Filter', '{{ $key }}')"
                class="{{ Presets::get('chip.base') }} {{ $gate1Filter === $key ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($gate1Rows === [])
        <x-ui.empty
            icon="phase.model_release"
            title="Sin pedidos para revisión de modelo"
            hint="Los pedidos activos para liberar en Compuerta 1 aparecerán aquí."
        />
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($gate1Rows as $row)
                @php
                    $order = $row['order'];
                    $step = $row['step'];
                    $attachments = $row['attachments'];
                    $released = $step?->estado === 'completado';
                    $openCar = $order->carRequests->firstWhere('estado', 'abierto');
                    $latestCar = $order->carRequests->first();
                    $accent = match (true) {
                        $openCar !== null => 'row-accent-bad',
                        $step?->estado === 'en_curso' => 'row-accent-ember',
                        $released => 'row-accent-ok',
                        default => '',
                    };
                @endphp
                <x-ui.card wire:key="gate1-{{ $order->id }}" variant="solid" class="space-y-3 {{ $accent }}">
                    <div class="flex items-start justify-between gap-2">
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
                            <div class="text-sm text-slate-200 truncate">{{ $order->product?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <x-ui.badge group="checklist_status" :value="$step?->estado ?? 'pendiente'" />
                            <x-ui.badge :variant="$order->flujo_entrada === 'con_modelo' ? 'info' : 'warn'">
                                {{ $order->flujo_entrada === 'con_modelo' ? 'Acreditación visual' : 'Modelo fabricado' }}
                            </x-ui.badge>
                            @if ($order->isModelOnlyRoute())
                                <x-ui.badge variant="warn">Ruta corta · Solo Modelo</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    @if ($order->excepcion_evidencia_motivo)
                        <div class="rounded-xl border border-warn/40 bg-warn/10 px-3 py-2 text-xs text-warn">
                            <strong>Ingresó sin archivo en Ventas:</strong> {{ $order->excepcion_evidencia_motivo }}
                        </div>
                    @endif

                    @if ($order->acreditacion_visual_notas || $order->medidas_bosquejo)
                        <div class="rounded-xl border border-white/10 bg-white/3 px-3 py-2 text-xs text-slate-200">
                            @if ($order->acreditacion_visual_notas)
                                <div><span class="text-meta">Acreditación:</span> {{ $order->acreditacion_visual_notas }}</div>
                            @endif
                            @if ($order->medidas_bosquejo)
                                <div><span class="text-meta">Medidas / bosquejo:</span> {{ $order->medidas_bosquejo }}</div>
                            @endif
                        </div>
                    @endif

                    @if ($order->warehouseModel)
                        <div class="text-meta flex items-center gap-1.5">
                            <x-ui.icon name="nav.warehouse" size="sm" class="text-ember-400" />
                            <span>
                                {{ $order->warehouseModel->codigo_interno }} ·
                                {{ collect([$order->warehouseModel->zona, $order->warehouseModel->estante, $order->warehouseModel->repisa])->filter()->implode(' / ') ?: 'Sin estante' }}
                            </span>
                        </div>
                    @endif

                    @if ($attachments->isNotEmpty())
                        <div class="space-y-1.5">
                            @foreach ($attachments as $att)
                                <div wire:key="g1-att-{{ $att->id }}" class="flex items-center justify-between gap-2 rounded-lg border border-white/10 bg-white/3 px-2.5 py-1.5 text-xs">
                                    <span class="truncate text-slate-200">{{ Labels::get('attachment_category', $att->categoria) }} · {{ $att->nombre_original }}</span>
                                    <div class="flex items-center gap-2 shrink-0">
                                        @if (in_array(strtolower($att->extension), array_merge(AttachmentService::IMAGE_EXTENSIONS, ['pdf']), true))
                                            <a href="{{ route('attachments.preview', $att) }}" target="_blank" class="text-ember-400 hover:underline font-medium">Ver</a>
                                        @endif
                                        <a href="{{ route('attachments.download', $att) }}" class="text-slate-300 hover:underline">Descargar</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($latestCar)
                        <div class="rounded-xl border border-white/10 bg-white/4 p-2.5 text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-semibold text-slate-100">{{ $latestCar->codigo }} · Ciclo #{{ $latestCar->numero_ciclo }}</span>
                                <x-ui.badge group="car_status" :value="$latestCar->estado" />
                            </div>
                            <p class="text-slate-300"><strong>Motivo:</strong> {{ $latestCar->motivo }}</p>
                            @if ($latestCar->solucion_aplicada)
                                <p class="text-ok/90"><strong>Corrección aplicada:</strong> {{ $latestCar->solucion_aplicada }}</p>
                            @endif
                        </div>
                    @endif

                    @if ($canInspect)
                        @php
                            $canRejectCar = trim((string) ($notesByOrder[$order->id] ?? '')) !== '';
                        @endphp
                        <div class="space-y-2 pt-2 border-t border-white/10">
                            <input
                                type="text"
                                wire:model.live.debounce.250ms="notesByOrder.{{ $order->id }}"
                                placeholder="Observaciones / motivo técnico (obligatorio para generar CAR)…"
                                class="{{ Presets::cls('field.control') }} text-sm"
                            />
                            <input
                                type="text"
                                wire:model.blur="carActionByOrder.{{ $order->id }}"
                                placeholder="Acción correctiva requerida si se genera CAR (opcional)…"
                                class="{{ Presets::cls('field.control') }} text-sm"
                            />
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-ui.btn size="sm" variant="ghost" icon="misc.rules" x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })">
                                    Ver ficha 360°
                                </x-ui.btn>
                                <div class="flex flex-wrap gap-1.5">
                                    <x-ui.btn size="sm" variant="danger" icon="state.car" wire:click="releaseModel({{ $order->id }}, false)" :disabled="! $canRejectCar">
                                        No liberar · Generar CAR
                                    </x-ui.btn>
                                    @if (! $released)
                                        <x-ui.btn size="sm" variant="secondary" icon="state.approved" wire:click="releaseModel({{ $order->id }}, true)">
                                            {{ $order->isModelOnlyRoute() ? 'Liberar y finalizar (Solo Modelo)' : 'Liberar → Hoja de proceso' }}
                                        </x-ui.btn>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-white/10">
                            <span class="text-meta truncate">{{ $step?->notas ?: 'Sin observaciones' }}</span>
                            <x-ui.btn size="sm" variant="ghost" icon="misc.rules" x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })">
                                Ver ficha 360°
                            </x-ui.btn>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    @endif
</section>
