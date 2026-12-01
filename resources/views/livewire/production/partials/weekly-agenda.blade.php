@php
    use App\Support\Format;
@endphp

<section class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-h2 flex items-center gap-2">
            <x-ui.icon name="nav.schedule" size="md" class="text-ember-400" />
            <span>Agenda semanal</span>
        </h2>
        <span class="text-meta">Haz clic en un bloque Verde para cargarlo en el armador</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6 gap-4">
        @foreach ($days as $day)
            <x-ui.card wire:key="agenda-day-{{ $day['date'] }}" :variant="$day['is_today'] ? 'accent' : 'raised'" class="space-y-3 flex flex-col">
                <div class="flex items-start justify-between gap-2 pb-2 border-b border-white/10">
                    <div>
                        <div class="text-h3 {{ $day['is_today'] ? 'text-ember-400' : '' }}">{{ $day['day_name'] }}</div>
                        <div class="text-meta num">{{ $day['day_label'] }}</div>
                    </div>
                    <span class="text-meta num font-semibold">{{ Format::kg($day['total_kg'], 0) }}</span>
                </div>

                <div class="space-y-2.5 flex-1">
                    {{-- Fusiones programadas (Naranja / Roja) --}}
                    @foreach ($day['melts'] as $melt)
                        @php
                            $slotBorder =
                                $melt->franja === 'roja'
                                    ? 'border-bad/35 bg-bad/10'
                                    : 'border-ember-500/35 bg-ember-500/10';
                        @endphp
                        <div wire:key="agenda-melt-{{ $melt->id }}"
                            class="rounded-xl border p-3 space-y-2 {{ $slotBorder }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-body font-semibold text-slate-50 num truncate">{{ $melt->codigo }}
                                    </div>
                                    <div class="text-meta num">{{ $melt->hora_inicio }} – {{ $melt->hora_fin }}</div>
                                </div>
                                <x-ui.badge group="melt_slot" :value="$melt->franja" />
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-1.5 text-meta">
                                <span
                                    class="truncate text-slate-200">{{ $melt->material?->nombre ?? Format::EMPTY }}</span>
                                <x-ui.badge group="melt_status" :value="$melt->estado" />
                            </div>

                            <div class="text-xs text-slate-300 space-y-0.5">
                                <div class="truncate" title="{{ $melt->furnaces->pluck('nombre')->implode(' + ') }}">
                                    {{ $melt->furnaces->pluck('nombre')->implode(' + ') }}
                                </div>
                                <div class="num font-semibold text-slate-100">
                                    {{ Format::kg($melt->peso_asignado_kg, 0) }} /
                                    {{ Format::kg($melt->capacidad_total_kg, 0) }}
                                </div>
                                <div class="text-meta num">
                                    {{ $melt->items->count() }} partida(s)
                                </div>
                            </div>

                            @if ($melt->alerta_subcarga || $melt->motivo_excepcion)
                                <div class="text-xs text-warn flex items-center gap-1">
                                    <x-ui.icon name="action.confirm_override" size="sm" />
                                    <span class="truncate" title="{{ $melt->motivo_excepcion }}">Excepción
                                        autorizada</span>
                                </div>
                            @endif

                            @if ($canOperate && in_array($melt->estado, ['programada', 'en_proceso'], true))
                                <div class="flex flex-wrap gap-1.5 pt-1 border-t border-white/10">
                                    @if ($melt->estado === 'programada')
                                        <x-ui.btn size="sm" variant="ghost"
                                            wire:click="changeMeltStatus({{ $melt->id }}, 'en_proceso')">
                                            Iniciar
                                        </x-ui.btn>
                                    @elseif ($melt->estado === 'en_proceso')
                                        <x-ui.btn size="sm" variant="ghost"
                                            wire:click="changeMeltStatus({{ $melt->id }}, 'completada')">
                                            Completar
                                        </x-ui.btn>
                                    @endif
                                    <x-ui.btn size="sm" variant="danger"
                                        wire:click="changeMeltStatus({{ $melt->id }}, 'cancelada')">
                                        Cancelar
                                    </x-ui.btn>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    {{-- Franjas Verdes libres --}}
                    @if ($day['free_slots'] !== [])
                        <div class="space-y-1.5 pt-1">
                            @foreach ($day['free_slots'] as $freeSlot)
                                @if ($canOperate)
                                    <button wire:key="free-{{ $day['date'] }}-{{ $freeSlot['start'] }}"
                                        type="button"
                                        wire:click="selectFreeSlot('{{ $day['date'] }}', '{{ $freeSlot['start'] }}', '{{ $freeSlot['end'] }}')"
                                        class="w-full flex items-center justify-between gap-2 rounded-lg border px-2.5 py-2 text-xs badge-ok hover:brightness-110 transition cursor-pointer">
                                        <span class="num">{{ $freeSlot['label'] }}</span>
                                        <span>Libre</span>
                                    </button>
                                @else
                                    <div wire:key="free-{{ $day['date'] }}-{{ $freeSlot['start'] }}"
                                        class="w-full flex items-center justify-between gap-2 rounded-lg border px-2.5 py-2 text-xs badge-ok">
                                        <span class="num">{{ $freeSlot['label'] }}</span>
                                        <span>Libre</span>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.card>
        @endforeach
    </div>
</section>
