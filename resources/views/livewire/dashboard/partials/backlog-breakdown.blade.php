@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $materials = $breakdown['top_materials'];
    $clients = $breakdown['top_clients'];
@endphp

<x-ui.card title="Concentración de carga pendiente" icon="field.material" variant="raised" class="space-y-4" x-data="{ tab: 'materials' }">
    <div class="flex flex-wrap items-center gap-2 no-print" role="tablist" aria-label="Vista de concentración">
        <button
            type="button"
            role="tab"
            :aria-selected="tab === 'materials'"
            x-on:click="tab = 'materials'"
            class="{{ Presets::get('chip.base') }}"
            :class="tab === 'materials' ? '{{ Presets::get('chip.active') }}' : '{{ Presets::get('chip.inactive') }}'"
        >
            Por aleación / material
        </button>
        <button
            type="button"
            role="tab"
            :aria-selected="tab === 'clients'"
            x-on:click="tab = 'clients'"
            class="{{ Presets::get('chip.base') }}"
            :class="tab === 'clients' ? '{{ Presets::get('chip.active') }}' : '{{ Presets::get('chip.inactive') }}'"
        >
            Por cliente
        </button>
    </div>

    <div x-show="tab === 'materials'" class="space-y-3">
        @if ($materials === [])
            <x-ui.empty
                icon="field.material"
                title="Sin saldo pendiente por aleación"
                hint="Cuando existan pedidos de fundición pendientes aparecerán aquí los materiales de mayor peso."
            />
        @else
            @foreach ($materials as $row)
                <div wire:key="mat-{{ $row['id'] }}" class="space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-body">
                        <span class="font-medium text-slate-100 truncate min-w-0" title="{{ $row['nombre'] }}">{{ $row['nombre'] }}</span>
                        <div class="flex items-center gap-3 text-meta num shrink-0">
                            <span>{{ Format::number($row['orders_count']) }} ped.</span>
                            <span class="font-semibold text-slate-100">{{ Format::kg($row['kg'], 0) }}</span>
                        </div>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-white/10 overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $row['percent'] }}">
                        <div
                            class="h-full rounded-full bg-linear-to-r from-ember-500 to-fire-500"
                            @style(["width: {$row['percent']}%"])
                        ></div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    <div x-show="tab === 'clients'" x-cloak class="space-y-3">
        @if ($clients === [])
            <x-ui.empty
                icon="field.client"
                title="Sin saldo pendiente por cliente"
                hint="Aquí se mostrarán los clientes con mayor volumen pendiente por fundir."
            />
        @else
            @foreach ($clients as $row)
                <div wire:key="cli-{{ $row['id'] }}" class="space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-body">
                        <span class="font-medium text-slate-100 truncate min-w-0" title="{{ $row['nombre'] }}">{{ $row['nombre'] }}</span>
                        <div class="flex items-center gap-3 text-meta num shrink-0">
                            <span>{{ Format::number($row['orders_count']) }} ped.</span>
                            <span class="font-semibold text-slate-100">{{ Format::kg($row['kg'], 0) }}</span>
                        </div>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-white/10 overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $row['percent'] }}">
                        <div
                            class="h-full rounded-full bg-linear-to-r from-ember-500 to-fire-500"
                            @style(["width: {$row['percent']}%"])
                        ></div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</x-ui.card>

