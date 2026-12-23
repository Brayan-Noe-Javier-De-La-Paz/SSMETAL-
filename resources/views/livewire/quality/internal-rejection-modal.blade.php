@php
    use App\Support\Ui\Presets;
@endphp

<div
    class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-ink-950/80 backdrop-blur-sm"
    x-data="{
        draftKey: 'ssmf_draft_F-CCL-RRI_order_{{ $orderId }}',
        dirty: false,
        confirmExitOpen: false,
        saveTimer: null,
        init() {
            try {
                const parsed = JSON.parse(localStorage.getItem(this.draftKey) || 'null');
                if (parsed?.data) { this.dirty = true; $wire.restoreDraft(parsed.data); }
            } catch (e) {}
        },
        persistLocalDraft() {
            try {
                localStorage.setItem(this.draftKey, JSON.stringify({
                    data: {
                        fechaInspeccion: $wire.fechaInspeccion, cliente: $wire.cliente, detectadoEn: $wire.detectadoEn,
                        nombreInspector: $wire.nombreInspector, descripcion: $wire.descripcion, material: $wire.material,
                        cantidad: $wire.cantidad, causa: $wire.causa, desviacion: $wire.desviacion,
                        reparacion: $wire.reparacion, autorizo: $wire.autorizo, observaciones: $wire.observaciones,
                    }
                }));
            } catch (e) {}
        },
        markDirty() { this.dirty = true; clearTimeout(this.saveTimer); this.saveTimer = setTimeout(() => this.persistLocalDraft(), 350); },
        discardLocalDraft() { localStorage.removeItem(this.draftKey); this.dirty = false; },
        requestExit() { if (this.dirty) { this.confirmExitOpen = true; return; } $wire.close(); },
        keepDraftAndExit() { this.persistLocalDraft(); this.confirmExitOpen = false; $wire.close(); },
        discardAndExit() { this.discardLocalDraft(); this.confirmExitOpen = false; $wire.close(); }
    }"
    x-on:input.debounce.150ms="markDirty()"
    x-on:change="markDirty()"
    x-on:quality-form-saved.window="discardLocalDraft()"
    x-on:keydown.escape.window="if (confirmExitOpen) { confirmExitOpen = false } else { requestExit() }"
    x-on:click.self="requestExit()"
    role="dialog"
    aria-modal="true"
    aria-label="Formato F-CCL-RRI Reporte de Rechazo Interno"
>
    <div class="glass-modal w-full max-w-4xl max-h-[92dvh] flex flex-col overflow-hidden">
        <div class="flex items-start justify-between gap-3 px-4 sm:px-6 py-4 border-b border-white/10 shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <x-ui.badge variant="bad">F-CCL-RRI · Ver. B</x-ui.badge>
                    @if ($form)
                        <span class="text-xs font-mono text-slate-300">{{ $form->folio }}</span>
                    @endif
                    <span class="text-meta">{{ $order?->codigo }} · {{ $order?->purchaseOrder?->client?->nombre }}</span>
                </div>
                <h2 class="text-h2 text-slate-50 mt-1 flex items-center gap-2">
                    <x-ui.icon name="state.car" size="md" class="text-bad shrink-0" />
                    <span>Reporte de Rechazo Interno</span>
                </h2>
            </div>
            <button type="button" x-on:click="requestExit()" aria-label="Cerrar" class="inline-flex items-center justify-center rounded-xl min-h-11 min-w-11 text-slate-400 hover:bg-white/10 hover:text-slate-100 transition-colors duration-150 cursor-pointer">
                <x-ui.icon name="action.close" size="md" />
            </button>
        </div>

        <div class="flex-1 overflow-y-auto px-4 sm:px-6 py-4 space-y-4">
            <div wire:loading.block wire:target="saveForm,uploadSigned" class="space-y-4" aria-busy="true" role="status">
                <span class="sr-only">Guardando reporte F-CCL-RRI…</span>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @for ($i = 0; $i < 6; $i++)
                        <div class="h-11 rounded-xl ssmf-skeleton"></div>
                    @endfor
                </div>
                <div class="h-24 rounded-xl ssmf-skeleton"></div>
                <div class="h-20 rounded-xl ssmf-skeleton"></div>
            </div>

            <div wire:loading.remove wire:target="saveForm,uploadSigned" class="space-y-4">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <x-ui.field name="fechaInspeccion" label="Fecha" type="date" wire:model.blur="fechaInspeccion" />
                <x-ui.field name="cliente" label="Cliente / Interno" wire:model.blur="cliente" />
                <div class="min-w-0">
                    <label for="rri-detectado" class="{{ Presets::get('field.label') }}">Detectado en</label>
                    <select id="rri-detectado" wire:model="detectadoEn" class="{{ Presets::cls('field.control') }}">
                        @foreach ($detectedOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.field name="nombreInspector" label="Nombre de inspector" wire:model.blur="nombreInspector" />
                <x-ui.field name="material" label="Material" wire:model.blur="material" />
                <x-ui.field name="cantidad" label="Cantidad (pzas / kg)" wire:model.blur="cantidad" />
            </div>

            <x-ui.field name="descripcion" label="Descripción de pieza / carga" wire:model.blur="descripcion" />
            <x-ui.field name="causa" label="Causa del rechazo" type="textarea" :required="true" wire:model.blur="causa" placeholder="Describe con precisión el defecto, desviación química o error detectado…" />

            <div class="flex flex-wrap items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-200 cursor-pointer">
                    <input type="checkbox" wire:model="desviacion" class="h-4 w-4 rounded border-white/25 bg-ink-900 text-ember-500">
                    <span>Aplica desviación</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-200 cursor-pointer">
                    <input type="checkbox" wire:model="reparacion" class="h-4 w-4 rounded border-white/25 bg-ink-900 text-ember-500">
                    <span>Aplica reparación</span>
                </label>
                <div class="w-full sm:w-64">
                    <x-ui.field name="autorizo" label="Autorizó (opcional)" wire:model.blur="autorizo" />
                </div>
            </div>

            <x-ui.field name="observaciones" label="Observaciones adicionales" type="textarea" wire:model.blur="observaciones" />

            @include('livewire.shared.partials.signed-form-upload-box', ['form' => $form, 'formCode' => 'F-CCL-RRI', 'signedFile' => $signedFile])
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-6 py-3.5 border-t border-white/10 bg-ink-950/60 shrink-0">
            <x-ui.btn variant="ghost" x-on:click="requestExit()">Cerrar</x-ui.btn>
            <div class="flex items-center gap-3">
                <span x-show="!dirty" x-cloak class="text-xs text-slate-400">Sin cambios pendientes por guardar.</span>
                <x-ui.btn variant="primary" icon="action.save" wire:click="saveForm" wire:target="saveForm" wire:loading.attr="disabled" x-bind:disabled="!dirty">
                    {{ $form ? 'Guardar cambios F-CCL-RRI' : 'Guardar y generar PDF F-CCL-RRI' }}
                </x-ui.btn>
            </div>
        </div>
    </div>
    @include('livewire.shared.partials.dimensional-draft-bar')
</div>

