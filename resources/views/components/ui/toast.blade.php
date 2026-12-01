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
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-x-4"
            x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 translate-x-4"
            class="{{ \App\Support\Ui\Presets::get('toast.item') }}"
        >
            <span x-show="item.type === 'success'"><x-ui.icon name="state.success" size="md" class="text-ok" /></span>
            <span x-show="item.type === 'error'"><x-ui.icon name="state.error" size="md" class="text-bad" /></span>
            <span x-show="item.type === 'warn' || item.type === 'warning'"><x-ui.icon name="state.warn" size="md" class="text-warn" /></span>
            <span x-show="!['success','error','warn','warning'].includes(item.type)"><x-ui.icon name="state.info" size="md" class="text-info" /></span>
            <p class="min-w-0 flex-1" x-text="item.message"></p>
            <x-ui.btn size="icon" variant="ghost" icon="action.close" aria-label="Cerrar notificación"
                x-on:click="items = items.filter(t => t.id !== item.id)" />
        </div>
    </template>
</div>
