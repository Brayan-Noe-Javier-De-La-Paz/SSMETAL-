@php
    use App\Support\Ui\Presets;

    $chips = [
        ['key' => 'all', 'label' => 'Todos', 'count' => $gate1Counts['all'] ?? 0],
        ['key' => 'ready', 'label' => 'Listos para liberar', 'count' => $gate1Counts['ready'] ?? 0],
        ['key' => 'engineering', 'label' => 'En 1ª Validación Ing.', 'count' => $gate1Counts['engineering'] ?? 0],
        ['key' => 'car', 'label' => 'Incidencias abiertas', 'count' => $gate1Counts['car'] ?? 0],
        ['key' => 'released', 'label' => 'Liberados', 'count' => $gate1Counts['released'] ?? 0],
    ];

    $foundryRows = array_values(array_filter(
        $gate1Rows,
        static fn (array $row): bool => ! $row['order']->isModelOnlyRoute(),
    ));
    $modelOnlyRows = array_values(array_filter(
        $gate1Rows,
        static fn (array $row): bool => $row['order']->isModelOnlyRoute(),
    ));
@endphp

<section class="flex-1 min-h-0 flex flex-col gap-3">
    @if (\App\Support\Modules::enabled('quality_gate2'))
        <div class="shrink-0 flex flex-wrap gap-2" role="group" aria-label="Filtrar liberación de modelo">
            @foreach ($chips as $chip)
                <button
                    type="button"
                    wire:key="g1-chip-{{ $chip['key'] }}"
                    wire:click="$set('gate1Filter', '{{ $chip['key'] }}')"
                    class="{{ Presets::get('chip.base') }} {{ $gate1Filter === $chip['key'] ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                >
                    <span>{{ $chip['label'] }}</span>
                    <span class="{{ Presets::get('chip.count') }}">{{ $chip['count'] }}</span>
                </button>
            @endforeach
        </div>
    @endif

    @if ($gate1Rows === [])
        <x-ui.empty
            icon="phase.model_release"
            title="Sin pedidos para revisión de modelo"
            hint="Los pedidos activos para revisión y liberación de modelo aparecerán aquí."
        />
    @else
        <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-2 gap-4">
            <section
                class="flex flex-col min-h-0 rounded-2xl border border-white/10 bg-white/2 p-3.5 gap-3"
                aria-label="Pedidos de fundición"
            >
                <div class="shrink-0 space-y-1 border-b border-white/10 pb-2.5">
                    <div class="flex items-center gap-2 min-w-0">
                        <h2 class="text-section font-semibold text-slate-50 truncate">Pedidos de fundición (PF)</h2>
                        <x-ui.badge variant="ember">{{ count($foundryRows) }}</x-ui.badge>
                    </div>
                    <p class="text-meta">Al liberar, el pedido avanza a Hoja de proceso en Ingeniería</p>
                </div>

                <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-3">
                    @forelse ($foundryRows as $row)
                        @include('livewire.quality.partials.gate1-model-card', ['row' => $row])
                    @empty
                        <x-ui.empty
                            icon="phase.model_release"
                            title="Sin pedidos de fundición en este filtro"
                            hint="Los pedidos PF listos para Calidad aparecerán en esta columna."
                        />
                    @endforelse
                </div>
            </section>

            <section
                class="flex flex-col min-h-0 rounded-2xl border border-white/10 bg-white/2 p-3.5 gap-3"
                aria-label="Pedidos de solo modelo"
            >
                <div class="shrink-0 space-y-1 border-b border-white/10 pb-2.5">
                    <div class="flex items-center gap-2 min-w-0">
                        <h2 class="text-section font-semibold text-slate-50 truncate">Pedidos de solo modelo (PM)</h2>
                        <x-ui.badge variant="info">{{ count($modelOnlyRows) }}</x-ui.badge>
                    </div>
                    <p class="text-meta">Ruta corta: al liberar, el pedido concluye en Calidad</p>
                </div>

                <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-3">
                    @forelse ($modelOnlyRows as $row)
                        @include('livewire.quality.partials.gate1-model-card', ['row' => $row])
                    @empty
                        <x-ui.empty
                            icon="phase.model_release"
                            title="Sin pedidos de solo modelo en este filtro"
                            hint="Los pedidos PM listos para Calidad aparecerán en esta columna."
                        />
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</section>
