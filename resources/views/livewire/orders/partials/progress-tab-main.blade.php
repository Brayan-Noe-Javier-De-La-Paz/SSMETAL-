@php
    use App\Services\Orders\OrderStageMap;
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $visibleStages = $selectedBlock === 'all'
        ? range(1, 13)
        : (collect(OrderStageMap::BLOCKS)->firstWhere('key', $selectedBlock)['stages'] ?? range(1, 13));

    $filteredSteps = $steps->filter(fn ($s) => in_array((int) $s->numero, $visibleStages, true));
@endphp

<div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(20rem,1fr)] items-start">
    {{-- Columna izquierda: Checklist completo de 13 etapas siempre visible y editable --}}
    <section class="min-w-0 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-h2">Etapas del pedido (13 pasos)</h2>
            <span class="text-meta num">Mostrando {{ $filteredSteps->count() }} de 13 etapas</span>
        </div>

        <div class="flex flex-wrap gap-1.5">
            <button
                type="button"
                wire:click="filterBlock('all')"
                class="{{ Presets::get('chip.base') }} min-h-9 px-3 text-xs {{ $selectedBlock === 'all' ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
            >
                Todas (13)
            </button>
            @foreach ($blocks as $block)
                <button
                    type="button"
                    wire:key="op-fblk-{{ $block['key'] }}"
                    wire:click="filterBlock('{{ $block['key'] }}')"
                    class="{{ Presets::get('chip.base') }} min-h-9 px-3 text-xs {{ $selectedBlock === $block['key'] ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                >
                    {{ $block['number'] }}. {{ $block['label'] }}
                </button>
            @endforeach
        </div>

        <div class="space-y-3">
            @foreach ($filteredSteps as $step)
                @php
                    $canEdit = $canUpdateByStep[$step->numero] ?? false;
                    $blockedReason = $blockedReasonByStep[$step->numero] ?? null;
                    $masterStepOverride = ($isMaster ?? false) && ! empty($masterOverrideByStep[$step->numero]);
                    $canCompleteStep = $blockedReason === null || $masterStepOverride;
                    $isCurrent = ($stageSummary['current_step']?->numero ?? null) === $step->numero;
                    $cardBorder = match (true) {
                        $isCurrent => 'border-ember-400/50',
                        $step->estado === 'completado' => 'border-ok/30',
                        $step->estado === 'en_curso' => 'border-info/40',
                        default => 'border-white/10',
                    };
                    $statusActions = [
                        'pendiente' => ['label' => 'Pendiente', 'variant' => 'ghost'],
                        'en_curso' => ['label' => 'En curso', 'variant' => 'secondary'],
                        'completado' => ['label' => 'Completado', 'variant' => 'primary'],
                        'omitido' => ['label' => 'Omitir', 'variant' => 'ghost'],
                    ];
                @endphp

                <x-ui.card wire:key="op-step-{{ $step->id }}" variant="solid" class="space-y-3 {{ $cardBorder }}">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <span class="{{ Presets::get('checklist.step_num') }}">{{ $step->numero }}</span>
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm sm:text-base font-semibold text-slate-100">{{ $step->nombre }}</h3>
                                    @if ($isCurrent)
                                        <x-ui.badge variant="ember">Etapa actual</x-ui.badge>
                                    @endif
                                </div>
                                <div class="text-meta flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span>{{ $areaLabels[$step->area] ?? ucfirst($step->area) }}</span>
                                    @if ($step->responsible)
                                        <span>· Responsable: {{ $step->responsible->nombre }}</span>
                                    @endif
                                    @if ($step->completado_en)
                                        <span class="num">· {{ Format::dateTime($step->completado_en) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <x-ui.badge group="checklist_status" :value="$step->estado" />
                    </div>

                    @if ($canEdit)
                        <div class="space-y-2.5 pt-2 border-t border-white/10">
                            @if ($blockedReason !== null && $step->estado !== 'completado')
                                @if ($isMaster ?? false)
                                    <x-ui.master-override-check
                                        wire-model="masterOverrideByStep.{{ $step->numero }}"
                                        :pending-label="$blockedReason"
                                    />
                                @else
                                    <div class="rounded-lg border border-warn/35 bg-warn/10 px-3 py-2 text-xs text-warn">
                                        <strong>Bloqueado:</strong> completa primero {{ $blockedReason }} para poder validar esta etapa.
                                    </div>
                                @endif
                            @endif

                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($statusActions as $statusKey => $meta)
                                    @php
                                        $disableStatusBtn = $step->estado === $statusKey
                                            || ($statusKey === 'completado' && ! $canCompleteStep);
                                    @endphp
                                    <x-ui.btn
                                        size="sm"
                                        :variant="$step->estado === $statusKey ? 'primary' : 'ghost'"
                                        wire:click="setStepStatus({{ $step->numero }}, '{{ $statusKey }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="setStepStatus({{ $step->numero }}, '{{ $statusKey }}')"
                                        :disabled="$disableStatusBtn"
                                    >
                                        {{ $meta['label'] }}
                                    </x-ui.btn>
                                @endforeach
                            </div>

                            <div class="flex flex-col sm:flex-row gap-2">
                                <input
                                    type="text"
                                    wire:model.blur="notesByStep.{{ $step->numero }}"
                                    placeholder="Notas u observaciones de esta etapa…"
                                    aria-label="Nota de etapa {{ $step->numero }}: {{ $step->nombre }}"
                                    class="{{ Presets::cls('field.control') }} flex-1"
                                >
                                <x-ui.btn
                                    size="md"
                                    variant="secondary"
                                    icon="action.save"
                                    wire:click="saveStepNote({{ $step->numero }})"
                                    wire:loading.attr="disabled"
                                    wire:target="saveStepNote({{ $step->numero }})"
                                    class="shrink-0"
                                >
                                    Guardar nota
                                </x-ui.btn>
                            </div>
                        </div>
                    @elseif ($step->notas)
                        <p class="text-xs text-slate-300 rounded-lg bg-white/4 px-3 py-2 border border-white/10">
                            <strong>Nota:</strong> {{ $step->notas }}
                        </p>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    </section>

    {{-- Columna derecha: resumen, editor del pedido y decisión de maquinado --}}
    <aside class="min-w-0 space-y-4">
        @include('livewire.orders.partials.progress-order-editor')
    </aside>
</div>

