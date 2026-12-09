@php
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-3">
    <div class="flex items-start gap-3">
        <span class="h-10 w-10 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
            <x-ui.icon name="misc.rules" size="md" />
        </span>
        <div>
            <div class="text-section text-ember-400">4. Tipo de pedido <span aria-hidden="true">*</span></div>
            <p class="text-meta">Define si este pedido es para fundir piezas o únicamente para fabricar un modelo.</p>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <button
            type="button"
            wire:click="selectOrderType('fundicion')"
            class="text-left rounded-xl border p-4 transition cursor-pointer {{ $tipo_pedido === 'fundicion' ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/5' }}"
        >
            <div class="flex items-start justify-between gap-2">
                <span class="font-semibold text-slate-50 flex items-center gap-3">
                    <span class="h-11 w-11 rounded-xl border border-ember-500/30 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                        <x-ui.icon name="state.casting" size="lg" />
                    </span>
                    <span>Fundición de piezas</span>
                </span>
                <x-ui.badge variant="info">Ruta completa</x-ui.badge>
            </div>
            <p class="text-meta mt-2">Recorrido completo: revisión o fabricación del modelo → Calidad → Hoja de Proceso → Fundición → Embarque.</p>
        </button>

        <button
            type="button"
            wire:click="selectOrderType('modelo')"
            class="text-left rounded-xl border p-4 transition cursor-pointer {{ $tipo_pedido === 'modelo' ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/5' }}"
        >
            <div class="flex items-start justify-between gap-2">
                <span class="font-semibold text-slate-50 flex items-center gap-3">
                    <span class="h-11 w-11 rounded-xl border border-warn/35 bg-warn/15 text-warn flex items-center justify-center shrink-0">
                        <x-ui.icon name="state.model" size="lg" />
                    </span>
                    <span>Solo Fabricación de Modelo</span>
                </span>
                <x-ui.badge variant="warn">Ruta corta · Cierra en CAL</x-ui.badge>
            </div>
            <p class="text-meta mt-2">Recorrido corto: plano o medidas → Fabricación de Modelo → Liberación de Calidad, donde concluye el pedido.</p>
        </button>
    </div>

    @error('tipo_pedido')
        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
    @enderror
</div>
