@php
    use App\Support\Ui\Presets;
    use TailwindMerge\Laravel\Facades\TailwindMerge;

    $meta = match ($kind) {
        'client' => ['title' => 'Nuevo cliente', 'subtitle' => 'Elige formato simple para captura rápida o extenso para ficha completa', 'icon' => 'field.client'],
        'material' => ['title' => 'Nuevo material', 'subtitle' => 'Agrega una aleación de fundición o un material para fabricación de modelo', 'icon' => 'field.material'],
        default => ['title' => 'Nuevo producto', 'subtitle' => 'Registra la pieza en el catálogo con su material y peso por unidad', 'icon' => 'field.product'],
    };
    $modalWidth = $kind === 'client' && $clientMode === 'extenso' ? 'max-w-5xl' : 'max-w-3xl';
    $panelClasses = TailwindMerge::merge(Presets::get('modal.panel'), $modalWidth);
@endphp

<div
    x-data="{ openingModal: false }"
    x-on:open-quick-catalog.window="openingModal = true"
    x-effect="if ($wire.open) openingModal = false"
>
    <div x-show="openingModal && !$wire.open" x-cloak>
        <x-ui.modal-skeleton max-width="max-w-3xl" label="Abriendo catálogo rápido…" />
    </div>

    <x-ui.modal-skeleton
        variant="compact"
        max-width="max-w-lg"
        wire:loading.flex
        wire:target="openLoadGroupModal"
        label="Abriendo nuevo grupo de carga…"
    />

    @if ($open)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="quick-catalog-modal-title"
            class="{{ Presets::get('modal.backdrop') }}"
            wire:click.self="close"
            x-on:keydown.escape.window="$wire.handleEscape()"
        >
            <div class="{{ $panelClasses }}">
                <header class="{{ Presets::get('modal.header') }}">
                    <div class="min-w-0">
                        <h2 id="quick-catalog-modal-title" class="text-h2 flex min-w-0 items-center gap-2">
                            <x-ui.icon :name="$meta['icon']" size="md" class="text-ember-400" />
                            <span class="min-w-0 truncate">{{ $meta['title'] }}</span>
                        </h2>
                        <p class="text-meta mt-1">{{ $meta['subtitle'] }}</p>
                    </div>
                </header>

                <form wire:submit.prevent="save" autocomplete="off" class="flex min-h-0 flex-1 flex-col">
                    <div data-modal-scroll class="{{ Presets::get('modal.body') }} space-y-4">
                        <x-ui.skeleton variant="form" :count="4" wire:loading.block wire:target="setClientMode,material_tipo" />
                        <div wire:loading.remove wire:target="setClientMode,material_tipo" class="space-y-4">
                        @if ($kind === 'client')
                            @include('livewire.planning.partials.quick-client-fields')
                        @elseif ($kind === 'material')
                            <x-ui.field
                                name="material_nombre"
                                label="Nombre del material"
                                maxlength="255"
                                wire:model.live.debounce.150ms="material_nombre"
                                placeholder="Ingresa el nombre del material"
                                autocomplete="off"
                                required
                            />
                            <x-ui.field
                                name="material_tipo"
                                label="Tipo de uso"
                                :options="$materialKindOptions"
                                wire:model.live="material_tipo"
                                help="Elige Fundición para aleaciones o Modelo para madera, aluminio o resinas."
                                required
                            />
                            @if ($material_tipo === 'fundicion')
                                <div class="min-w-0 space-y-2">
                                    <x-ui.searchable-select
                                        name="material_familia_carga"
                                        label="Grupo de carga"
                                        :options="$materialLoadFamilyOptions"
                                        :value="$material_familia_carga"
                                        wire-model="material_familia_carga"
                                        placeholder="Buscar grupo de carga…"
                                        empty-text="Sin grupos coincidentes; puedes agregarlo abajo con + Nuevo grupo de carga."
                                        help="Define con qué otras aleaciones puede fundirse en una misma carga de horno."
                                    />
                                    @if ($selectedCustomLoadGroupLabel)
                                        <div class="flex items-start gap-2 rounded-xl border border-ok/30 bg-ok/10 px-3 py-2 text-xs text-slate-100">
                                            <x-ui.icon name="state.success" size="sm" class="text-ok mt-0.5 shrink-0" />
                                            <span>
                                                Grupo nuevo <strong class="text-ok">{{ $selectedCustomLoadGroupLabel }}</strong> agregado y seleccionado. Quedará guardado en la lista al presionar <strong>Guardar y usar</strong>.
                                            </span>
                                        </div>
                                    @endif
                                    <div class="flex justify-start pt-0.5">
                                        <x-ui.btn
                                            size="sm"
                                            variant="quick"
                                            icon="action.add"
                                            wire:click="openLoadGroupModal"
                                        >
                                            Nuevo grupo de carga
                                        </x-ui.btn>
                                    </div>
                                </div>
                            @endif
                            <x-ui.field
                                name="material_descripcion"
                                label="Descripción (opcional)"
                                type="textarea"
                                maxlength="3000"
                                wire:model.blur="material_descripcion"
                                placeholder="Especificaciones técnicas o norma aplicable…"
                                autocomplete="off"
                            />
                        @else
                            @if ($materials === [])
                                <x-ui.alert variant="warn" title="Primero necesitas al menos un material">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span>No hay materiales dados de alta para asociar al producto.</span>
                                        <x-ui.btn size="sm" variant="secondary" icon="action.add" wire:click="switchToMaterial">
                                            Crear material primero
                                        </x-ui.btn>
                                    </div>
                                </x-ui.alert>
                            @endif

                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-ui.field
                                    name="product_codigo_interno"
                                    label="Código interno del producto"
                                    maxlength="60"
                                    data-input-mask="code"
                                    wire:model.live.debounce.150ms="product_codigo_interno"
                                    placeholder="Ingresa el código interno del producto"
                                    help="Identificador interno de pieza (inicia regularmente con B o Q). Único en el sistema y distinto de la OC Interna."
                                    autocomplete="off"
                                    required
                                />
                                <x-ui.field
                                    name="product_codigo_cliente"
                                    label="Código de pieza del cliente"
                                    maxlength="120"
                                    data-input-mask="code"
                                    wire:model.blur="product_codigo_cliente"
                                    placeholder="Ingresa el código de cliente"
                                    help="Código que el cliente asigna a su pieza o modelo (distinto del folio de su Orden de Compra)."
                                    autocomplete="off"
                                />
                            </div>

                            <x-ui.field
                                name="product_nombre"
                                label="Nombre del producto"
                                maxlength="500"
                                wire:model.live.debounce.150ms="product_nombre"
                                placeholder="Ingresa el nombre del producto"
                                autocomplete="off"
                                required
                            />

                            <div class="grid gap-3 sm:grid-cols-2 items-start">
                                <div class="min-w-0 space-y-1.5">
                                    <x-ui.searchable-select
                                        name="product_material_id"
                                        label="Material predeterminado"
                                        :options="$materialOptions"
                                        :value="$product_material_id"
                                        wire-model="product_material_id"
                                        placeholder="Buscar material o grupo…"
                                        empty-text="Sin materiales coincidentes; créalo con + Nuevo material."
                                        required
                                    />
                                    <div class="flex justify-start pt-0.5">
                                        <x-ui.btn
                                            size="sm"
                                            variant="quick"
                                            icon="action.add"
                                            wire:click="switchToMaterial"
                                        >
                                            Nuevo material
                                        </x-ui.btn>
                                    </div>
                                </div>
                                <x-ui.field
                                    name="product_peso_unitario_kg"
                                    label="Peso unitario (kg)"
                                    type="number"
                                    step="0.001"
                                    min="0"
                                    max="999999"
                                    inputmode="decimal"
                                    data-input-mask="decimal"
                                    wire:model.live.debounce.150ms="product_peso_unitario_kg"
                                    placeholder="Ingresa el peso unitario en kg"
                                    autocomplete="off"
                                    required
                                />
                            </div>

                            <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-slate-200 cursor-pointer">
                                <input
                                    type="checkbox"
                                    wire:model.live="product_requiere_maquinado"
                                    class="size-4 rounded border-white/25 bg-ink-950 text-ember-500 focus:ring-ember-400"
                                >
                                <span>Referencia de catálogo: suele requerir maquinado</span>
                            </label>
                        @endif
                        </div>
                    </div>

                    <footer class="{{ Presets::get('modal.footer') }}">
                        <x-ui.btn size="sm" variant="ghost" wire:click="close">
                            Cancelar
                        </x-ui.btn>
                        <x-ui.btn
                            size="sm"
                            variant="primary"
                            icon="action.save"
                            type="submit"
                            wire:loading.attr="disabled"
                            :disabled="! $canSave"
                        >
                            Guardar y usar
                        </x-ui.btn>
                    </footer>
                </form>
            </div>
        </div>
    @endif

    @include('livewire.planning.partials.quick-load-group-modal')
</div>
