@php
    $user = auth()->user();

    $sections = [
        [
            'title' => 'Tableros',
            'items' => array_values(array_filter([
                [
                    'label' => 'Dashboard ejecutivo',
                    'route' => 'dashboard.executive',
                    'href' => route('dashboard.executive'),
                    'active' => request()->routeIs('dashboard.executive'),
                    'icon' => 'view.executive',
                    'visible' => $user?->canViewExecutive() ?? false,
                ],
                [
                    'label' => 'Producción hoy',
                    'route' => 'dashboard.operations',
                    'href' => route('dashboard.operations'),
                    'active' => request()->routeIs('dashboard.operations'),
                    'icon' => 'view.operations',
                    'visible' => true,
                ],
            ], fn (array $item): bool => $item['visible'])),
        ],
        [
            'title' => 'Planeación',
            'items' => array_values(array_filter([
                [
                    'label' => 'Backlog',
                    'route' => 'backlog',
                    'href' => route('backlog'),
                    'active' => request()->routeIs('backlog', 'orders.*'),
                    'icon' => 'nav.orders',
                    'visible' => true,
                ],
                [
                    'label' => 'Ventas / Alta pedido',
                    'route' => 'sales.intake',
                    'href' => route('sales.intake'),
                    'active' => request()->routeIs('sales.*'),
                    'icon' => 'view.order_new',
                    'visible' => $user?->canManage() ?? false,
                ],
                [
                    'label' => 'Alta de OT',
                    'route' => 'work-orders.create',
                    'href' => route('work-orders.create'),
                    'active' => request()->routeIs('work-orders.create'),
                    'icon' => 'view.work_order_new',
                    'visible' => $user?->canOperate() ?? false,
                ],
            ], fn (array $item): bool => $item['visible'])),
        ],
        [
            'title' => 'Producción',
            'items' => [
                [
                    'label' => 'Armador de fusiones',
                    'route' => 'melts.planner',
                    'href' => route('melts.planner'),
                    'active' => request()->routeIs('melts.*'),
                    'icon' => 'nav.melting_planner',
                ],
                [
                    'label' => 'Moldeo y Vaciado',
                    'route' => 'floor.board',
                    'href' => route('floor.board'),
                    'active' => request()->routeIs('floor.*'),
                    'icon' => 'nav.molding',
                ],
                [
                    'label' => 'Maquinados',
                    'route' => 'machining.queue',
                    'href' => route('machining.queue'),
                    'active' => request()->routeIs('machining.*'),
                    'icon' => 'nav.machining',
                ],
                [
                    'label' => 'Proceso de fundición',
                    'route' => 'process',
                    'href' => route('process'),
                    'active' => request()->routeIs('process'),
                    'icon' => 'nav.furnaces',
                ],
                [
                    'label' => 'OTs terminadas',
                    'route' => 'terminado',
                    'href' => route('terminado'),
                    'active' => request()->routeIs('terminado'),
                    'icon' => 'nav.completed',
                ],
            ],
        ],
        [
            'title' => 'Almacén e Ingeniería',
            'items' => [
                [
                    'label' => 'Almacén de modelos',
                    'route' => 'warehouse.models',
                    'href' => route('warehouse.models'),
                    'active' => request()->routeIs('warehouse.*'),
                    'icon' => 'nav.warehouse',
                ],
                [
                    'label' => 'Ingeniería · PDF/DWG',
                    'route' => 'engineering.index',
                    'href' => route('engineering.index'),
                    'active' => request()->routeIs('engineering.*'),
                    'icon' => 'nav.engineering',
                ],
            ],
        ],
        [
            'title' => 'Calidad y Reportes',
            'items' => [
                [
                    'label' => 'Calidad (Compuertas)',
                    'route' => 'quality.center',
                    'href' => route('quality.center'),
                    'active' => request()->routeIs('quality.center'),
                    'icon' => 'nav.quality',
                ],
                [
                    'label' => 'Reportes',
                    'route' => 'reports.index',
                    'href' => route('reports.index'),
                    'active' => request()->routeIs('reports.*'),
                    'icon' => 'nav.reports',
                ],
            ],
        ],
        [
            'title' => 'Administración',
            'items' => array_values(array_filter([
                [
                    'label' => 'Catálogos',
                    'route' => 'catalogs.index',
                    'href' => route('catalogs.index', 'clientes'),
                    'active' => request()->routeIs('catalogs.*'),
                    'icon' => 'nav.catalogs',
                    'visible' => $user?->canManage() ?? false,
                ],
                [
                    'label' => 'Usuarios',
                    'route' => 'users.index',
                    'href' => route('users.index'),
                    'active' => request()->routeIs('users.*'),
                    'icon' => 'nav.users',
                    'visible' => $user?->canManageUsers() ?? false,
                ],
                [
                    'label' => 'Bitácora',
                    'route' => 'admin.audit',
                    'href' => route('admin.audit'),
                    'active' => request()->routeIs('admin.audit'),
                    'icon' => 'nav.audit',
                    'visible' => $user?->canManageUsers() ?? false,
                ],
                [
                    'label' => 'Sistema UI',
                    'route' => 'ui.showcase',
                    'href' => \Illuminate\Support\Facades\Route::has('ui.showcase') ? route('ui.showcase') : '#',
                    'active' => request()->routeIs('ui.showcase'),
                    'icon' => 'action.density',
                    'visible' => app()->environment('local') && \Illuminate\Support\Facades\Route::has('ui.showcase'),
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
    x-on:click="mobileMenu = false"
    class="fixed inset-0 z-40 bg-ink-950/75 backdrop-blur-xs lg:hidden"
    aria-hidden="true"
></div>

{{-- Drawer móvil (< lg) --}}
<aside
    x-show="mobileMenu"
    x-cloak
    x-on:keydown.escape.window="mobileMenu = false"
    class="fixed inset-y-0 left-0 z-50 w-80 max-w-[85vw] glass-modal border-r border-white/10 flex flex-col lg:hidden no-print"
    aria-label="Navegación principal móvil"
>
    <div class="flex items-center justify-between gap-3 px-4 h-16 border-b border-white/10 shrink-0">
        <a href="{{ route('backlog') }}" class="flex items-center gap-3 min-w-0" title="SS Metal Foundry / Steel Fused Solutions">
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

    <nav class="flex-1 overflow-y-auto px-3.5 py-5 space-y-6">
        @foreach ($sections as $section)
            <div class="space-y-1.5">
                <div class="px-3 pb-1 text-label">{{ $section['title'] }}</div>
                @foreach ($section['items'] as $item)
                    <a
                        href="{{ $item['href'] }}"
                        x-on:click="mobileMenu = false"
                        class="flex items-center gap-3 px-3 min-h-11 floor:min-h-12 rounded-xl text-body font-medium transition-colors {{ $item['active'] ? 'bg-ember-500/15 text-ember-400 border border-ember-500/30' : 'text-slate-300 hover:text-slate-50 hover:bg-white/5 border border-transparent' }}"
                    >
                        <x-ui.icon :name="$item['icon']" size="md" class="{{ $item['active'] ? 'text-ember-400' : 'text-slate-400' }}" />
                        <span class="min-w-0 truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
</aside>

{{-- Sidebar escritorio (lg+) --}}
<aside
    :class="collapsed ? 'w-20' : 'w-72 xl:w-80'"
    class="hidden lg:flex flex-col sticky top-0 h-dvh glass-3 border-r border-white/10 shrink-0 transition-[width] duration-200 z-30 no-print"
    aria-label="Navegación principal"
>
    <div
        class="flex items-center gap-2 h-16 border-b border-white/10 shrink-0"
        :class="collapsed ? 'justify-center px-2' : 'justify-between px-4'"
    >
        <a x-show="!collapsed" href="{{ route('backlog') }}" class="flex items-center gap-2.5 xl:gap-3 min-w-0" title="SS Metal Foundry / Steel Fused Solutions">
            <img src="{{ asset('Imagenes/Logo.png') }}" alt="SS Metal Foundry" class="h-7 xl:h-8 w-auto object-contain shrink-0">
            <div class="min-w-0">
                <div class="text-sm font-bold tracking-wide text-slate-50 whitespace-nowrap">SSMF <span class="text-fire-500">/</span> SFS</div>
                <div class="text-meta truncate">Control de producción</div>
            </div>
        </a>
        <button
            type="button"
            x-on:click="toggleCollapse()"
            :aria-label="collapsed ? 'Expandir menú lateral' : 'Colapsar menú lateral'"
            :title="collapsed ? 'Expandir menú' : 'Colapsar menú'"
            class="inline-flex items-center justify-center rounded-xl min-h-10 min-w-10 text-slate-400 hover:text-slate-100 hover:bg-white/5 cursor-pointer shrink-0"
        >
            <span x-show="!collapsed"><x-ui.icon name="nav.collapse" size="sm" /></span>
            <span x-show="collapsed" x-cloak><x-ui.icon name="nav.expand" size="sm" /></span>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
        @foreach ($sections as $section)
            <div class="space-y-1.5">
                <div x-show="!collapsed" class="px-3 pb-1 text-label">{{ $section['title'] }}</div>
                @foreach ($section['items'] as $item)
                    <a
                        href="{{ $item['href'] }}"
                        :title="collapsed ? '{{ $item['label'] }}' : ''"
                        class="flex items-center gap-3 px-3 min-h-11 floor:min-h-12 rounded-xl text-body font-medium transition-colors {{ $item['active'] ? 'bg-ember-500/15 text-ember-400 border border-ember-500/30' : 'text-slate-300 hover:text-slate-50 hover:bg-white/5 border border-transparent' }}"
                        :class="collapsed ? 'justify-center px-0' : ''"
                    >
                        <x-ui.icon :name="$item['icon']" size="md" class="{{ $item['active'] ? 'text-ember-400' : 'text-slate-400' }}" />
                        <span x-show="!collapsed" class="min-w-0 truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
</aside>

