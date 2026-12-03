@php
    use App\Services\Engineering\AttachmentService;
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;
@endphp

<section class="space-y-4">
    @error('solucion_car')
        <x-ui.alert variant="bad" title="Falta registrar la corrección del CAR" data-validation-alert>
            {{ $message }}
        </x-ui.alert>
    @enderror

    @if ($fabricationOrders->isEmpty())
        <x-ui.empty icon="phase.model_fabrication" title="Sin modelos en fabricación ni CARs pendientes"
            hint="Cuando Ventas solicite fabricar un modelo o Calidad genere un CAR, el pedido aparecerá aquí." />
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($fabricationOrders as $order)
                @php
                    $openCar = $order->carRequests->firstWhere('estado', 'abierto');
                    $attachments = $fabricationAttachments[$order->id] ?? collect();
                @endphp
                <x-ui.card wire:key="fab-ord-{{ $order->id }}" variant="solid"
                    class="space-y-3 {{ $openCar ? 'row-accent-bad' : 'row-accent-ember' }} surface-interactive">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <button type="button" title="Ver ficha 360°"
                                x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })"
                                class="text-body font-bold text-slate-50 hover:text-ember-400 num cursor-pointer underline-offset-2 hover:underline text-left">
                                {{ $order->codigo }}
                            </button>
                            <div class="text-meta truncate">
                                {{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }} ·
                                {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                            </div>
                            <div class="text-sm text-slate-200 truncate">
                                {{ $order->product?->nombre ?? Format::EMPTY }} ·
                                {{ $order->material?->nombre ?? Format::EMPTY }}
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            @if ($openCar)
                                <x-ui.badge variant="bad" icon="state.car">{{ $openCar->codigo }} · Ciclo
                                    #{{ $openCar->numero_ciclo }}</x-ui.badge>
                            @else
                                <x-ui.badge variant="ember" icon="phase.model_fabrication">En fabricación</x-ui.badge>
                            @endif
                            @if ($order->isModelOnlyRoute())
                                <x-ui.badge variant="warn">Ruta corta (Solo Modelo)</x-ui.badge>
                            @elseif ($order->childModelOrder)
                                <x-ui.badge variant="info">Suborden {{ $order->childModelOrder->codigo }}</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    @if ($openCar)
                        <div class="rounded-xl border border-bad/40 bg-bad/10 p-3 text-xs space-y-1">
                            <div class="font-semibold text-bad">CAR abierto por Calidad
                                ({{ $openCar->creator?->nombre ?? 'Calidad' }})</div>
                            <p class="text-slate-100"><strong>Motivo:</strong> {{ $openCar->motivo }}</p>
                            @if ($openCar->accion_requerida)
                                <p class="text-slate-300"><strong>Acción requerida:</strong>
                                    {{ $openCar->accion_requerida }}</p>
                            @endif
                        </div>
                    @endif

                    @if ($order->medidas_bosquejo)
                        <div class="rounded-xl border border-white/10 bg-white/3 p-2.5 text-xs text-slate-200">
                            <span class="text-meta block">Medidas / bosquejo de Ventas:</span>
                            {{ $order->medidas_bosquejo }}
                        </div>
                    @endif

                    @if ($attachments->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($attachments as $att)
                                <a wire:key="fab-att-{{ $att->id }}"
                                    href="{{ in_array(strtolower($att->extension), array_merge(AttachmentService::IMAGE_EXTENSIONS, ['pdf']), true) ? route('attachments.preview', $att) : route('attachments.download', $att) }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 rounded-lg border border-white/15 bg-white/5 px-2.5 py-1 text-xs text-ember-400 hover:bg-white/10">
                                    <x-ui.icon name="field.attachment" size="sm" />
                                    <span class="truncate max-w-44">{{ $att->nombre_original }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    @if ($canFabricateModel)
                        <div class="space-y-2.5 pt-2 border-t border-white/10">
                            <div class="min-w-0">
                                <label class="{{ Presets::get('field.label') }}">Vincular modelo en catálogo
                                    (opcional)</label>
                                <select wire:model="selectedModelByOrder.{{ $order->id }}"
                                    class="{{ Presets::cls('field.control') }} text-sm">
                                    <option value="">Sin vincular / registrar después…</option>
                                    @foreach ($allModelsOptions as $id => $label)
                                        <option value="{{ $id }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if ($openCar)
                                <input type="text" wire:model.live.debounce.250ms="carSolutionByOrder.{{ $order->id }}"
                                    placeholder="Acción correctiva aplicada para cerrar CAR (obligatorio)…"
                                    class="{{ Presets::cls('field.control') }} text-sm" />
                            @endif

                            <input type="text" wire:model.blur="fabricationNotesByOrder.{{ $order->id }}"
                                placeholder="Notas de fabricación (opcional)…"
                                class="{{ Presets::cls('field.control') }} text-sm" />

                            @php
                                $canFinishFab = ! $openCar || trim((string) ($carSolutionByOrder[$order->id] ?? '')) !== '';
                            @endphp

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-ui.btn size="sm" variant="ghost" icon="misc.rules"
                                    x-on:click="$dispatch('open-order-360', { orderId: {{ $order->id }} })">
                                    Ver ficha 360°
                                </x-ui.btn>
                                <x-ui.btn size="sm" variant="primary" icon="action.check_off"
                                    wire:click="finishFabrication({{ $order->id }})"
                                    :disabled="! $canFinishFab">
                                    {{ $openCar ? 'CAR atendido · Reenviar a Calidad' : 'Enviar a Liberación de Calidad' }}
                                </x-ui.btn>
                            </div>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    @endif
</section>
