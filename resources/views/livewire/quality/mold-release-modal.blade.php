<div
    class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-ink-950/80 backdrop-blur-sm"
    x-data="{
        draftKey: 'ssmf_draft_F-CCL-LDM_order_{{ $orderId }}',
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
                        moldura: $wire.moldura, otCodigo: $wire.otCodigo, fechaInspeccion: $wire.fechaInspeccion,
                        inspecciono: $wire.inspecciono, observaciones: $wire.observaciones,
                        macho: $wire.macho, hembra: $wire.hembra, plantilla: $wire.plantilla,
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
    aria-label="Formato F-CCL-LDM Liberación de Molde"
>
    <div class="glass-modal w-full max-w-4xl max-h-[92dvh] flex flex-col overflow-hidden">
        <div class="flex items-start justify-between gap-3 px-4 sm:px-6 py-4 border-b border-white/10 shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <x-ui.badge variant="ember">F-CCL-LDM · Ver. B</x-ui.badge>
                    @if ($form)
                        <span class="text-xs font-mono text-slate-300">{{ $form->folio }}</span>
                    @endif
                    <span class="text-meta">{{ $order?->codigo }} · {{ $order?->purchaseOrder?->client?->nombre }}</span>
                </div>
                <h2 class="text-h2 text-slate-50 mt-1 flex items-center gap-2">
                    <x-ui.icon name="nav.molding" size="md" class="text-ember-400 shrink-0" />
                    <span>Liberación de Molde</span>
                </h2>
            </div>
            <button type="button" x-on:click="requestExit()" aria-label="Cerrar" class="inline-flex items-center justify-center rounded-xl min-h-11 min-w-11 text-slate-400 hover:bg-white/10 hover:text-slate-100 transition-colors duration-150 cursor-pointer">
                <x-ui.icon name="action.close" size="md" />
            </button>
        </div>

        <div class="flex-1 overflow-y-auto px-4 sm:px-6 py-4 space-y-4">
            <div wire:loading.block wire:target="saveForm,uploadSigned" class="space-y-4" aria-busy="true" role="status">
                <span class="sr-only">Guardando formato F-CCL-LDM…</span>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="h-11 rounded-xl ssmf-skeleton"></div>
                    @endfor
                </div>
                <div class="rounded-xl border border-white/10 p-3 space-y-2">
                    @for ($r = 0; $r < 5; $r++)
                        <div class="h-9 rounded-lg ssmf-skeleton"></div>
                    @endfor
                </div>
            </div>

            <div wire:loading.remove wire:target="saveForm,uploadSigned" class="space-y-4">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.field name="moldura" label="Moldura / Pieza" wire:model.blur="moldura" class="sm:col-span-2" />
                <x-ui.field name="otCodigo" label="O.T. / Pedido" wire:model.blur="otCodigo" />
                <x-ui.field name="fechaInspeccion" label="Fecha de inspección" type="date" wire:model.blur="fechaInspeccion" />
                <x-ui.field name="inspecciono" label="Inspeccionó" wire:model.blur="inspecciono" class="sm:col-span-2" />
            </div>

            <div class="space-y-2.5">
                <h3 class="text-section text-slate-50 flex items-center gap-2">
                    <x-ui.icon name="nav.engineering" size="sm" class="text-ember-400 shrink-0" />
                    <span>1. Dimensiones del modelo (Macho / Hembra)</span>
                </h3>
                <div class="overflow-x-auto rounded-xl border border-ember-500/25 bg-ink-950/75 shadow-lg shadow-black/20">
                    <table class="w-full text-sm border-collapse">
                        <thead>
                            <tr class="border-b-2 border-ember-500/45 bg-ink-900 bg-linear-to-b from-ember-500/22 to-ember-600/12 text-xs uppercase tracking-wider">
                                <th class="px-3 py-2.5 text-left font-bold text-ember-200 w-16 border-r border-white/10">Cota</th>
                                <th class="px-3 py-2.5 text-left font-bold text-ember-200 border-r border-white/10">Descripción</th>
                                <th class="px-3 py-2.5 text-center font-bold text-info w-36 border-r border-white/10 bg-info/10">Macho</th>
                                <th class="px-3 py-2.5 text-center font-bold text-warn w-36 bg-warn/10">Hembra</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/8">
                            @foreach ($modelSpecs as $key => $label)
                                <tr wire:key="ldm-row-{{ $key }}" class="even:bg-white/1.5 hover:bg-ember-500/5 transition-colors">
                                    <td class="px-3 py-2 font-bold text-ember-300 bg-ember-500/5 border-r border-ember-500/20">{{ $key }}</td>
                                    <td class="px-3 py-2 text-slate-100 border-r border-white/10">{{ $label }}</td>
                                    <td class="p-1.5 border-r border-white/10 bg-info/4">
                                        <input type="text" wire:model.blur="macho.{{ $key }}" placeholder="—" class="w-full rounded-lg border border-info/25 bg-ink-900/85 px-2 py-1.5 text-center text-sm text-slate-100 num focus:border-info focus:outline-none" />
                                    </td>
                                    <td class="p-1.5 bg-warn/4">
                                        <input type="text" wire:model.blur="hembra.{{ $key }}" placeholder="—" class="w-full rounded-lg border border-warn/25 bg-ink-900/85 px-2 py-1.5 text-center text-sm text-slate-100 num focus:border-warn focus:outline-none" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-2">
                <div class="text-label">2. Plantilla y templadera de madera</div>
                <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-9 gap-2">
                    @foreach ($templateKeys as $key)
                        <div wire:key="ldm-tpl-{{ $key }}" class="rounded-lg border border-white/10 bg-ink-950/50 p-2 text-center space-y-1">
                            <div class="text-xs font-bold text-slate-300">{{ $key }}</div>
                            <input type="text" wire:model.blur="plantilla.{{ $key }}" placeholder="—" class="w-full rounded-md border border-white/12 bg-ink-900/80 px-1.5 py-1 text-center text-xs text-slate-100 num focus:border-ember-500/60 focus:outline-none" />
                        </div>
                    @endforeach
                </div>
            </div>

            <x-ui.field name="observaciones" label="Observaciones" type="textarea" wire:model.blur="observaciones" />

            @include('livewire.shared.partials.signed-form-upload-box', ['form' => $form, 'formCode' => 'F-CCL-LDM', 'signedFile' => $signedFile])
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-6 py-3.5 border-t border-white/10 bg-ink-950/60 shrink-0">
            <x-ui.btn variant="ghost" x-on:click="requestExit()">Cerrar</x-ui.btn>
            <div class="flex items-center gap-3">
                <span x-show="!dirty" x-cloak class="text-xs text-slate-400">Sin cambios pendientes por guardar.</span>
                <x-ui.btn variant="primary" icon="action.save" wire:click="saveForm" wire:target="saveForm" wire:loading.attr="disabled" x-bind:disabled="!dirty">
                    {{ $form ? 'Guardar cambios F-CCL-LDM' : 'Guardar y generar PDF F-CCL-LDM' }}
                </x-ui.btn>
            </div>
        </div>
    </div>
    @include('livewire.shared.partials.dimensional-draft-bar')
</div>

