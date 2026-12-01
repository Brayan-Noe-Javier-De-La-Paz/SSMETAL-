@php
    use App\Support\Format;
@endphp

<section class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-h2 flex items-center gap-2">
            <x-ui.icon name="view.furnaces" size="md" class="text-ember-400" />
            <span>Hornos en vivo</span>
        </h2>
        <span class="text-meta num">{{ count($furnaces) }} registrados</span>
    </div>

    @if ($furnaces === [])
        <x-ui.empty
            icon="nav.furnaces"
            title="Sin hornos registrados"
            hint="Registra hornos en el catálogo para monitorear capacidad y temperatura."
        />
    @else
        <div class="grid gap-5 grid-cols-[repeat(auto-fit,minmax(min(100%,17rem),1fr))]">
            @foreach ($furnaces as $furnace)
                <x-ui.card wire:key="furnace-{{ $furnace['id'] }}" variant="raised" class="space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-h3 truncate" title="{{ $furnace['nombre'] }}">{{ $furnace['nombre'] }}</h3>
                            <p class="text-meta num">Capacidad {{ Format::kg($furnace['capacidad_kg'], 0) }}</p>
                        </div>
                        <x-ui.badge group="furnace_status" :value="$furnace['estado']" />
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-body">
                        <div class="rounded-lg bg-white/3 px-3 py-2.5 space-y-0.5 border border-white/5">
                            <div class="text-label">Temperatura</div>
                            <div class="num font-semibold text-slate-100">
                                {{ $furnace['temperatura_actual'] !== null ? Format::number($furnace['temperatura_actual']) . ' °C' : 'Sin lectura' }}
                            </div>
                        </div>
                        <div class="rounded-lg bg-white/3 px-3 py-2.5 space-y-0.5 border border-white/5">
                            <div class="text-label">Carga activa</div>
                            <div class="num font-semibold text-slate-100">
                                {{ $furnace['active_kg'] !== null ? Format::kg($furnace['active_kg'], 0) : Format::EMPTY }}
                            </div>
                        </div>
                    </div>

                    @if ($furnace['active_code'])
                        <div class="space-y-1.5 pt-1 border-t border-white/10">
                            <div class="flex items-center justify-between gap-2 text-meta">
                                <span class="num font-semibold text-ember-400">{{ $furnace['active_code'] }}</span>
                                <span class="num">{{ Format::percent($furnace['active_progress']) }}</span>
                            </div>
                            <p class="text-xs text-slate-300 truncate" title="{{ $furnace['active_product'] }}">
                                {{ $furnace['active_product'] ?? 'OT en curso' }}
                            </p>
                            <x-ui.progress :value="$furnace['utilization_pct']" :label="'Utilización ' . $furnace['nombre']" />
                        </div>
                    @else
                        <div class="pt-1 border-t border-white/10 text-meta">
                            Sin OT asignada actualmente
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    @endif
</section>

