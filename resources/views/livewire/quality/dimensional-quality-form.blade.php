@php
    use App\Support\Ui\Presets;
@endphp

<div
    class="flex-1 min-h-0 flex flex-col gap-3 overflow-y-auto pr-1 pb-4"
    x-data="{
        draftKey: 'ssmf_draft_F-CCL-RDM_order_{{ $orderId }}',
        initialSnapshot: '',
        dirty: false,
        hasDraft: false,
        draftRestored: false,
        draftSavedAt: '',
        confirmExitOpen: false,
        saveTimer: null,
        init() {
            this.initialSnapshot = this.currentSnapshot();
            @if ($isSigned)
                this.discardLocalDraft();
            @else
                this.autoRestoreDraft();
            @endif
            @if ($focusSection === 'signed')
                this.$nextTick(() => {
                    document.getElementById('signed-upload-box')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            @endif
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
        currentSnapshot() {
            const cotas = Array.isArray($wire.cotas) ? $wire.cotas : [];
            return JSON.stringify({
                descripcion: String($wire.descripcion || '').trim(),
                codigo: String($wire.codigo || '').trim(),
                prototipo: Boolean($wire.prototipo),
                revDibujo: String($wire.revDibujo || '').trim(),
                noColada: String($wire.noColada || '').trim(),
                fechaInspeccion: String($wire.fechaInspeccion || '').trim(),
                toleranciaDefault: String($wire.toleranciaDefault || '').trim(),
                operador: String($wire.operador || '').trim(),
                linea: String($wire.linea || '').trim(),
                inspecciono: String($wire.inspecciono || '').trim(),
                observaciones: String($wire.observaciones || '').trim(),
                cotas: cotas.map(c => ({
                    codigo: String(c?.codigo || '').trim(),
                    nominal: String(c?.nominal || '').trim(),
                    tol_mas: String(c?.tol_mas || '').trim(),
                    tol_menos: String(c?.tol_menos || '').trim(),
                    medido: String(c?.medido || '').trim(),
                })),
            });
        },
        hasChanges() {
            const baseline = $wire.formId ? ($wire.originalSnapshot || this.initialSnapshot) : this.initialSnapshot;
            return baseline !== '' && this.currentSnapshot() !== baseline;
        },
        collectDraft() {
            return {
                fechaInspeccion: $wire.fechaInspeccion,
                observaciones: $wire.observaciones,
                cotas: $wire.cotas,
            };
        },
        markDirty() {
            if (@js($isReadOnly) || !this.hasChanges()) {
                this.dirty = false;
                return;
            }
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
        closeToBoard() {
            if ($wire.$parent && typeof $wire.$parent.closeValidationForm === 'function') {
                $wire.$parent.closeValidationForm();
                return;
            }
            $wire.close();
        },
        requestExit() {
            if (!@js($isReadOnly) && this.dirty && this.hasChanges()) {
                this.confirmExitOpen = true;
                return;
            }
            this.closeToBoard();
        },
        keepDraftAndExit() {
            this.persistLocalDraft();
            this.confirmExitOpen = false;
            this.closeToBoard();
        },
        discardAndExit() {
            this.discardLocalDraft();
            this.confirmExitOpen = false;
            this.closeToBoard();
        }
    }"
    x-on:input.debounce.150ms="markDirty()"
    x-on:change="markDirty()"
    x-on:dimensional-form-saved.window="initialSnapshot = currentSnapshot(); discardLocalDraft()"
>
    <x-ui.card variant="solid" class="space-y-5">
        <div class="space-y-4 pb-4 border-b border-white/10">
            {{-- Fila 1: Navegación y acciones secundarias bien separadas --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <x-ui.btn size="sm" variant="ghost" icon="action.back" x-on:click="requestExit()">
                        Volver al tablero
                    </x-ui.btn>
                    <x-ui.badge variant="ember">F-CCL-RDM · Ver. C</x-ui.badge>
                    @if ($form)
                        <x-ui.badge group="validation_form_status" :value="$form->estatus" />
                    @else
                        <x-ui.badge variant="neutral">Nueva verificación</x-ui.badge>
                    @endif
                </div>

                @if (! $isReadOnly)
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.btn size="sm" variant="ghost" icon="action.refresh" x-on:click="discardLocalDraft()" wire:click="clearForm" title="Vaciar las mediciones capturadas">
                            Vaciar mediciones
                        </x-ui.btn>
                    </div>
                @endif
            </div>

            {{-- Fila 2: Título protagonista + datos clave del pedido y acciones principales --}}
            <div class="flex flex-wrap items-end justify-between gap-4 pt-1">
                <div class="min-w-0 space-y-1.5">
                    <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-50">
                        Verificación Dimensional de Modelo · Control de Calidad
                    </h2>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm sm:text-base text-slate-200">
                        <span class="font-mono font-bold text-ember-300">{{ $order?->codigo }}</span>
                        <span class="text-slate-500">·</span>
                        <span class="font-semibold text-slate-100">{{ $order?->purchaseOrder?->client?->nombre }}</span>
                        <span class="text-slate-500">·</span>
                        <span class="text-slate-200">{{ $order?->product?->nombre }}</span>
                        @if ($engineeringFolio)
                            <span class="text-slate-500">·</span>
                            <span class="font-mono text-xs sm:text-sm text-slate-300">Ref. Ing: {{ \App\Models\ValidationForm::formatFolio($engineeringFolio) }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    @if ($form)
                        <a
                            href="{{ route('exports.pdf.validation-form', $form) }}"
                            target="_blank"
                            rel="noopener"
                            class="{{ Presets::cls('btn.base') }} {{ Presets::get('btn.secondary') }} min-h-11 floor:min-h-12 px-4 text-sm"
                        >
                            <x-ui.icon name="action.download" size="sm" />
                            <span>Descargar PDF {{ $form->displayFolio() }}</span>
                        </a>
                    @endif
                    @if (! $isReadOnly)
                        <x-ui.btn variant="primary" icon="action.save" wire:click="saveForm" wire:target="saveForm" wire:loading.attr="disabled" x-bind:disabled="!hasChanges()">
                            {{ $form ? 'Guardar verificación' : 'Guardar y generar PDF' }}
                        </x-ui.btn>
                    @endif
                </div>
            </div>
        </div>

        @include('livewire.shared.partials.dimensional-draft-bar')

        @php
            $latestHistoryForm = $history->first();
            $previousHistoryForms = $history->slice(1);
            $viewingPreviousForm = $latestHistoryForm && $formId && $formId !== $latestHistoryForm->id;
        @endphp

        @if ($viewingPreviousForm)
            <div class="rounded-xl border border-warn/35 bg-warn/10 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-100">
                <span>
                    Consultando una verificación de un ciclo anterior (<strong class="font-mono text-warn">{{ $form?->displayFolio() }}</strong>).
                </span>
                <x-ui.btn size="sm" variant="secondary" wire:click="selectForm({{ $latestHistoryForm->id }})">
                    Volver a la verificación vigente ({{ $latestHistoryForm->displayFolio() }})
                </x-ui.btn>
            </div>
        @endif

        @if ($previousHistoryForms->isNotEmpty())
            <details class="rounded-xl border border-white/10 bg-white/3 px-3.5 py-2 text-xs">
                <summary class="cursor-pointer select-none font-medium text-slate-300 hover:text-slate-100">
                    Historial de verificaciones F-CCL-RDM de ciclos anteriores ({{ $previousHistoryForms->count() }})
                </summary>
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5" role="group" aria-label="Historial de verificaciones anteriores">
                    @foreach ($previousHistoryForms as $item)
                        <button
                            type="button"
                            wire:key="ccl-hist-{{ $item->id }}"
                            wire:click="selectForm({{ $item->id }})"
                            class="{{ Presets::get('chip.base') }} {{ $formId === $item->id ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                        >
                            <span class="font-mono">{{ $item->displayFolio() }}</span>
                            <span class="text-[11px] opacity-80">· {{ $item->fecha_inspeccion?->format('d/m/y') }}</span>
                        </button>
                    @endforeach
                </div>
            </details>
        @endif

        <div wire:loading.block wire:target="selectForm,startNewForm" class="space-y-4" aria-busy="true" role="status">
            <span class="sr-only">Cargando verificación dimensional de Calidad…</span>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @for ($i = 0; $i < 4; $i++)
                    <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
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
            @if ($isSigned)
                @if ($isMaster && $masterEditUnlocked)
                    <x-ui.alert variant="warn" title="Modo edición Master activo sobre verificación firmada">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs sm:text-sm">Como Master puedes corregir mediciones, volver a descargar el PDF, vaciar el formato o reemplazar el archivo firmado (queda registrado en bitácora).</p>
                            <x-ui.btn size="sm" variant="ghost" icon="action.close" wire:click="toggleMasterEdit">
                                Volver a solo lectura
                            </x-ui.btn>
                        </div>
                    </x-ui.alert>
                @else
                    <x-ui.alert variant="ok" title="Verificación firmada y cerrada (solo lectura)">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs sm:text-sm">Este formato ya cuenta con documento firmado cargado y no admite modificaciones.</p>
                            @if ($isMaster)
                                <x-ui.btn size="sm" variant="secondary" icon="action.edit" wire:click="toggleMasterEdit">
                                    Editar formato (Master)
                                </x-ui.btn>
                            @endif
                        </div>
                    </x-ui.alert>
                @endif
            @endif

            @if (! $lockedByEngineering)
                <x-ui.alert variant="warn" title="Ingeniería aún no ha registrado el formato F-ING-RDM">
                    <p class="text-xs sm:text-sm">
                        Normalmente Ingeniería define primero las cotas y tolerancias en <strong>Validación de Ingeniería (F-ING-RDM)</strong> y aquí Control de Calidad solo captura sus mediciones de verificación.
                    </p>
                </x-ui.alert>
            @endif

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

            {{-- Datos de verificación propios de Calidad (solo Fecha de verificación editable) --}}
            <fieldset @disabled($isReadOnly) class="space-y-4 min-w-0 border-0 p-0 m-0">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div class="min-w-0 rounded-xl border border-white/10 bg-white/3 px-3.5 py-2 flex flex-col justify-center">
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Línea</span>
                    <span class="text-sm font-semibold text-slate-100 truncate mt-0.5">{{ $linea !== '' ? $linea : '—' }}</span>
                </div>
                <x-ui.field name="fechaInspeccion" label="Fecha de verificación" type="date" wire:model="fechaInspeccion" />
                <div class="min-w-0 rounded-xl border border-white/10 bg-white/3 px-3.5 py-2 flex flex-col justify-center">
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Inspeccionó (Calidad)</span>
                    <span class="text-sm font-semibold text-slate-100 truncate mt-0.5">{{ $inspecciono ?: '—' }}</span>
                </div>
            </div>

            {{-- Resumen de cabecera heredada de Ingeniería (solo lectura) --}}
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 rounded-xl border border-white/10 bg-white/3 px-4 py-3">
                <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Descripción</div>
                    <div class="text-sm font-semibold text-slate-50 truncate mt-0.5">{{ $descripcion ?: '—' }}</div>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Código</div>
                    <div class="text-sm font-mono font-semibold text-ember-300 truncate mt-0.5">{{ $codigo ?: '—' }}</div>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Rev. dibujo</div>
                    <div class="text-sm font-semibold text-slate-100 mt-0.5">{{ $revDibujo }}</div>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Prototipo</div>
                    <div class="text-sm font-semibold text-slate-100 mt-0.5">{{ $prototipo ? 'Sí' : 'No' }}</div>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Tol. base @if ($engineeringNoColada !== '') · Colada @endif</div>
                    <div class="text-sm font-semibold text-slate-100 mt-0.5">
                        ±{{ $toleranciaDefault }}
                        @if ($engineeringNoColada !== '')
                            <span class="text-slate-400">·</span> {{ $engineeringNoColada }}
                        @endif
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <div>
                    <div class="text-label">Verificación de cotas definidas por Ingeniería ({{ count($cotas) }})</div>
                    <p class="text-meta">Las cotas, C. Nominal y tolerancias están fijadas por Ingeniería (solo lectura). Captura la medición real de Calidad en cada variable.</p>
                </div>

                @if ($cotas === [])
                    <x-ui.empty
                        icon="action.inspect"
                        title="Sin cotas definidas por Ingeniería"
                        hint="Solicita a Ingeniería que guarde el formato F-ING-RDM con las cotas del plano para habilitar la verificación."
                    />
                @else
                    @php
                        $alpineCotas = [];
                        foreach ($cotas as $i => $c) {
                            $alpineCotas[$i] = [
                                'code' => $c['codigo'] ?? '',
                                'nom' => $eval['cotas_lista'][$i]['nominal'] ?? null,
                                'tMas' => $eval['cotas_lista'][$i]['tol_mas_efectiva'] ?? 0.07,
                                'tMen' => $eval['cotas_lista'][$i]['tol_menos_efectiva'] ?? 0.07,
                                'med' => (string) ($c['medido'] ?? ''),
                            ];
                        }
                    @endphp
                    <div
                        class="space-y-3"
                        x-data="{
                            items: @js($alpineCotas),
                            evalItem(i) {
                                const it = this.items[i];
                                if (!it || it.nom === null || it.nom === '') return { st: 'vacio', dev: null };
                                const raw = String(it.med ?? '').replace(',', '.').trim();
                                if (raw === '' || isNaN(Number(raw))) return { st: 'vacio', dev: null };
                                const dev = Math.round((Number(raw) - Number(it.nom)) * 10000) / 10000;
                                const out = dev > (Number(it.tMas) + 0.00001) || dev < -(Number(it.tMen) + 0.00001);
                                return { st: out ? 'FUERA' : 'OK', dev };
                            },
                            fmtDev(d) {
                                if (d === null) return '—';
                                return (d >= 0 ? '+' : '') + d.toFixed(3);
                            },
                            outSummary() {
                                const bad = [];
                                for (const i in this.items) {
                                    const r = this.evalItem(i);
                                    if (r.st === 'FUERA') {
                                        const it = this.items[i];
                                        bad.push(`Cota ${it.code} (${this.fmtDev(r.dev)}, tol +${Number(it.tMas).toFixed(3)}/-${Number(it.tMen).toFixed(3)})`);
                                    }
                                }
                                return bad.length ? 'Cotas fuera de tolerancia: ' + bad.join(', ') + '.' : '';
                            }
                        }"
                    >
                        <div x-show="outSummary() !== ''" x-cloak class="rounded-xl border border-warn/45 bg-warn/12 px-4 py-3 text-xs sm:text-sm text-warn flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <strong class="block">Aviso en tiempo real: cotas fuera de tolerancia (no bloquea el guardado)</strong>
                                <span x-text="outSummary()"></span>
                            </div>
                        </div>

                        @foreach ($blocks as $bIdx => $indices)
                            <div wire:key="ccl-blk-{{ $bIdx }}" class="overflow-x-auto rounded-xl border border-white/10 bg-ink-950/60">
                                <table class="w-full text-xs border-collapse">
                                    <thead>
                                        <tr class="border-b border-white/15 bg-white/6 text-slate-200">
                                            <th class="sticky left-0 z-10 bg-ink-950 px-2.5 py-2.5 text-left font-bold uppercase tracking-wide w-32 shrink-0 border-r border-white/15">Cota</th>
                                            @foreach ($indices as $idx)
                                                <th class="px-2 py-2 text-center font-bold min-w-36 border-r border-white/10 last:border-r-0">
                                                    <div class="text-ember-300 text-sm">{{ $cotas[$idx]['codigo'] }}</div>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-white/10">
                                        {{-- C. NOMINAL (solo lectura desde Ingeniería) --}}
                                        <tr>
                                            <td class="sticky left-0 z-10 bg-ink-950 px-2.5 py-2 font-bold text-slate-400 uppercase tracking-wide border-r border-white/15">C. Nominal</td>
                                            @foreach ($indices as $idx)
                                                <td class="px-2 py-2 text-center font-semibold text-slate-200 tabular-nums num border-r border-white/10 last:border-r-0 bg-white/2">
                                                    {{ ($cotas[$idx]['nominal'] ?? '') !== '' ? $cotas[$idx]['nominal'] : '—' }}
                                                </td>
                                            @endforeach
                                        </tr>

                                        {{-- TOLERANCIAS + | - (solo lectura dividida desde Ingeniería) --}}
                                        <tr>
                                            <td class="sticky left-0 z-10 bg-ink-950 px-2.5 py-2 font-bold text-slate-400 uppercase tracking-wide border-r border-white/15">
                                                Tolerancias
                                                <div class="text-[10px] font-normal text-slate-500 normal-case">+ máx | − mín</div>
                                            </td>
                                            @foreach ($indices as $idx)
                                                @php
                                                    $tMas = $cotas[$idx]['tol_mas'] ?? '';
                                                    $tMen = $cotas[$idx]['tol_menos'] ?? '';
                                                    $effMas = $eval['cotas_lista'][$idx]['tol_mas_efectiva'] ?? null;
                                                    $effMen = $eval['cotas_lista'][$idx]['tol_menos_efectiva'] ?? null;
                                                @endphp
                                                <td class="p-1.5 border-r border-white/10 last:border-r-0 bg-white/2">
                                                    <div class="grid grid-cols-2 divide-x divide-white/15 rounded-lg border border-white/10 bg-ink-900/60 py-1.5 text-center text-[11px] text-slate-300 tabular-nums num">
                                                        <span>+{{ $tMas !== '' ? $tMas : ($effMas !== null ? number_format($effMas, 3, '.', '') : '—') }}</span>
                                                        <span>-{{ $tMen !== '' ? $tMen : ($effMen !== null ? number_format($effMen, 3, '.', '') : '—') }}</span>
                                                    </div>
                                                </td>
                                            @endforeach
                                        </tr>

                                        {{-- MEDICIÓN DE CALIDAD (0 ms de lag: wire:model diferido + Alpine en vivo) --}}
                                        <tr>
                                            <td class="sticky left-0 z-10 bg-ink-950 px-2.5 py-2 font-bold text-slate-100 uppercase tracking-wide border-r border-white/15">Medido Calidad</td>
                                            @foreach ($indices as $idx)
                                                <td class="p-1.5 border-r border-white/10 last:border-r-0">
                                                    <input
                                                        type="text"
                                                        inputmode="decimal"
                                                        aria-label="Medición Calidad cota {{ $cotas[$idx]['codigo'] }}"
                                                        wire:model="cotas.{{ $idx }}.medido"
                                                        x-model="items[{{ $idx }}].med"
                                                        placeholder="Capturar…"
                                                        :class="{
                                                            'border-bad bg-bad/15 text-bad font-bold': evalItem({{ $idx }}).st === 'FUERA',
                                                            'border-ok/50 bg-ok/10 text-ok font-semibold': evalItem({{ $idx }}).st === 'OK',
                                                            'border-ember-500/40 bg-ink-900 text-slate-100': evalItem({{ $idx }}).st === 'vacio'
                                                        }"
                                                        class="w-full min-h-10 rounded-lg border px-2 py-1.5 text-center text-xs tabular-nums num focus:border-ember-400 focus:outline-none transition-colors duration-150"
                                                    />
                                                </td>
                                            @endforeach
                                        </tr>

                                        {{-- DESVIACIÓN CALCULADA EN 0 MS --}}
                                        <tr>
                                            <td class="sticky left-0 z-10 bg-ink-950 px-2.5 py-1.5 text-slate-400 font-semibold uppercase tracking-wide border-r border-white/15">Desviación</td>
                                            @foreach ($indices as $idx)
                                                <td
                                                    :class="{
                                                        'text-bad font-bold bg-bad/10': evalItem({{ $idx }}).st === 'FUERA',
                                                        'text-ok': evalItem({{ $idx }}).st === 'OK',
                                                        'text-slate-500': evalItem({{ $idx }}).st === 'vacio'
                                                    }"
                                                    class="px-1.5 py-1.5 text-center tabular-nums num text-[11px] border-r border-white/10 last:border-r-0"
                                                >
                                                    <span x-text="fmtDev(evalItem({{ $idx }}).dev)"></span>
                                                    <span x-show="evalItem({{ $idx }}).st === 'FUERA'" class="block text-[9px] uppercase tracking-wider">FUERA</span>
                                                </td>
                                            @endforeach
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <x-ui.field name="observaciones" label="Observaciones de Control de Calidad" type="textarea" wire:model="observaciones" placeholder="Observaciones de verificación dimensional…" />
            </fieldset>

            @if (! $isReadOnly)
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span x-show="!hasChanges()" x-cloak class="text-xs text-slate-400">
                        {{ $form ? 'Sin cambios pendientes por guardar.' : 'Captura al menos una medición o dato para habilitar el guardado.' }}
                    </span>
                    <span x-show="hasChanges()" class="text-xs text-slate-400"></span>
                    <x-ui.btn variant="primary" icon="action.save" wire:click="saveForm" wire:target="saveForm" wire:loading.attr="disabled" x-bind:disabled="!hasChanges()">
                        {{ $form ? 'Guardar verificación F-CCL-RDM' : 'Guardar y generar PDF' }}
                    </x-ui.btn>
                </div>
            @endif

            @include('livewire.shared.partials.signed-form-upload-box', ['form' => $form, 'formCode' => 'F-CCL-RDM', 'signedFile' => $signedFile, 'canReplaceSigned' => $isMaster && $masterEditUnlocked])

            <livewire:quality.model-release-panel :order-id="$orderId" :key="'model-release-panel-' . $orderId" />
        </div>

        <div class="flex flex-wrap items-center justify-start gap-2 pt-3 border-t border-white/10">
            <x-ui.btn variant="ghost" icon="action.back" x-on:click="requestExit()">Volver al tablero</x-ui.btn>
        </div>
    </x-ui.card>
</div>

