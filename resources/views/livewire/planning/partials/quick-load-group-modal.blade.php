@php
    use App\Support\Ui\Presets;
    use TailwindMerge\Laravel\Facades\TailwindMerge;
@endphp

@if ($loadGroupModalOpen)
    <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="quick-load-group-modal-title"
        class="{{ Presets::get('modal.backdrop') }} z-60"
        wire:click.self="closeLoadGroupModal"
    >
        <div class="{{ TailwindMerge::merge(Presets::get('modal.panel'), 'max-w-lg border-ember-500/35 shadow-glow') }}">
            <header class="{{ Presets::get('modal.header') }}">
                <div class="min-w-0">
                    <h2 id="quick-load-group-modal-title" class="text-h2 flex min-w-0 items-center gap-2">
                        <x-ui.icon name="field.furnace" size="md" class="text-ember-400" />
                        <span class="min-w-0 truncate">Nuevo grupo de carga</span>
                    </h2>
                    <p class="text-meta mt-1">Agrupa aleaciones compatibles para fundirse en una misma carga de horno.</p>
                </div>
            </header>

            <div class="{{ Presets::get('modal.body') }}">
                <form wire:submit.prevent="confirmLoadGroup" autocomplete="off" class="space-y-4">
                    <x-ui.field
                        name="new_load_group_name"
                        label="Nombre del grupo de carga"
                        wire:model.live.debounce.150ms="new_load_group_name"
                        placeholder="Ej. Hierro nodular, Bronce o Aluminio"
                        autocomplete="off"
                        required
                        x-init="$nextTick(() => $el.focus())"
                    />

                    <div class="flex items-start gap-2 rounded-xl border border-info/25 bg-info/10 px-3.5 py-2.5 text-xs text-slate-200">
                        <x-ui.icon name="misc.tip" size="sm" class="text-info mt-0.5 shrink-0" />
                        <span>
                            Al presionar «Agregar grupo», se añadirá y seleccionará de inmediato en el formulario del material. Se guardará de forma permanente al guardar el material.
                        </span>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-3 border-t border-white/10">
                        <x-ui.btn size="sm" variant="ghost" wire:click="closeLoadGroupModal">
                            Cancelar
                        </x-ui.btn>
                        <x-ui.btn
                            size="sm"
                            variant="primary"
                            icon="action.add"
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="confirmLoadGroup"
                            :disabled="! $canConfirmLoadGroup"
                        >
                            Agregar grupo
                        </x-ui.btn>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

