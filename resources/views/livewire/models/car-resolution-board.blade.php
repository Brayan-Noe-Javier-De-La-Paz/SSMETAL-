@php
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $chips = [
        ['key' => 'abierto', 'label' => 'Abiertos', 'count' => $counts['abierto'] ?? 0],
        ['key' => 'atendido', 'label' => 'En validación', 'count' => $counts['atendido'] ?? 0],
        ['key' => 'cerrado', 'label' => 'Cerrados', 'count' => $counts['cerrado'] ?? 0],
        ['key' => 'all', 'label' => 'Todos', 'count' => $counts['all'] ?? 0],
    ];
@endphp

<div wire:poll.visible.15s class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Incidencias CAR y SCAR"
            eyebrow="02 · Modelos, Calidad e Ingeniería"
            icon="state.car"
            subtitle="Atiende correcciones de modelos rechazados por Calidad y reenvía a 1ª Validación de Ingeniería"
            :help-steps="[
                '1. Selecciona una incidencia abierta en la columna izquierda para ver el detalle del rechazo de Calidad.',
                '2. Indica cómo se reparó el modelo, describe la corrección aplicada y sube la evidencia fotográfica o PDF.',
                '3. Al registrar la corrección, el modelo regresa automáticamente a 1ª Validación de Ingeniería.',
            ]"
        >
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filtrar incidencias por estado">
                @foreach ($chips as $chip)
                    <button
                        type="button"
                        wire:key="car-chip-{{ $chip['key'] }}"
                        wire:click="setStatusFilter('{{ $chip['key'] }}')"
                        class="{{ Presets::get('chip.base') }} {{ $statusFilter === $chip['key'] ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                    >
                        <span>{{ $chip['label'] }}</span>
                        <span class="{{ Presets::get('chip.count') }}">{{ $chip['count'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="w-full sm:w-64">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Buscar folio CAR, pedido, cliente…"
                    aria-label="Buscar incidencia CAR o SCAR"
                    class="{{ Presets::cls('field.control') }} py-2 text-xs"
                />
            </div>
        </x-ui.page-header>

        @if ($cars->isEmpty())
            <div class="flex-1 min-h-0 flex items-center justify-center">
                <x-ui.empty
                    icon="state.car"
                    title="Sin incidencias en este filtro"
                    hint="Cuando Control de calidad rechace un modelo generando un CAR o SCAR, aparecerá aquí para registrar su corrección."
                />
            </div>
        @else
            <div
                class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 gap-4 items-start"
                x-data="{ pendingId: @js($selectedCar?->id) }"
            >
                {{-- Columna izquierda: listado de CAR / SCAR --}}
                <section class="lg:col-span-4 min-w-0 min-h-0 lg:h-full flex flex-col rounded-2xl border border-white/10 bg-white/2 p-3 gap-2.5">
                    <div class="shrink-0 flex items-center justify-between gap-2 pb-2 border-b border-white/10">
                        <span class="text-label text-slate-200">Incidencias ({{ $cars->count() }})</span>
                        <span class="text-meta">Ordenadas por prioridad</span>
                    </div>

                    <div wire:loading.flex wire:target="setStatusFilter,search" class="flex-1 min-h-0 flex-col gap-2" aria-busy="true" role="status">
                        <span class="sr-only">Cargando listado de incidencias…</span>
                        @for ($i = 0; $i < 4; $i++)
                            <div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="h-4 w-32 rounded ssmf-skeleton"></div>
                                    <div class="h-4 w-16 rounded-full ssmf-skeleton"></div>
                                </div>
                                <div class="h-3.5 w-40 rounded ssmf-skeleton"></div>
                                <div class="h-3 w-full rounded ssmf-skeleton"></div>
                            </div>
                        @endfor
                    </div>

                    <div wire:loading.remove wire:target="setStatusFilter,search" class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-2">
                        @foreach ($cars as $item)
                            @php
                                $accent = match ($item->estado) {
                                    'abierto' => 'row-accent-bad',
                                    'atendido' => 'row-accent-warn',
                                    default => 'row-accent-ok',
                                };
                            @endphp
                            <button
                                type="button"
                                wire:key="car-list-{{ $item->id }}"
                                x-on:click="pendingId = {{ $item->id }}"
                                wire:click="selectCar({{ $item->id }})"
                                :class="pendingId === {{ $item->id }} ? 'border-ember-400/70 bg-ember-500/12' : 'border-white/10 bg-white/3 hover:bg-white/6'"
                                class="w-full text-left rounded-xl border p-3 space-y-1.5 transition-colors duration-150 active:scale-[0.99] cursor-pointer {{ $accent }}"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <x-ui.badge group="car_type" :value="$item->tipo ?: 'CAR'" />
                                        <span class="font-mono text-xs font-bold text-slate-100 truncate">{{ $item->codigo }}</span>
                                    </div>
                                    <x-ui.badge group="car_status" :value="$item->estado" />
                                </div>
                                <div class="text-xs font-semibold text-ember-300 font-mono truncate">
                                    {{ $item->order?->codigo ?? Format::EMPTY }} · Ciclo #{{ $item->numero_ciclo }}
                                </div>
                                <div class="text-xs text-slate-200 truncate">
                                    {{ $item->order?->purchaseOrder?->client?->nombre ?? Format::EMPTY }} · {{ $item->order?->product?->nombre ?? Format::EMPTY }}
                                </div>
                                <p class="text-[11px] text-slate-400 line-clamp-2">{{ $item->motivo }}</p>
                            </button>
                        @endforeach
                    </div>
                </section>

                {{-- Columna derecha: detalle y atención dinámica de la incidencia --}}
                <section class="lg:col-span-8 min-w-0 min-h-0 lg:max-h-full flex flex-col rounded-2xl border border-white/10 bg-white/2 overflow-hidden">
                    {{-- Esqueleto fiel de carga al cambiar entre incidencias (cero spinners) --}}
                    <div wire:loading.flex wire:target="selectCar,setStatusFilter" class="flex-1 min-h-0 flex-col p-5 space-y-4" aria-busy="true" role="status">
                        <span class="sr-only">Cargando detalle de incidencia…</span>
                        <div class="flex items-center justify-between gap-3 pb-3 border-b border-white/10">
                            <div class="space-y-2">
                                <div class="h-5 w-56 rounded-md ssmf-skeleton"></div>
                                <div class="h-3.5 w-72 max-w-full rounded ssmf-skeleton"></div>
                            </div>
                            <div class="h-9 w-28 rounded-xl ssmf-skeleton"></div>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-3">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                @for ($c = 0; $c < 4; $c++)
                                    <div class="h-9 rounded-lg ssmf-skeleton"></div>
                                @endfor
                            </div>
                            <div class="h-12 w-full rounded-lg ssmf-skeleton"></div>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-3">
                            <div class="grid grid-cols-2 gap-2">
                                <div class="h-11 rounded-xl ssmf-skeleton"></div>
                                <div class="h-11 rounded-xl ssmf-skeleton"></div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @for ($k = 0; $k < 5; $k++)
                                    <div class="h-9 w-28 rounded-lg ssmf-skeleton"></div>
                                @endfor
                            </div>
                            <div class="h-24 w-full rounded-xl ssmf-skeleton"></div>
                        </div>
                    </div>

                    <div wire:loading.remove wire:target="selectCar,setStatusFilter" class="flex-1 min-h-0 flex flex-col overflow-hidden">
                    @if ($selectedCar)
                        @php
                            $order = $selectedCar->order;
                            $isOpen = $selectedCar->estado === 'abierto';
                            $savedEvidenceAttachments = $savedEvidenceAttachments ?? collect();
                            $hasFiles = ! empty($evidenceFiles) || $savedEvidenceAttachments->isNotEmpty();
                            $hasCorrectionSaved = filled($selectedCar->solucion_aplicada) && $generatedCarAttachment !== null;
                        @endphp

                        {{-- Encabezado fijo de la incidencia --}}
                        <div class="shrink-0 px-4 sm:px-5 py-3.5 border-b border-white/10 bg-ink-950/40 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.badge group="car_type" :value="$selectedCar->tipo ?: 'CAR'" />
                                    <h2 class="text-base sm:text-lg font-bold font-mono text-slate-50">{{ $selectedCar->codigo }}</h2>
                                    <x-ui.badge variant="neutral">Ciclo #{{ $selectedCar->numero_ciclo }}</x-ui.badge>
                                    <x-ui.badge group="car_status" :value="$selectedCar->estado" />
                                </div>
                                <p class="text-xs text-slate-300 truncate">
                                    {{ $order?->codigo }} · {{ $order?->purchaseOrder?->client?->nombre ?? Format::EMPTY }} · {{ $order?->product?->nombre ?? Format::EMPTY }}
                                </p>
                            </div>
                            @if ($order)
                                <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $order)">
                                    Ver progreso
                                </x-ui.btn>
                            @endif
                        </div>

                        {{-- Cuerpo scrollable --}}
                        <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-5 space-y-4">
                            {{-- Datos del rechazo de Calidad (solo lectura) --}}
                            <div class="rounded-xl border border-bad/35 bg-bad/8 p-4 space-y-3">
                                <div class="grid gap-2.5 grid-cols-2 sm:grid-cols-4 text-xs">
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Emitido por</div>
                                        <div class="font-semibold text-slate-100 truncate mt-0.5">{{ $selectedCar->creator?->nombre ?? 'Control de calidad' }}</div>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Fecha de rechazo</div>
                                        <div class="font-semibold text-slate-100 num mt-0.5">{{ Format::dateTime($selectedCar->creado_en) }}</div>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Origen</div>
                                        <div class="font-semibold text-slate-100 truncate mt-0.5">
                                            {{ Labels::get('car_origin_category', $selectedCar->categoria_origen ?? 'fabricacion_interna') }}
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Material</div>
                                        <div class="font-semibold text-slate-100 truncate mt-0.5">{{ $order?->material?->nombre ?? Format::EMPTY }}</div>
                                    </div>
                                </div>

                                @if ($selectedCar->proveedor_externo)
                                    <div class="text-xs text-warn">
                                        <strong>Proveedor externo señalado:</strong> {{ $selectedCar->proveedor_externo }}
                                    </div>
                                @endif

                                <div class="space-y-1.5 pt-2 border-t border-white/10 text-xs">
                                    <p class="text-slate-100 leading-relaxed"><strong class="text-bad">Motivo del rechazo:</strong> {{ $selectedCar->motivo }}</p>
                                    @if ($selectedCar->accion_requerida)
                                        <p class="text-slate-200 leading-relaxed"><strong class="text-ember-300">Acción requerida:</strong> {{ $selectedCar->accion_requerida }}</p>
                                    @endif
                                </div>
                            </div>

                            @if ($isOpen && $canFabricateModel)
                                <div
                                    wire:key="car-form-{{ $selectedCar->id }}"
                                    class="rounded-xl border border-white/10 bg-white/3 p-4 space-y-4"
                                    x-data="{
                                        origin: $wire.entangle('executionOrigin'),
                                        solution: $wire.entangle('carSolution'),
                                        supplier: $wire.entangle('externalSupplier'),
                                        date: $wire.entangle('correctionDate'),
                                        notes: $wire.entangle('notes'),
                                        selectedTypes: $wire.entangle('selectedCorrectionTypes'),
                                        customTypes: $wire.entangle('customCorrectionTypes'),
                                        newType: '',
                                        hasSavedDraft: @js($hasCorrectionSaved),
                                        initialSnapshot: '',
                                        init() {
                                            this.$nextTick(() => {
                                                this.initialSnapshot = this.currentSnapshot();
                                            });
                                        },
                                        currentSnapshot() {
                                            return JSON.stringify({
                                                origin: String(this.origin || '').trim(),
                                                solution: String(this.solution || '').trim(),
                                                supplier: String(this.supplier || '').trim(),
                                                date: String(this.date || '').trim(),
                                                notes: String(this.notes || '').trim(),
                                                types: Array.isArray(this.selectedTypes) ? [...this.selectedTypes].sort() : [],
                                            });
                                        },
                                        hasDraftChanges() {
                                            if (!this.hasSavedDraft) return true;
                                            return this.initialSnapshot !== '' && this.currentSnapshot() !== this.initialSnapshot;
                                        },
                                        isPicked(label) {
                                            return Array.isArray(this.selectedTypes) && this.selectedTypes.includes(label);
                                        },
                                        toggleType(label) {
                                            if (!Array.isArray(this.selectedTypes)) this.selectedTypes = [];
                                            if (this.selectedTypes.includes(label)) {
                                                this.selectedTypes = this.selectedTypes.filter(t => t !== label);
                                            } else {
                                                this.selectedTypes = [...this.selectedTypes, label];
                                            }
                                        },
                                        addCustom() {
                                            const label = String(this.newType || '').trim();
                                            if (!label || label.length > 60) return;
                                            if (!Array.isArray(this.customTypes)) this.customTypes = [];
                                            if (!Array.isArray(this.selectedTypes)) this.selectedTypes = [];
                                            const presets = @js($correctionTypes);
                                            if (!presets.includes(label) && !this.customTypes.includes(label)) {
                                                this.customTypes = [...this.customTypes, label];
                                            }
                                            if (!this.selectedTypes.includes(label)) {
                                                this.selectedTypes = [...this.selectedTypes, label];
                                            }
                                            this.newType = '';
                                        },
                                        removeCustom(label) {
                                            this.customTypes = (this.customTypes || []).filter(t => t !== label);
                                            this.selectedTypes = (this.selectedTypes || []).filter(t => t !== label);
                                        }
                                    }"
                                    x-on:car-draft-saved.window="hasSavedDraft = true; initialSnapshot = currentSnapshot()"
                                >
                                    <div class="space-y-0.5">
                                        <div class="text-label text-slate-100">Registrar corrección del modelo</div>
                                        <p class="text-xs text-slate-400">Documenta qué se corrigió y adjunta la evidencia para turnar de nuevo a 1ª Validación de Ingeniería.</p>
                                    </div>

                                    {{-- Tipo de ejecución (selector exclusivo) --}}
                                    <div class="space-y-1.5">
                                        <span class="{{ Presets::get('field.label') }}">Ejecución de la corrección <span class="text-ember-400" aria-hidden="true">*</span></span>
                                        <div class="grid grid-cols-1 sm:grid-cols-{{ $order?->flujo_entrada === 'con_modelo' ? '3' : '2' }} gap-2">
                                            <button
                                                type="button"
                                                x-on:click="origin = 'fabricacion_interna'"
                                                class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors duration-150 cursor-pointer"
                                                :class="origin === 'fabricacion_interna' ? 'border-ember-400/60 bg-ember-500/18 text-ember-300' : 'border-white/10 bg-white/3 text-slate-300 hover:bg-white/6'"
                                            >
                                                Reparación interna
                                            </button>
                                            <button
                                                type="button"
                                                x-on:click="origin = 'proveedor_externo'"
                                                class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors duration-150 cursor-pointer"
                                                :class="origin === 'proveedor_externo' ? 'border-ember-400/60 bg-ember-500/18 text-ember-300' : 'border-white/10 bg-white/3 text-slate-300 hover:bg-white/6'"
                                            >
                                                Proveedor externo
                                            </button>
                                            @if ($order?->flujo_entrada === 'con_modelo')
                                                <button
                                                    type="button"
                                                    x-on:click="origin = 'cliente'"
                                                    class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors duration-150 cursor-pointer"
                                                    :class="origin === 'cliente' ? 'border-ember-400/60 bg-ember-500/18 text-ember-300' : 'border-white/10 bg-white/3 text-slate-300 hover:bg-white/6'"
                                                >
                                                    Modelo del cliente reparado
                                                </button>
                                            @endif
                                        </div>
                                        @error('executionOrigin')
                                            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    {{-- Chips rápidos multi-selección (0 ms en Alpine) + opción para agregar propios escritos --}}
                                    <div class="space-y-2">
                                        <span class="{{ Presets::get('field.label') }}">Tipo de corrección aplicada (puedes elegir varios o agregar otro)</span>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($correctionTypes as $cType)
                                                <button
                                                    type="button"
                                                    wire:key="ctype-{{ $loop->index }}"
                                                    x-on:click="toggleType(@js($cType))"
                                                    :aria-pressed="isPicked(@js($cType)) ? 'true' : 'false'"
                                                    class="min-h-9 rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors duration-150 cursor-pointer"
                                                    :class="isPicked(@js($cType)) ? 'border-ember-400/60 bg-ember-500/20 text-ember-300' : 'border-white/10 bg-ink-950/60 text-slate-300 hover:border-white/25'"
                                                >
                                                    {{ $cType }}
                                                </button>
                                            @endforeach
                                            <template x-for="customType in (customTypes || [])" :key="customType">
                                                <span
                                                    class="inline-flex items-center rounded-lg border text-xs font-medium overflow-hidden transition-colors duration-150"
                                                    :class="isPicked(customType) ? 'border-ember-400/60 bg-ember-500/20 text-ember-300' : 'border-white/15 bg-ink-950/60 text-slate-300'"
                                                >
                                                    <button
                                                        type="button"
                                                        x-on:click="toggleType(customType)"
                                                        class="min-h-9 px-3 py-1.5 cursor-pointer"
                                                        x-text="customType"
                                                    ></button>
                                                    <button
                                                        type="button"
                                                        x-on:click="removeCustom(customType)"
                                                        :aria-label="'Quitar ' + customType"
                                                        class="min-h-9 px-2 text-slate-400 hover:text-bad border-l border-white/10 cursor-pointer"
                                                    >
                                                        ×
                                                    </button>
                                                </span>
                                            </template>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <input
                                                type="text"
                                                x-model="newType"
                                                x-on:keydown.enter.prevent="addCustom()"
                                                placeholder="Escribir otro tipo de corrección y agregar…"
                                                maxlength="60"
                                                class="{{ Presets::cls('field.control') }} text-xs flex-1 min-w-52"
                                            />
                                            <x-ui.btn
                                                size="sm"
                                                variant="secondary"
                                                icon="action.add"
                                                x-on:click="addCustom()"
                                                x-bind:disabled="String(newType || '').trim() === ''"
                                            >
                                                Agregar
                                            </x-ui.btn>
                                        </div>
                                        @error('newCorrectionType')
                                            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div class="min-w-0 rounded-xl border border-white/10 bg-white/3 px-3.5 py-2 flex flex-col justify-center">
                                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Responsable técnico</span>
                                            <span class="text-sm font-semibold text-slate-100 truncate mt-0.5">{{ $responsibleName !== '' ? $responsibleName : Format::EMPTY }}</span>
                                        </div>
                                        <x-ui.field name="correctionDate" label="Fecha de corrección" type="date" wire:model="correctionDate" />
                                    </div>

                                    <div x-show="origin === 'proveedor_externo'" x-cloak>
                                        <x-ui.field name="externalSupplier" label="Proveedor externo responsable" wire:model="externalSupplier" placeholder="Nombre del taller o proveedor externo…" required />
                                    </div>

                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="car-solution-text" class="{{ Presets::get('field.label') }}">Corrección aplicada <span class="text-ember-400" aria-hidden="true">*</span></label>
                                            <span class="text-[11px] text-slate-400" x-text="(solution || '').trim().length + ' caracteres (mín. 5)'"></span>
                                        </div>
                                        <textarea
                                            id="car-solution-text"
                                            rows="3"
                                            wire:model="carSolution"
                                            placeholder="Describe exactamente qué se ajustó, reparó o refabricó en el modelo…"
                                            class="{{ Presets::cls('field.control') }} text-sm"
                                        ></textarea>
                                        @error('carSolution')
                                            <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    @if ($savedEvidenceAttachments->isNotEmpty())
                                        <div class="space-y-2">
                                            <span class="{{ Presets::get('field.label') }}">Evidencia(s) de reparación cargadas ({{ $savedEvidenceAttachments->count() }})</span>
                                            <div class="space-y-1.5">
                                                @foreach ($savedEvidenceAttachments as $evAtt)
                                                    <x-ui.attachment-row
                                                        wire:key="car-ev-att-{{ $evAtt->id }}"
                                                        :attachment="$evAtt"
                                                        :can-replace="$canFabricateModel"
                                                        :replace-action="'startReplaceEvidence(' . $evAtt->id . ')'"
                                                        :can-delete="$canFabricateModel"
                                                        :delete-action="'deleteEvidence(' . $evAtt->id . ')'"
                                                    />
                                                @endforeach
                                            </div>

                                            @if ($replacingEvidenceId)
                                                <div class="rounded-xl border border-info/35 bg-info/8 p-3 space-y-2.5">
                                                    <div class="flex items-center justify-between gap-2 text-xs text-info font-semibold">
                                                        <span>Reemplazar evidencia seleccionada</span>
                                                        <button type="button" wire:click="startReplaceEvidence({{ $replacingEvidenceId }})" class="text-slate-400 hover:text-slate-100 cursor-pointer">
                                                            Cancelar
                                                        </button>
                                                    </div>
                                                    <x-ui.dropzone
                                                        name="replacementEvidenceFile"
                                                        id="dz-car-ev-rep-{{ $replacingEvidenceId }}"
                                                        label="Archivo de reemplazo (.jpg, .png, .webp, .pdf)"
                                                        wire-model="replacementEvidenceFile"
                                                        :file="$replacementEvidenceFile"
                                                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                                                        :compact="true"
                                                        :required="true"
                                                        clear-action="$set('replacementEvidenceFile', null)"
                                                    />
                                                    @error('replacementEvidenceFile')
                                                        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                                                    @enderror
                                                    <div class="flex justify-end">
                                                        <x-ui.btn
                                                            size="sm"
                                                            variant="primary"
                                                            icon="action.upload_file"
                                                            wire:click="replaceEvidence"
                                                            wire:target="replaceEvidence"
                                                            wire:loading.attr="disabled"
                                                            :disabled="! $replacementEvidenceFile"
                                                        >
                                                            Reemplazar evidencia
                                                        </x-ui.btn>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    <x-ui.dropzone
                                        name="evidenceFiles"
                                        id="dz-car-ev-{{ $selectedCar->id }}"
                                        label="{{ $savedEvidenceAttachments->isNotEmpty() ? 'Agregar más evidencia fotográfica o documental (opcional)' : 'Evidencia fotográfica o documental de la corrección' }}"
                                        wire-model="evidenceFiles"
                                        :file="$evidenceFiles"
                                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                                        hint="Obligatorio: sube una o varias fotos del modelo corregido o ficha PDF (máx. 20 MB c/u)."
                                        :multiple="true"
                                        clear-action="$set('evidenceFiles', [])"
                                        :required="$savedEvidenceAttachments->isEmpty()"
                                    />
                                    @error('evidenceFiles')
                                        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                                    @enderror

                                    <x-ui.field
                                        name="notes"
                                        label="Observaciones para Ingeniería y Calidad (opcional)"
                                        wire:model="notes"
                                        placeholder="Indicaciones adicionales para la nueva verificación…"
                                    />

                                    @php
                                        $hasSignedCar = $signedCarAttachment !== null;
                                        $bothCarFormatsReady = $hasCorrectionSaved && $hasSignedCar;
                                        $hasPendingNewEvidence = ! empty($evidenceFiles);
                                    @endphp

                                    {{-- Acción propia del formulario: guardar corrección y generar PDF --}}
                                    <div class="mt-6 flex flex-col items-center gap-2">
                                        <x-ui.btn
                                            variant="primary"
                                            icon="action.save"
                                            wire:click="saveCorrectionDraft"
                                            wire:target="saveCorrectionDraft"
                                            wire:loading.attr="disabled"
                                            x-bind:disabled="(origin || '').trim() === '' || (solution || '').trim().length < 5 || (origin === 'proveedor_externo' && (supplier || '').trim() === '') || (!hasDraftChanges() && {{ $hasPendingNewEvidence ? 'false' : 'true' }})"
                                        >
                                            {{ $hasCorrectionSaved ? "Actualizar PDF {$selectedCar->tipo}" : "Guardar corrección y generar PDF {$selectedCar->tipo}" }}
                                        </x-ui.btn>
                                        <span class="text-xs text-slate-400 text-center" x-show="(origin || '').trim() === '' || (solution || '').trim().length < 5 || (origin === 'proveedor_externo' && (supplier || '').trim() === '')">
                                            Completa ejecución y corrección aplicada para generar el PDF oficial {{ $selectedCar->tipo }}.
                                        </span>
                                        <span class="text-xs text-slate-400 text-center" x-show="(origin || '').trim() !== '' && (solution || '').trim().length >= 5 && (origin !== 'proveedor_externo' || (supplier || '').trim() !== '') && !hasDraftChanges() && {{ $hasPendingNewEvidence ? 'false' : 'true' }}" x-cloak>
                                            Sin cambios pendientes por guardar.
                                        </span>
                                        <span class="text-xs text-slate-400 text-center" x-show="(origin || '').trim() !== '' && (solution || '').trim().length >= 5 && (origin !== 'proveedor_externo' || (supplier || '').trim() !== '') && (hasDraftChanges() || {{ $hasPendingNewEvidence ? 'true' : 'false' }})" x-cloak>
                                            {{ $hasCorrectionSaved ? "Tienes cambios pendientes para actualizar el PDF oficial {$selectedCar->tipo}." : "Guarda la corrección para generar el PDF oficial {$selectedCar->tipo} y habilitar la subida firmada." }}
                                        </span>
                                    </div>

                                    {{-- Contenedor separado exclusivo para descarga del PDF generado y carga del formato firmado --}}
                                    <div class="rounded-xl border {{ $hasSignedCar ? 'border-ok/40 bg-ok/8' : 'border-ember-500/40 bg-ember-500/8' }} p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="space-y-0.5 min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="text-label {{ $hasSignedCar ? 'text-ok' : 'text-ember-300' }}">
                                                        {{ $hasSignedCar ? "Formato {$selectedCar->tipo} firmado y listo" : "Paso obligatorio · Descarga, firma y sube {$selectedCar->tipo}" }}
                                                    </span>
                                                    <x-ui.badge :variant="$hasSignedCar ? 'ok' : ($hasCorrectionSaved ? 'warn' : 'neutral')">
                                                        {{ $hasSignedCar ? 'Firmado y cargado' : ($hasCorrectionSaved ? 'PDF listo · Falta firma' : 'Sin generar PDF') }}
                                                    </x-ui.badge>
                                                </div>
                                                <p class="text-xs text-slate-300">
                                                    @if ($hasSignedCar)
                                                        Ya cuentas con el PDF oficial y el formato firmado. Ahora puedes reiniciar el ciclo hacia Ingeniería.
                                                    @elseif ($hasCorrectionSaved)
                                                        Descarga el PDF oficial con tu corrección, recaba firmas y súbelo escaneado abajo.
                                                    @else
                                                        1) Guarda la corrección arriba para generar el PDF oficial, 2) descárgalo y recaba firmas, 3) súbelo escaneado aquí para reiniciar el ciclo.
                                                    @endif
                                                </p>
                                            </div>

                                            @if ($hasCorrectionSaved)
                                                <a
                                                    href="{{ route('exports.pdf.car', $selectedCar) }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="{{ Presets::cls('btn.base') }} {{ Presets::get('btn.secondary') }} min-h-10 px-3 text-xs shrink-0"
                                                >
                                                    <x-ui.icon name="action.download" size="sm" />
                                                    <span>Descargar PDF {{ $selectedCar->codigo }}</span>
                                                </a>
                                            @endif
                                        </div>

                                        @if ($hasCorrectionSaved)
                                            <x-ui.attachment-row :attachment="$generatedCarAttachment" />

                                            @if ($signedCarAttachment)
                                                <x-ui.attachment-row
                                                    :attachment="$signedCarAttachment"
                                                    :can-replace="$canFabricateModel"
                                                    replace-action="$set('replacingSignedCar', true)"
                                                    :can-delete="$canFabricateModel"
                                                    :delete-action="'deleteSignedCar(' . $signedCarAttachment->id . ')'"
                                                />
                                            @endif

                                            @if (! $signedCarAttachment || $replacingSignedCar)
                                                <div class="pt-2.5 border-t border-white/10 space-y-2.5">
                                                    <x-ui.dropzone
                                                        name="signedCarFile"
                                                        id="dz-car-signed-{{ $selectedCar->id }}"
                                                        label="{{ $hasSignedCar ? 'Reemplazar formato ' . $selectedCar->tipo . ' firmado (.pdf, .jpg, .png)' : 'Subir formato ' . $selectedCar->tipo . ' firmado (.pdf, .jpg, .png)' }}"
                                                        wire-model="signedCarFile"
                                                        :file="$signedCarFile"
                                                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                                                        :compact="true"
                                                        :required="! $hasSignedCar"
                                                        clear-action="$set('signedCarFile', null)"
                                                    />
                                                    @error('signedCarFile')
                                                        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                                                    @enderror
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <input
                                                            type="text"
                                                            wire:model.blur="signedCarNotes"
                                                            placeholder="Nota del formato firmado (opcional)…"
                                                            class="{{ Presets::cls('field.control') }} text-xs flex-1 min-w-44"
                                                        />
                                                        <div class="flex items-center gap-2">
                                                            @if ($replacingSignedCar)
                                                                <x-ui.btn size="sm" variant="ghost" wire:click="$set('replacingSignedCar', false)">
                                                                    Cancelar
                                                                </x-ui.btn>
                                                            @endif
                                                            <x-ui.btn
                                                                size="sm"
                                                                variant="primary"
                                                                icon="action.upload_file"
                                                                wire:click="uploadSignedCar"
                                                                wire:target="uploadSignedCar"
                                                                wire:loading.attr="disabled"
                                                                :disabled="! $signedCarFile"
                                                            >
                                                                {{ $hasSignedCar ? "Reemplazar {$selectedCar->tipo} firmado" : "Subir {$selectedCar->tipo} firmado" }}
                                                            </x-ui.btn>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif
                                        @else
                                            <div class="rounded-lg border border-white/10 bg-ink-950/50 px-3 py-2 text-xs text-slate-400">
                                                Guarda primero la corrección aplicada para generar el PDF oficial y habilitar la carga del formato firmado.
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-white/10">
                                        @if (! $bothCarFormatsReady)
                                            <span class="text-xs text-warn">
                                                Necesitas el PDF generado y el formato {{ $selectedCar->tipo }} firmado para reiniciar el ciclo hacia Ingeniería.
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400" x-show="(origin || '').trim() === '' || (solution || '').trim().length < 5 || {{ $hasFiles ? 'false' : 'true' }} || (origin === 'proveedor_externo' && (supplier || '').trim() === '')">
                                                Selecciona la ejecución, describe la corrección aplicada y adjunta la evidencia para habilitar el envío.
                                            </span>
                                            <span class="text-xs text-ok" x-show="(origin || '').trim() !== '' && (solution || '').trim().length >= 5 && {{ $hasFiles ? 'true' : 'false' }} && (origin !== 'proveedor_externo' || (supplier || '').trim() !== '')" x-cloak>
                                                Formatos {{ $selectedCar->tipo }} listos. Puedes reiniciar el ciclo hacia 1ª Validación de Ingeniería.
                                            </span>
                                        @endif
                                        <x-ui.btn
                                            variant="primary"
                                            icon="action.check_off"
                                            wire:click="submitCorrection"
                                            wire:target="submitCorrection"
                                            wire:loading.attr="disabled"
                                            :disabled="! $bothCarFormatsReady"
                                            x-bind:disabled="{{ $bothCarFormatsReady ? 'false' : 'true' }} || (origin || '').trim() === '' || (solution || '').trim().length < 5 || {{ $hasFiles ? 'false' : 'true' }} || (origin === 'proveedor_externo' && (supplier || '').trim() === '')"
                                        >
                                            Registrar corrección y reenviar a Ingeniería
                                        </x-ui.btn>
                                    </div>
                                </div>
                            @elseif (! $isOpen)
                                <div class="rounded-xl border border-ok/35 bg-ok/8 p-4 space-y-2 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <strong class="text-ok">Corrección registrada</strong>
                                        <span class="text-meta num">
                                            {{ $selectedCar->handler?->nombre ?? 'Taller' }} · {{ Format::dateTime($selectedCar->atendido_en) }}
                                        </span>
                                    </div>
                                    <p class="text-slate-100 leading-relaxed">{{ $selectedCar->solucion_aplicada ?: 'Sin descripción.' }}</p>
                                    @if ($selectedCar->estado === 'atendido' && $order)
                                        <div class="pt-2">
                                            <x-ui.btn size="sm" variant="secondary" icon="nav.engineering_validation" :href="route('engineering.validation', ['filtro' => 'pending', 'q' => $order->codigo])">
                                                Ir a Validación de Ingeniería
                                            </x-ui.btn>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if ($orderHistory->isNotEmpty())
                                <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-2">
                                    <div class="text-label text-slate-300">Ciclos anteriores de este pedido ({{ $orderHistory->count() }})</div>
                                    @foreach ($orderHistory as $prev)
                                        <div wire:key="car-prev-{{ $prev->id }}" class="rounded-lg border border-white/10 bg-ink-950/50 p-2.5 text-xs space-y-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-mono font-semibold text-slate-100">{{ $prev->codigo }} · Ciclo #{{ $prev->numero_ciclo }}</span>
                                                <x-ui.badge group="car_status" :value="$prev->estado" />
                                            </div>
                                            <p class="text-slate-300"><strong>Motivo:</strong> {{ $prev->motivo }}</p>
                                            @if ($prev->solucion_aplicada)
                                                <p class="text-ok/90"><strong>Corrección:</strong> {{ $prev->solucion_aplicada }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-6 sm:p-8 flex flex-col justify-center gap-5">
                            <div class="flex items-start gap-3.5">
                                <span class="h-11 w-11 rounded-2xl border border-ember-500/40 bg-ember-500/15 text-ember-400 flex items-center justify-center shrink-0">
                                    <x-ui.icon name="state.car" size="md" />
                                </span>
                                <div class="space-y-1 min-w-0">
                                    <h2 class="text-lg font-bold text-slate-50">Centro de atención de incidencias CAR y SCAR</h2>
                                    <p class="text-sm text-slate-300 leading-relaxed">
                                        Aquí se atienden los modelos rechazados por Control de Calidad antes de reiniciar un nuevo ciclo de validación en Ingeniería y Calidad, sin mezclarlo con la carga normal de <strong>Dibujos y modelos</strong>.
                                    </p>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-1">
                                    <div class="text-xs font-bold text-ember-300">1. Selecciona una incidencia</div>
                                    <p class="text-xs text-slate-300 leading-relaxed">
                                        Haz clic en un CAR o SCAR de la lista izquierda para revisar el motivo del rechazo y la acción correctiva solicitada por Calidad.
                                    </p>
                                </div>
                                <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-1">
                                    <div class="text-xs font-bold text-ember-300">2. Documenta y firma el PDF</div>
                                    <p class="text-xs text-slate-300 leading-relaxed">
                                        Registra la corrección aplicada, genera el PDF oficial del CAR / SCAR, recaba las firmas y súbelo escaneado junto con la evidencia.
                                    </p>
                                </div>
                                <div class="rounded-xl border border-white/10 bg-white/3 p-3.5 space-y-1">
                                    <div class="text-xs font-bold text-ember-300">3. Reinicia el ciclo</div>
                                    <p class="text-xs text-slate-300 leading-relaxed">
                                        Al enviar la corrección, el pedido abre una carpeta nueva (<strong>Ciclo #2</strong>, <strong>#3</strong>…) en Validación de Ingeniería con los documentos base y el CAR firmado.
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-xl border border-white/10 bg-ink-950/50 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-300">
                                <span>Selecciona cualquier incidencia en el panel izquierdo para comenzar.</span>
                                <div class="flex flex-wrap items-center gap-2 num">
                                    <x-ui.badge variant="bad">{{ $counts['abierto'] ?? 0 }} abiertas</x-ui.badge>
                                    <x-ui.badge variant="warn">{{ $counts['atendido'] ?? 0 }} en validación</x-ui.badge>
                                    <x-ui.badge variant="ok">{{ $counts['cerrado'] ?? 0 }} cerradas</x-ui.badge>
                                </div>
                            </div>
                        </div>
                    @endif
                    </div>
                </section>
            </div>
        @endif
    </x-ui.page>
</div>

