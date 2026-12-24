@php
    use App\Support\AuditLogPresenter;
    use App\Support\Format;
    use App\Support\Labels;
    use App\Support\Ui\Presets;

    $hasDateFilter = $from !== '' || $to !== '';
@endphp

<div class="min-w-0 w-full lg:h-full flex flex-col">
    <x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">
        <x-ui.page-header
            title="Bitácora del sistema"
            eyebrow="Administración y auditoría"
            icon="view.audit"
            subtitle="Registro inmutable con trazabilidad exacta de operaciones, cambios y reversiones"
            :help-steps="[
                'Cada evento muestra quién ejecutó la acción (con su perfil), qué ocurrió y el detalle exacto antes y después.',
                'Usa los filtros en la esquina superior derecha para acotar por texto, módulo, rango de fechas o filas por página.',
                'Los encabezados de la tabla y la barra de paginación permanecen fijos al desplazarte por los registros.',
            ]"
        >
            {{-- Filtros compactos en la parte superior derecha para maximizar espacio de la tabla --}}
            <div class="flex flex-wrap items-center justify-end gap-2 w-full lg:w-auto">
                <div class="w-full sm:w-52">
                    <input
                        type="search"
                        wire:model.live.debounce.350ms="search"
                        placeholder="Buscar acción, folio o usuario…"
                        aria-label="Buscar acción, usuario o detalle"
                        class="{{ Presets::cls('field.control') }} py-2 text-xs"
                    />
                </div>

                <div class="w-40 sm:w-44">
                    <select wire:model.live="entity" aria-label="Filtrar por módulo" class="{{ Presets::cls('field.control') }} py-2 text-xs">
                        <option value="">Todos los módulos</option>
                        @foreach ($entities as $entityKey => $entityName)
                            <option wire:key="audit-ent-{{ $entityKey }}" value="{{ $entityKey }}">{{ $entityName }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Popover compacto de rango de fechas --}}
                <div x-data="{ open: false }" class="relative" x-on:keydown.escape.window="open = false">
                    <button
                        type="button"
                        x-on:click="open = !open"
                        :aria-expanded="open.toString()"
                        class="{{ Presets::get('chip.base') }} min-h-10 gap-1.5 {{ $hasDateFilter ? Presets::get('chip.active') : Presets::get('chip.inactive') }}"
                    >
                        <x-ui.icon name="field.date" size="sm" />
                        <span>{{ $hasDateFilter ? 'Fechas activas' : 'Fechas' }}</span>
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        x-on:click.outside="open = false"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        class="absolute right-0 mt-2 z-40 w-72 rounded-2xl border border-white/15 bg-ink-900 p-3.5 shadow-2xl shadow-black/70 space-y-3"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Rango de fechas</span>
                            @if ($hasDateFilter)
                                <button type="button" wire:click="$set('from', ''); $set('to', '')" class="text-xs text-ember-400 hover:underline cursor-pointer">Limpiar</button>
                            @endif
                        </div>
                        <div class="space-y-2.5">
                            <x-ui.field name="from" label="Desde" type="date" wire:model.live="from" />
                            <x-ui.field name="to" label="Hasta" type="date" wire:model.live="to" />
                        </div>
                    </div>
                </div>

                <div class="w-32">
                    <select id="f-perPage" wire:model.live="perPage" aria-label="Registros por página" class="{{ Presets::cls('field.control') }} py-2 text-xs">
                        @foreach ($perPageOptions as $size => $label)
                            <option wire:key="audit-pp-{{ $size }}" value="{{ $size }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($hasFilters)
                    <x-ui.btn size="sm" variant="ghost" icon="action.filter_clear" wire:click="clearFilters" title="Limpiar todos los filtros">
                        Limpiar
                    </x-ui.btn>
                @endif

                <x-ui.btn size="sm" variant="ghost" icon="nav.users" :href="route('users.index')">
                    Usuarios
                </x-ui.btn>
            </div>
        </x-ui.page-header>

        {{-- Contenedor principal: tabla con encabezado fijo + paginación fija abajo --}}
        @php
            $loadTargets = 'search,entity,from,to,perPage,clearFilters,gotoPage,nextPage,previousPage';
        @endphp
        <div class="flex-1 min-h-0 flex flex-col gap-2.5 overflow-hidden">
            @if ($logs->isEmpty())
                <div wire:loading.block wire:target="{{ $loadTargets }}" class="flex-1 min-h-0 overflow-hidden">
                    <x-ui.skeleton variant="table" :count="8" :columns="5" />
                </div>
                <div wire:loading.remove wire:target="{{ $loadTargets }}">
                    <x-ui.empty
                        icon="nav.audit"
                        title="Sin eventos en la bitácora"
                        hint="No hay registros que coincidan con el filtro aplicado."
                    />
                </div>
            @else
                {{-- Escritorio: tabla con THEAD con tinte brasa fijo y 6 columnas atómicas bien separadas --}}
                @php
                    $thBase = 'sticky top-0 z-20 bg-ink-900 bg-linear-to-b from-ember-500/22 to-ember-600/12 px-3.5 py-3 text-xs font-bold uppercase tracking-wider text-ember-200 border-b-2 border-ember-500/45 border-r border-white/10 last:border-r-0';
                @endphp
                <div class="hidden md:flex flex-1 min-h-0 flex-col rounded-2xl border border-ember-500/25 bg-ink-900/80 shadow-lg shadow-black/25 overflow-hidden">
                    <div wire:loading.block wire:target="{{ $loadTargets }}" class="flex-1 min-h-0 overflow-hidden" aria-busy="true">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr>
                                    <th class="{{ $thBase }} left-0 z-30 whitespace-nowrap">Fecha</th>
                                    <th class="{{ $thBase }} whitespace-nowrap">Usuario</th>
                                    <th class="{{ $thBase }} whitespace-nowrap">Evento</th>
                                    <th class="{{ $thBase }}">Descripción</th>
                                    <th class="{{ $thBase }} whitespace-nowrap">Módulo</th>
                                    <th class="{{ $thBase }}">Detalles</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/8">
                                @for ($i = 0; $i < 8; $i++)
                                    <tr class="even:bg-white/2.5 divide-x divide-white/6">
                                        <td class="px-3.5 py-3.5 align-top space-y-1">
                                            <div class="h-3.5 w-20 rounded ssmf-skeleton"></div>
                                            <div class="h-3 w-12 rounded ssmf-skeleton"></div>
                                        </td>
                                        <td class="px-3.5 py-3.5 align-top space-y-1.5">
                                            <div class="h-4 w-24 rounded ssmf-skeleton"></div>
                                            <div class="h-4 w-20 rounded-full ssmf-skeleton"></div>
                                        </td>
                                        <td class="px-3.5 py-3.5 align-top space-y-1.5">
                                            <div class="h-5 w-36 rounded-full ssmf-skeleton"></div>
                                            <div class="h-3 w-28 rounded ssmf-skeleton"></div>
                                        </td>
                                        <td class="px-3.5 py-3.5 align-top space-y-1.5">
                                            <div class="h-3.5 w-full max-w-xs rounded ssmf-skeleton"></div>
                                            <div class="h-3.5 w-4/5 max-w-xs rounded ssmf-skeleton"></div>
                                        </td>
                                        <td class="px-3.5 py-3.5 align-top space-y-1.5">
                                            <div class="h-4 w-24 rounded ssmf-skeleton"></div>
                                            <div class="h-3 w-16 rounded ssmf-skeleton"></div>
                                        </td>
                                        <td class="px-3.5 py-3.5 align-top">
                                            <div class="flex flex-wrap gap-1.5">
                                                <div class="h-5 w-36 rounded-lg ssmf-skeleton"></div>
                                                <div class="h-5 w-28 rounded-lg ssmf-skeleton"></div>
                                            </div>
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    <div wire:loading.remove wire:target="{{ $loadTargets }}" class="flex-1 min-h-0 overflow-auto">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr>
                                    <th class="{{ $thBase }} left-0 z-30 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-ui.icon name="field.date" size="sm" class="text-ember-400" />
                                            <span>Fecha</span>
                                        </span>
                                    </th>
                                    <th class="{{ $thBase }} whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-ui.icon name="nav.users" size="sm" class="text-ember-400" />
                                            <span>Usuario</span>
                                        </span>
                                    </th>
                                    <th class="{{ $thBase }} whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-ui.icon name="view.audit" size="sm" class="text-ember-400" />
                                            <span>Evento</span>
                                        </span>
                                    </th>
                                    <th class="{{ $thBase }}">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-ui.icon name="action.view" size="sm" class="text-ember-400" />
                                            <span>Descripción</span>
                                        </span>
                                    </th>
                                    <th class="{{ $thBase }} whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-ui.icon name="misc.rules" size="sm" class="text-ember-400" />
                                            <span>Módulo</span>
                                        </span>
                                    </th>
                                    <th class="{{ $thBase }}">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-ui.icon name="field.attachment" size="sm" class="text-ember-400" />
                                            <span>Detalles</span>
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/8">
                                @foreach ($logs as $log)
                                    @php
                                        $meta = AuditLogPresenter::actionMeta($log->accion);
                                        $entityLabel = AuditLogPresenter::entityLabel($log->entidad);
                                        $description = AuditLogPresenter::describe($log);
                                        $detailItems = AuditLogPresenter::formatDetails($log->detalles);
                                        $borderBar = match ($meta['variant']) {
                                            'ok' => 'border-l-4 border-l-ok',
                                            'warn' => 'border-l-4 border-l-warn',
                                            'bad' => 'border-l-4 border-l-bad',
                                            'ember' => 'border-l-4 border-l-ember-500',
                                            'info' => 'border-l-4 border-l-info',
                                            default => 'border-l-4 border-l-slate-600',
                                        };
                                        $rowTint = match ($meta['variant']) {
                                            'ok' => 'bg-ok/3 hover:bg-ok/8',
                                            'warn' => 'bg-warn/4 hover:bg-warn/9',
                                            'bad' => 'bg-bad/5 hover:bg-bad/10',
                                            'ember' => 'bg-ember-500/4 hover:bg-ember-500/10',
                                            'info' => 'bg-info/3 hover:bg-info/8',
                                            default => 'even:bg-white/2 hover:bg-white/5',
                                        };
                                    @endphp
                                    <tr wire:key="audit-row-{{ $log->id }}" class="divide-x divide-white/6 transition-colors duration-150 {{ $rowTint }}">
                                        <td class="sticky left-0 z-10 bg-ink-900/95 px-3.5 py-3 num whitespace-nowrap align-top {{ $borderBar }}">
                                            <div class="text-xs font-semibold text-slate-100">{{ $log->creado_en?->format('d/m/Y') ?? Format::EMPTY }}</div>
                                            <div class="text-xs text-slate-400">{{ $log->creado_en?->format('H:i') ?? '' }}</div>
                                        </td>
                                        <td class="px-3.5 py-3 whitespace-nowrap align-top space-y-1">
                                            <div class="font-medium text-slate-100">{{ $log->user?->nombre ?? 'Sistema' }}</div>
                                            <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-400">
                                                @if ($log->user?->usuario)
                                                    <span>{{ '@' . $log->user->usuario }}</span>
                                                @endif
                                                @if ($log->user?->perfil)
                                                    <x-ui.badge group="profile" :value="$log->user->perfil" />
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-3.5 py-3 whitespace-nowrap align-top space-y-1">
                                            <div>
                                                <x-ui.badge :variant="$meta['variant']">{{ $meta['label'] }}</x-ui.badge>
                                            </div>
                                            <div class="text-xs font-mono text-slate-500">{{ $log->accion }}</div>
                                        </td>
                                        <td class="px-3.5 py-3 min-w-60 max-w-sm align-top">
                                            <p class="text-sm leading-snug text-slate-200">{{ $description }}</p>
                                        </td>
                                        <td class="px-3.5 py-3 whitespace-nowrap align-top space-y-0.5">
                                            <div class="font-medium text-slate-100">{{ $entityLabel }}</div>
                                            @if ($log->entidad_id !== null)
                                                <div class="num text-xs text-slate-400">#{{ $log->entidad_id }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3.5 py-3 min-w-52 max-w-md align-top">
                                            @if ($detailItems !== [])
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach ($detailItems as $item)
                                                        <span class="inline-flex max-w-full items-center gap-1 rounded-lg border border-white/10 bg-ink-950/60 px-2 py-0.5 text-xs text-slate-200">
                                                            <span class="text-slate-400 shrink-0">{{ $item['label'] }}:</span>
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
                    </div>
                </div>

                {{-- Móvil: esqueleto o tarjetas con scroll interno --}}
                <div class="md:hidden flex-1 min-h-0 overflow-y-auto pr-1">
                    <div wire:loading.block wire:target="{{ $loadTargets }}" class="space-y-2.5">
                        <x-ui.skeleton variant="cards" :count="5" />
                    </div>
                    <div wire:loading.remove wire:target="{{ $loadTargets }}" class="space-y-2.5">
                        @foreach ($logs as $log)
                            @php
                                $meta = AuditLogPresenter::actionMeta($log->accion);
                                $entityLabel = AuditLogPresenter::entityLabel($log->entidad);
                                $description = AuditLogPresenter::describe($log);
                                $detailItems = AuditLogPresenter::formatDetails($log->detalles);
                            @endphp
                            <x-ui.card wire:key="audit-card-{{ $log->id }}" variant="solid" class="space-y-2.5">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <x-ui.badge :variant="$meta['variant']">{{ $meta['label'] }}</x-ui.badge>
                                    <span class="text-meta num">{{ Format::dateTime($log->creado_en) }}</span>
                                </div>

                                <p class="text-sm leading-snug text-slate-200">{{ $description }}</p>

                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
                                    <span class="flex flex-wrap items-center gap-1.5">
                                        <strong class="text-slate-100">{{ $log->user?->nombre ?? 'Sistema' }}</strong>
                                        @if ($log->user?->perfil)
                                            <x-ui.badge group="profile" :value="$log->user->perfil" />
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
                    </div>
                </div>

                {{-- Paginación SIEMPRE FIJA abajo (compacta, sin doble caja) --}}
                <div class="shrink-0">
                    @if ($logs->hasPages())
                        {{ $logs->links('components.ui.pagination') }}
                    @else
                        <div class="glass-1 flex items-center justify-between rounded-glass px-3.5 py-2 text-xs text-slate-300 num">
                            <span>Mostrando <strong class="font-semibold text-slate-100">{{ $logs->firstItem() }}–{{ $logs->lastItem() }}</strong> de <strong class="font-semibold text-slate-100">{{ $logs->total() }}</strong> registros</span>
                            <span class="text-slate-400">Página 1 de 1</span>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </x-ui.page>
</div>
