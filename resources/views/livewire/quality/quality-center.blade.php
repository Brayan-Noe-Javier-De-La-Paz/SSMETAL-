@php
    use App\Support\Ui\Presets;
@endphp

<div class="space-y-5">
    <x-ui.page>
        <x-ui.page-header
            title="Calidad · Doble Compuerta"
            eyebrow="Control de calidad"
            icon="view.quality"
            subtitle="Compuerta 1: liberación de modelo para producir · Compuerta 2: inspección química/porosidad y liberación de lote"
        >
            <x-ui.btn variant="ghost" icon="nav.reports" :href="route('reports.index')">
                Histórico de reportes
            </x-ui.btn>
        </x-ui.page-header>

        @if ($errors->any())
            <div class="rounded-xl bg-bad/15 border border-bad/35 px-4 py-3 text-sm text-bad space-y-1" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <x-ui.card variant="flat">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="{{ Presets::get('tabs.list') }}" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $tab === 'modelos' ? 'true' : 'false' }}"
                        wire:click="setTab('modelos')"
                        class="{{ Presets::get('tabs.tab') }} {{ $tab === 'modelos' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                    >
                        <x-ui.icon name="phase.model_release" size="sm" />
                        <span>Compuerta 1 · Liberación de modelo</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $tab === 'inspecciones' ? 'true' : 'false' }}"
                        wire:click="setTab('inspecciones')"
                        class="{{ Presets::get('tabs.tab') }} {{ $tab === 'inspecciones' ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                    >
                        <x-ui.icon name="phase.final_inspection" size="sm" />
                        <span>Compuerta 2 · Inspección final</span>
                    </button>
                </div>

                <div class="flex-1 lg:max-w-sm">
                    <x-ui.field
                        name="search"
                        label="Buscar pedido, OT o producto"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Ej. SSMF-PF o OTI…"
                    />
                </div>
            </div>
        </x-ui.card>

        @if ($tab === 'modelos')
            @include('livewire.quality.partials.gate1-models')
        @else
            @include('livewire.quality.partials.gate2-inspections')
        @endif
    </x-ui.page>

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-qual-' . $checklistOrderId" />
    @endif
</div>

