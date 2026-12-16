@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $activeId = $selectedRow['order']->id ?? null;

    $groupedByCompany = [];
    /** @var iterable<int, \App\Models\Company> $companiesCollection */
    $companiesCollection = $companyList ?? [];
    foreach ($companiesCollection as $comp) {
        $groupedByCompany[(string) $comp->id] = [
            'code' => $comp->codigo,
            'name' => $comp->nombre,
            'rows' => [],
        ];
    }

    foreach ($rows as $row) {
        $comp = $row['order']->purchaseOrder?->company;
        $key = $comp ? (string) $comp->id : 'sin_empresa';
        if (! isset($groupedByCompany[$key])) {
            $groupedByCompany[$key] = [
                'code' => $comp?->codigo ?? '—',
                'name' => $comp?->nombre ?? 'Sin empresa',
                'rows' => [],
            ];
        }
        $groupedByCompany[$key]['rows'][] = $row;
    }
@endphp

<div class="flex-1 min-h-0 flex flex-col gap-3">
    @foreach ($groupedByCompany as $companyKey => $group)
        <div
            wire:key="mwf-company-{{ $companyKey }}"
            class="flex-1 min-h-0 flex flex-col rounded-2xl border border-white/10 bg-ink-900/75 p-3.5 gap-2.5"
        >
            <div class="shrink-0 flex items-center justify-between gap-2 border-b border-white/10 pb-2">
                <div class="flex items-center gap-2 min-w-0">
                    <x-ui.badge variant="ember">{{ $group['code'] }}</x-ui.badge>
                    <span class="text-xs font-semibold text-slate-100 truncate">{{ $group['name'] }}</span>
                </div>
                <span class="text-meta num shrink-0">{{ count($group['rows']) }} {{ count($group['rows']) === 1 ? 'pedido' : 'pedidos' }}</span>
            </div>

            @if ($group['rows'] === [])
                <div class="flex-1 flex items-center justify-center py-4 text-center">
                    <span class="text-meta">Sin pedidos pendientes para {{ $group['code'] }} en este filtro.</span>
                </div>
            @else
                <div class="flex-1 min-h-0 overflow-y-auto space-y-2 pr-1">
                    @foreach ($group['rows'] as $row)
                        @php
                            $ord = $row['order'];
                            $ev = $row['eval'];
                            $isSelected = $activeId === $ord->id;
                            $poInt = $ord->purchaseOrder?->numero_interno ?: Format::EMPTY;
                        @endphp
                        <button
                            type="button"
                            wire:key="mwf-row-{{ $ord->id }}"
                            wire:click="selectOrder({{ $ord->id }})"
                            class="w-full text-left rounded-xl border p-3 transition cursor-pointer {{ $isSelected ? 'border-ember-500 bg-ember-500/15 shadow-glow' : 'border-white/10 bg-white/3 hover:bg-white/6' }}"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-sm font-bold text-slate-50 num">{{ $ord->codigo }}</span>
                                        <span class="text-meta num truncate">{{ $poInt }}</span>
                                    </div>
                                    <div class="text-xs font-medium text-slate-200 truncate mt-1">
                                        {{ $ord->product?->nombre ?? Format::EMPTY }}
                                    </div>
                                    <div class="text-meta truncate">
                                        {{ $ord->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                                    </div>
                                </div>
                                <x-ui.badge :variant="$ev['stage_badge']" class="shrink-0">
                                    {{ $ev['stage_label'] }}
                                </x-ui.badge>
                            </div>
                            <div class="mt-2 pt-1.5 border-t border-white/10 text-xs text-slate-300 flex items-center justify-between gap-2">
                                <span class="truncate">{{ $ev['missing_summary'] }}</span>
                                <x-ui.icon name="action.next" size="sm" class="text-slate-400 shrink-0" />
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</div>

