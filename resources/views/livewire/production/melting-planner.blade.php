@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $summary = $agenda['summary'];
    $draftCount = count($selectedItems);
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Armador de fusiones"
            eyebrow="03 · Producción y Agenda semanal"
            icon="view.melting_planner"
            subtitle="Organiza la semana en franjas Verde, Naranja y Roja o arma nuevas fusiones multi-horno"
            :help-steps="[
                'En la pestaña Agenda semanal ves los bloques ocupados (Naranja/Roja) y los horarios libres (Verde).',
                'Haz clic en cualquier bloque Verde «Libre» para saltar directo al Armador con esa fecha y hora cargadas.',
                'En Armar fusión elige los hornos, agrega pedidos del mismo material y revisa la barra de carga antes de programar.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.weekly-melts', ['semana' => $weekStart])">PDF Semana</x-ui.btn>
            <x-ui.btn variant="ghost" icon="action.download_excel" :href="route('exports.excel.melts', ['semana' => $weekStart])">Excel Semana</x-ui.btn>
            @if ($canOperate)
                @if ($activeView === 'agenda')
                    <x-ui.btn variant="primary" icon="action.add" wire:click="setActiveView('armador')">
                        Armar nueva fusión
                    </x-ui.btn>
                @else
                    <x-ui.btn variant="secondary" icon="nav.schedule" wire:click="setActiveView('agenda')">
                        Volver a Agenda
                    </x-ui.btn>
                @endif
            @endif
        </x-ui.page-header>

        {{-- Navegación principal entre Agenda y Armador --}}
        <x-ui.card variant="flat" class="space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="{{ Presets::get('tabs.list') }}" role="tablist" aria-label="Vistas del armador de fusiones">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $activeView === 'agenda' ? 'true' : 'false' }}"
                        wire:click="setActiveView('agenda')"
                        class="{{ Presets::get('tabs.tab') }} {{ $activeView === 'agenda' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                    >
                        <x-ui.icon name="nav.schedule" size="sm" />
                        <span>1. Agenda semanal</span>
                        <span class="{{ Presets::get('chip.count') }}">{{ $summary['total_melts'] }}</span>
                    </button>
                    @if ($canOperate)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $activeView === 'armador' ? 'true' : 'false' }}"
                            wire:click="setActiveView('armador')"
                            class="{{ Presets::get('tabs.tab') }} {{ $activeView === 'armador' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                        >
                            <x-ui.icon name="nav.melting_planner" size="sm" />
                            <span>2. Armar nueva fusión</span>
                            @if ($draftCount > 0)
                                <span class="ml-1.5 rounded-full bg-ember-500/25 px-2 py-0.5 text-xs font-semibold text-ember-400 tabular-nums">{{ $draftCount }}</span>
                            @endif
                        </button>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.btn size="sm" variant="ghost" icon="action.prev" wire:click="previousWeek">Anterior</x-ui.btn>
                    <x-ui.btn size="sm" variant="ghost" icon="field.week" wire:click="currentWeek">Hoy</x-ui.btn>
                    <x-ui.btn size="sm" variant="ghost" icon="action.next" wire:click="nextWeek">Siguiente</x-ui.btn>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 items-end pt-3 border-t border-white/10">
                <div>
                    <div class="text-label">Semana en curso</div>
                    <div class="text-h2 num text-ember-400 mt-1">{{ $summary['week_label'] }}</div>
                </div>
                <x-ui.field name="filterMaterialId" label="Filtrar agenda por material" :options="$materials"
                    wire:model.live="filterMaterialId" />
                <div class="sm:col-span-2 flex flex-wrap gap-2 justify-start lg:justify-end">
                    <x-ui.badge variant="ok" icon="field.time_slot">Verde · Libre</x-ui.badge>
                    <x-ui.badge variant="ember" icon="nav.melting_planner">Naranja · Proceso normal</x-ui.badge>
                    <x-ui.badge variant="bad" icon="state.late">Roja · Proceso largo</x-ui.badge>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-white/10" role="group" aria-label="Filtrar por grupo de carga">
                <span class="text-label mr-1">Grupo de carga:</span>
                @foreach (['' => 'Todas'] + $loadGroupOptions as $famKey => $famLabel)
                    <button
                        type="button"
                        wire:key="load-fam-{{ $famKey ?: 'all' }}"
                        wire:click="setLoadFamily('{{ $famKey }}')"
                        class="{{ Presets::get('chip.base') }} {{ $loadFamily === $famKey ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                    >
                        {{ $famLabel }}
                    </button>
                @endforeach
            </div>
        </x-ui.card>

        <section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
            <x-ui.kpi label="Fusiones programadas" icon="nav.melting_planner" :value="Format::number($summary['total_melts'])" :hint="$summary['week_label']" />
            <x-ui.kpi label="Kilos programados" icon="kpi.pending_kg" :value="Format::kg($summary['total_kg'], 0)" hint="Semana seleccionada" />
            <x-ui.kpi label="Franjas Naranja / Roja" icon="kpi.furnaces" :value="Format::number($summary['orange_count']) . ' / ' . Format::number($summary['red_count'])" hint="Bloques ocupados" />
            <x-ui.kpi label="Horarios Verdes libres" icon="state.available" :value="Format::number($summary['free_slots_count'])"
                hint="Disponibles para asignar" />
        </section>

        <div wire:loading.grid wire:target="setActiveView,previousWeek,currentWeek,nextWeek,filterMaterialId,setLoadFamily,selectFreeSlot" class="grid-cols-1 lg:grid-cols-3 gap-4" aria-busy="true" role="status">
            <x-ui.skeleton variant="panel" />
            <x-ui.skeleton variant="panel" />
            <x-ui.skeleton variant="panel" />
        </div>

        <div wire:loading.remove wire:target="setActiveView,previousWeek,currentWeek,nextWeek,filterMaterialId,setLoadFamily,selectFreeSlot">
        @if ($activeView === 'agenda' || ! $canOperate)
            {{-- Agenda semanal --}}
            @include('livewire.production.partials.weekly-agenda', [
                'days' => $agenda['days'],
                'canOperate' => $canOperate,
            ])
        @else
            {{-- Armador multi-horno / multi-OT --}}
            @include('livewire.production.partials.melt-builder')
        @endif
        </div>
    </x-ui.page>

    <div x-on:confirmed-melt-exception-warning.window="$wire.confirmAndSchedule($event.detail.reason)">
        <x-ui.confirm-warning
            name="melt-exception-warning"
            title="Confirmar excepción operativa"
            :message="$warningMessage ?: 'Esta programación requiere autorización explícita por regla operativa.'"
            impact="Se registrará la fusión como excepción autorizada en la bitácora del sistema."
            confirmLabel="Autorizar y programar"
            reasonPlaceholder="Indica el motivo de la autorización"
        />
    </div>
</div>
