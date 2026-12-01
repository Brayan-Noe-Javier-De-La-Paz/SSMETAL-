@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $doneSteps = $steps->whereIn('estado', ['completado', 'omitido'])->count();
    $currentBlockKey = $stageSummary['current_block_key'] ?? null;
    $currentBlockStages = collect($stageSummary['blocks'] ?? [])->firstWhere('key', $currentBlockKey)['stages'] ?? [];
    $activeSteps = $steps->filter(fn ($s) => in_array($s->numero, $currentBlockStages, true));
@endphp

<div class="space-y-4">
    {{-- 4 datos clave del pedido --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
        <div class="rounded-xl border border-white/10 bg-white/4 p-3">
            <span class="text-meta block">Material</span>
            <strong class="text-slate-100 truncate block mt-0.5">{{ $order->material?->nombre ?? Format::EMPTY }}</strong>
        </div>
        <div class="rounded-xl border border-white/10 bg-white/4 p-3 num">
            <span class="text-meta block">Piezas pendientes</span>
            <strong class="text-slate-100 block mt-0.5">{{ $order->cantidad_pendiente }} / {{ $order->cantidad }} pzas</strong>
        </div>
        <div class="rounded-xl border border-white/10 bg-white/4 p-3 num">
            <span class="text-meta block">Peso pendiente</span>
            <strong class="text-ember-400 block mt-0.5">
                {{ $order->tipo_pedido === 'fundicion' ? Format::kg($order->peso_por_fundir_kg, 0) : 'Por piezas' }}
            </strong>
        </div>
        <div class="rounded-xl border border-white/10 bg-white/4 p-3 num">
            <span class="text-meta block">Semana asignada</span>
            <strong class="text-slate-100 block mt-0.5">
                {{ $order->inicio_programacion ? Format::isoWeek($order->anio_programacion, $order->semana_programacion) : 'Sin asignar' }}
            </strong>
        </div>
    </div>

    {{-- Último movimiento conocido --}}
    <div class="rounded-xl border border-white/10 bg-white/3 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-2 min-w-0">
            <x-ui.icon name="misc.history" size="sm" class="text-ember-400 shrink-0" />
            @if ($lastStepActivity)
                <span class="text-slate-200 truncate">
                    Último movimiento: <strong>{{ $lastStepActivity->nombre }}</strong> por {{ $lastStepActivity->responsible?->nombre ?? 'Equipo' }}
                </span>
            @elseif ($lastAudit)
                <span class="text-slate-200 truncate">
                    Último movimiento por {{ $lastAudit->user?->nombre ?? 'Equipo' }}
                </span>
            @else
                <span class="text-slate-300">Pedido recién ingresado al sistema.</span>
            @endif
        </div>
        <span class="text-meta num shrink-0">
            {{ Format::dateTime($lastStepActivity?->actualizado_en ?? $lastAudit?->creado_en ?? $order->creado_en) }}
        </span>
    </div>

    {{-- Pregunta explícita de Maquinados --}}
    <div class="rounded-xl border border-ember-500/25 bg-white/4 p-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <div class="text-sm font-semibold text-slate-100">¿Esta pieza pasa a Maquinados?</div>
            <p class="text-meta">Define si la etapa 11 aplica o se omite antes de Calidad final.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($order->maquinado_confirmado === true)
                <x-ui.badge variant="ember" icon="phase.machining">Sí pasa</x-ui.badge>
            @elseif ($order->maquinado_confirmado === false)
                <x-ui.badge variant="neutral">Omitido</x-ui.badge>
            @else
                <x-ui.badge variant="warn">Por definir</x-ui.badge>
            @endif
            @if ($canDecideMachining)
                <x-ui.btn size="sm" variant="ghost" wire:click="decideMachining(true)">Sí pasa</x-ui.btn>
                <x-ui.btn size="sm" variant="ghost" wire:click="decideMachining(false)">Omitir</x-ui.btn>
            @endif
        </div>
    </div>

    {{-- Etapas del bloque actual --}}
    @if ($activeSteps->isNotEmpty())
        <div class="space-y-2">
            <div class="text-label">Etapas del bloque actual ({{ $stageSummary['current_block']['label'] ?? 'En curso' }})</div>
            @foreach ($activeSteps as $step)
                @php $canEdit = $canUpdateByStep[$step->numero] ?? false; @endphp
                <div wire:key="d360-cur-{{ $step->id }}" class="rounded-xl border border-ember-500/35 bg-ember-500/8 p-3 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="{{ Presets::get('checklist.step_num') }}">{{ $step->numero }}</span>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-100 truncate">{{ $step->nombre }}</div>
                                <div class="text-meta">{{ $areaLabels[$step->area] ?? ucfirst($step->area) }}</div>
                            </div>
                        </div>
                        <x-ui.badge group="checklist_status" :value="$step->estado" />
                    </div>
                    @if ($canEdit && ! in_array($step->estado, ['completado', 'omitido'], true))
                        <div class="grid gap-2 sm:grid-cols-12 items-center">
                            <input
                                type="text"
                                wire:model.blur="notesByStep.{{ $step->numero }}"
                                placeholder="Nota rápida opcional…"
                                class="{{ Presets::cls('field.control') }} sm:col-span-6 text-sm"
                            />
                            <div class="sm:col-span-6 flex flex-wrap gap-1.5 sm:justify-end">
                                <x-ui.btn size="sm" variant="ghost" wire:click="setStepStatus({{ $step->numero }}, 'en_curso')">En curso</x-ui.btn>
                                <x-ui.btn size="sm" variant="secondary" icon="action.check_off" wire:click="setStepStatus({{ $step->numero }}, 'completado')">Completar</x-ui.btn>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Ruta completa de 13 etapas colapsable --}}
    <details class="rounded-xl border border-white/10 bg-white/3 p-3.5">
        <summary class="cursor-pointer select-none flex items-center justify-between gap-2 text-sm font-medium text-slate-200">
            <span>Ver las 13 etapas completas</span>
            <span class="text-meta num">{{ $doneSteps }} / 13 completadas</span>
        </summary>
        <ol class="mt-3 space-y-2 border-t border-white/10 pt-3">
            @foreach ($steps as $step)
                @php $canEdit = $canUpdateByStep[$step->numero] ?? false; @endphp
                <li wire:key="d360-all-{{ $step->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white/4 px-3 py-2 text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="font-bold text-slate-400 num w-5">{{ $step->numero }}.</span>
                        <span class="font-medium text-slate-100 truncate">{{ $step->nombre }}</span>
                        <span class="text-meta hidden sm:inline">· {{ $areaLabels[$step->area] ?? $step->area }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-ui.badge group="checklist_status" :value="$step->estado" />
                        @if ($canEdit && $step->estado !== 'completado')
                            <button type="button" wire:click="setStepStatus({{ $step->numero }}, 'completado')" class="text-ember-400 hover:underline font-semibold cursor-pointer">
                                Completar
                            </button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </details>
</div>

