@props(['steps' => []])
{{-- Ruta de checklist de proceso (13 etapas SSMETAL). Cada item: number, title, area, status
     (done|active|pending|skipped), owner?, date?, note?. --}}
@php
    $badges = ['done' => 'ok', 'active' => 'ember', 'pending' => 'neutral', 'skipped' => 'neutral'];
    $texts = ['done' => 'Completado', 'active' => 'En curso', 'pending' => 'Pendiente', 'skipped' => 'Omitido'];
@endphp
<ol {{ $attributes->twMerge(\App\Support\Ui\Presets::get('checklist.list')) }}>
    @foreach ($steps as $index => $step)
        @php
            $status = $step['status'] ?? 'pending';
            $num = $step['number'] ?? $index + 1;
            $variant = $badges[$status] ?? 'neutral';
        @endphp
        <li class="{{ \App\Support\Ui\Presets::cls('checklist.item', 'checklist.' . $status) }}">
            <span class="{{ \App\Support\Ui\Presets::get('checklist.step_num') }}">{{ $num }}</span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-body font-medium truncate">{{ $step['title'] }}</p>
                    <x-ui.badge :variant="$variant" :icon="$status === 'done' ? 'state.done' : null">
                        {{ $texts[$status] ?? 'Pendiente' }}
                    </x-ui.badge>
                </div>
                <p class="text-meta mt-0.5 truncate">
                    {{ $step['area'] ?? '' }}
                    @if (!empty($step['owner']))
                        · {{ $step['owner'] }}
                    @endif
                    @if (!empty($step['date']))
                        · <span data-numeric>{{ $step['date'] }}</span>
                    @endif
                </p>
                @if (!empty($step['note']))
                    <p class="text-meta mt-1 text-slate-300">{{ $step['note'] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>

