@php
    use App\Support\Format;
@endphp

<div class="space-y-5 min-w-0 w-full">
    <x-ui.page>
        <x-ui.page-header
            title="Bitácora del sistema"
            eyebrow="Administración y auditoría"
            icon="view.audit"
            subtitle="Registro inmutable de acciones operativas, excepciones de urgencia y cambios administrativos"
        >
            <x-ui.btn variant="ghost" icon="nav.users" :href="route('users.index')">
                Usuarios
            </x-ui.btn>
        </x-ui.page-header>

        <x-ui.card variant="flat" class="space-y-3">
            <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] items-end">
                <x-ui.field
                    name="search"
                    label="Buscar acción o usuario"
                    wire:model.live.debounce.350ms="search"
                    placeholder="Ej. fusion, excepcion, jperez…"
                />
                <x-ui.field name="entity" label="Entidad / tabla" :options="$entities" wire:model.live="entity" />
                <x-ui.field name="from" label="Desde" type="date" wire:model.live="from" />
                <x-ui.field name="to" label="Hasta" type="date" wire:model.live="to" />
            </div>

            @if ($hasFilters)
                <div class="flex justify-end">
                    <x-ui.btn size="sm" variant="ghost" icon="action.filter_clear" wire:click="clearFilters">
                        Limpiar filtros
                    </x-ui.btn>
                </div>
            @endif
        </x-ui.card>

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
                            <th>Acción</th>
                            <th>Entidad</th>
                            <th>Detalles</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr wire:key="audit-row-{{ $log->id }}">
                                <td class="sticky-col num whitespace-nowrap text-meta">{{ Format::dateTime($log->creado_en) }}</td>
                                <td class="whitespace-nowrap">
                                    <span class="font-medium text-slate-100">{{ $log->user?->nombre ?? 'Sistema' }}</span>
                                    @if ($log->user?->usuario)
                                        <span class="text-meta">({{ $log->user->usuario }})</span>
                                    @endif
                                </td>
                                <td><x-ui.badge variant="info">{{ $log->accion }}</x-ui.badge></td>
                                <td class="num text-meta whitespace-nowrap">{{ $log->entidad }} #{{ $log->entidad_id ?? Format::EMPTY }}</td>
                                <td class="text-meta max-w-md truncate" title="{{ $log->detalles ? json_encode($log->detalles, JSON_UNESCAPED_UNICODE) : '' }}">
                                    {{ $log->detalles ? json_encode($log->detalles, JSON_UNESCAPED_UNICODE) : Format::EMPTY }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <x-slot:cards>
                    @foreach ($logs as $log)
                        <x-ui.card wire:key="audit-card-{{ $log->id }}" variant="solid" class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <x-ui.badge variant="info">{{ $log->accion }}</x-ui.badge>
                                <span class="text-meta num">{{ Format::dateTime($log->creado_en) }}</span>
                            </div>
                            <div class="text-body font-medium text-slate-100">{{ $log->user?->nombre ?? 'Sistema' }}</div>
                            <div class="text-meta num">{{ $log->entidad }} #{{ $log->entidad_id ?? Format::EMPTY }}</div>
                        </x-ui.card>
                    @endforeach
                </x-slot:cards>
            </x-ui.table>

            <div class="pt-2">{{ $logs->links() }}</div>
        @endif
    </x-ui.page>
</div>

