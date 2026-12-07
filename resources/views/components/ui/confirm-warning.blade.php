@props([
    'name',
    'title',
    'message',
    'impact' => null,
    'confirmLabel' => 'Confirmar bajo urgencia',
    'cancelLabel' => 'Cancelar',
    'requireReason' => true,
    'reasonPlaceholder' => 'Escribe el motivo operativo de la excepción…',
])
{{-- Modal de advertencia con motivo obligatorio (subcarga de horno o moldear/vaciar mismo día). --}}
<x-ui.modal :name="$name" :title="$title" icon="action.confirm_override" :close-button="false" {{ $attributes }}
    x-data="{ open: false, reason: '', error: '' }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') { open = true; reason = ''; error = ''; }">
    <div class="space-y-4">
        <x-ui.alert variant="warn" icon="action.confirm_override">
            {{ $message }}
        </x-ui.alert>
        @if ($impact)
            <div class="rounded-xl border border-white/10 bg-white/4 px-3.5 py-2.5 text-xs text-slate-300">
                <strong class="text-slate-100">Impacto al confirmar:</strong> {{ $impact }}
            </div>
        @endif
        @if ($requireReason)
            <div>
                <label for="warn-reason-{{ $name }}" class="{{ \App\Support\Ui\Presets::get('field.label') }}">
                    Motivo de autorización <span class="text-ember-400">*</span>
                </label>
                <textarea id="warn-reason-{{ $name }}" rows="3" x-model="reason" placeholder="{{ $reasonPlaceholder }}"
                    class="{{ \App\Support\Ui\Presets::cls('field.control', 'field.textarea') }}"></textarea>
                <p x-show="error" x-text="error" class="{{ \App\Support\Ui\Presets::get('field.error') }}" role="alert"></p>
            </div>
        @endif
        {{ $slot }}
    </div>
    <x-slot:footer>
        <x-ui.btn variant="ghost" x-on:click="open = false">{{ $cancelLabel }}</x-ui.btn>
        <x-ui.btn variant="primary" icon="action.confirm_override"
            x-on:click="if ({{ $requireReason ? 'true' : 'false' }} && !reason.trim()) { error = 'Debes indicar el motivo para registrar esta excepción.'; return; } $dispatch('confirmed-{{ $name }}', { reason: reason.trim() }); open = false;">
            {{ $confirmLabel }}
        </x-ui.btn>
    </x-slot:footer>
</x-ui.modal>
