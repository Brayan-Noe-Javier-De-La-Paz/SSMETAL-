<section class="space-y-4">
    <h2 class="text-h2">4. Modales, Drawers (`glass-modal`) y alertas de urgencia</h2>

    <x-ui.card variant="flat">
        <div class="flex flex-wrap gap-2">
            <x-ui.btn variant="ghost" icon="action.view" x-on:click="$dispatch('open-drawer', 'demo-drawer')">
                Abrir Drawer (Ficha OT)
            </x-ui.btn>
            <x-ui.btn variant="ghost" icon="action.confirm_override"
                x-on:click="$dispatch('open-modal', 'demo-warning')">
                Advertencia subcarga / mismo día
            </x-ui.btn>
            <x-ui.btn variant="ghost" icon="nav.notifications"
                x-on:click="window.ssmfToast ? window.ssmfToast('Fusión guardada en franja Naranja', 'success') : $dispatch('toast', { type: 'success', message: 'Fusión guardada' })">
                Toast SweetAlert2
            </x-ui.btn>
            <x-ui.btn variant="ghost" icon="action.confirm_override"
                x-on:click="window.ssmfConfirm && window.ssmfConfirm({ title: '¿Confirmar carga urgente?', text: 'El horno queda al 62% de capacidad.', requireReason: true })">
                Confirmación SweetAlert2
            </x-ui.btn>
        </div>
    </x-ui.card>

    <x-ui.modal name="demo-modal" title="Programar fusión multi-horno"
        subtitle="Combina Horno A (1,000 kg) + Horno B (500 kg)" icon="nav.melting_planner" :close-button="false">
        <div class="space-y-3">
            <p class="text-body text-slate-300">
                Este modal usa <code class="text-ember-400">glass-modal</code> (86 % de opacidad sobre
                <code>ink-900</code>) para leer con claridad aunque haya tablas debajo.
            </p>
            <x-ui.field name="modal_franja" label="Franja horaria"
                :options="['verde' => '08:00 – 10:30 (Verde)', 'naranja' => '11:00 – 13:30 (Naranja)', 'roja' => '14:00 – 18:00 (Roja)']"
                value="roja" />
        </div>
        <x-slot:footer>
            <x-ui.btn variant="ghost" x-on:click="$dispatch('close-modal', 'demo-modal')">Cancelar</x-ui.btn>
            <x-ui.btn variant="primary" icon="action.save"
                x-on:click="$dispatch('close-modal', 'demo-modal'); $dispatch('toast', { type: 'success', message: 'Fusión programada.' })">
                Confirmar programación
            </x-ui.btn>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.drawer name="demo-drawer" title="SSMF-OTI-2026-00014"
        subtitle="Minera del Norte S.A. · Muela trituradora 1400" icon="view.process" :close-button="false">
        <div class="space-y-4">
            <div class="flex flex-wrap gap-2">
                <x-ui.badge variant="info" icon="state.in_progress">Vaciado</x-ui.badge>
                <x-ui.badge variant="neutral" icon="field.furnace">Horno 1T + Horno 500 kg</x-ui.badge>
            </div>
            <dl class="glass-solid space-y-2 rounded-xl p-4 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-400">Material</dt><dd>Aleación Especial</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-400">Carga total</dt><dd class="num">1,400.00 kg</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-400">Ubicación modelo</dt><dd>Estante 2 · Repisa 1</dd></div>
            </dl>
            <x-ui.progress :value="65" label="Avance de orden" />
        </div>
        <x-slot:footer>
            <x-ui.btn variant="ghost" x-on:click="$dispatch('close-drawer', 'demo-drawer')">Cerrar</x-ui.btn>
            <x-ui.btn variant="primary" icon="action.check_off">Tachar pieza vaciada</x-ui.btn>
        </x-slot:footer>
    </x-ui.drawer>

    <x-ui.confirm-warning name="demo-warning" title="Advertencia de subcarga de horno"
        message="La fusión suma 620 kg sobre una capacidad de 1,000 kg (62 %). Solo autoriza si es una urgencia operativa."
        x-on:confirmed-demo-warning.window="$dispatch('toast', { type: 'warn', message: 'Excepción autorizada: ' + $event.detail.reason })" />
</section>

