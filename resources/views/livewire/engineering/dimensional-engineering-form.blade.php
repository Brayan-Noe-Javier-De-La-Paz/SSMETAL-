@php
    use App\Support\Ui\Presets;
@endphp

<div
    class="flex-1 min-h-0 flex flex-col gap-3 overflow-y-auto pr-1 pb-4"
    x-data="{
        draftKey: 'ssmf_draft_F-ING-RDM_order_{{ $orderId }}',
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
                codigo: $wire.codigo,
                revDibujo: $wire.revDibujo,
                linea: $wire.linea,
                noColada: $wire.noColada,
                fechaInspeccion: $wire.fechaInspeccion,
                toleranciaDefault: $wire.toleranciaDefault,
                operador: $wire.operador,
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
            if ($wire.$parent && typeof $wire.$parent.closeDimensionalForm === 'function') {
                $wire.$parent.closeDimensionalForm();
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
                    <x-ui.badge variant="info">F-ING-RDM · Ver. C</x-ui.badge>
                    @if ($form)
                        <x-ui.badge group="validation_form_status" :value="$form->estatus" />
                    @else
                        <x-ui.badge variant="neutral">Nuevo formato</x-ui.badge>
                    @endif
                </div>

                @if (! $isReadOnly)
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.btn size="sm" variant="ghost" icon="action.refresh" x-on:click="discardLocalDraft()" wire:click="clearForm" title="Vaciar los valores capturados y reiniciar el formato">
                            Vaciar formato
                        </x-ui.btn>
                    </div>
                @endif
            </div>

            {{-- Fila 2: Título protagonista + datos clave del pedido y acciones principales --}}
            <div class="flex flex-wrap items-end justify-between gap-4 pt-1">
                <div class="min-w-0 space-y-1.5">
                    <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-50">
                        Reporte dimensional de modelo
                    </h2>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm sm:text-base text-slate-200">
                        <span class="font-mono font-bold text-ember-300">{{ $order?->codigo }}</span>
                        <span class="text-slate-500">·</span>
                        <span class="font-semibold text-slate-100">{{ $order?->purchaseOrder?->client?->nombre }}</span>
                        <span class="text-slate-500">·</span>
                        <span class="text-slate-200">{{ $order?->product?->nombre }}</span>
                        @if ($form)
                            <span class="text-slate-500">·</span>
                            <span class="font-mono text-xs sm:text-sm text-slate-300">Folio {{ $form->folio }}</span>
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
                            {{ $form ? 'Guardar cambios F-ING-RDM' : 'Guardar y generar PDF F-ING-RDM' }}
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
                    Consultando un formato de un ciclo anterior (<strong class="font-mono text-warn">{{ $form?->displayFolio() }}</strong>).
                </span>
                <x-ui.btn size="sm" variant="secondary" wire:click="selectForm({{ $latestHistoryForm->id }})">
                    Volver al formato vigente ({{ $latestHistoryForm->displayFolio() }})
                </x-ui.btn>
            </div>
        @endif

        @if ($previousHistoryForms->isNotEmpty())
            <div x-data="{ open: false }" class="rounded-xl border border-white/10 bg-white/3 overflow-hidden">
                <button
                    type="button"
                    x-on:click="open = !open"
                    :aria-expanded="open.toString()"
                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 text-left hover:bg-white/5 transition-colors cursor-pointer"
                >
                    <span class="flex items-center gap-2 min-w-0">
                        <x-ui.icon name="misc.history" size="sm" class="text-ember-400 shrink-0" />
                        <span class="text-xs font-semibold text-slate-200 truncate">Historial de formatos F-ING-RDM de ciclos anteriores</span>
                        <x-ui.count-pill :value="$previousHistoryForms->count()" />
                    </span>
                    <span class="flex items-center gap-1.5 text-xs text-slate-400 shrink-0">
                        <span x-text="open ? 'Ocultar' : 'Ver'">Ver</span>
                        <x-ui.icon name="action.expand_down" size="sm" class="transition-transform duration-150" ::class="open ? 'rotate-180' : ''" />
                    </span>
                </button>
                <div x-show="open" x-cloak x-transition class="px-3.5 pb-3 pt-2 border-t border-white/10 flex flex-wrap items-center gap-1.5" role="group" aria-label="Historial de formatos anteriores">
                    @foreach ($previousHistoryForms as $item)
                        <button
                            type="button"
                            wire:key="ing-hist-{{ $item->id }}"
                            wire:click="selectForm({{ $item->id }})"
                            class="{{ Presets::get('chip.base') }} {{ $formId === $item->id ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                        >
                            <span class="font-mono">{{ $item->displayFolio() }}</span>
                            <span class="text-xs opacity-80">· {{ $item->fecha_inspeccion?->format('d/m/y') }}</span>
                        </button>
                    @endforeach
                </div>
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
            @if ($isSigned)
                @if ($isMaster && $masterEditUnlocked)
                    <x-ui.alert variant="warn" title="Modo edición Master activo sobre formato firmado">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs sm:text-sm">Como Master puedes corregir datos/cotas, volver a descargar el PDF, vaciar el formato o reemplazar el archivo firmado (queda registrado en bitácora).</p>
                            <x-ui.btn size="sm" variant="ghost" icon="action.close" wire:click="toggleMasterEdit">
                                Volver a solo lectura
                            </x-ui.btn>
                        </div>
                    </x-ui.alert>
                @else
                    <x-ui.alert variant="ok" title="Formato firmado y cerrado (solo lectura)">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs sm:text-sm">Este formato ya cuenta con documento firmado cargado y no admite modificaciones.</p>
                            @if ($isMaster)
                                <x-ui.btn size="sm" variant="primary" icon="action.edit" wire:click="toggleMasterEdit">
                                    Editar formato
                                </x-ui.btn>
                            @endif
                        </div>
                    </x-ui.alert>
                @endif
            @endif

            @if ($eval['has_out_of_tolerance'])
                <x-ui.alert variant="warn" title="Aviso: cotas fuera de tolerancia (no bloquea el guardado)">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs sm:text-sm">{{ $eval['summary'] }}</p>
                        @if (! $isReadOnly)
                            <x-ui.btn size="sm" variant="secondary" icon="action.edit" wire:click="appendOutToObservations">
                                Agregar a Observaciones
                            </x-ui.btn>
                        @endif
                    </div>
                </x-ui.alert>
            @endif

            <fieldset @disabled($isReadOnly) class="space-y-4 min-w-0 border-0 p-0 m-0">

            {{-- Sección 1: Datos heredados del pedido (solo lectura) + datos que captura Ingeniería --}}
            <div class="space-y-3">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 rounded-xl border border-white/10 bg-white/3 px-4 py-3">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Descripción de la pieza</div>
                        <div class="text-sm sm:text-base font-semibold text-slate-50 truncate mt-0.5">{{ $descripcion ?: '—' }}</div>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pedido</div>
                        <div class="text-sm sm:text-base font-mono font-semibold text-ember-300 truncate mt-0.5">{{ $order?->codigo ?: '—' }}</div>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Prototipo</div>
                        <div class="text-sm sm:text-base font-semibold text-slate-100 mt-0.5">{{ $prototipo ? 'Sí' : 'No' }}</div>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Operador (Ingeniería)</div>
                        <div class="text-sm sm:text-base font-semibold text-slate-100 truncate mt-0.5">{{ $operador ?: '—' }}</div>
                    </div>
                </div>

                <div class="space-y-0.5">
                    <h3 class="text-section text-slate-50 flex items-center gap-2">
                        <x-ui.icon name="nav.engineering_validation" size="sm" class="text-ember-400 shrink-0" />
                        <span>1. Datos de captura de Ingeniería (F-ING-RDM)</span>
                    </h3>
                    <p class="text-body text-slate-300">Descripción, Pedido, Prototipo y Operador se asignan automáticamente (solo lectura). Captura aquí el código del plano/pieza, línea, revisión y datos de esta inspección.</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <x-ui.field name="codigo" label="Código (plano / pieza)" wire:model="codigo" placeholder="Ej. QLP48CX-A-17" />
                    <x-ui.field name="revDibujo" label="Rev. dibujo" wire:model="revDibujo" placeholder="Ej. 00" />
                    <x-ui.field name="linea" label="Línea" wire:model="linea" placeholder="Ej. Línea 1 / Producción" />
                    <x-ui.field name="noColada" label="No. colada (opcional)" wire:model="noColada" placeholder="Vacío si no aplica" />
                    <x-ui.field name="fechaInspeccion" label="Fecha" type="date" wire:model="fechaInspeccion" required />
                    <x-ui.field name="toleranciaDefault" label="Tolerancia base (±)" wire:model="toleranciaDefault" placeholder="Ej. 0.070" />
                </div>
            </div>

            <div class="space-y-3 pt-2 border-t border-white/10">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="space-y-0.5">
                        <h3 class="text-section text-slate-50 flex items-center gap-2">
                            <x-ui.icon name="nav.engineering" size="sm" class="text-ember-400 shrink-0" />
                            <span>2. Cotas base del plano</span>
                            <x-ui.count-pill :value="count($cotas)" />
                        </h3>
                        <p class="text-body text-slate-300">Ingeniería define variables y tolerancias; estas pasan a Control de calidad en solo lectura.</p>
                    </div>
                    @if (! $isReadOnly)
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.btn size="sm" variant="secondary" icon="action.add" wire:click="addCota">
                                Agregar cota
                            </x-ui.btn>
                            <x-ui.btn size="sm" variant="secondary" icon="action.add" wire:click="addMultipleCotas(5)">
                                +5 cotas
                            </x-ui.btn>
                        </div>
                    @endif
                </div>

                @foreach ($blocks as $bIdx => $indices)
                    <div wire:key="ing-blk-{{ $bIdx }}" class="overflow-x-auto rounded-xl border border-ember-500/25 bg-ink-950/75 shadow-lg shadow-black/25">
                        <table class="w-full text-sm border-collapse">
                            <thead>
                                <tr class="border-b border-ember-500/30 bg-ember-500/10">
                                    <th class="sticky left-0 z-10 bg-ink-900 px-3 py-2.5 text-left text-xs font-bold uppercase tracking-wider text-ember-300 w-36 shrink-0 border-r border-ember-500/30">
                                        Cota
                                    </th>
                                    @foreach ($indices as $idx)
                                        <th wire:key="ing-hdr-{{ $idx }}" class="p-2 min-w-36 border-r border-white/10 last:border-r-0">
                                            <div class="flex items-center gap-1">
                                                <input
                                                    type="text"
                                                    aria-label="Nombre de variable {{ $idx + 1 }}"
                                                    wire:model="cotas.{{ $idx }}.codigo"
                                                    placeholder="Cota {{ $idx + 1 }}"
                                                    class="w-full min-h-9 rounded-lg border border-ember-400/40 bg-ember-500/15 px-2.5 py-1 text-center text-sm font-bold text-ember-200 placeholder:text-slate-400 placeholder:font-normal focus:border-ember-400 focus:outline-none transition-colors duration-150"
                                                />
                                                @if (! $isReadOnly && count($cotas) > 1)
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
                                    <td class="sticky left-0 z-10 bg-ink-900 px-3 py-2.5 text-xs font-bold text-info uppercase tracking-wider border-r border-info/25">
                                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-info mr-1.5 align-middle"></span>C. Nominal
                                    </td>
                                    @foreach ($indices as $idx)
                                        <td class="p-2 border-r border-white/10 last:border-r-0 bg-info/4">
                                            <input
                                                type="text"
                                                inputmode="decimal"
                                                aria-label="Cota {{ $cotas[$idx]['codigo'] ?? ($idx + 1) }} nominal"
                                                wire:model="cotas.{{ $idx }}.nominal"
                                                placeholder="0.000"
                                                class="w-full min-h-10 rounded-lg border border-info/25 bg-ink-900/90 px-2.5 py-1.5 text-center text-sm font-semibold text-slate-100 tabular-nums num focus:border-info focus:outline-none transition-colors duration-150"
                                            />
                                        </td>
                                    @endforeach
                                </tr>

                                <tr>
                                    <td class="sticky left-0 z-10 bg-ink-900 px-3 py-2.5 text-xs font-bold text-warn uppercase tracking-wider border-r border-warn/25">
                                        <div><span class="inline-block w-1.5 h-1.5 rounded-full bg-warn mr-1.5 align-middle"></span>Tolerancias</div>
                                        <div class="text-xs font-normal text-slate-400 normal-case pl-3">+ máx | − mín</div>
                                    </td>
                                    @foreach ($indices as $idx)
                                        <td class="p-2 border-r border-white/10 last:border-r-0 bg-warn/4">
                                            <div class="grid grid-cols-2 divide-x divide-warn/25 rounded-lg border border-warn/25 bg-ink-900/90 overflow-hidden focus-within:border-warn transition-colors duration-150">
                                                <input
                                                    type="text"
                                                    inputmode="decimal"
                                                    aria-label="Cota {{ $cotas[$idx]['codigo'] ?? ($idx + 1) }} tolerancia superior"
                                                    wire:model="cotas.{{ $idx }}.tol_mas"
                                                    placeholder="+tol"
                                                    class="w-full min-h-10 bg-transparent px-1.5 py-1.5 text-center text-sm text-ok placeholder:text-slate-500 tabular-nums num focus:outline-none"
                                                />
                                                <input
                                                    type="text"
                                                    inputmode="decimal"
                                                    aria-label="Cota {{ $cotas[$idx]['codigo'] ?? ($idx + 1) }} tolerancia inferior"
                                                    wire:model="cotas.{{ $idx }}.tol_menos"
                                                    placeholder="-tol"
                                                    class="w-full min-h-10 bg-transparent px-1.5 py-1.5 text-center text-sm text-warn placeholder:text-slate-500 tabular-nums num focus:outline-none"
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
            </fieldset>

            @if (! $isReadOnly)
                <div class="mt-6 flex flex-col items-center gap-2">
                    <x-ui.btn variant="primary" icon="action.save" wire:click="saveForm" wire:target="saveForm" wire:loading.attr="disabled" x-bind:disabled="!hasChanges()">
                        {{ $form ? 'Guardar cambios F-ING-RDM' : 'Guardar y generar PDF F-ING-RDM' }}
                    </x-ui.btn>
                    <span x-show="!hasChanges()" x-cloak class="text-xs text-slate-400 text-center">
                        {{ $form ? 'Sin cambios pendientes por guardar.' : 'Captura al menos una cota o dato para habilitar el guardado.' }}
                    </span>
                </div>
            @endif

            @include('livewire.shared.partials.signed-form-upload-box', ['form' => $form, 'formCode' => 'F-ING-RDM', 'signedFile' => $signedFile, 'canReplaceSigned' => $isMaster && $masterEditUnlocked])
        </div>
    </x-ui.card>

    @if ($order)
        @php
            $engApproved = $order->hasEngineeringModelRelease();
            $hasSignedIngForm = (bool) $form?->isSigned();
            $orderPo = $order->purchaseOrder?->numero_interno ?: '';
            $orderProduct = $order->product?->nombre ?: 'Modelo sin descripción';
            $orderClient = $order->purchaseOrder?->client?->nombre ?: '';
        @endphp

        @if ($hasSignedIngForm || $engApproved)
        <div class="mt-6 rounded-2xl border border-l-4 {{ $engApproved ? 'border-ok/45 border-l-ok bg-linear-to-br from-ok/8 via-ink-900/95 to-ink-900/95' : 'border-ember-500/45 border-l-ember-500 bg-linear-to-br from-ember-500/8 via-ink-900/95 to-ink-900/95' }} p-5 sm:p-6 space-y-4 shadow-xl shadow-black/35">
            <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-white/10">
                <div class="space-y-1.5 min-w-0">
                    <h3 class="text-h2 text-slate-50 flex items-center gap-2.5">
                        <x-ui.icon name="nav.quality" size="md" class="{{ $engApproved ? 'text-ok' : 'text-ember-400' }} shrink-0" />
                        <span>Envío a Control de calidad</span>
                    </h3>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-body text-slate-200">
                        <span class="font-mono font-semibold text-ember-300 whitespace-nowrap">{{ $order->codigo }}</span>
                        @if ($orderPo !== '')
                            <span class="text-slate-500">·</span>
                            <span class="font-mono text-xs text-slate-300 whitespace-nowrap">{{ $orderPo }}</span>
                        @endif
                        <span class="text-slate-500">·</span>
                        <span class="font-semibold text-slate-100">{{ $orderProduct }}</span>
                        @if ($orderClient !== '')
                            <span class="text-slate-500">·</span>
                            <span class="text-slate-300">{{ $orderClient }}</span>
                        @endif
                    </div>
                    <p class="text-body text-slate-300 leading-relaxed">
                        Aprueba la 1ª validación técnica una vez cargado el formato F-ING-RDM firmado para turnar este modelo a Control de calidad.
                    </p>
                </div>

                <div class="shrink-0">
                    @if ($engApproved)
                        <x-ui.badge variant="ok">Enviado a Calidad</x-ui.badge>
                    @elseif ($hasSignedIngForm)
                        <x-ui.badge variant="ember">Listo para enviar</x-ui.badge>
                    @else
                        <x-ui.badge variant="warn">Falta formato firmado</x-ui.badge>
                    @endif
                </div>
            </div>

            @error('liberacion_ingenieria')
                <x-ui.alert variant="bad" title="No se pudo aprobar la 1ª validación">
                    <p class="text-xs sm:text-sm">{{ $message }}</p>
                </x-ui.alert>
            @enderror

            @if ($engApproved)
                <div class="rounded-xl border border-ok/35 bg-ok/10 px-4 py-3 text-sm text-slate-100">
                    <strong class="text-ok">1ª Validación de Ingeniería aprobada</strong>
                    por {{ $order->engineeringModelReleasedBy?->nombre ?? 'Ingeniería' }}
                    ({{ \App\Support\Format::dateTime($order->modelo_ingenieria_liberado_en) }}).
                    El pedido ya se encuentra en Control de calidad.
                </div>
            @else
                <x-ui.field
                    name="engineeringApprovalNotes"
                    label="Observaciones técnicas de Ingeniería para Calidad (opcional)"
                    wire:model="engineeringApprovalNotes"
                    placeholder="Notas técnicas de contracción, ángulos o sobrematerial para Control de calidad…"
                />

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-white/10">
                    @if (! $hasSignedIngForm)
                        <span class="text-xs sm:text-sm text-warn">
                            Sube primero el formato F-ING-RDM firmado arriba para habilitar la aprobación y envío a Calidad.
                        </span>
                    @else
                        <span class="text-xs sm:text-sm text-ok">
                            Formato F-ING-RDM firmado listo. Ya puedes aprobar y enviar este modelo a Control de calidad.
                        </span>
                    @endif
                    <x-ui.btn
                        size="lg"
                        variant="primary"
                        icon="state.approved"
                        wire:click="approveAndSendToQuality"
                        wire:target="approveAndSendToQuality"
                        wire:loading.attr="disabled"
                        :disabled="! $hasSignedIngForm"
                    >
                        Aprobar y enviar a Calidad
                    </x-ui.btn>
                </div>
            @endif
        </div>
        @endif
    @endif

    <div class="mt-4 flex flex-wrap items-center justify-start gap-2">
        <x-ui.btn variant="ghost" icon="action.back" x-on:click="requestExit()">Volver al tablero</x-ui.btn>
    </div>
</div>

