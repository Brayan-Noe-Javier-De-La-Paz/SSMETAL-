@php
    use App\Support\Format;
@endphp

<x-ui.card title="Carga semanal programada" icon="nav.schedule" variant="raised" class="space-y-4">
    @if ($weeklyLoad === [])
        <x-ui.empty
            icon="kpi.unscheduled"
            title="Sin carga semanal programada"
            hint="Asigna fechas de programación en el backlog para visualizar los kilos por semana."
        />
    @else
        <div class="space-y-3">
            @foreach ($weeklyLoad as $row)
                <div wire:key="week-{{ $row['year'] }}-{{ $row['week'] }}" class="space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-body">
                        <span class="font-medium text-slate-100 num">{{ $row['label'] }}</span>
                        <div class="flex items-center gap-3 text-meta num">
                            <span>{{ Format::number($row['orders_count']) }} partidas</span>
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
        </div>
    @endif
</x-ui.card>

