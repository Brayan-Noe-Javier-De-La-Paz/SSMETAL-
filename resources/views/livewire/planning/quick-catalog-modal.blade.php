@php
    use App\Support\Ui\Presets;

    $meta = match ($kind) {
        'client' => ['title' => 'Nuevo cliente', 'subtitle' => 'Elige formato simple para captura rápida o extenso para ficha completa', 'icon' => 'field.client'],
        'material' => ['title' => 'Nuevo material', 'subtitle' => 'Agrega una aleación de fundición o un material para fabricación de modelo', 'icon' => 'field.material'],
        'level' => ['title' => 'Nuevo nivel de fundición', 'subtitle' => 'Ingresa el número de nivel; puedes repetir número con distinta descripción', 'icon' => 'field.level'],
        default => ['title' => 'Nuevo producto', 'subtitle' => 'Registra la pieza en el catálogo con su material y peso por unidad', 'icon' => 'field.product'],
    };
    $modalWidth = $kind === 'client' && $clientMode === 'extenso' ? 'max-w-2xl' : 'max-w-xl';
@endphp

<div>
    @if ($open)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="quick-catalog-modal-title"
            class="{{ Presets::get('modal.backdrop') }}"
            wire:click.self="close"
            x-on:keydown.escape.window="$wire.close()"
        >
            <div class="{{ Presets::get('modal.panel') }} {{ $modalWidth }}">
                <header class="{{ Presets::get('modal.header') }}">
                    <div class="min-w-0">
                        <h2 id="quick-catalog-modal-title" class="text-h2 flex min-w-0 items-center gap-2">
                            <x-ui.icon :name="$meta['icon']" size="md" class="text-ember-400" />
                            <span class="min-w-0 truncate">{{ $meta['title'] }}</span>
                        </h2>
                        <p class="text-meta mt-1">{{ $meta['subtitle'] }}</p>
                    </div>
                </header>

                <div class="{{ Presets::get('modal.body') }}">
                    <form wire:submit.prevent="save" autocomplete="off" class="space-y-4">
                        @if ($kind === 'client')
                            @include('livewire.planning.partials.quick-client-fields')
                        @elseif ($kind === 'material')
                            <x-ui.field
                                name="material_nombre"
                                label="Nombre del material"
                                wire:model.live.debounce.150ms="material_nombre"
                                placeholder="Ej. Hierro Gris ASTM A48"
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
                                <div class="min-w-0 space-y-1.5">
                                    @if (! $creatingLoadGroup)
                                        <x-ui.field
                                            name="material_familia_carga"
                                            label="Grupo de carga"
                                            :options="$materialLoadFamilyOptions"
                                            wire:model.live="material_familia_carga"
                                            help="Define con qué otras aleaciones puede fundirse en una misma carga de horno."
                                        />
                                        <div class="flex justify-start">
                                            <button
                                                type="button"
                                                wire:click="toggleNewLoadGroup"
                                                class="inline-flex items-center gap-1 text-xs font-medium text-ember-400 hover:text-ember-300 cursor-pointer"
                                            >
                                                <x-ui.icon name="action.add" size="sm" />
                                                <span>Nuevo grupo de carga</span>
                                            </button>
                                        </div>
                                    @else
                                        <x-ui.field
                                            name="material_nuevo_grupo_carga"
                                            label="Nuevo grupo de carga"
                                            wire:model.live.debounce.150ms="material_nuevo_grupo_carga"
                                            placeholder="Ej. Hierro nodular, Bronce o Aluminio"
                                            help="Se agregará a la lista para usarla en este material y en futuras cargas."
                                            autocomplete="off"
                                            required
                                        />
                                        <div class="flex justify-start">
                                            <button
                                                type="button"
                                                wire:click="toggleNewLoadGroup"
                                                class="inline-flex items-center gap-1 text-xs font-medium text-slate-300 hover:text-ember-300 cursor-pointer"
                                            >
                                                <span>Elegir un grupo existente</span>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @endif
                            <x-ui.field
                                name="material_descripcion"
                                label="Descripción (opcional)"
                                type="textarea"
                                wire:model.blur="material_descripcion"
                                placeholder="Especificaciones técnicas o norma aplicable…"
                                autocomplete="off"
                            />
                        @elseif ($kind === 'level')
                            <div class="grid gap-3 sm:grid-cols-2">
                                <x-ui.field
                                    name="level_nivel"
                                    label="Número de nivel"
                                    type="number"
                                    min="1"
                                    max="255"
                                    wire:model.live.debounce.150ms="level_nivel"
                                    placeholder="Ej. 1"
                                    autocomplete="off"
                                    required
                                />
                                <x-ui.field
                                    name="level_nombre"
                                    label="Nombre o descripción (opcional)"
                                    wire:model.live.debounce.150ms="level_nombre"
                                    placeholder="Ej. Pieza con 2 corazones"
                                    help="Si lo dejas vacío se guardará automáticamente como «Nivel N»."
                                    autocomplete="off"
                                />
                            </div>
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

                            <div class="grid gap-3 sm:grid-cols-2">
                                <x-ui.field
                                    name="product_codigo_interno"
                                    label="Código interno"
                                    wire:model.live.debounce.150ms="product_codigo_interno"
                                    placeholder="Ej. SS-104"
                                    autocomplete="off"
                                    required
                                />
                                <x-ui.field
                                    name="product_codigo_cliente"
                                    label="Código del cliente (opcional)"
                                    wire:model.blur="product_codigo_cliente"
                                    placeholder="Ej. PO-4410"
                                    autocomplete="off"
                                />
                            </div>

                            <x-ui.field
                                name="product_nombre"
                                label="Nombre del producto"
                                wire:model.live.debounce.150ms="product_nombre"
                                placeholder="Ej. Carcasa bomba 8 pulgadas"
                                autocomplete="off"
                                required
                            />

                            <div class="grid gap-3 sm:grid-cols-2 items-start">
                                <div class="min-w-0 space-y-1.5">
                                    <x-ui.field
                                        name="product_material_id"
                                        label="Material predeterminado"
                                        :options="$materials"
                                        wire:model.live="product_material_id"
                                        required
                                    />
                                    <div class="flex justify-start">
                                        <button
                                            type="button"
                                            wire:click="switchToMaterial"
                                            class="inline-flex items-center gap-1 text-xs font-medium text-ember-400 hover:text-ember-300 cursor-pointer"
                                        >
                                            <x-ui.icon name="action.add" size="sm" />
                                            <span>Nuevo material</span>
                                        </button>
                                    </div>
                                </div>
                                <x-ui.field
                                    name="product_peso_unitario_kg"
                                    label="Peso unitario (kg)"
                                    type="number"
                                    step="0.001"
                                    min="0"
                                    wire:model.live.debounce.150ms="product_peso_unitario_kg"
                                    placeholder="Ej. 45.5"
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

                        <div class="flex flex-wrap justify-end gap-2 pt-3 border-t border-white/10">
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
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
