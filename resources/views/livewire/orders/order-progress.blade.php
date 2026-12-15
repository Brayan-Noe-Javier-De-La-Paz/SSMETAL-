@php
    use App\Support\Format;
    use App\Support\Modules;
    use App\Support\Ui\Presets;

    $blocks = $stageSummary['blocks'] ?? [];
    $currentBlock = $stageSummary['current_block'] ?? null;
    $nextAction = $stageSummary['next_action'] ?? null;
    $manualBlock = $stageSummary['manual_block'] ?? null;
    $autoBlock = $stageSummary['auto_block'] ?? null;
    $doneSteps = $steps->whereIn('estado', ['completado', 'omitido'])->count();
    $progressPct = (int) round(($doneSteps / 13) * 100);

    $commitment = $order->purchaseOrder?->fecha_compromiso;
    $isOverdue = $commitment && $commitment->lt(today()) && $order->cantidad_pendiente > 0;
    $isSoon = $commitment && $commitment->lte(today()->addDays(7)) && $order->cantidad_pendiente > 0;
    $commitmentVariant = $isOverdue ? 'bad' : ($isSoon ? 'warn' : 'info');
    $commitmentText = $commitment
        ? ($isOverdue ? 'Vencido · ' : ($isSoon ? 'Por vencer · ' : 'Compromiso · ')) . Format::date($commitment)
        : 'Sin compromiso';

    $tabs = array_filter([
        'progreso' => ['label' => 'Progreso y etapas', 'icon' => 'misc.rules', 'count' => null],
        'planos' => ['label' => 'Planos y Modelo', 'icon' => 'nav.engineering', 'count' => $counts['planos']],
        'ots' => Modules::anyEnabled(['production_ots', 'melting_planner'])
            ? ['label' => 'Fusiones / OTs', 'icon' => 'nav.furnaces', 'count' => $counts['ots']]
            : null,
        'calidad' => ['label' => 'Calidad', 'icon' => 'nav.quality', 'count' => $counts['calidad']],
    ]);
@endphp

<x-ui.page>
    <x-ui.page-header
        eyebrow="Progreso del pedido"
        :title="$order->codigo"
        :subtitle="($order->purchaseOrder?->client?->nombre ?? Format::EMPTY) . ' · ' . ($order->product?->nombre ?? Format::EMPTY)"
        icon="view.order_progress"
    >
        <x-ui.btn variant="ghost" icon="action.back" :href="route('orders.progress.index')">
            Todos los pedidos
        </x-ui.btn>
        <x-ui.btn variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.checklist', $order)">
            PDF Checklist
        </x-ui.btn>
        <x-ui.btn variant="secondary" icon="action.download_pdf" :href="route('exports.pdf.dossier', $order)" target="_blank">
            Expediente PDF
        </x-ui.btn>
        @if ($canManage)
            <x-ui.btn variant="secondary" icon="action.edit" :href="route('orders.edit', $order)">
                Edición completa
            </x-ui.btn>
        @endif
    </x-ui.page-header>

    {{-- Cabecera de estado, bloqueos, mapa de 6 bloques y acción siguiente --}}
    <x-ui.card variant="raised" class="space-y-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <x-ui.badge variant="neutral">{{ $order->purchaseOrder?->company?->codigo ?? Format::EMPTY }}</x-ui.badge>
                <x-ui.badge group="order_type" :value="$order->tipo_pedido" />
                @if ($order->isModelOnlyRoute())
                    <x-ui.badge variant="info">Ruta: Solo modelo</x-ui.badge>
                @endif
                <x-ui.badge :variant="$commitmentVariant" icon="field.date">{{ $commitmentText }}</x-ui.badge>
                <x-ui.badge :variant="$order->modelo_recibido ? 'ok' : 'bad'">
                    {{ $order->modelo_recibido ? 'Modelo listo' : 'Modelo faltante' }}
                </x-ui.badge>
            </div>

            <div class="flex items-center gap-3 min-w-48">
                <div class="flex-1 space-y-1">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-meta">Avance global</span>
                        <strong class="text-slate-100 num">{{ $doneSteps }} / 13 etapas ({{ $progressPct }}%)</strong>
                    </div>
                    <x-ui.progress :value="$progressPct" :label="'Avance global de ' . $order->codigo" />
                </div>
            </div>
        </div>

        {{-- Banner de bloqueo manual o automático --}}
        @if ($manualBlock)
            <div class="rounded-xl border border-bad/40 bg-bad/12 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0 text-sm">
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
                    <div class="flex items-center gap-2 shrink-0">
                        <x-ui.btn size="sm" variant="ghost" wire:click="$toggle('showBlockForm')">Cambiar motivo</x-ui.btn>
                        <x-ui.btn size="sm" variant="secondary" icon="action.unblock" wire:click="releaseBlock" wire:loading.attr="disabled" wire:target="releaseBlock">
                            Liberar bloqueo
                        </x-ui.btn>
                    </div>
                @endif
            </div>
        @elseif ($autoBlock)
            <div class="rounded-xl border border-warn/40 bg-warn/10 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-sm">
                <div class="flex items-center gap-2 min-w-0">
                    <x-ui.icon name="state.warn" size="sm" class="text-warn shrink-0" />
                    <span class="text-slate-100"><strong class="text-warn">Atención:</strong> {{ $autoBlock }}</span>
                </div>
                @if ($canToggleBlock)
                    <button type="button" wire:click="$toggle('showBlockForm')" class="text-xs text-slate-300 hover:text-ember-400 underline cursor-pointer">
                        Marcar detención manual
                    </button>
                @endif
            </div>
        @elseif ($canToggleBlock)
            <div class="flex justify-end">
                <button
                    type="button"
                    wire:click="$toggle('showBlockForm')"
                    class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-warn cursor-pointer transition-colors min-h-9 px-2"
                >
                    <x-ui.icon name="action.block" size="sm" />
                    <span>{{ $showBlockForm ? 'Cerrar motivo de detención' : 'Marcar detención / bloqueo' }}</span>
                </button>
            </div>
        @endif

        @if ($showBlockForm && $canToggleBlock)
            <div class="rounded-xl border border-white/15 bg-white/5 p-3.5 space-y-3 animate-fade-up">
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($presetBlockReasons as $presetReason)
                        <button
                            type="button"
                            wire:click="$set('blockReason', '{{ $presetReason }}')"
                            class="rounded-lg border px-2.5 py-1.5 text-xs cursor-pointer transition min-h-9 {{ $blockReason === $presetReason ? 'border-ember-400 bg-ember-500/20 text-ember-400 font-semibold' : 'border-white/10 bg-white/5 text-slate-300 hover:border-white/25' }}"
                        >
                            {{ $presetReason }}
                        </button>
                    @endforeach
                </div>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input
                        type="text"
                        wire:model="blockReason"
                        placeholder="Escribe el motivo por el cual está detenido…"
                        class="{{ Presets::cls('field.control') }} flex-1"
                    >
                    <x-ui.btn size="md" variant="danger" icon="action.block" wire:click="applyBlock" wire:loading.attr="disabled" wire:target="applyBlock">
                        Guardar detención
                    </x-ui.btn>
                </div>
                @error('blockReason')
                    <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- Mapa interactivo de 6 bloques a ancho completo --}}
        @include('livewire.orders.partials.progress-stage-map')

        {{-- Siguiente paso recomendado --}}
        @if ($nextAction)
            <div class="rounded-xl border border-white/10 bg-white/4 px-4 py-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0 space-y-0.5">
                    <div class="text-section text-ember-400">Siguiente paso recomendado</div>
                    @if ($currentBlock)
                        <p class="text-sm text-slate-200">
                            Bloque actual: <strong class="text-ember-400">{{ $currentBlock['number'] }}. {{ $currentBlock['label'] }}</strong>
                            · Responsable: <strong>{{ $currentBlock['owner_label'] }}</strong>
                        </p>
                    @else
                        <p class="text-sm text-ok font-medium">Todas las etapas del pedido están cerradas.</p>
                    @endif
                    @if (! $nextAction['can_execute'] && $nextAction['disabled_reason'])
                        <p class="text-xs text-warn">{{ $nextAction['disabled_reason'] }}</p>
                    @endif
                </div>

                <x-ui.btn
                    variant="primary"
                    icon="action.arrow_right"
                    wire:click="executeNextAction"
                    wire:loading.attr="disabled"
                    wire:target="executeNextAction"
                    :disabled="! $nextAction['can_execute']"
                    class="shrink-0"
                >
                    {{ $nextAction['label'] }}
                </x-ui.btn>
            </div>
        @endif
    </x-ui.card>

    {{-- Navegación por pestañas --}}
    <nav class="{{ Presets::get('tabs.list') }} w-full" role="tablist" aria-label="Secciones de progreso del pedido">
        @foreach ($tabs as $key => $t)
            <button
                type="button"
                role="tab"
                wire:key="op-tab-{{ $key }}"
                aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"
                wire:click="selectTab('{{ $key }}')"
                class="{{ Presets::get('tabs.tab') }} min-h-11 px-3.5 text-xs sm:text-sm {{ $activeTab === $key ? Presets::get('tabs.active') : Presets::get('tabs.inactive') }}"
            >
                <x-ui.icon :name="$t['icon']" size="sm" />
                <span>{{ $t['label'] }}</span>
                @if ($t['count'] !== null)
                    <span class="{{ Presets::get('chip.count') }}">{{ $t['count'] }}</span>
                @endif
            </button>
        @endforeach
    </nav>

    {{-- Skeleton al cambiar de pestaña --}}
    <div wire:loading wire:target="selectTab" class="w-full space-y-4 animate-pulse">
        <div class="h-32 rounded-glass bg-white/8"></div>
        <div class="h-48 rounded-glass bg-white/6"></div>
    </div>

    <div wire:loading.remove wire:target="selectTab" class="min-w-0">
        @if ($activeTab === 'progreso')
            @include('livewire.orders.partials.progress-tab-main')
        @elseif ($activeTab === 'planos')
            @include('livewire.orders.partials.progress-tab-plans')
        @elseif ($activeTab === 'ots')
            @include('livewire.orders.partials.progress-tab-ots')
        @else
            @include('livewire.orders.partials.progress-tab-quality')
        @endif
    </div>
</x-ui.page>

