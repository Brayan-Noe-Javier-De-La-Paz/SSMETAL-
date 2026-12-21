@php
    use App\Support\Modules;

    $user = auth()->user();
    $counts = $navCounts ?? [];

    $sections = [
        [
            'step' => null,
            'title' => 'Tableros',
            'items' => array_values(array_filter([
                [
                    'label' => 'Panel general',
                    'route' => 'dashboard.executive',
                    'href' => route('dashboard.executive'),
                    'active' => request()->routeIs('dashboard.executive'),
                    'icon' => 'view.executive',
                    'count' => 0,
                    'visible' => Modules::enabled('executive_dashboard') && ($user?->canViewExecutive() ?? false),
                ],
                [
                    'label' => 'Producción hoy',
                    'route' => 'dashboard.operations',
                    'href' => route('dashboard.operations'),
                    'active' => request()->routeIs('dashboard.operations'),
                    'icon' => 'view.operations',
                    'count' => 0,
                    'visible' => Modules::enabled('operations_dashboard'),
                ],
                [
                    'label' => 'Progreso de pedidos',
                    'route' => 'orders.progress.index',
                    'href' => route('orders.progress.index'),
                    'active' => request()->routeIs('orders.progress*'),
                    'icon' => 'nav.order_progress',
                    'count' => 0,
                    'visible' => Modules::enabled('order_progress'),
                ],
            ], fn (array $item): bool => $item['visible'])),
        ],
        [
            'step' => '01',
            'title' => 'Comercial y Planeación',
            'items' => array_values(array_filter([
                [
                    'label' => 'Backlog de pedidos',
                    'route' => 'backlog',
                    'href' => route('backlog'),
                    'active' => request()->routeIs('backlog', 'orders.create', 'orders.edit'),
                    'icon' => 'nav.orders',
                    'count' => (int) ($counts['backlog'] ?? 0),
                    'visible' => Modules::enabled('backlog'),
                ],
                [
                    'label' => 'Nuevo pedido',
                    'route' => 'sales.intake',
                    'href' => route('sales.intake'),
                    'active' => request()->routeIs('sales.*'),
                    'icon' => 'view.order_new',
                    'count' => 0,
                    'visible' => Modules::enabled('sales_intake') && ($user?->canManage() ?? false),
                ],
                [
                    'label' => 'Editar pedidos',
                    'route' => 'orders.editor',
                    'href' => route('orders.editor'),
                    'active' => request()->routeIs('orders.editor'),
                    'icon' => 'nav.order_editor',
                    'count' => 0,
                    'visible' => Modules::enabled('order_editor') && ($user?->canManage() ?? false),
                ],
            ], fn (array $item): bool => $item['visible'])),
        ],
        [
            'step' => '02',
            'title' => 'Modelos, Calidad e Ingeniería',
            'items' => array_values(array_filter([
                [
                    'label' => 'Dibujos y modelos',
                    'route' => 'models.workflow',
                    'href' => route('models.workflow'),
                    'active' => request()->routeIs('models.*'),
                    'icon' => 'nav.models_flow',
                    'count' => (int) ($counts['models_flow'] ?? 0),
                    'visible' => Modules::enabled('models_workflow'),
                ],
                [
                    'label' => 'Validación de Ingeniería',
                    'route' => 'engineering.validation',
                    'href' => route('engineering.validation'),
                    'active' => request()->routeIs('engineering.validation'),
                    'icon' => 'nav.engineering_validation',
                    'count' => (int) ($counts['engineering_validation'] ?? 0),
                    'visible' => Modules::enabled('engineering_validation'),
                ],
                [
                    'label' => 'Control de calidad',
                    'route' => 'quality.center',
                    'href' => route('quality.center'),
                    'active' => request()->routeIs('quality.center'),
                    'icon' => 'nav.quality',
                    'count' => (int) ($counts['quality'] ?? 0),
                    'visible' => Modules::anyEnabled(['quality_gate1', 'quality_gate2']),
                ],
                [
                    'label' => 'Hoja de proceso',
                    'route' => 'engineering.index',
                    'href' => route('engineering.index'),
                    'active' => request()->routeIs('engineering.index'),
                    'icon' => 'nav.engineering',
                    'count' => (int) ($counts['engineering'] ?? 0),
                    'visible' => Modules::enabled('engineering_sheet'),
                ],
            ], fn (array $item): bool => $item['visible'])),
        ],
        [
            'step' => '03',
            'title' => 'Producción',
            'items' => array_values(array_filter([
                [
                    'label' => 'Nueva orden de trabajo',
                    'route' => 'work-orders.create',
                    'href' => route('work-orders.create'),
                    'active' => request()->routeIs('work-orders.create'),
                    'icon' => 'view.work_order_new',
                    'count' => 0,
                    'visible' => Modules::enabled('production_ots') && ($user?->canOperate() ?? false),
                ],
                [
                    'label' => 'Armador de fusiones',
                    'route' => 'melts.planner',
                    'href' => route('melts.planner'),
                    'active' => request()->routeIs('melts.*'),
                    'icon' => 'nav.melting_planner',
                    'count' => (int) ($counts['melts_today'] ?? 0),
                    'visible' => Modules::enabled('melting_planner'),
                ],
                [
                    'label' => 'Moldeo y Vaciado',
                    'route' => 'floor.board',
                    'href' => route('floor.board'),
                    'active' => request()->routeIs('floor.*'),
                    'icon' => 'nav.molding',
                    'count' => 0,
                    'visible' => Modules::enabled('floor_board'),
                ],
                [
                    'label' => 'Proceso de fundición',
                    'route' => 'process',
                    'href' => route('process'),
                    'active' => request()->routeIs('process'),
                    'icon' => 'nav.furnaces',
                    'count' => (int) ($counts['process'] ?? 0),
                    'visible' => Modules::enabled('casting_process'),
                ],
                [
                    'label' => 'Maquinados',
                    'route' => 'machining.queue',
                    'href' => route('machining.queue'),
                    'active' => request()->routeIs('machining.*'),
                    'icon' => 'nav.machining',
                    'count' => (int) ($counts['machining'] ?? 0),
                    'visible' => Modules::enabled('machining'),
                ],
                [
                    'label' => 'Órdenes terminadas',
                    'route' => 'terminado',
                    'href' => route('terminado'),
                    'active' => request()->routeIs('terminado'),
                    'icon' => 'nav.completed',
                    'count' => 0,
                    'visible' => Modules::enabled('completed_orders'),
                ],
            ], fn (array $item): bool => $item['visible'])),
        ],
        [
            'step' => '04',
            'title' => 'Reportes',
            'items' => array_values(array_filter([
                [
                    'label' => 'Reportes',
                    'route' => 'reports.index',
                    'href' => route('reports.index'),
                    'active' => request()->routeIs('reports.*'),
                    'icon' => 'nav.reports',
                    'count' => 0,
                    'visible' => Modules::enabled('reports'),
                ],
            ], fn (array $item): bool => $item['visible'])),
        ],
        [
            'step' => null,
            'title' => 'Administración',
            'items' => array_values(array_filter([
                [
                    'label' => 'Almacén de modelos',
                    'route' => 'warehouse.models',
                    'href' => route('warehouse.models'),
                    'active' => request()->routeIs('warehouse.*'),
                    'icon' => 'nav.warehouse',
                    'count' => 0,
                    'visible' => Modules::enabled('warehouse_models'),
                ],
                [
                    'label' => 'Catálogos',
                    'route' => 'catalogs.index',
                    'href' => route('catalogs.index', 'clientes'),
                    'active' => request()->routeIs('catalogs.*'),
                    'icon' => 'nav.catalogs',
                    'count' => 0,
                    'visible' => Modules::enabled('admin') && ($user?->canManage() ?? false),
                ],
                [
                    'label' => 'Usuarios',
                    'route' => 'users.index',
                    'href' => route('users.index'),
                    'active' => request()->routeIs('users.*'),
                    'icon' => 'nav.users',
                    'count' => 0,
                    'visible' => Modules::enabled('admin') && ($user?->canManageUsers() ?? false),
                ],
                [
                    'label' => 'Bitácora',
                    'route' => 'admin.audit',
                    'href' => route('admin.audit'),
                    'active' => request()->routeIs('admin.audit'),
                    'icon' => 'nav.audit',
                    'count' => 0,
                    'visible' => Modules::enabled('admin') && ($user?->canManageUsers() ?? false),
                ],
            ], fn (array $item): bool => $item['visible'])),
        ],
    ];

    $sections = array_values(array_filter($sections, fn (array $s): bool => $s['items'] !== []));
@endphp

{{-- Backdrop móvil --}}
<div
    x-show="mobileMenu"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    x-on:click="mobileMenu = false"
    class="fixed inset-0 z-40 bg-ink-950/75 backdrop-blur-xs lg:hidden"
    aria-hidden="true"
></div>

{{-- Drawer móvil (< lg) --}}
<aside
    x-show="mobileMenu"
    x-cloak
    x-transition:enter="transition ease-out duration-[240ms]"
    x-transition:enter-start="-translate-x-full"
    x-transition:enter-end="translate-x-0"
    x-transition:leave="transition ease-in duration-[160ms]"
    x-transition:leave-start="translate-x-0"
    x-transition:leave-end="-translate-x-full"
    x-on:keydown.escape.window="mobileMenu = false"
    class="fixed inset-y-0 left-0 z-50 w-80 max-w-[85vw] glass-modal bg-ink-950/90! border-0! border-r! border-white/10! flex flex-col lg:hidden no-print"
    aria-label="Navegación principal móvil"
>
    <div class="flex items-center justify-between gap-3 px-4 h-16 border-b border-white/10 shrink-0">
        <a href="{{ route('backlog') }}" wire:navigate class="flex items-center gap-3 min-w-0" title="SS Metal Foundry / Steel Fused Solutions">
            <img src="{{ asset('Imagenes/Logo.png') }}" alt="SS Metal Foundry" class="h-8 w-auto object-contain shrink-0">
            <div class="min-w-0">
                <div class="text-sm font-bold tracking-wide text-slate-50 whitespace-nowrap">SSMF <span class="text-fire-500">/</span> SFS</div>
                <div class="text-meta truncate">Control de producción</div>
            </div>
        </a>
        <button
            type="button"
            x-on:click="mobileMenu = false"
            aria-label="Cerrar menú"
            class="inline-flex items-center justify-center rounded-xl min-h-11 min-w-11 text-slate-300 hover:bg-white/5 cursor-pointer"
        >
            <x-ui.icon name="action.close" size="md" />
        </button>
    </div>

    <nav wire:navigate:scroll class="flex-1 overflow-y-auto px-3.5 py-5 space-y-5">
        @foreach ($sections as $section)
            <div class="space-y-1.5">
                <div class="px-3 pb-1 flex items-center gap-2 text-label">
                    @if ($section['step'])
                        <span class="inline-flex items-center justify-center rounded-md border border-ember-500/35 bg-ember-500/12 px-1.5 py-0.5 text-[11px] font-bold text-ember-400 tabular-nums">{{ $section['step'] }}</span>
                    @endif
                    <span>{{ $section['title'] }}</span>
                </div>
                <div @class(['space-y-1', 'border-l border-white/10 ml-3 pl-2' => (bool) $section['step']])>
                    @foreach ($section['items'] as $item)
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['active'])
                                aria-current="page"
                                x-on:click.prevent="mobileMenu = false; window.ssmfToast ? window.ssmfToast('Ya te encuentras en {{ addslashes($item['label']) }}.', 'info') : $dispatch('toast', { type: 'info', message: 'Ya te encuentras en {{ addslashes($item['label']) }}.' })"
                            @else
                                wire:navigate
                                x-on:click="mobileMenu = false"
                            @endif
                            class="ssmf-nav group flex items-center justify-between gap-2 px-3 min-h-11 floor:min-h-12 rounded-xl text-body font-medium {{ $item['active'] ? 'bg-linear-135 from-ember-500 to-ember-600 text-slate-50 font-semibold border border-ember-400/70 shadow-glow' : 'text-slate-300 hover:text-ember-400 hover:bg-ember-500/8 hover:border-ember-500/15 border border-transparent' }}"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <x-ui.icon :name="$item['icon']" size="md" class="{{ $item['active'] ? 'text-slate-50' : 'text-slate-400 group-hover:text-ember-400/80 transition-colors' }}" />
                                <span class="min-w-0 truncate">{{ $item['label'] }}</span>
                            </span>
                            @if (($item['count'] ?? 0) > 0)
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums {{ $item['active'] ? 'bg-ink-950/30 text-slate-50' : 'bg-white/10 text-slate-200' }}">{{ $item['count'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>
</aside>

{{-- Espaciador fijo de 80px en escritorio para que el menú desplegable flote encima sin recorrer las vistas --}}
<div class="hidden lg:block w-20 shrink-0 no-print" aria-hidden="true"></div>

{{-- Sidebar escritorio (lg+) en capa superior fija: se despliega al pasar el mouse y se cierra al salir --}}
<aside
    :class="collapsed ? 'w-20 cursor-pointer' : 'w-72 xl:w-80 shadow-2xl'"
    x-on:mouseenter="collapsed = false"
    x-on:mouseleave="collapsed = true"
    x-on:click="if (collapsed && ! $event.target.closest('a, button')) { collapsed = false; }"
    x-on:click.outside="if (! collapsed) { collapsed = true; }"
    x-on:keydown.escape.window="if (! collapsed) { collapsed = true; }"
    class="hidden lg:flex flex-col fixed inset-y-0 left-0 h-dvh glass-3 bg-ink-950/80! border-0! border-r! border-white/10! transition-[width] duration-200 ease-out z-40 no-print"
    aria-label="Navegación principal"
>
    <div
        class="flex items-center gap-2 h-16 border-b border-white/10 shrink-0"
        :class="collapsed ? 'justify-center px-2' : 'justify-start px-4'"
    >
        <a href="{{ route('backlog') }}" wire:navigate.hover class="flex items-center gap-2.5 xl:gap-3 min-w-0" title="SS Metal Foundry / Steel Fused Solutions">
            <img src="{{ asset('Imagenes/Logo.png') }}" alt="SS Metal Foundry" class="h-7 xl:h-8 w-auto object-contain shrink-0">
            <div x-show="!collapsed" class="min-w-0">
                <div class="text-sm font-bold tracking-wide text-slate-50 whitespace-nowrap">SSMF <span class="text-fire-500">/</span> SFS</div>
                <div class="text-meta truncate">Control de producción</div>
            </div>
        </a>
    </div>

    <nav wire:navigate:scroll class="flex-1 overflow-y-auto px-3 py-5 space-y-5">
        @foreach ($sections as $section)
            <div class="space-y-1.5">
                <div x-show="!collapsed" class="px-3 pb-1 flex items-center gap-2 text-label">
                    @if ($section['step'])
                        <span class="inline-flex items-center justify-center rounded-md border border-ember-500/35 bg-ember-500/12 px-1.5 py-0.5 text-[11px] font-bold text-ember-400 tabular-nums">{{ $section['step'] }}</span>
                    @endif
                    <span>{{ $section['title'] }}</span>
                </div>
                <div :class="collapsed ? 'space-y-1' : '{{ $section['step'] ? 'space-y-1 border-l border-white/10 ml-3 pl-2' : 'space-y-1' }}'">
                    @foreach ($section['items'] as $item)
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['active'])
                                aria-current="page"
                                x-on:click.prevent="window.ssmfToast ? window.ssmfToast('Ya te encuentras en {{ addslashes($item['label']) }}.', 'info') : $dispatch('toast', { type: 'info', message: 'Ya te encuentras en {{ addslashes($item['label']) }}.' })"
                            @else
                                wire:navigate.hover
                                x-on:click="collapsed = true"
                            @endif
                            :title="collapsed ? '{{ $item['label'] }}' : ''"
                            class="ssmf-nav group flex items-center justify-between gap-2 px-3 min-h-11 floor:min-h-12 rounded-xl text-body font-medium {{ $item['active'] ? 'bg-linear-135 from-ember-500 to-ember-600 text-slate-50 font-semibold border border-ember-400/70 shadow-glow' : 'text-slate-300 hover:text-ember-400 hover:bg-ember-500/8 hover:border-ember-500/15 border border-transparent' }}"
                            :class="collapsed ? 'justify-center px-0' : ''"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <x-ui.icon :name="$item['icon']" size="md" class="{{ $item['active'] ? 'text-slate-50' : 'text-slate-400 group-hover:text-ember-400/80 transition-colors' }}" />
                                <span x-show="!collapsed" class="min-w-0 truncate">{{ $item['label'] }}</span>
                            </span>
                            @if (($item['count'] ?? 0) > 0)
                                <span x-show="!collapsed" class="rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums {{ $item['active'] ? 'bg-ink-950/30 text-slate-50' : 'bg-white/10 text-slate-300' }}">
                                    {{ $item['count'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>
</aside>
