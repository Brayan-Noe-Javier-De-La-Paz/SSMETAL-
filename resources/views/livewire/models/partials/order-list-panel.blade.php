@php
    use App\Support\Format;

    $activeId = $selectedRow['order']->id ?? null;
@endphp

<x-ui.card title="Órdenes de trabajo ({{ count($rows) }})" icon="nav.orders" variant="solid" class="space-y-3">
    @if ($rows === [])
        <x-ui.empty
            icon="nav.models_flow"
            title="Sin órdenes con este filtro"
            hint="Cambia el filtro de etapa o busca por folio, OC Interna o cliente."
        />
    @else
        <div class="space-y-2 max-h-[70dvh] overflow-y-auto pr-1">
            @foreach ($rows as $row)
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
                                <x-ui.badge variant="neutral">{{ $ord->purchaseOrder?->company?->codigo ?? Format::EMPTY }}</x-ui.badge>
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
</x-ui.card>

