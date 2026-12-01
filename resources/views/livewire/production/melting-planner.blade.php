@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $summary = $agenda['summary'];
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header title="Armador de fusiones" eyebrow="Producción y Agenda semanal" icon="view.melting_planner"
            subtitle="Combina hornos y partidas del mismo material sobre franjas Verde, Naranja y Roja">
            <x-ui.btn variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.weekly-melts', ['semana' => $weekStart])">PDF Semana</x-ui.btn>
            <x-ui.btn variant="ghost" icon="action.download_excel" :href="route('exports.excel.melts', ['semana' => $weekStart])">Excel Semana</x-ui.btn>
            <x-ui.btn variant="ghost" icon="action.prev" wire:click="previousWeek">Anterior</x-ui.btn>
            <x-ui.btn variant="ghost" icon="field.week" wire:click="currentWeek">Hoy</x-ui.btn>
            <x-ui.btn variant="ghost" icon="action.next" wire:click="nextWeek">Siguiente</x-ui.btn>
        </x-ui.page-header>

        {{-- Filtro semanal y resumen KPI --}}
        <x-ui.card variant="flat">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 items-end">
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
        </x-ui.card>

        <section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
            <x-ui.kpi label="Fusiones programadas" icon="nav.melting_planner" :value="Format::number($summary['total_melts'])" :hint="$summary['week_label']" />
            <x-ui.kpi label="Kilos programados" icon="kpi.pending_kg" :value="Format::kg($summary['total_kg'], 0)" hint="Semana seleccionada" />
            <x-ui.kpi label="Franjas Naranja / Roja" icon="kpi.furnaces" :value="Format::number($summary['orange_count']) . ' / ' . Format::number($summary['red_count'])" hint="Bloques ocupados" />
            <x-ui.kpi label="Horarios Verdes libres" icon="state.available" :value="Format::number($summary['free_slots_count'])"
                hint="Disponibles para asignar" />
        </section>

        {{-- Agenda semanal --}}
        @include('livewire.production.partials.weekly-agenda', [
            'days' => $agenda['days'],
            'canOperate' => $canOperate,
        ])

        {{-- Armador multi-horno / multi-OT --}}
        @if ($canOperate)
            @include('livewire.production.partials.melt-builder')
        @endif
    </x-ui.page>

    <div x-on:confirmed-melt-exception-warning.window="$wire.confirmAndSchedule($event.detail.reason)">
        <x-ui.confirm-warning name="melt-exception-warning" title="Confirmar excepción operativa" :message="$warningMessage ?: 'Esta programación requiere autorización explícita por regla operativa.'"
            confirmLabel="Autorizar y programar"
            reasonPlaceholder="Ej. Urgencia de embarque autorizada por Dirección…" />
    </div>
</div>
