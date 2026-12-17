<section class="space-y-4" x-data="{ q: '' }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-h2">5. Catálogo oficial de iconos (Lucide)</h2>
            <p class="text-meta mt-1">Todas las claves de <code class="text-ember-400">config/ui_icons.php</code>.</p>
        </div>
        <div class="w-full sm:w-72">
            <x-ui.field name="icon_filter" label="Filtrar icono" x-model="q" placeholder="Buscar icono por nombre o grupo…" />
        </div>
    </div>

    <div class="space-y-4">
        @foreach ($iconGroups as $group => $items)
            <x-ui.card variant="flat" :title="'Grupo: ' . $group . ' (' . count($items) . ')'">
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                    @foreach ($items as $key => $lucideName)
                        @php $fullKey = $group . '.' . $key; @endphp
                        <div x-show="!q || '{{ $fullKey }} {{ $lucideName }}'.toLowerCase().includes(q.toLowerCase())"
                            class="glass-solid flex min-w-0 items-center gap-2.5 rounded-xl px-3 py-2.5">
                            <x-ui.icon :name="$fullKey" size="md" class="text-ember-400" />
                            <div class="min-w-0">
                                <p class="text-meta truncate font-medium text-slate-100" title="{{ $fullKey }}">
                                    {{ $fullKey }}
                                </p>
                                <p class="text-meta truncate text-slate-400" title="{{ $lucideName }}">
                                    {{ $lucideName }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        @endforeach
    </div>
</section>

