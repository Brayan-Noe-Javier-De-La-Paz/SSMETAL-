@php
    use App\Support\Ui\Presets;

    $chips = [
        [
            'key' => 'pending',
            'label' => 'Por validar',
            'title' => 'Pedidos listos para 1ª validación de Ingeniería',
            'count' => $counts['pending'],
        ],
        [
            'key' => 'waiting_model',
            'label' => 'Esperando modelo',
            'title' => 'Pedidos aún en etapa previa: acreditación, fabricación o corrección del modelo',
            'count' => $counts['waiting_model'],
        ],
        [
            'key' => 'all',
            'label' => 'Todos',
            'title' => 'Mostrar todos los pedidos',
            'count' => $counts['all'],
        ],
        [
            'key' => 'validated',
            'label' => 'Enviados a Calidad',
            'title' => 'Pedidos ya aprobados por Ingeniería y enviados a Control de calidad',
            'count' => $counts['validated'],
            'done' => true,
        ],
    ];
@endphp

<div wire:poll.visible.15s class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Validación de Ingeniería"
            eyebrow="02 · Modelos, Calidad e Ingeniería"
            icon="view.engineering_validation"
            subtitle="Ingeniería realiza aquí la 1ª validación técnica del modelo: aprueba y envía a Control de calidad, o rechaza generando un CAR / SCAR"
            :help-steps="[
                '1. Flujo de modelos acredita la foto física o termina la fabricación del modelo y lo envía aquí.',
                '2. Ingeniería adjunta plano/dibujo si falta, llena y sube firmado el formato F-ING-RDM y abre el dictamen.',
                '3. Al aprobar, genera y sube el Acta de liberación firmada para turnar a Control de calidad; si rechaza, levanta un CAR/SCAR que al corregirse repite el ciclo desde Ingeniería.',
            ]"
        >
            <div class="flex flex-wrap items-center justify-end gap-2" role="group" aria-label="Filtrar validación de ingeniería">
                @foreach ($chips as $chip)
                    @php $isDoneChip = ! empty($chip['done']); @endphp
                    <button
                        type="button"
                        wire:key="engval-chip-{{ $chip['key'] }}"
                        wire:click="setFilter('{{ $chip['key'] }}')"
                        title="{{ $chip['title'] }}"
                        class="{{ Presets::get('chip.base') }} gap-1.5 {{ $filter === $chip['key'] ? ($isDoneChip ? 'border-ok/60 bg-ok/18 text-ok' : Presets::get('chip.active')) : ($isDoneChip && $chip['count'] > 0 ? 'border-ok/30 bg-ok/8 text-ok hover:bg-ok/15' : Presets::get('chip.inactive')) }}"
                    >
                        @if ($isDoneChip)
                            <x-ui.icon name="state.approved" size="sm" />
                        @endif
                        <span>{{ $chip['label'] }}</span>
                        <span class="{{ Presets::get('chip.count') }}">{{ $chip['count'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="w-full sm:w-64">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Buscar folio, OCI, cliente o pieza…"
                    aria-label="Buscar pedido, OC Interna, producto o cliente"
                    class="{{ Presets::cls('field.control') }} py-2 text-xs"
                />
            </div>
        </x-ui.page-header>

        @if ($errors->any())
            <div class="shrink-0">
                <x-ui.alert variant="bad" title="Revisa lo siguiente antes de validar" data-validation-alert>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            </div>
        @endif

        <div wire:loading.grid wire:target="setFilter,search,closeDimensionalForm" class="flex-1 min-h-0 grid-cols-1 lg:grid-cols-2 gap-4" aria-busy="true" role="status">
            <span class="sr-only">Cargando pedidos de validación…</span>
            @for ($col = 0; $col < 2; $col++)
                <section class="flex flex-col min-h-0 rounded-2xl border border-white/10 bg-white/2 p-3.5 gap-3">
                    <div class="shrink-0 space-y-2 border-b border-white/10 pb-2.5">
                        <div class="flex items-center gap-2">
                            <div class="h-5 w-48 rounded-md ssmf-skeleton"></div>
                            <div class="h-5 w-7 rounded-full ssmf-skeleton"></div>
                        </div>
                        <div class="h-3 w-72 max-w-full rounded-md ssmf-skeleton"></div>
                    </div>
                    <div class="glass-solid rounded-2xl border border-white/10 p-4 space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1.5 min-w-0">
                                <div class="h-5 w-36 rounded-md ssmf-skeleton"></div>
                                <div class="h-3 w-44 rounded-md ssmf-skeleton"></div>
                                <div class="h-3.5 w-52 rounded-md ssmf-skeleton"></div>
                            </div>
                            <div class="flex flex-col items-end gap-1.5 shrink-0">
                                <div class="h-6 w-32 rounded-full ssmf-skeleton"></div>
                                <div class="h-5 w-24 rounded-full ssmf-skeleton"></div>
                            </div>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="h-3 w-36 rounded-md ssmf-skeleton"></div>
                                <div class="h-9 w-36 rounded-xl ssmf-skeleton"></div>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-white/8 bg-ink-900/60 px-3 py-2.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="h-6 w-10 rounded-md ssmf-skeleton shrink-0"></div>
                                    <div class="h-3.5 w-44 rounded-md ssmf-skeleton"></div>
                                </div>
                                <div class="h-8 w-16 rounded-lg ssmf-skeleton shrink-0"></div>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-white/8 bg-ink-900/60 px-3 py-2.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="h-6 w-10 rounded-md ssmf-skeleton shrink-0"></div>
                                    <div class="h-3.5 w-52 rounded-md ssmf-skeleton"></div>
                                </div>
                                <div class="h-8 w-16 rounded-lg ssmf-skeleton shrink-0"></div>
                            </div>
                        </div>
                        <div class="h-20 w-full rounded-xl ssmf-skeleton"></div>
                    </div>
                </section>
            @endfor
        </div>

        <div wire:loading.flex wire:target="openDimensionalForm" class="flex-1 min-h-0 flex-col gap-3" aria-busy="true" role="status">
            <x-ui.skeleton variant="dimensional-form" />
        </div>

        <div wire:loading.remove wire:target="setFilter,search,openDimensionalForm,closeDimensionalForm" class="flex-1 min-h-0 flex flex-col">
            @if ($dimensionalOrderId)
                <livewire:shared.dimensional-report-modal
                    :order-id="$dimensionalOrderId"
                    form-type="F-ING-RDM"
                    :focus-section="$dimensionalFocus"
                    :key="'dim-ing-' . $dimensionalOrderId . '-' . $dimensionalFocus"
                />
            @elseif ($rows === [])
                <x-ui.empty
                    icon="view.engineering_validation"
                    title="Sin pedidos en este filtro de Validación de Ingeniería"
                    hint="Cuando Flujo de modelos acredite o fabrique un modelo, aparecerá en «Por validar» para realizar la 1ª validación de Ingeniería."
                />
            @else
                <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <section
                        class="flex flex-col min-h-0 rounded-2xl border border-white/10 bg-white/2 p-3.5 gap-3"
                        aria-label="Pedidos de fundición"
                    >
                        <div class="shrink-0 space-y-1 border-b border-white/10 pb-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <h2 class="text-section font-semibold text-slate-50 truncate">Pedidos de fundición (PF)</h2>
                                    <x-ui.badge variant="ember">{{ count($foundryRows) }}</x-ui.badge>
                                </div>
                            </div>
                            <p class="text-meta">Acepta Plano de pieza y/o Dibujo de modelo (al menos 1 obligatorio para validar)</p>
                        </div>

                        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-3">
                            @forelse ($foundryRows as $row)
                                @include('livewire.engineering.partials.model-validation-card', ['row' => $row])
                            @empty
                                <x-ui.empty
                                    icon="view.engineering_validation"
                                    title="Sin pedidos de fundición en este filtro"
                                    hint="Los pedidos PF en esta etapa aparecerán en esta columna."
                                />
                            @endforelse
                        </div>
                    </section>

                    <section
                        class="flex flex-col min-h-0 rounded-2xl border border-white/10 bg-white/2 p-3.5 gap-3"
                        aria-label="Pedidos de solo modelo"
                    >
                        <div class="shrink-0 space-y-1 border-b border-white/10 pb-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <h2 class="text-section font-semibold text-slate-50 truncate">Pedidos de solo modelo (PM)</h2>
                                    <x-ui.badge variant="info">{{ count($modelOnlyRows) }}</x-ui.badge>
                                </div>
                            </div>
                            <p class="text-meta">Requiere Dibujo de modelo (1 archivo obligatorio para validar)</p>
                        </div>

                        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-3">
                            @forelse ($modelOnlyRows as $row)
                                @include('livewire.engineering.partials.model-validation-card', ['row' => $row])
                            @empty
                                <x-ui.empty
                                    icon="view.engineering_validation"
                                    title="Sin pedidos de solo modelo en este filtro"
                                    hint="Los pedidos PM en esta etapa aparecerán en esta columna."
                                />
                            @endforelse
                        </div>
                    </section>
                </div>
            @endif
        </div>
    </x-ui.page>

    <x-ui.drawer-skeleton wire:loading.flex wire:target="openChecklist" label="Cargando checklist de 13 etapas…" />

    @if ($checklistOrderId)
        <livewire:production.order-checklist-drawer :order-id="$checklistOrderId" :key="'chk-engval-' . $checklistOrderId" />
    @endif
</div>

