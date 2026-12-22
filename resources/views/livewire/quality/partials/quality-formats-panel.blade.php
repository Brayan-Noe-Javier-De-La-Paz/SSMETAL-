@php
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $typeChips = [
        ['key' => 'all', 'label' => 'Todos'],
        ['key' => 'F-CCL-LDM', 'label' => 'F-CCL-LDM · Liberación de Molde'],
        ['key' => 'F-CCL-MTL', 'label' => 'F-CCL-MTL · Material Liberado'],
        ['key' => 'F-CCL-RRI', 'label' => 'F-CCL-RRI · Rechazo Interno'],
        ['key' => 'F-CCL-RDM', 'label' => 'F-CCL-RDM · Dimensional'],
    ];
@endphp

<section class="space-y-4">
    @if ($canInspect)
        <x-ui.card title="Generar nuevo formato oficial de Control de Calidad" icon="action.inspect" variant="solid" class="space-y-3">
            <div class="grid gap-3 lg:grid-cols-12 items-end">
                <div class="lg:col-span-5 min-w-0">
                    <label for="q-new-format-order" class="{{ Presets::get('field.label') }}">Pedido</label>
                    <select id="q-new-format-order" wire:model="newFormatOrderId" class="{{ Presets::cls('field.control') }}">
                        <option value="">Selecciona un pedido…</option>
                        @foreach ($orderOptions as $ord)
                            <option value="{{ $ord->id }}">
                                {{ $ord->codigo }} · {{ $ord->purchaseOrder?->client?->nombre ?? 'Sin cliente' }} · {{ $ord->product?->nombre ?? 'Sin producto' }}
                            </option>
                        @endforeach
                    </select>
                    @error('newFormatOrderId')
                        <p class="{{ Presets::get('field.error') }}" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="lg:col-span-7 flex flex-wrap gap-2">
                    <x-ui.btn size="sm" variant="primary" icon="action.inspect" wire:click="createFormatForSelectedOrder('F-CCL-LDM')">
                        + Liberación de molde
                    </x-ui.btn>
                    <x-ui.btn size="sm" variant="secondary" icon="state.approved" wire:click="createFormatForSelectedOrder('F-CCL-MTL')">
                        + Material liberado
                    </x-ui.btn>
                    <x-ui.btn size="sm" variant="secondary" icon="state.error" wire:click="createFormatForSelectedOrder('F-CCL-RRI')">
                        + Rechazo interno
                    </x-ui.btn>
                    <x-ui.btn size="sm" variant="secondary" wire:click="createFormatForSelectedOrder('F-CCL-RDM')">
                        + Verificación de Calidad
                    </x-ui.btn>
                </div>
            </div>
        </x-ui.card>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrar por tipo de formato">
            @foreach ($typeChips as $chip)
                <button
                    type="button"
                    wire:key="qfmt-chip-{{ $chip['key'] }}"
                    wire:click="$set('formatTypeFilter', '{{ $chip['key'] }}')"
                    class="{{ Presets::get('chip.base') }} {{ $formatTypeFilter === $chip['key'] ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                >
                    {{ $chip['label'] }}
                </button>
            @endforeach
        </div>
        <div class="flex items-center gap-2 text-meta tabular-nums">
            <span>{{ $qualityForms->count() }} {{ $qualityForms->count() === 1 ? 'formato' : 'formatos' }}</span>
            @if ($formatTypeFilter !== 'all')
                <button type="button" wire:click="$set('formatTypeFilter', 'all')" class="text-xs text-ember-400 hover:underline cursor-pointer">Limpiar filtro</button>
            @endif
        </div>
    </div>

    <div wire:loading.grid wire:target="formatTypeFilter" class="grid-cols-1 md:grid-cols-2 gap-3" aria-busy="true" role="status">
        <span class="sr-only">Filtrando formatos oficiales…</span>
        @for ($i = 0; $i < 4; $i++)
            <div class="glass-solid rounded-2xl border border-white/10 p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="space-y-1.5">
                        <div class="h-5 w-40 rounded-md ssmf-skeleton"></div>
                        <div class="h-3.5 w-52 rounded-md ssmf-skeleton"></div>
                    </div>
                    <div class="h-6 w-24 rounded-full ssmf-skeleton"></div>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-white/10">
                    <div class="h-3.5 w-24 rounded ssmf-skeleton"></div>
                    <div class="flex gap-2">
                        <div class="h-10 w-24 rounded-xl ssmf-skeleton"></div>
                        <div class="h-10 w-28 rounded-xl ssmf-skeleton"></div>
                    </div>
                </div>
            </div>
        @endfor
    </div>

    <div wire:loading.remove wire:target="formatTypeFilter">
    @if ($qualityForms->isEmpty())
        <x-ui.empty
            icon="action.inspect"
            title="Sin formatos registrados en este filtro"
            hint="Selecciona un pedido arriba para generar F-CCL-LDM, F-CCL-MTL, F-CCL-RRI o F-CCL-RDM, descargar su PDF oficial y subir el documento firmado."
        />
    @else
        <div class="grid gap-3 md:grid-cols-2">
            @foreach ($qualityForms as $vf)
                <x-ui.card wire:key="qfmt-{{ $vf->id }}" variant="solid" class="space-y-2.5 {{ $vf->isSigned() ? 'row-accent-ok' : 'row-accent-warn' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <x-ui.badge variant="ember">{{ $vf->tipo_formato }}</x-ui.badge>
                                <span class="text-sm font-mono font-bold text-slate-100">{{ $vf->folio }}</span>
                            </div>
                            <div class="text-meta truncate mt-1">
                                {{ $vf->order?->codigo ?? Format::EMPTY }} · {{ $vf->order?->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                            </div>
                            <div class="text-xs text-slate-200 truncate">{{ $vf->order?->product?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <x-ui.badge group="validation_form_status" :value="$vf->estatus" />
                            @if ($vf->fuera_de_tolerancia)
                                <x-ui.badge variant="warn">Cotas fuera</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    @if ($vf->fuera_de_tolerancia && filled($vf->datos_json['resumen_fuera'] ?? null))
                        <p class="text-xs text-warn">{{ $vf->datos_json['resumen_fuera'] }}</p>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
                        <span class="text-meta">Fecha: {{ $vf->fecha_inspeccion?->format('d/m/Y') ?? Format::EMPTY }}</span>
                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                href="{{ route('exports.pdf.validation-form', $vf) }}"
                                target="_blank"
                                rel="noopener"
                                class="{{ Presets::cls('btn.base') }} {{ Presets::get('btn.secondary') }} min-h-11 px-3 text-xs"
                            >
                                <x-ui.icon name="action.download" size="sm" />
                                <span>Descargar PDF</span>
                            </a>
                            @if ($canInspect)
                                <x-ui.btn
                                    :variant="$vf->isSigned() ? 'secondary' : 'primary'"
                                    wire:click="openValidationForm({{ $vf->pedido_id }}, '{{ $vf->tipo_formato }}', {{ $vf->orden_trabajo_id ?? 'null' }}, {{ $vf->id }})"
                                    class="min-h-11 px-3.5 text-xs"
                                >
                                    {{ $vf->isSigned() ? 'Ver / editar' : 'Subir firmado' }}
                                </x-ui.btn>
                            @endif
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
    </div>
</section>

