@php
    use App\Support\Ui\Presets;
@endphp

<div
    class="flex-1 min-h-0 flex flex-col gap-3 overflow-y-auto pr-1 pb-4"
    x-data="{
        draftKey: 'ssmf_draft_F-ING-RDM_order_{{ $orderId }}',
        dirty: false,
        hasDraft: false,
        draftRestored: false,
        draftSavedAt: '',
        confirmExitOpen: false,
        saveTimer: null,
        init() {
            this.autoRestoreDraft();
        },
        autoRestoreDraft() {
            try {
                const raw = localStorage.getItem(this.draftKey);
                if (!raw) { this.hasDraft = false; return; }
                const parsed = JSON.parse(raw);
                if (parsed?.data) {
                    this.hasDraft = true;
                    this.draftSavedAt = parsed?.savedAt || '';
                    this.draftRestored = true;
                    this.dirty = true;
                    $wire.restoreDraft(parsed.data);
                }
            } catch (e) { this.hasDraft = false; }
        },
        collectDraft() {
            return {
                descripcion: $wire.descripcion,
                codigo: $wire.codigo,
                revDibujo: $wire.revDibujo,
                prototipo: $wire.prototipo,
                noColada: $wire.noColada,
                fechaInspeccion: $wire.fechaInspeccion,
                toleranciaDefault: $wire.toleranciaDefault,
                operador: $wire.operador,
                observaciones: $wire.observaciones,
                cotas: $wire.cotas,
            };
        },
        markDirty() {
            this.dirty = true;
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.persistLocalDraft(), 350);
        },
        persistLocalDraft() {
            try {
                const now = new Date();
                const savedAt = now.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
                localStorage.setItem(this.draftKey, JSON.stringify({ savedAt, data: this.collectDraft() }));
                this.draftSavedAt = savedAt;
                this.hasDraft = true;
                this.draftRestored = true;
            } catch (e) {}
        },
        restoreLocalDraft() {
            try {
                const parsed = JSON.parse(localStorage.getItem(this.draftKey) || 'null');
                if (parsed?.data) {
                    $wire.restoreDraft(parsed.data);
                    this.draftRestored = true;
                    this.dirty = true;
                }
            } catch (e) {}
        },
        discardLocalDraft() {
            localStorage.removeItem(this.draftKey);
            this.hasDraft = false;
            this.draftRestored = false;
            this.dirty = false;
        },
        requestExit() {
            if (this.dirty) { this.confirmExitOpen = true; return; }
            $wire.close();
        },
        keepDraftAndExit() {
            this.persistLocalDraft();
            this.confirmExitOpen = false;
            $wire.close();
        },
        discardAndExit() {
            this.discardLocalDraft();
            this.confirmExitOpen = false;
            $wire.close();
        }
    }"
    x-on:input.debounce.150ms="markDirty()"
    x-on:change="markDirty()"
    x-on:dimensional-form-saved.window="discardLocalDraft()"
>
    <x-ui.card variant="solid" class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-white/10">
            <div class="min-w-0 space-y-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <x-ui.btn size="sm" variant="ghost" icon="action.back" x-on:click="requestExit()">
                        Volver al tablero
                    </x-ui.btn>
                    <x-ui.badge variant="info">F-ING-RDM · Ver. C</x-ui.badge>
                    <x-ui.badge variant="neutral">Rol: Ingeniería (define cotas)</x-ui.badge>
                    @if ($form)
                        <span class="text-xs font-mono text-slate-300">{{ $form->folio }}</span>
                        <x-ui.badge group="validation_form_status" :value="$form->estatus" />
                    @else
                        <x-ui.badge variant="neutral">Nuevo formato</x-ui.badge>
                    @endif
                </div>
                <h2 class="text-section font-bold text-slate-50">
                    Reporte Dimensional de Modelo · Ingeniería
                </h2>
                <p class="text-meta">
                    {{ $order?->codigo }} · {{ $order?->purchaseOrder?->client?->nombre }} · {{ $order?->product?->nombre }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <x-ui.btn size="sm" variant="secondary" icon="action.add" x-on:click="discardLocalDraft()" wire:click="startNewForm" title="Crear un nuevo reporte dimensional de Ingeniería">
                    Nuevo formato
                </x-ui.btn>
                @if ($form)
                    <a
                        href="{{ route('exports.pdf.validation-form', $form) }}"
                        target="_blank"
                        rel="noopener"
                        class="{{ Presets::cls('btn.base') }} {{ Presets::get('btn.secondary') }} min-h-11 floor:min-h-12 px-3.5 text-sm"
                    >
                        <x-ui.icon name="action.download" size="sm" />
                        <span>Descargar PDF {{ $form->folio }}</span>
                    </a>
                @endif
                <x-ui.btn variant="primary" icon="action.save" wire:click="saveForm" wire:target="saveForm" wire:loading.attr="disabled">
                    {{ $form ? 'Guardar cambios' : 'Guardar y generar PDF' }}
                </x-ui.btn>
            </div>
        </div>

        @include('livewire.shared.partials.dimensional-draft-bar')

        @if ($history->isNotEmpty())
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Formatos de Ingeniería del pedido">
                <span class="text-meta mr-1">Formatos F-ING-RDM del pedido:</span>
                @foreach ($history as $item)
                    <button
                        type="button"
                        wire:key="ing-hist-{{ $item->id }}"
                        wire:click="selectForm({{ $item->id }})"
                        class="{{ Presets::get('chip.base') }} {{ $formId === $item->id ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                    >
                        <span class="font-mono">{{ $item->folio }}</span>
                        <span class="text-[11px] opacity-80">· {{ $item->fecha_inspeccion?->format('d/m/y') }}</span>
                    </button>
                @endforeach
            </div>
        @endif

        <div wire:loading.block wire:target="selectForm,startNewForm" class="space-y-4" aria-busy="true" role="status">
            <span class="sr-only">Cargando formato dimensional de Ingeniería…</span>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @for ($i = 0; $i < 8; $i++)
                    <div class="space-y-1.5">
                        <div class="h-3 w-20 rounded ssmf-skeleton"></div>
                        <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                    </div>
                @endfor
            </div>
            <div class="rounded-xl border border-white/10 p-3 space-y-2.5">
                @for ($r = 0; $r < 5; $r++)
                    <div class="grid grid-cols-6 gap-2">
                        @for ($c = 0; $c < 6; $c++)
                            <div class="h-9 rounded-lg ssmf-skeleton"></div>
                        @endfor
                    </div>
                @endfor
            </div>
        </div>

        <div wire:loading.remove wire:target="selectForm,startNewForm" class="space-y-4">
            @if ($eval['has_out_of_tolerance'])
                <x-ui.alert variant="warn" title="Aviso: cotas fuera de tolerancia (no bloquea el guardado)">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs sm:text-sm">{{ $eval['summary'] }}</p>
                        <x-ui.btn size="sm" variant="secondary" icon="action.edit" wire:click="appendOutToObservations">
                            Agregar a Observaciones
                        </x-ui.btn>
                    </div>
                </x-ui.alert>
            @endif

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.field name="descripcion" label="Descripción" wire:model="descripcion" class="sm:col-span-2" />
                <x-ui.field name="codigo" label="Código" wire:model="codigo" />
                <x-ui.field name="revDibujo" label="Rev. dibujo" wire:model="revDibujo" />
                <x-ui.field name="noColada" label="No. colada" wire:model="noColada" />
                <x-ui.field name="fechaInspeccion" label="Fecha" type="date" wire:model="fechaInspeccion" />
                <x-ui.field name="toleranciaDefault" label="Tolerancia base por defecto (±)" wire:model="toleranciaDefault" placeholder="0.070" />
                <x-ui.field name="operador" label="Operador (Ingeniería)" wire:model="operador" />
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-200 cursor-pointer">
                <input type="checkbox" wire:model="prototipo" class="h-4 w-4 rounded border-white/25 bg-ink-900 text-ember-500">
                <span>Prototipo</span>
            </label>

            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-label">1. Cotas base del plano ({{ count($cotas) }}) · Ingeniería define variables y tolerancias</div>
                        <p class="text-meta">Estas cotas y tolerancias pasarán en solo lectura a Control de Calidad para su verificación independiente.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.btn size="sm" variant="secondary" icon="action.add" wire:click="addCota">
                            Agregar cota
                        </x-ui.btn>
                        <x-ui.btn size="sm" variant="secondary" icon="action.add" wire:click="addMultipleCotas(5)">
                            +5 cotas
                        </x-ui.btn>
                    </div>
                </div>

                @foreach ($blocks as $bIdx => $indices)
                    <div wire:key="ing-blk-{{ $bIdx }}" class="overflow-x-auto rounded-xl border border-white/10 bg-ink-950/60">
                        <table class="w-full text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-white/15 bg-white/6 text-slate-200">
                                    <th class="sticky left-0 z-10 bg-ink-950 px-2.5 py-2 text-left font-bold uppercase tracking-wide w-32 shrink-0 border-r border-white/15">Cota</th>
                                    @foreach ($indices as $idx)
                                        <th wire:key="ing-hdr-{{ $idx }}" class="p-1.5 min-w-36 border-r border-white/10 last:border-r-0">
                                            <div class="flex items-center gap-1">
                                                <input
                                                    type="text"
                                                    aria-label="Nombre de variable {{ $idx + 1 }}"
                                                    wire:model="cotas.{{ $idx }}.codigo"
                                                    placeholder="Cota"
                                                    class="w-full min-h-9 rounded-lg border border-info/40 bg-info/10 px-2 py-1 text-center text-xs font-bold text-slate-100 focus:border-info focus:outline-none transition-colors duration-150"
                                                />
                                                @if (count($cotas) > 1)
                                                    <button
                                                        type="button"
                                                        wire:click="removeCota({{ $idx }})"
                                                        aria-label="Quitar cota {{ $cotas[$idx]['codigo'] ?? ($idx + 1) }}"
                                                        title="Quitar esta cota"
                                                        class="inline-flex items-center justify-center h-9 w-8 shrink-0 rounded-lg text-slate-400 hover:text-bad hover:bg-bad/15 transition-colors duration-150 cursor-pointer"
                                                    >
                                                        <x-ui.icon name="action.close" size="sm" />
                                                    </button>
                                                @endif
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/10">
                                <tr>
                                    <td class="sticky left-0 z-10 bg-ink-950 px-2.5 py-2 font-medium text-slate-400 border-r border-white/15">Descripción</td>
                                    @foreach ($indices as $idx)
                                        <td class="p-1.5 border-r border-white/10 last:border-r-0">
                                            <input
                                                type="text"
                                                aria-label="Descripción de cota {{ $cotas[$idx]['codigo'] ?? ($idx + 1) }}"
                                                wire:model="cotas.{{ $idx }}.descripcion"
                                                placeholder="Opcional…"
                                                class="w-full min-h-9 rounded-lg border border-white/10 bg-ink-900/70 px-2 py-1 text-center text-[11px] text-slate-300 placeholder:text-slate-500 focus:border-ember-500/50 focus:outline-none transition-colors duration-150"
                                            />
                                        </td>
                                    @endforeach
                                </tr>

                                <tr>
                                    <td class="sticky left-0 z-10 bg-ink-950 px-2.5 py-2 font-bold text-slate-300 uppercase tracking-wide border-r border-white/15">C. Nominal</td>
                                    @foreach ($indices as $idx)
                                        <td class="p-1.5 border-r border-white/10 last:border-r-0">
                                            <input
                                                type="text"
                                                inputmode="decimal"
                                                aria-label="Cota {{ $cotas[$idx]['codigo'] ?? ($idx + 1) }} nominal"
                                                wire:model="cotas.{{ $idx }}.nominal"
                                                placeholder="0.000"
                                                class="w-full min-h-10 rounded-lg border border-white/15 bg-ink-900/90 px-2 py-1.5 text-center text-xs font-semibold text-slate-100 tabular-nums num focus:border-ember-500/60 focus:outline-none transition-colors duration-150"
                                            />
                                        </td>
                                    @endforeach
                                </tr>

                                <tr>
                                    <td class="sticky left-0 z-10 bg-ink-950 px-2.5 py-2 font-bold text-slate-300 uppercase tracking-wide border-r border-white/15">
                                        Tolerancias
                                        <div class="text-[10px] font-normal text-slate-400 normal-case">+ máx | − mín</div>
                                    </td>
                                    @foreach ($indices as $idx)
                                        <td class="p-1.5 border-r border-white/10 last:border-r-0">
                                            <div class="grid grid-cols-2 divide-x divide-white/20 rounded-lg border border-white/15 bg-ink-900/90 overflow-hidden focus-within:border-ember-500/60 transition-colors duration-150">
                                                <input
                                                    type="text"
                                                    inputmode="decimal"
                                                    aria-label="Cota {{ $cotas[$idx]['codigo'] ?? ($idx + 1) }} tolerancia superior"
                                                    wire:model="cotas.{{ $idx }}.tol_mas"
                                                    placeholder="+tol"
                                                    class="w-full min-h-10 bg-transparent px-1 py-1.5 text-center text-[11px] text-slate-200 placeholder:text-slate-500 tabular-nums num focus:outline-none"
                                                />
                                                <input
                                                    type="text"
                                                    inputmode="decimal"
                                                    aria-label="Cota {{ $cotas[$idx]['codigo'] ?? ($idx + 1) }} tolerancia inferior"
                                                    wire:model="cotas.{{ $idx }}.tol_menos"
                                                    placeholder="-tol"
                                                    class="w-full min-h-10 bg-transparent px-1 py-1.5 text-center text-[11px] text-slate-200 placeholder:text-slate-500 tabular-nums num focus:outline-none"
                                                />
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>

            <x-ui.field name="observaciones" label="Observaciones de Ingeniería" type="textarea" wire:model="observaciones" placeholder="Notas dimensionales de Ingeniería…" />

            @include('livewire.shared.partials.signed-form-upload-box', ['form' => $form, 'formCode' => 'F-ING-RDM', 'signedFile' => $signedFile])
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-white/10">
            <x-ui.btn variant="ghost" icon="action.back" x-on:click="requestExit()">Volver al tablero</x-ui.btn>
            <x-ui.btn variant="secondary" icon="action.save" wire:click="saveForm" wire:target="saveForm" wire:loading.attr="disabled">
                {{ $form ? 'Guardar cambios F-ING-RDM' : 'Guardar y generar PDF' }}
            </x-ui.btn>
        </div>
    </x-ui.card>
</div>

