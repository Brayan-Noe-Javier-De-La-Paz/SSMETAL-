@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $doneSteps = $steps->whereIn('estado', ['completado', 'omitido'])->count();
@endphp

<div
    class="{{ Presets::get('drawer.backdrop') }}"
    x-data
    x-on:keydown.escape.window="$wire.close()"
    wire:click.self="close"
    role="dialog"
    aria-modal="true"
    aria-labelledby="checklist-drawer-title"
>
    <aside class="{{ Presets::get('drawer.panel') }} animate-fade-up" wire:click.stop>
        <header class="{{ Presets::get('drawer.header') }}">
            <div class="min-w-0">
                <div class="text-label text-ember-400">Ruta de 13 etapas</div>
                <h2 id="checklist-drawer-title" class="text-h2 flex items-center gap-2 num">
                    <x-ui.icon name="misc.rules" size="md" class="text-ember-400" />
                    <span class="truncate">{{ $order->codigo }}</span>
                </h2>
                <p class="text-meta truncate">
                    {{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }} · {{ $order->product?->nombre ?? Format::EMPTY }}
                </p>
            </div>
            <x-ui.btn size="icon" variant="ghost" icon="action.close" aria-label="Cerrar checklist" wire:click="close" />
        </header>

        <div class="{{ Presets::get('drawer.body') }} space-y-5">
            {{-- Resumen del pedido --}}
            <div class="rounded-xl bg-white/5 border border-white/10 p-3.5 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2 text-meta">
                    <span>Avance de ruta: <strong class="text-slate-100 num">{{ $doneSteps }} / 13</strong></span>
                    <span class="num">Pendiente: <strong class="text-slate-100">{{ Format::kg($order->peso_por_fundir_kg, 0) }}</strong></span>
                </div>
                <x-ui.progress :value="(int) round(($doneSteps / 13) * 100)" label="Progreso del checklist" />
            </div>

            {{-- Decisión explícita de Maquinados --}}
            <div class="rounded-xl bg-white/5 border border-ember-500/30 p-3.5 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-body font-semibold text-slate-100">¿Esta pieza pasa a Maquinados?</div>
                        <p class="text-meta">Pregunta obligatoria antes de cierre para habilitar o omitir la etapa 11.</p>
                    </div>
                    @if ($order->maquinado_confirmado === true)
                        <x-ui.badge variant="ember" icon="phase.machining">Sí pasa</x-ui.badge>
                    @elseif ($order->maquinado_confirmado === false)
                        <x-ui.badge variant="neutral">Omitido</x-ui.badge>
                    @else
                        <x-ui.badge variant="warn">Por definir</x-ui.badge>
                    @endif
                </div>

                @if ($canDecideMachining)
                    <div class="flex flex-wrap gap-2">
                        <x-ui.btn
                            size="sm"
                            :variant="$order->maquinado_confirmado === true ? 'primary' : 'ghost'"
                            icon="phase.machining"
                            wire:click="decideMachining(true)"
                        >
                            Sí, pasa a Maquinados
                        </x-ui.btn>
                        <x-ui.btn
                            size="sm"
                            variant="ghost"
                            icon="action.close"
                            wire:click="decideMachining(false)"
                        >
                            No requiere maquinado
                        </x-ui.btn>
                    </div>
                @endif
            </div>

            {{-- Lista de las 13 etapas --}}
            <ol class="space-y-2.5">
                @foreach ($steps as $step)
                    @php
                        $canEdit = $canUpdateByStep[$step->numero] ?? false;
                        $blockedReason = $blockedReasonByStep[$step->numero] ?? null;
                        $masterStepOverride = ($isMaster ?? false) && ! empty($masterOverrideByStep[$step->numero]);
                        $canCompleteStep = $blockedReason === null || $masterStepOverride;
                        $isDone = $step->estado === 'completado';
                        $isActive = $step->estado === 'en_curso';
                    @endphp
                    <li
                        wire:key="drawer-step-{{ $step->id }}"
                        class="rounded-xl border p-3.5 space-y-2.5 {{ $isActive ? 'border-ember-500/40 bg-ember-500/10' : ($isDone ? 'border-ok/25 bg-ok/5' : 'border-white/10 bg-white/3') }}"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <span class="{{ Presets::get('checklist.step_num') }} num shrink-0">{{ $step->numero }}</span>
                                <div class="min-w-0">
                                    <div class="text-body font-semibold text-slate-100 truncate">{{ $step->nombre }}</div>
                                    <div class="text-meta truncate">
                                        {{ $areaLabels[$step->area] ?? ucfirst($step->area) }}
                                        @if ($step->responsible)
                                            · {{ $step->responsible->nombre }}
                                        @endif
                                        @if ($step->completado_en)
                                            · <span class="num">{{ Format::dateTime($step->completado_en) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <x-ui.badge group="checklist_status" :value="$step->estado" />
                        </div>

                        @if ($canEdit)
                            @if ($blockedReason !== null && ! $isDone)
                                @if ($isMaster ?? false)
                                    <x-ui.master-override-check
                                        wire-model="masterOverrideByStep.{{ $step->numero }}"
                                        :pending-label="$blockedReason"
                                    />
                                @else
                                    <div class="rounded-lg border border-warn/35 bg-warn/10 px-2.5 py-1.5 text-xs text-warn">
                                        <strong>Bloqueado:</strong> {{ $blockedReason }}.
                                    </div>
                                @endif
                            @endif

                            <div class="grid gap-2 sm:grid-cols-12 items-center">
                                <input
                                    type="text"
                                    wire:model.blur="notesByStep.{{ $step->numero }}"
                                    placeholder="Nota opcional…"
                                    class="{{ Presets::cls('field.control') }} sm:col-span-6 text-sm"
                                />
                                <div class="sm:col-span-6 flex flex-wrap gap-1.5 sm:justify-end">
                                    <x-ui.btn size="sm" variant="ghost" wire:click="setStepStatus({{ $step->numero }}, 'en_curso')">
                                        En curso
                                    </x-ui.btn>
                                    <x-ui.btn
                                        size="sm"
                                        variant="secondary"
                                        icon="action.check_off"
                                        wire:click="setStepStatus({{ $step->numero }}, 'completado')"
                                        :disabled="! $canCompleteStep"
                                    >
                                        Completar
                                    </x-ui.btn>
                                </div>
                            </div>
                        @elseif ($step->notas)
                            <p class="text-meta text-slate-300">{{ $step->notas }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>

        <footer class="{{ Presets::get('drawer.footer') }} justify-start">
            <x-ui.btn variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.checklist', $order)">
                PDF Checklist
            </x-ui.btn>
        </footer>
    </aside>
</div>

