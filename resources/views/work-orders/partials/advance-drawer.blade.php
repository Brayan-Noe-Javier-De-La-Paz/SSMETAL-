<x-ui.drawer name="advance-ot" title="Registrar avance de OT" subtitle="Actualiza el porcentaje real o finaliza la colada" icon="action.advance" :close-button="false">
    <form method="post" :action="actionUrl" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="rounded-xl border border-white/10 bg-white/4 p-3.5 space-y-1">
            <div class="flex items-center justify-between gap-2">
                <strong class="font-mono text-base text-slate-50" x-text="otCode"></strong>
                <span class="text-meta num">Actual: <strong class="text-ember-400" x-text="currentProgress + '%'"></strong></span>
            </div>
            <p class="text-xs text-slate-300 truncate" x-text="otProduct"></p>
        </div>

        <div class="space-y-2">
            <label for="drawer-avance" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                Nuevo porcentaje de avance <span class="text-ember-400">*</span>
            </label>
            <input
                id="drawer-avance"
                type="number"
                name="avance"
                x-model="nextProgress"
                :min="Math.min(100, currentProgress + 1)"
                max="100"
                required
                class="{{ \App\Support\Ui\Presets::get('field.control') }} num"
            >
            <div class="flex flex-wrap gap-2 pt-1">
                <button type="button" @click="nextProgress = Math.min(100, currentProgress + 10)" class="rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-slate-200 hover:border-ember-400/40 cursor-pointer">+10 %</button>
                <button type="button" @click="nextProgress = Math.min(100, currentProgress + 25)" class="rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-slate-200 hover:border-ember-400/40 cursor-pointer">+25 %</button>
                <button type="button" @click="nextProgress = Math.min(100, currentProgress + 50)" class="rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-slate-200 hover:border-ember-400/40 cursor-pointer">+50 %</button>
                <button type="button" @click="nextProgress = 100" class="rounded-lg border border-ok/35 bg-ok/12 px-3 py-1.5 text-xs font-semibold text-ok hover:bg-ok/20 cursor-pointer">Terminar (100 %)</button>
            </div>
        </div>

        <div x-show="Number(nextProgress) >= 100" x-cloak>
            <x-ui.alert variant="ok" title="Cierre de orden de trabajo">
                Al guardar 100 % se descontará el peso/piezas del backlog, se liberará el horno asignado y la OT pasará a terminadas.
            </x-ui.alert>
        </div>

        <div class="min-w-0">
            <label for="drawer-obs" class="{{ \App\Support\Ui\Presets::get('field.label') }}">Observación operativa (opcional)</label>
            <textarea
                id="drawer-obs"
                name="observaciones"
                rows="3"
                placeholder="Ej. Colada vaciada sin incidentes, pasa a desmoldeo…"
                class="{{ \App\Support\Ui\Presets::cls('field.control', 'field.textarea') }}"
            ></textarea>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2 border-t border-white/10">
            <x-ui.btn variant="ghost" x-on:click="$dispatch('close-drawer', 'advance-ot')">Cancelar</x-ui.btn>
            <x-ui.btn type="submit" variant="primary" icon="action.save">Guardar avance</x-ui.btn>
        </div>
    </form>
</x-ui.drawer>

