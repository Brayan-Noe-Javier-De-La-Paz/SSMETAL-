@php
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-3">
    <div class="flex items-start gap-3">
        <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
            <x-ui.icon name="phase.machining" size="md" />
        </span>
        <div>
            <div class="text-section text-ember-400">4. ¿Requiere maquinado posterior? <span aria-hidden="true">*</span></div>
            <p class="text-meta">Indica si las piezas pasarán por Maquinados después de fundición y acabados.</p>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <button
            type="button"
            wire:click="selectMachining(true)"
            aria-pressed="{{ $requiere_maquinado === true ? 'true' : 'false' }}"
            class="text-left rounded-xl border p-4 transition cursor-pointer {{ $requiere_maquinado === true ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/5' }}"
        >
            <div class="flex items-start justify-between gap-2">
                <span class="font-semibold text-slate-50 flex items-center gap-3">
                    <span class="h-11 w-11 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                        <x-ui.icon name="phase.machining" size="lg" />
                    </span>
                    <span>Sí, necesitará maquinado</span>
                </span>
                <x-ui.badge variant="warn">Con maquinado</x-ui.badge>
            </div>
            <p class="text-meta mt-2">Las piezas pasarán por el área de Maquinados antes de su liberación final y embarque.</p>
        </button>

        <button
            type="button"
            wire:click="selectMachining(false)"
            aria-pressed="{{ $requiere_maquinado === false ? 'true' : 'false' }}"
            class="text-left rounded-xl border p-4 transition cursor-pointer {{ $requiere_maquinado === false ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/5' }}"
        >
            <div class="flex items-start justify-between gap-2">
                <span class="font-semibold text-slate-50 flex items-center gap-3">
                    <span class="h-11 w-11 rounded-xl border border-ok/35 bg-ok/15 text-ok flex items-center justify-center shrink-0">
                        <x-ui.icon name="state.done" size="lg" />
                    </span>
                    <span>No, no necesitará</span>
                </span>
                <x-ui.badge variant="ok">Sin maquinado</x-ui.badge>
            </div>
            <p class="text-meta mt-2">Las piezas se entregan en estado de fundición y acabado sin maquinado posterior.</p>
        </button>
    </div>

    @error('requiere_maquinado')
        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
    @enderror
</div>
