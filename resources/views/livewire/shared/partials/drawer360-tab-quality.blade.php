@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $g1Step = $steps->firstWhere('numero', 5);
@endphp

<div class="space-y-4">
    {{-- Compuerta 1: Liberación del modelo --}}
    <div class="rounded-xl border border-white/10 bg-white/4 p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="text-label">Compuerta 1 · Liberación de modelo</div>
                <p class="text-meta">Autorización previa de Calidad para pasar a moldeo y fundición.</p>
            </div>
            @if ($g1Step)
                <x-ui.badge group="checklist_status" :value="$g1Step->estado" />
            @endif
        </div>

        @if ($canInspect && $g1Step && $g1Step->estado !== 'completado')
            <div class="space-y-2 pt-2 border-t border-white/10">
                <input
                    type="text"
                    wire:model="g1Notes"
                    placeholder="Observación técnica (obligatoria si se rechaza)…"
                    class="{{ Presets::cls('field.control') }} text-sm"
                >
                @error('g1Notes')
                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                @enderror
                <div class="flex flex-wrap gap-2 justify-end">
                    <x-ui.btn size="sm" variant="danger" icon="state.rejected" wire:click="approveQualityG1(false)">
                        Rechazar modelo
                    </x-ui.btn>
                    <x-ui.btn size="sm" variant="secondary" icon="state.approved" wire:click="approveQualityG1(true)">
                        Aprobar modelo (G1)
                    </x-ui.btn>
                </div>
            </div>
        @endif
    </div>

    {{-- Compuerta 2: Inspecciones de OTs terminadas --}}
    <div class="rounded-xl border border-white/10 bg-white/4 p-4 space-y-3">
        <div class="text-label">Compuerta 2 · Inspección final ({{ $inspections->count() }})</div>

        @if ($canInspect && $completedWorkOrders->isNotEmpty())
            <div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-3">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="{{ Presets::get('field.label') }}">OT terminada</label>
                        <select wire:model="inspectWoId" class="{{ Presets::cls('field.control') }} text-sm">
                            @foreach ($completedWorkOrders as $cwo)
                                <option value="{{ $cwo->id }}">{{ $cwo->codigo }}</option>
                            @endforeach
                        </select>
                        @error('inspectWoId')
                            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="{{ Presets::get('field.label') }}">Dictamen</label>
                        <select wire:model="inspectVerdict" class="{{ Presets::cls('field.control') }} text-sm">
                            <option value="aprobado">Aprobado (liberar lote)</option>
                            <option value="rechazado">Rechazado</option>
                        </select>
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-200 cursor-pointer">
                    <input type="checkbox" wire:model="inspectPorosity" class="h-4 w-4 rounded border-white/20 bg-ink-900">
                    <span>Presenta porosidad observable</span>
                </label>
                <div class="flex flex-col sm:flex-row gap-2 items-end">
                    <input
                        type="text"
                        wire:model="inspectNotes"
                        placeholder="Observaciones de inspección…"
                        class="{{ Presets::cls('field.control') }} text-sm flex-1"
                    >
                    <x-ui.btn size="sm" variant="secondary" icon="action.inspect" wire:click="registerInspection">
                        Registrar inspección
                    </x-ui.btn>
                </div>
            </div>
        @elseif ($canInspect)
            <x-ui.alert variant="info">
                Aún no hay OTs terminadas en este pedido. Cuando Fundición termine una OT podrás registrar aquí su inspección final.
            </x-ui.alert>
        @endif

        @if ($inspections->isEmpty())
            <x-ui.empty
                icon="view.quality"
                title="Sin inspecciones finales registradas"
                hint="El historial de dictámenes aprobados o rechazados aparecerá en esta lista."
            />
        @else
            <ul class="space-y-2">
                @foreach ($inspections as $ins)
                    <li wire:key="d360-ins-{{ $ins->id }}" class="rounded-xl border border-white/10 bg-white/3 p-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex items-center gap-2">
                                <strong class="font-mono text-slate-100">{{ $ins->workOrder?->codigo ?? Format::EMPTY }}</strong>
                                <x-ui.badge group="verdict" :value="$ins->dictamen" />
                            </div>
                            <div class="text-meta">
                                {{ $ins->user?->nombre ?? 'Calidad' }} · {{ Format::dateTime($ins->creado_en) }}
                                @if ($ins->observaciones)
                                    · {{ $ins->observaciones }}
                                @endif
                            </div>
                        </div>
                        @if ($ins->workOrder)
                            <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.quality', $ins->workOrder)">
                                PDF Calidad
                            </x-ui.btn>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

