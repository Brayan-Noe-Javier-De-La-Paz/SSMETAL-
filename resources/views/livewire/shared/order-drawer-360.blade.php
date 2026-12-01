@php
    use App\Support\Format;
    use App\Support\Ui\Presets;

    $blocks = $stageSummary['blocks'] ?? [];
    $currentBlock = $stageSummary['current_block'] ?? null;
    $nextAction = $stageSummary['next_action'] ?? null;
    $manualBlock = $stageSummary['manual_block'] ?? null;
    $autoBlock = $stageSummary['auto_block'] ?? null;
@endphp

<div>
    @if ($open && $order)
        @php
            $commitment = $order->purchaseOrder?->fecha_compromiso;
            $isOverdue = $commitment && $commitment->lt(today()) && $order->cantidad_pendiente > 0;
            $isSoon = $commitment && $commitment->lte(today()->addDays(7)) && $order->cantidad_pendiente > 0;
            $commitmentVariant = $isOverdue ? 'bad' : ($isSoon ? 'warn' : 'info');
            $commitmentText = $commitment
                ? ($isOverdue ? 'Vencido · ' : ($isSoon ? 'Por vencer · ' : 'Compromiso · ')) . Format::date($commitment)
                : 'Sin compromiso';
        @endphp

        <div
            class="fixed inset-0 z-50 flex justify-end bg-ink-950/75 backdrop-blur-xs"
            x-data
            x-on:keydown.escape.window="$wire.close()"
            wire:click.self="close"
            role="dialog"
            aria-modal="true"
            aria-labelledby="drawer360-title"
        >
            <aside
                class="glass-modal ml-auto flex h-dvh w-full sm:w-[38rem] lg:w-[45rem] max-w-full min-w-0 flex-col rounded-none sm:rounded-l-glass text-slate-100 animate-fade-up"
                wire:click.stop
            >
                {{-- Header fijo --}}
                <header class="shrink-0 border-b border-white/10 px-5 py-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-label text-ember-400">Ficha 360° del pedido</span>
                                <x-ui.badge variant="neutral">{{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }}</x-ui.badge>
                                <x-ui.badge :variant="$commitmentVariant" icon="field.date">{{ $commitmentText }}</x-ui.badge>
                            </div>
                            <h2 id="drawer360-title" class="text-h2 flex items-center gap-2 num">
                                <span class="truncate">{{ $order->codigo }}</span>
                            </h2>
                            <p class="text-meta truncate" title="{{ $order->purchaseOrder?->client?->nombre }} · {{ $order->product?->nombre }}">
                                <strong class="text-slate-200">{{ $order->purchaseOrder?->client?->nombre ?? Format::EMPTY }}</strong>
                                · {{ $order->product?->nombre ?? Format::EMPTY }}
                            </p>
                        </div>
                        <x-ui.btn size="icon" variant="ghost" icon="action.close" aria-label="Cerrar ficha 360°" wire:click="close" />
                    </div>

                    {{-- Chip / banner de bloqueo manual o automático --}}
                    @if ($manualBlock)
                        <div class="rounded-xl border border-bad/40 bg-bad/12 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0 text-xs">
                                <x-ui.icon name="action.block" size="sm" class="text-bad shrink-0" />
                                <div class="min-w-0">
                                    <span class="font-semibold text-bad">Pedido detenido:</span>
                                    <span class="text-slate-100">{{ $manualBlock }}</span>
                                    @if ($order->bloqueo_desde)
                                        <span class="text-meta num">({{ $stageSummary['time_label'] }})</span>
                                    @endif
                                </div>
                            </div>
                            @if ($canToggleBlock)
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <x-ui.btn size="sm" variant="ghost" wire:click="$toggle('showBlockForm')">Cambiar</x-ui.btn>
                                    <x-ui.btn size="sm" variant="secondary" icon="action.unblock" wire:click="releaseBlock">Liberar</x-ui.btn>
                                </div>
                            @endif
                        </div>
                    @elseif ($autoBlock)
                        <div class="rounded-xl border border-warn/40 bg-warn/10 px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <x-ui.icon name="state.warn" size="sm" class="text-warn shrink-0" />
                                <span class="text-slate-100"><strong class="text-warn">Atención:</strong> {{ $autoBlock }}</span>
                            </div>
                            @if ($canToggleBlock)
                                <button type="button" wire:click="$toggle('showBlockForm')" class="text-meta hover:text-ember-400 underline cursor-pointer">
                                    Marcar otro motivo
                                </button>
                            @endif
                        </div>
                    @elseif ($canToggleBlock)
                        <div class="flex justify-end">
                            <button
                                type="button"
                                wire:click="$toggle('showBlockForm')"
                                class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-warn cursor-pointer transition-colors"
                            >
                                <x-ui.icon name="action.block" size="sm" />
                                <span>{{ $showBlockForm ? 'Cerrar motivo de detención' : 'Marcar detención / bloqueo' }}</span>
                            </button>
                        </div>
                    @endif

                    @if ($showBlockForm && $canToggleBlock)
                        <div class="rounded-xl border border-white/15 bg-white/5 p-3 space-y-2.5 animate-fade-up">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($presetBlockReasons as $presetReason)
                                    <button
                                        type="button"
                                        wire:click="$set('blockReason', '{{ $presetReason }}')"
                                        class="rounded-lg border px-2.5 py-1 text-xs cursor-pointer transition {{ $blockReason === $presetReason ? 'border-ember-400 bg-ember-500/20 text-ember-400 font-semibold' : 'border-white/10 bg-white/5 text-slate-300 hover:border-white/25' }}"
                                    >
                                        {{ $presetReason }}
                                    </button>
                                @endforeach
                            </div>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input
                                    type="text"
                                    wire:model="blockReason"
                                    placeholder="O escribe el motivo por el cual está detenido…"
                                    class="{{ Presets::cls('field.control') }} text-sm flex-1"
                                >
                                <x-ui.btn size="sm" variant="danger" icon="action.block" wire:click="applyBlock">
                                    Guardar detención
                                </x-ui.btn>
                            </div>
                            @error('blockReason')
                                <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Mapa horizontal de 6 bloques siempre visible --}}
                    @include('livewire.shared.partials.drawer360-stage-map')

                    {{-- Barra de 4 pestañas con contadores --}}
                    <nav class="{{ Presets::get('tabs.list') }} w-full" role="tablist" aria-label="Secciones de la ficha 360">
                        @php
                            $tabs = [
                                'resumen' => ['label' => 'Resumen y ruta', 'icon' => 'misc.rules', 'count' => null],
                                'planos' => ['label' => 'Planos y Modelo', 'icon' => 'nav.engineering', 'count' => $counts['planos']],
                                'ots' => ['label' => 'Fusiones / OTs', 'icon' => 'nav.furnaces', 'count' => $counts['ots']],
                                'calidad' => ['label' => 'Calidad', 'icon' => 'nav.quality', 'count' => $counts['calidad']],
                            ];
                        @endphp
                        @foreach ($tabs as $key => $t)
                            <button
                                type="button"
                                role="tab"
                                wire:key="d360-tab-{{ $key }}"
                                aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"
                                wire:click="selectTab('{{ $key }}')"
                                class="{{ Presets::get('tabs.tab') }} min-h-9 px-3 text-xs sm:text-sm {{ $activeTab === $key ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
                            >
                                <x-ui.icon :name="$t['icon']" size="sm" />
                                <span>{{ $t['label'] }}</span>
                                @if ($t['count'] !== null)
                                    <span class="{{ Presets::get('chip.count') }}">{{ $t['count'] }}</span>
                                @endif
                            </button>
                        @endforeach
                    </nav>
                </header>

                {{-- Cuerpo scrolleable con skeleton en carga diferida --}}
                <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4 space-y-4">
                    <div wire:loading wire:target="selectTab" class="w-full space-y-3 animate-pulse">
                        <div class="h-20 rounded-xl bg-white/8"></div>
                        <div class="h-28 rounded-xl bg-white/6"></div>
                    </div>

                    <div wire:loading.remove wire:target="selectTab">
                        @if ($activeTab === 'resumen')
                            @include('livewire.shared.partials.drawer360-tab-summary')
                        @elseif ($activeTab === 'planos')
                            @include('livewire.shared.partials.drawer360-tab-plans')
                        @elseif ($activeTab === 'ots')
                            @include('livewire.shared.partials.drawer360-tab-ots')
                        @else
                            @include('livewire.shared.partials.drawer360-tab-quality')
                        @endif
                    </div>
                </div>

                {{-- Footer fijo con 1 protagonista y explicación obligatoria si está deshabilitado --}}
                <footer class="shrink-0 border-t border-white/10 px-5 py-3.5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.checklist', $order)">
                            PDF Checklist
                        </x-ui.btn>
                        @if ($canManage)
                            <x-ui.btn size="sm" variant="ghost" icon="action.edit" :href="route('orders.edit', $order)">
                                Editar pedido
                            </x-ui.btn>
                        @endif
                    </div>

                    @if ($nextAction)
                        <div class="flex flex-col items-stretch sm:items-end gap-1 min-w-0">
                            <x-ui.btn
                                variant="primary"
                                icon="action.arrow_right"
                                wire:click="executeNextAction"
                                :disabled="! $nextAction['can_execute']"
                            >
                                {{ $nextAction['label'] }}
                            </x-ui.btn>
                            @if (! $nextAction['can_execute'] && $nextAction['disabled_reason'])
                                <p class="text-xs text-warn sm:text-right leading-snug">
                                    {{ $nextAction['disabled_reason'] }}
                                </p>
                            @endif
                        </div>
                    @endif
                </footer>
            </aside>
        </div>
    @endif
</div>

