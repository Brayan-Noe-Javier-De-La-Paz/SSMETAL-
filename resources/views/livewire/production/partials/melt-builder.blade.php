@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $hasSelection = $selectedFurnaceIds !== [] && $selectedItems !== [];
    $evalStatusVariant = match (true) {
        $evaluation['over_capacity'] => 'bad',
        $evaluation['requires_confirmation'] => 'warn',
        $evaluation['assigned_kg'] > 0 => 'ok',
        default => 'neutral',
    };
    $evalStatusText = match (true) {
        $evaluation['over_capacity'] => 'Sobrecapacidad (bloqueado)',
        $evaluation['underloaded'] => 'Subcarga (< ' . $evaluation['underload_threshold'] . ' % · requiere confirmación)',
        $evaluation['has_same_day_warning'] => 'Moldeo mismo día (requiere confirmación)',
        $evaluation['assigned_kg'] > 0 => 'Carga óptima',
        default => 'Selecciona hornos y partidas',
    };
@endphp

<section class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
    {{-- Columna izquierda: Configuración de fusión, hornos y partidas elegidas --}}
    <x-ui.card title="Armar fusión multi-horno / multi-OT" icon="nav.melting_planner" variant="raised" class="xl:col-span-7 space-y-5 animate-fade-up">
        <div class="space-y-2">
            <div class="text-label">1. Cuándo y qué franja horaria</div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.field name="meltDate" label="Fecha de vaciado" type="date" wire:model.live="meltDate" required />
            <x-ui.field name="startTime" label="Hora inicio" type="time" wire:model.live="startTime" required />
            <x-ui.field name="endTime" label="Hora fin" type="time" wire:model.live="endTime" required />

            <div class="min-w-0">
                <label for="f-slot" class="{{ Presets::get('field.label') }}">Franja (sugerida: {{ ucfirst($suggestedSlot) }})</label>
                <select id="f-slot" wire:model.live="slot" class="{{ Presets::cls('field.control') }}">
                    <option value="naranja">Naranja · Proceso normal</option>
                    <option value="roja">Roja · Proceso largo</option>
                </select>
            </div>
        </div>
        </div>

        {{-- Selector Multi-Horno --}}
        <div class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-label">2. Hornos combinados</span>
                <span class="text-meta num">Capacidad combinada: <strong class="text-slate-100">{{ Format::kg($evaluation['capacity_total_kg'], 0) }}</strong></span>
            </div>

            <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($furnaces as $furnace)
                    @php
                        $isSelected = in_array($furnace->id, $selectedFurnaceIds, true);
                        $isMaint = $furnace->estado === 'mantenimiento';
                    @endphp
                    <button
                        wire:key="builder-furnace-{{ $furnace->id }}"
                        type="button"
                        wire:click="toggleFurnace({{ $furnace->id }})"
                        @disabled($isMaint)
                        class="text-left rounded-xl border p-3 transition cursor-pointer min-h-11 floor:min-h-12 {{ $isSelected ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/5' }} {{ $isMaint ? 'opacity-50 cursor-not-allowed' : '' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-100 truncate">{{ $furnace->nombre }}</span>
                            <x-ui.badge group="furnace_status" :value="$furnace->estado" />
                        </div>
                        <div class="text-meta num mt-1">Capacidad: {{ Format::kg($furnace->capacidad_kg, 0) }}</div>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Calculadora en vivo --}}
        <div class="rounded-xl bg-white/5 border border-white/10 p-4 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-label">Calculadora de carga</span>
                <x-ui.badge :variant="$evalStatusVariant">{{ $evalStatusText }}</x-ui.badge>
            </div>
            <div class="grid grid-cols-3 gap-3 text-body num">
                <div>
                    <div class="text-meta">Asignado</div>
                    <div class="font-bold text-slate-50">{{ Format::kg($evaluation['assigned_kg'], 1) }}</div>
                </div>
                <div>
                    <div class="text-meta">Capacidad</div>
                    <div class="font-bold text-slate-200">{{ Format::kg($evaluation['capacity_total_kg'], 0) }}</div>
                </div>
                <div>
                    <div class="text-meta">Ocupación</div>
                    <div class="font-bold {{ $evaluation['over_capacity'] ? 'text-bad' : 'text-ember-400' }}">{{ Format::percent($evaluation['utilization_pct'], 1) }}</div>
                </div>
            </div>
            <x-ui.progress :value="(int) min(100, round($evaluation['utilization_pct']))" label="Ocupación de carga" />
        </div>

        {{-- Partidas agregadas a la fusión --}}
        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-label">3. Partidas incluidas ({{ count($selectedItems) }})</span>
                @if ($selectedItems !== [])
                    <x-ui.btn size="sm" variant="ghost" wire:click="clearBuilder">Limpiar selección</x-ui.btn>
                @endif
            </div>

            @if ($selectedItems === [])
                <x-ui.empty
                    icon="nav.orders"
                    title="Sin partidas seleccionadas"
                    hint="Agrega una o varias partidas del mismo material desde el catálogo de la derecha."
                />
            @else
                <div class="space-y-2.5">
                    @foreach ($selectedItems as $orderId => $row)
                        @php
                            $candidate = $candidatesById[$orderId] ?? null;
                            $sameDay = ($row['fecha_moldeo'] ?? '') !== '' && $row['fecha_moldeo'] === $meltDate;
                        @endphp
                        <div wire:key="selected-item-{{ $orderId }}" class="rounded-xl bg-white/3 border border-white/10 p-3 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-100 num">{{ $candidate['codigo'] ?? 'Pedido #' . $orderId }}</div>
                                    <div class="text-meta truncate">
                                        {{ $candidate['material_name'] ?? '' }} · {{ $candidate['product_name'] ?? '' }}
                                    </div>
                                </div>
                                <x-ui.btn size="sm" variant="ghost" icon="action.close" aria-label="Quitar partida" wire:click="removeCandidate({{ $orderId }})" />
                            </div>

                            <div class="grid gap-2.5 sm:grid-cols-3 items-end">
                                <div class="min-w-0">
                                    <label class="{{ Presets::get('field.label') }}">Piezas (máx. {{ $candidate['available_pieces'] ?? '?' }})</label>
                                    <input
                                        type="number"
                                        min="1"
                                        max="{{ $candidate['available_pieces'] ?? 9999 }}"
                                        wire:model.live="selectedItems.{{ $orderId }}.piezas"
                                        class="{{ Presets::cls('field.control') }} num"
                                    />
                                </div>
                                <div class="min-w-0">
                                    <label class="{{ Presets::get('field.label') }}">Fecha moldeo (opcional)</label>
                                    <input
                                        type="date"
                                        wire:model.live="selectedItems.{{ $orderId }}.fecha_moldeo"
                                        class="{{ Presets::cls('field.control') }}"
                                    />
                                </div>
                                <div class="text-right num">
                                    <div class="text-meta">Peso partida</div>
                                    <div class="text-body font-semibold text-slate-100">
                                        {{ Format::kg(((int) ($row['piezas'] ?? 0)) * ((float) ($candidate['unit_weight_kg'] ?? 0)), 1) }}
                                    </div>
                                </div>
                            </div>

                            @if ($sameDay)
                                <p class="text-xs text-warn flex items-center gap-1.5">
                                    <x-ui.icon name="state.model_pending" size="sm" />
                                    <span>Moldeo programado el mismo día del vaciado: requerirá confirmación por urgencia.</span>
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <x-ui.field name="notes" label="Observaciones operativas" type="textarea" wire:model.blur="notes" placeholder="Instrucciones de carga, aleación o prioridad…" />

        @if ($errors->any())
            <x-ui.alert variant="bad" title="No se pudo programar la fusión" data-validation-alert>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-white/10">
            <x-ui.btn
                variant="primary"
                icon="action.save"
                wire:click="attemptSchedule"
                wire:loading.attr="disabled"
                :disabled="! $hasSelection || $evaluation['over_capacity']"
            >
                Programar fusión
            </x-ui.btn>
        </div>
    </x-ui.card>

    {{-- Columna derecha: Cola de OTs / Pedidos pendientes con los 4 datos clave --}}
    <x-ui.card title="Pedidos disponibles para fusión" icon="nav.orders" variant="solid" class="xl:col-span-5 space-y-4">
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.field
                name="candidateSearch"
                label="Buscar folio, cliente o pieza"
                wire:model.live.debounce.300ms="candidateSearch"
                placeholder="Ej. SSMF-PF o impulsor…"
            />
            <x-ui.field
                name="materialId"
                label="Material de la fusión"
                :options="$materials"
                wire:model.live="materialId"
            />
        </div>

        @if ($candidates === [])
            <x-ui.empty
                icon="state.done"
                title="Sin partidas pendientes"
                hint="No hay pedidos de fundición disponibles para los filtros actuales."
            />
        @else
            <div class="space-y-2.5 max-h-152 overflow-y-auto pr-1">
                @foreach ($candidates as $candidate)
                    @php
                        $alreadyAdded = isset($selectedItems[$candidate['order_id']]);
                    @endphp
                    <div wire:key="candidate-{{ $candidate['order_id'] }}" class="rounded-xl bg-white/3 border border-white/10 p-3 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-body font-semibold text-slate-100 num truncate">{{ $candidate['codigo'] }}</div>
                                <div class="text-meta truncate" title="{{ $candidate['client_name'] }} · {{ $candidate['product_name'] }}">
                                    {{ $candidate['client_name'] }} · {{ $candidate['product_name'] }}
                                </div>
                            </div>
                            <x-ui.btn
                                size="sm"
                                variant="ghost"
                                icon="action.add"
                                wire:click="addCandidate({{ $candidate['order_id'] }})"
                                :disabled="$alreadyAdded"
                            >
                                {{ $alreadyAdded ? 'En fusión' : 'Agregar' }}
                            </x-ui.btn>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs border-t border-white/10 pt-2">
                            <div>
                                <span class="text-meta block">Material</span>
                                <span class="font-medium text-slate-200 truncate block">{{ $candidate['material_name'] }}</span>
                            </div>
                            <div>
                                <span class="text-meta block">Disp. / Pend.</span>
                                <span class="num font-semibold text-slate-100">{{ $candidate['available_pieces'] }} / {{ $candidate['pending_pieces'] }} pzas</span>
                            </div>
                            <div>
                                <span class="text-meta block">Peso / pza</span>
                                <span class="num text-slate-200">{{ Format::kg($candidate['unit_weight_kg'], 1) }}</span>
                            </div>
                            <div>
                                <span class="text-meta block">Peso total</span>
                                <span class="num font-semibold text-ember-400">{{ Format::kg($candidate['available_weight_kg'], 0) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>
</section>
