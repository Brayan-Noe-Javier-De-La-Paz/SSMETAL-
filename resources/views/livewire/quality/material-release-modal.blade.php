<div
    class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-ink-950/80 backdrop-blur-sm"
    x-data="{
        draftKey: 'ssmf_draft_F-CCL-MTL_order_{{ $orderId }}',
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
                        cliente: $wire.cliente, fechaInspeccion: $wire.fechaInspeccion,
                        inspecciono: $wire.inspecciono, recibioVentas: $wire.recibioVentas,
                        observaciones: $wire.observaciones, partidas: $wire.partidas,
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
    aria-label="Formato F-CCL-MTL Material Liberado"
>
    <div class="glass-modal w-full max-w-5xl max-h-[92dvh] flex flex-col overflow-hidden">
        <div class="flex items-start justify-between gap-3 px-4 sm:px-6 py-4 border-b border-white/10 shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <x-ui.badge variant="ok">F-CCL-MTL · Ver. E</x-ui.badge>
                    @if ($form)
                        <span class="text-xs font-mono text-slate-300">{{ $form->folio }}</span>
                    @endif
                    <span class="text-meta">{{ $order?->codigo }} · {{ $order?->purchaseOrder?->client?->nombre }}</span>
                </div>
                <h2 class="text-h2 text-slate-50 mt-1 flex items-center gap-2">
                    <x-ui.icon name="state.approved" size="md" class="text-ok shrink-0" />
                    <span>Control de Calidad · Material Liberado</span>
                </h2>
            </div>
            <button type="button" x-on:click="requestExit()" aria-label="Cerrar" class="inline-flex items-center justify-center rounded-xl min-h-11 min-w-11 text-slate-400 hover:bg-white/10 hover:text-slate-100 transition-colors duration-150 cursor-pointer">
                <x-ui.icon name="action.close" size="md" />
            </button>
        </div>

        <div class="flex-1 overflow-y-auto px-4 sm:px-6 py-4 space-y-4">
            <div wire:loading.block wire:target="saveForm,uploadSigned" class="space-y-4" aria-busy="true" role="status">
                <span class="sr-only">Guardando formato F-CCL-MTL…</span>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="h-11 rounded-xl ssmf-skeleton"></div>
                    @endfor
                </div>
                <div class="rounded-xl border border-white/10 p-3 space-y-2.5">
                    @for ($r = 0; $r < 3; $r++)
                        <div class="h-16 rounded-xl ssmf-skeleton"></div>
                    @endfor
                </div>
            </div>

            <div wire:loading.remove wire:target="saveForm,uploadSigned" class="space-y-4">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.field name="cliente" label="Cliente" wire:model.blur="cliente" class="sm:col-span-2" />
                <x-ui.field name="fechaInspeccion" label="Fecha" type="date" wire:model.blur="fechaInspeccion" />
                <x-ui.field name="inspecciono" label="Control de Calidad" wire:model.blur="inspecciono" />
                <x-ui.field name="recibioVentas" label="Recibido Ventas (opcional)" wire:model.blur="recibioVentas" class="sm:col-span-2" />
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-label">Partidas liberadas y documentación</span>
                    <x-ui.btn size="sm" variant="secondary" icon="action.add" wire:click="addRow">Agregar partida</x-ui.btn>
                </div>

                <div class="space-y-2.5">
                    @foreach ($partidas as $idx => $row)
                        <div wire:key="mtl-row-{{ $idx }}" class="rounded-xl border border-white/10 bg-ink-950/50 p-3 space-y-2.5">
                            <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-6">
                                <x-ui.field name="partidas.{{ $idx }}.pzas" label="Pzas" wire:model.blur="partidas.{{ $idx }}.pzas" />
                                <x-ui.field name="partidas.{{ $idx }}.descripcion" label="Descripción" wire:model.blur="partidas.{{ $idx }}.descripcion" class="lg:col-span-2" />
                                <x-ui.field name="partidas.{{ $idx }}.oc" label="O.C." wire:model.blur="partidas.{{ $idx }}.oc" />
                                <x-ui.field name="partidas.{{ $idx }}.material" label="Material" wire:model.blur="partidas.{{ $idx }}.material" />
                                <x-ui.field name="partidas.{{ $idx }}.peso" label="Peso (kg)" wire:model.blur="partidas.{{ $idx }}.peso" />
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-200">
                                    <span class="text-meta">Documentos:</span>
                                    @foreach ($docKeys as $dk)
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" wire:model="partidas.{{ $idx }}.documentos.{{ $dk }}" class="h-4 w-4 rounded border-white/25 bg-ink-900 text-ember-500">
                                            <span class="font-semibold">{{ $dk }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @if (count($partidas) > 1)
                                    <button type="button" wire:click="removeRow({{ $idx }})" class="text-xs text-bad hover:underline cursor-pointer">Quitar fila</button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="text-meta">CMTR: Certificado de material · VT: Visual · MT: Partículas magnéticas · PT: Líquidos penetrantes · RD: Dimensional</p>
            </div>

            <x-ui.field name="observaciones" label="Observaciones" type="textarea" wire:model.blur="observaciones" />

            @include('livewire.shared.partials.signed-form-upload-box', ['form' => $form, 'formCode' => 'F-CCL-MTL', 'signedFile' => $signedFile])
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-6 py-3.5 border-t border-white/10 bg-ink-950/60 shrink-0">
            <x-ui.btn variant="ghost" x-on:click="requestExit()">Cerrar</x-ui.btn>
            <div class="flex items-center gap-3">
                <span x-show="!dirty" x-cloak class="text-xs text-slate-400">Sin cambios pendientes por guardar.</span>
                <x-ui.btn variant="primary" icon="action.save" wire:click="saveForm" wire:target="saveForm" wire:loading.attr="disabled" x-bind:disabled="!dirty">
                    {{ $form ? 'Guardar cambios F-CCL-MTL' : 'Guardar y generar PDF F-CCL-MTL' }}
                </x-ui.btn>
            </div>
        </div>
    </div>
    @include('livewire.shared.partials.dimensional-draft-bar')
</div>

