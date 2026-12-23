@php
    use App\Support\Format;
    use App\Support\Ui\Presets;
@endphp

<section class="space-y-4">
    <x-ui.skeleton variant="form" :count="4" wire:loading.block wire:target="openInspection" />

    @if ($inspectingWorkOrderId)
        <x-ui.card title="Registrar inspección final" icon="action.inspect" variant="accent" class="space-y-4">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div class="min-w-0 sm:col-span-2">
                    <label for="q-dictamen" class="{{ Presets::get('field.label') }}">Dictamen</label>
                    <select id="q-dictamen" wire:model.live="dictamen" class="{{ Presets::cls('field.control') }}">
                        <option value="aprobado">Aprobado</option>
                        <option value="rechazado">Rechazado</option>
                    </select>
                </div>
                <x-ui.field name="carbono" label="C (%)" wire:model.blur="carbono" placeholder="0.00" />
                <x-ui.field name="silicio" label="Si (%)" wire:model.blur="silicio" placeholder="0.00" />
                <x-ui.field name="manganeso" label="Mn (%)" wire:model.blur="manganeso" placeholder="0.00" />
                <x-ui.field name="fosforo" label="P (%)" wire:model.blur="fosforo" placeholder="0.00" />
                <x-ui.field name="azufre" label="S (%)" wire:model.blur="azufre" placeholder="0.00" />
            </div>

            <div class="flex flex-wrap gap-5">
                <label class="inline-flex items-center gap-2 text-sm text-slate-200 cursor-pointer min-h-11">
                    <input type="checkbox" wire:model="porosidad" class="h-4 w-4 rounded border-white/20 bg-ink-900">
                    <span>Presenta porosidad</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-200 cursor-pointer min-h-11">
                    <input type="checkbox" wire:model="releaseFinalOrder" class="h-4 w-4 rounded border-white/20 bg-ink-900">
                    <span>Liberar etapa 12 del pedido si resulta aprobado</span>
                </label>
            </div>

            <x-ui.field name="observaciones" label="Observaciones de inspección" type="textarea" wire:model.blur="observaciones" />

            <div class="flex flex-wrap justify-end gap-2">
                <x-ui.btn variant="ghost" wire:click="$set('inspectingWorkOrderId', null)">Cancelar</x-ui.btn>
                <x-ui.btn variant="primary" icon="action.save" wire:click="submitInspection" wire:loading.attr="disabled">
                    Guardar inspección
                </x-ui.btn>
            </div>
        </x-ui.card>
    @endif

    @if ($workOrders->isEmpty())
        <x-ui.empty
            icon="phase.final_inspection"
            title="Sin OTs terminadas por inspeccionar"
            hint="Las órdenes terminadas en piso o maquinados aparecerán aquí para su inspección final."
        />
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($workOrders as $wo)
                @php
                    $latest = $wo->inspections->sortByDesc('id')->first();
                    $gate2Step = $wo->order?->checklistSteps->firstWhere('numero', 12);
                    $mtlForm = $mtlByOrder[$wo->pedido_id] ?? null;
                @endphp
                <x-ui.card wire:key="gate2-wo-{{ $wo->id }}" variant="solid" class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-body font-bold text-slate-50 num">{{ $wo->codigo }}</div>
                            <div class="text-meta truncate">
                                {{ $wo->order?->codigo ?? Format::EMPTY }} · {{ $wo->order?->purchaseOrder?->client?->nombre ?? Format::EMPTY }}
                            </div>
                            <div class="text-sm text-slate-200 truncate">{{ $wo->order?->product?->nombre ?? Format::EMPTY }}</div>
                        </div>
                        @if ($latest)
                            <x-ui.badge group="verdict" :value="$latest->dictamen" />
                        @else
                            <x-ui.badge variant="warn">Pendiente</x-ui.badge>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-meta border-t border-white/10 pt-2">
                        <span class="num">Peso: <strong class="text-slate-100">{{ Format::kg($wo->peso_kg, 0) }}</strong></span>
                        <span>Etapa 12: <x-ui.badge group="checklist_status" :value="$gate2Step?->estado ?? 'pendiente'" /></span>
                    </div>

                    <div
                        x-data="{ hasMtlDraft: Boolean(localStorage.getItem('ssmf_draft_F-CCL-MTL_order_{{ $wo->pedido_id }}')) }"
                        x-on:validation-form-updated.window="hasMtlDraft = Boolean(localStorage.getItem('ssmf_draft_F-CCL-MTL_order_{{ $wo->pedido_id }}'))"
                        class="rounded-lg border {{ $mtlForm?->isSigned() ? 'border-ok/35 bg-ok/8' : 'border-ember-500/35 bg-ember-500/8' }} px-2.5 py-2 flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex items-center gap-1.5 text-xs">
                            <span class="font-semibold text-slate-200">Material liberado:</span>
                            @if ($mtlForm)
                                <x-ui.badge group="validation_form_status" :value="$mtlForm->estatus" />
                            @else
                                <span x-show="hasMtlDraft" x-cloak><x-ui.badge variant="warn">Borrador pendiente</x-ui.badge></span>
                                <span x-show="!hasMtlDraft"><x-ui.badge variant="neutral">Pendiente</x-ui.badge></span>
                            @endif
                        </div>
                        @if ($canInspect)
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($mtlForm && ! $mtlForm->isSigned())
                                    <x-ui.btn variant="secondary" icon="action.edit" wire:click="openValidationForm({{ $wo->pedido_id }}, 'F-CCL-MTL', {{ $wo->id }}, {{ $mtlForm->id }})" class="min-h-11 px-3 text-xs" title="Corregir partidas o datos del formato y regenerar el PDF">
                                        Editar formato
                                    </x-ui.btn>
                                    <x-ui.btn variant="primary" icon="action.upload_file" wire:click="openValidationForm({{ $wo->pedido_id }}, 'F-CCL-MTL', {{ $wo->id }}, {{ $mtlForm->id }})" class="min-h-11 px-3 text-xs">
                                        Subir formato firmado
                                    </x-ui.btn>
                                @elseif ($mtlForm?->isSigned())
                                    <x-ui.btn variant="secondary" icon="action.view" wire:click="openValidationForm({{ $wo->pedido_id }}, 'F-CCL-MTL', {{ $wo->id }}, {{ $mtlForm->id }})" class="min-h-11 px-3 text-xs">
                                        Ver formato
                                    </x-ui.btn>
                                @else
                                    <x-ui.btn variant="primary" wire:click="openValidationForm({{ $wo->pedido_id }}, 'F-CCL-MTL', {{ $wo->id }}, null)" class="min-h-11 px-3 text-xs">
                                        <span x-text="hasMtlDraft ? 'Continuar borrador · Material' : 'Llenar material liberado'"></span>
                                    </x-ui.btn>
                                @endif
                                <x-ui.btn variant="ghost" wire:click="openValidationForm({{ $wo->pedido_id }}, 'F-CCL-RRI', {{ $wo->id }})" class="min-h-11 px-3 text-xs text-bad">
                                    Rechazo interno
                                </x-ui.btn>
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        @if ($wo->order)
                            <x-ui.btn size="sm" variant="ghost" icon="misc.rules" :href="route('orders.progress', $wo->pedido_id)">
                                Ver progreso
                            </x-ui.btn>
                        @endif
                        @if ($canInspect)
                            <x-ui.btn size="sm" variant="secondary" icon="action.inspect" wire:click="openInspection({{ $wo->id }})">
                                {{ $latest ? 'Nueva inspección' : 'Inspeccionar' }}
                            </x-ui.btn>
                        @endif
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</section>

