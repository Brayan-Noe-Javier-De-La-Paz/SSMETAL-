{{-- Modal corto de confirmación al salir con cambios sin guardar --}}
<div
    x-show="confirmExitOpen"
    x-cloak
    x-on:keydown.escape.window="confirmExitOpen = false"
    x-on:click.self="confirmExitOpen = false"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/80 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    aria-label="Cambios sin guardar en el formato"
>
    <div class="glass-modal max-w-xl w-full p-5 sm:p-6 space-y-4">
        <div class="space-y-1">
            <h3 class="text-section font-bold text-slate-50">Tienes cambios sin guardar</h3>
            <p class="text-sm text-slate-300">
                ¿Quieres conservar tu avance como borrador local para retomarlo después, o descartar los cambios?
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-3 border-t border-white/10">
            <x-ui.btn size="sm" variant="secondary" class="w-full justify-center" x-on:click="confirmExitOpen = false">
                Seguir editando
            </x-ui.btn>
            <x-ui.btn size="sm" variant="ghost" icon="action.close" class="w-full justify-center" x-on:click="discardAndExit()">
                Descartar y salir
            </x-ui.btn>
            <x-ui.btn size="sm" variant="primary" icon="action.save" class="w-full justify-center" x-on:click="keepDraftAndExit()">
                Guardar borrador
            </x-ui.btn>
        </div>
    </div>
</div>
