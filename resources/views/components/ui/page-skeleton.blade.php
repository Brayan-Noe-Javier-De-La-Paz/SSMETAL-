{{-- Esqueletos específicos por vista: cada ruta replica su geometría real (vertical/horizontal, columnas y paneles). --}}
<div
    id="ssmf-page-skeleton"
    hidden
    role="status"
    aria-busy="true"
    aria-live="polite"
    class="@container/page w-full min-w-0 space-y-5 px-4 pb-6 sm:px-6 lg:space-y-6 lg:px-8"
>
    <span class="sr-only">Cargando vista…</span>

    {{-- Cabecera común de página --}}
    <div class="flex flex-col gap-4 py-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-2 min-w-0">
            <div class="h-3 w-28 rounded-md ssmf-skeleton"></div>
            <div class="h-8 w-64 max-w-full rounded-lg ssmf-skeleton"></div>
            <div class="h-4 w-80 max-w-full rounded-md ssmf-skeleton"></div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="h-11 w-36 rounded-xl ssmf-skeleton"></div>
        </div>
    </div>

    {{-- 1. Dashboard Ejecutivo (/dashboard/ejecutivo): filtros 3 cols + 8 KPIs (2x4) + 2 paneles --}}
    <div data-skeleton-view="executive-dashboard" hidden class="space-y-5">
        <div class="glass-solid rounded-glass p-4 grid gap-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3">
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
        </div>
        <x-ui.skeleton variant="kpi" :count="8" />
        <div class="grid gap-5 lg:grid-cols-2">
            <x-ui.skeleton variant="panel" />
            <x-ui.skeleton variant="panel" />
        </div>
    </div>

    {{-- 2. Dashboard Producción (/dashboard/produccion): filtros + 4 KPIs + tabla operativa --}}
    <div data-skeleton-view="operations-dashboard" hidden class="space-y-5">
        <div class="glass-solid rounded-glass p-4 grid gap-4 sm:grid-cols-3">
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
        </div>
        <x-ui.skeleton variant="kpi" :count="4" />
        <x-ui.skeleton variant="table" :count="5" :columns="5" />
    </div>

    {{-- 3. Fusiones (/fusiones): barra semana + 4 filtros + 4 KPIs + agenda semanal 3 cols --}}
    <div data-skeleton-view="melting-planner" hidden class="space-y-5">
        <div class="glass-solid rounded-glass p-4 space-y-3">
            <div class="flex flex-wrap justify-between gap-2">
                <div class="h-10 w-56 rounded-xl ssmf-skeleton"></div>
                <div class="h-10 w-40 rounded-xl ssmf-skeleton"></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 pt-2 border-t border-white/10">
                <div class="h-11 rounded-xl ssmf-skeleton"></div>
                <div class="h-11 rounded-xl ssmf-skeleton"></div>
                <div class="h-11 rounded-xl ssmf-skeleton"></div>
                <div class="h-11 rounded-xl ssmf-skeleton"></div>
            </div>
        </div>
        <x-ui.skeleton variant="kpi" :count="4" />
        <div class="grid gap-4 lg:grid-cols-3">
            <x-ui.skeleton variant="panel" />
            <x-ui.skeleton variant="panel" />
            <x-ui.skeleton variant="panel" />
        </div>
    </div>

    {{-- 4. Piso (/piso): 4 KPIs arriba + barra filtros 2 cols + tarjetas verticales de piso --}}
    <div data-skeleton-view="floor-board" hidden class="space-y-5">
        <x-ui.skeleton variant="kpi" :count="4" />
        <div class="glass-solid rounded-glass p-4 grid gap-3 sm:grid-cols-2 max-w-2xl">
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
        </div>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <x-ui.skeleton variant="floor-card" />
            <x-ui.skeleton variant="floor-card" />
            <x-ui.skeleton variant="floor-card" />
        </div>
    </div>

    {{-- 5. Maquinados (/maquinados): 2 KPIs compactos + filtro + grid 2 columnas --}}
    <div data-skeleton-view="machining-queue" hidden class="space-y-5">
        <div class="grid grid-cols-2 gap-4 max-w-xl">
            <div class="glass-solid rounded-glass p-5 space-y-2.5">
                <div class="h-3 w-24 rounded-md ssmf-skeleton"></div>
                <div class="h-8 w-16 rounded-lg ssmf-skeleton"></div>
            </div>
            <div class="glass-solid rounded-glass p-5 space-y-2.5">
                <div class="h-3 w-24 rounded-md ssmf-skeleton"></div>
                <div class="h-8 w-16 rounded-lg ssmf-skeleton"></div>
            </div>
        </div>
        <div class="glass-solid rounded-glass p-4">
            <div class="h-11 w-full max-w-md rounded-xl ssmf-skeleton"></div>
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.skeleton variant="machining-card" />
            <x-ui.skeleton variant="machining-card" />
            <x-ui.skeleton variant="machining-card" />
            <x-ui.skeleton variant="machining-card" />
        </div>
    </div>

    {{-- 6. Flujo de Modelos (/modelos/flujo): split 12 cols (lista vertical izq + panel detalle der) --}}
    <div data-skeleton-view="model-workflow" hidden class="grid gap-4 lg:grid-cols-12 items-start">
        <div class="lg:col-span-4 space-y-3">
            <div class="glass-solid rounded-glass p-4 space-y-3">
                <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                <div class="h-20 w-full rounded-xl ssmf-skeleton"></div>
                <div class="h-20 w-full rounded-xl ssmf-skeleton"></div>
                <div class="h-20 w-full rounded-xl ssmf-skeleton"></div>
            </div>
        </div>
        <div class="lg:col-span-8 space-y-4">
            <x-ui.skeleton variant="tabs" />
        </div>
    </div>

    {{-- 7. Validación Ingeniería (/ingenieria/validacion y /ingenieria): 2 columnas PF/PM con tarjeta de documentos --}}
    <div data-skeleton-view="engineering" hidden class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @for ($col = 0; $col < 2; $col++)
            <section class="flex flex-col rounded-2xl border border-white/10 bg-white/2 p-3.5 gap-3">
                <div class="space-y-2 border-b border-white/10 pb-2.5">
                    <div class="flex items-center gap-2">
                        <div class="h-5 w-48 rounded-md ssmf-skeleton"></div>
                        <div class="h-5 w-7 rounded-full ssmf-skeleton"></div>
                    </div>
                    <div class="h-3 w-72 max-w-full rounded-md ssmf-skeleton"></div>
                </div>
                <div class="glass-solid rounded-2xl border border-white/10 p-4 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="h-5 w-36 rounded-md ssmf-skeleton"></div>
                            <div class="h-3 w-44 rounded-md ssmf-skeleton"></div>
                            <div class="h-3.5 w-52 rounded-md ssmf-skeleton"></div>
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            <div class="h-6 w-32 rounded-full ssmf-skeleton"></div>
                            <div class="h-5 w-24 rounded-full ssmf-skeleton"></div>
                        </div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/3 p-3 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="h-3 w-36 rounded-md ssmf-skeleton"></div>
                            <div class="h-9 w-36 rounded-xl ssmf-skeleton"></div>
                        </div>
                        <div class="h-12 w-full rounded-xl ssmf-skeleton"></div>
                        <div class="h-12 w-full rounded-xl ssmf-skeleton"></div>
                    </div>
                    <div class="h-20 w-full rounded-xl ssmf-skeleton"></div>
                </div>
            </section>
        @endfor
    </div>

    {{-- 8. Control de calidad (/calidad): 5 chips + 2 columnas PF y PM con tarjetas de documentos --}}
    <div data-skeleton-view="quality" hidden class="space-y-4">
        <x-ui.skeleton variant="quality-board" />
    </div>

    {{-- 8b. Almacén de modelos (/almacen/modelos): barra de pestañas + filtros + tabla --}}
    <div data-skeleton-view="warehouse" hidden class="space-y-5">
        <div class="glass-solid rounded-glass p-4 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="flex flex-wrap gap-2">
                <div class="h-11 w-48 rounded-xl ssmf-skeleton"></div>
                <div class="h-11 w-44 rounded-xl ssmf-skeleton"></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 flex-1 lg:max-w-xl">
                <div class="h-11 rounded-xl ssmf-skeleton"></div>
                <div class="h-11 rounded-xl ssmf-skeleton"></div>
            </div>
        </div>
        <x-ui.skeleton variant="table" :count="6" :columns="5" />
    </div>

    {{-- 9. Backlog (/backlog): barra filtros + 5 KPIs + tabla ancha --}}
    <div data-skeleton-view="backlog" hidden class="space-y-5">
        <div class="glass-solid rounded-glass p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
        </div>
        <div class="grid gap-4 grid-cols-2 sm:grid-cols-3 xl:grid-cols-5">
            @for ($i = 0; $i < 5; $i++)
                <div class="glass-solid rounded-glass p-5 space-y-2.5">
                    <div class="h-3 w-24 rounded-md ssmf-skeleton"></div>
                    <div class="h-8 w-20 rounded-lg ssmf-skeleton"></div>
                    <div class="h-3 w-28 rounded-md ssmf-skeleton"></div>
                </div>
            @endfor
        </div>
        <x-ui.skeleton variant="table" :count="6" :columns="6" />
    </div>

    {{-- 10. Progreso de pedidos (/pedidos/progreso): buscador 2fr/1fr + tarjetas verticales con 6 bloques --}}
    <div data-skeleton-view="order-progress-index" hidden class="space-y-5">
        <div class="glass-solid rounded-glass p-4 grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,2fr)_minmax(14rem,1fr)]">
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
        </div>
        <x-ui.skeleton variant="cards" :count="4" />
    </div>

    {{-- 11. Detalle de progreso (/pedidos/{id}/progreso): tarjeta resumen + mapa de etapas + pestañas --}}
    <div data-skeleton-view="order-progress-detail" hidden class="space-y-5">
        <div class="glass-solid rounded-glass p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="h-7 w-56 rounded-lg ssmf-skeleton"></div>
                <div class="h-7 w-28 rounded-full ssmf-skeleton"></div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                @for ($i = 0; $i < 6; $i++)
                    <div class="h-12 rounded-xl ssmf-skeleton"></div>
                @endfor
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <div class="h-11 w-32 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 w-28 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 w-28 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 w-28 rounded-xl ssmf-skeleton"></div>
        </div>
        <x-ui.skeleton variant="tabs" />
    </div>

    {{-- 12. Alta de pedido (/comercial/alta): formulario vertical unificado --}}
    <div data-skeleton-view="sales-intake" hidden class="space-y-5">
        <div class="glass-solid rounded-glass p-5 sm:p-6 space-y-6">
            <div class="h-6 w-64 rounded-md ssmf-skeleton"></div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @for ($i = 0; $i < 6; $i++)
                    <div class="space-y-2">
                        <div class="h-3 w-24 rounded-md ssmf-skeleton"></div>
                        <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                    </div>
                @endfor
            </div>
            <div class="border-t border-white/10 pt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @for ($i = 0; $i < 3; $i++)
                    <div class="space-y-2">
                        <div class="h-3 w-28 rounded-md ssmf-skeleton"></div>
                        <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                    </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- 13. Editor de pedidos (/comercial/editar): 2 paneles lado a lado --}}
    <div data-skeleton-view="order-editor" hidden class="grid gap-4 lg:grid-cols-2 items-start">
        <x-ui.skeleton variant="panel" />
        <x-ui.skeleton variant="panel" />
    </div>

    {{-- 14. Catálogos (/catalogos/*) y Usuarios (/usuarios): split 12 cols (form izq + tabla der) --}}
    <div data-skeleton-view="catalog-users" hidden class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-4 glass-solid rounded-glass p-5 space-y-4">
            <div class="h-5 w-40 rounded-md ssmf-skeleton"></div>
            @for ($i = 0; $i < 5; $i++)
                <div class="space-y-2">
                    <div class="h-3 w-24 rounded-md ssmf-skeleton"></div>
                    <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
                </div>
            @endfor
            <div class="h-11 w-full rounded-xl ssmf-skeleton"></div>
        </div>
        <div class="lg:col-span-8">
            <x-ui.skeleton variant="table" :count="7" :columns="4" />
        </div>
    </div>

    {{-- 15. Reportes (/reportes) y Bitácora (/admin/bitacora): filtros + tabla completa --}}
    <div data-skeleton-view="reports-audit" hidden class="space-y-5">
        <div class="glass-solid rounded-glass p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
            <div class="h-11 rounded-xl ssmf-skeleton"></div>
        </div>
        <x-ui.skeleton variant="table" :count="7" :columns="5" />
    </div>
</div>
