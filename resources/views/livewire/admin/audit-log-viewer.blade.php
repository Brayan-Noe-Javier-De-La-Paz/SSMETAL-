@php
    use App\Support\AuditLogPresenter;
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;
@endphp

<div class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Bitácora del sistema"
            eyebrow="Administración y auditoría"
            icon="view.audit"
            subtitle="Registro inmutable con explicación legible de operaciones, excepciones y cambios de catálogo"
            :help-steps="[
                'Cada evento muestra qué pasó, quién lo ejecutó (con su rol) y sobre qué módulo y registro actuó.',
                'Puedes buscar por usuario, acción técnica, módulo o cualquier dato guardado en los detalles.',
                'Usa el selector «Mostrar» para elegir entre 10, 25, 50 o 100 registros por página; el pie indica la página actual.',
            ]"
        >
            <x-ui.btn variant="ghost" icon="nav.users" :href="route('users.index')">
                Usuarios
            </x-ui.btn>
        </x-ui.page-header>

        <x-ui.card variant="flat" class="space-y-3 shrink-0">
            <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,12.5rem),1fr))] items-end">
                <x-ui.field
                    name="search"
                    label="Buscar acción, usuario o detalle"
                    wire:model.live.debounce.350ms="search"
                    placeholder="Buscar por acción, entidad o usuario…"
                />
                <x-ui.field name="entity" label="Módulo / entidad" :options="$entities" wire:model.live="entity" />
                <x-ui.field name="from" label="Desde" type="date" wire:model.live="from" />
                <x-ui.field name="to" label="Hasta" type="date" wire:model.live="to" />

                <div class="min-w-0">
                    <label for="f-perPage" class="{{ Presets::get('field.label') }}">Mostrar</label>
                    <select id="f-perPage" wire:model.live="perPage" class="{{ Presets::cls('field.control') }}">
                        @foreach ($perPageOptions as $size => $label)
                            <option value="{{ $size }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($hasFilters)
                <div class="flex justify-end">
                    <x-ui.btn size="sm" variant="ghost" icon="action.filter_clear" wire:click="clearFilters">
                        Limpiar filtros
                    </x-ui.btn>
                </div>
            @endif
        </x-ui.card>

        <div class="flex-1 min-h-0 lg:overflow-y-auto pr-1 space-y-4 pb-4">
        <x-ui.skeleton variant="table" :count="7" :columns="5" wire:loading.block wire:target="search,entity,from,to,perPage,clearFilters" />

        <div wire:loading.remove wire:target="search,entity,from,to,perPage,clearFilters" class="space-y-4">
        @if ($logs->isEmpty())
            <x-ui.empty
                icon="nav.audit"
                title="Sin eventos en la bitácora"
                hint="No hay registros que coincidan con el filtro aplicado."
            />
        @else
            <x-ui.table>
                <table>
                    <thead>
                        <tr>
                            <th class="sticky-col">Fecha</th>
                            <th>Usuario</th>
                            <th>Evento y explicación</th>
                            <th>Módulo / Registro</th>
                            <th>Detalles</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            @php
                                $meta = AuditLogPresenter::actionMeta($log->accion);
                                $entityLabel = AuditLogPresenter::entityLabel($log->entidad);
                                $description = AuditLogPresenter::describe($log);
                                $detailItems = AuditLogPresenter::formatDetails($log->detalles);
                                $roleLabel = $log->user?->perfil ? Labels::get('profile', $log->user->perfil) : null;
                            @endphp
                            <tr wire:key="audit-row-{{ $log->id }}">
                                <td class="sticky-col num whitespace-nowrap align-top text-meta">{{ Format::dateTime($log->creado_en) }}</td>
                                <td class="whitespace-nowrap align-top">
                                    <div class="font-medium text-slate-100">{{ $log->user?->nombre ?? 'Sistema' }}</div>
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-400">
                                        @if ($log->user?->usuario)
                                            <span>{{ '@' . $log->user->usuario }}</span>
                                        @endif
                                        @if ($roleLabel)
                                            <span>· {{ $roleLabel }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="min-w-64 max-w-md align-top space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.badge :variant="$meta['variant']">{{ $meta['label'] }}</x-ui.badge>
                                        <span class="text-xs font-mono text-slate-500">{{ $log->accion }}</span>
                                    </div>
                                    <p class="text-sm leading-snug text-slate-200">{{ $description }}</p>
                                </td>
                                <td class="whitespace-nowrap align-top">
                                    <div class="font-medium text-slate-100">{{ $entityLabel }}</div>
                                    <div class="num text-xs text-slate-400">Registro #{{ $log->entidad_id ?? Format::EMPTY }}</div>
                                </td>
                                <td class="min-w-52 max-w-sm align-top">
                                    @if ($detailItems !== [])
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($detailItems as $item)
                                                <span class="inline-flex max-w-full items-center gap-1 rounded-lg border border-white/10 bg-white/5 px-2 py-0.5 text-xs text-slate-200">
                                                    <span class="text-slate-400">{{ $item['label'] }}:</span>
                                                    <span class="truncate font-medium text-slate-100" title="{{ $item['value'] }}">{{ $item['value'] }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-500">Sin datos adicionales</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <x-slot:cards>
                    @foreach ($logs as $log)
                        @php
                            $meta = AuditLogPresenter::actionMeta($log->accion);
                            $entityLabel = AuditLogPresenter::entityLabel($log->entidad);
                            $description = AuditLogPresenter::describe($log);
                            $detailItems = AuditLogPresenter::formatDetails($log->detalles);
                            $roleLabel = $log->user?->perfil ? Labels::get('profile', $log->user->perfil) : null;
                        @endphp
                        <x-ui.card wire:key="audit-card-{{ $log->id }}" variant="solid" class="space-y-2.5">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <x-ui.badge :variant="$meta['variant']">{{ $meta['label'] }}</x-ui.badge>
                                <span class="text-meta num">{{ Format::dateTime($log->creado_en) }}</span>
                            </div>

                            <p class="text-sm leading-snug text-slate-200">{{ $description }}</p>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
                                <span>
                                    <strong class="text-slate-100">{{ $log->user?->nombre ?? 'Sistema' }}</strong>
                                    @if ($roleLabel)
                                        · {{ $roleLabel }}
                                    @endif
                                </span>
                                <span class="num">{{ $entityLabel }} #{{ $log->entidad_id ?? Format::EMPTY }}</span>
                            </div>

                            @if ($detailItems !== [])
                                <div class="flex flex-wrap gap-1.5 pt-1 border-t border-white/10">
                                    @foreach ($detailItems as $item)
                                        <span class="inline-flex max-w-full items-center gap-1 rounded-lg border border-white/10 bg-white/5 px-2 py-0.5 text-xs text-slate-200">
                                            <span class="text-slate-400">{{ $item['label'] }}:</span>
                                            <span class="truncate font-medium text-slate-100">{{ $item['value'] }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="text-xs font-mono text-slate-500">{{ $log->accion }}</div>
                        </x-ui.card>
                    @endforeach
                </x-slot:cards>
            </x-ui.table>

            <div class="glass-1 flex flex-col gap-3 rounded-glass px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-slate-300 num">Mostrando <span class="font-semibold text-slate-100">{{ $logs->firstItem() }}–{{ $logs->lastItem() }}</span> de <span class="font-semibold text-slate-100">{{ $logs->total() }}</span> registros · Página <span class="font-semibold text-slate-100">{{ $logs->currentPage() }}</span> de <span class="font-semibold text-slate-100">{{ $logs->lastPage() }}</span></p>

                @if ($logs->hasPages())
                    <div class="min-w-0">{{ $logs->links() }}</div>
                @else
                    <span class="text-xs text-slate-400">Todo cabe en una página ({{ $logs->perPage() }} por página).</span>
                @endif
            </div>
        @endif
        </div>
        </div>
    </x-ui.page>
</div>
