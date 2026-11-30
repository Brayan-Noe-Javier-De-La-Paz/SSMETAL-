{{-- Contenedor global de notificaciones toast (vidrio glass-modal). Escucha evento `toast`. --}}
<div x-data="{
    items: [],
    push(detail) {
        const id = Date.now() + Math.random();
        const type = detail?.type || 'info';
        const message = detail?.message || '';
        if (window.ssmfToast && message) {
            window.ssmfToast(message, type === 'error' ? 'error' : (type === 'warn' ? 'warning' : type));
            return;
        }
        this.items.push({ id, type, message });
        setTimeout(() => { this.items = this.items.filter(t => t.id !== id); }, 3800);
    }
}" x-on:toast.window="push($event.detail)" role="status" aria-live="polite"
    {{ $attributes->twMerge(\App\Support\Ui\Presets::get('toast.container')) }}>
    <template x-for="item in items" :key="item.id">
        <div class="{{ \App\Support\Ui\Presets::get('toast.item') }}">
            <x-ui.icon name="state.info" size="md" class="text-ember-400" />
            <p class="min-w-0 flex-1" x-text="item.message"></p>
            <x-ui.btn size="icon" variant="ghost" icon="action.close" aria-label="Cerrar notificación"
                x-on:click="items = items.filter(t => t.id !== item.id)" />
        </div>
    </template>
</div>

