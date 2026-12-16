<?php

namespace App\Support\Ui;

/**
 * Metadatos por ruta nombrada para la barra superior (icono y título de respaldo).
 * Fuente única para que el topbar muestre siempre el icono y nombre de la vista activa.
 */
final class ViewMeta
{
    private const DEFAULT_ICON = 'nav.brand';

    private const DEFAULT_TITLE = 'Control de producción';

    /** @var array<string, array{icon: string, title: string}> */
    private const ROUTES = [
        'dashboard.executive' => ['icon' => 'view.executive', 'title' => 'Panel general'],
        'dashboard.operations' => ['icon' => 'view.operations', 'title' => 'Producción hoy'],
        'backlog' => ['icon' => 'view.orders', 'title' => 'Backlog de pedidos'],
        'orders.progress.index' => ['icon' => 'view.order_progress', 'title' => 'Progreso de pedidos'],
        'orders.progress' => ['icon' => 'view.order_progress', 'title' => 'Progreso del pedido'],
        'sales.intake' => ['icon' => 'view.order_new', 'title' => 'Nuevo pedido'],
        'orders.editor' => ['icon' => 'view.order_editor', 'title' => 'Editar pedidos'],
        'orders.create' => ['icon' => 'view.order_new', 'title' => 'Nuevo pedido'],
        'orders.edit' => ['icon' => 'view.order_edit', 'title' => 'Editar pedido'],
        'work-orders.create' => ['icon' => 'view.work_order_new', 'title' => 'Nueva orden de trabajo'],
        'melts.planner' => ['icon' => 'view.melting_planner', 'title' => 'Armador de fusiones'],
        'floor.board' => ['icon' => 'view.molding', 'title' => 'Moldeo y Vaciado'],
        'machining.queue' => ['icon' => 'view.machining', 'title' => 'Maquinados'],
        'process' => ['icon' => 'view.process', 'title' => 'Proceso de fundición'],
        'terminado' => ['icon' => 'view.completed', 'title' => 'Órdenes terminadas'],
        'warehouse.models' => ['icon' => 'view.warehouse', 'title' => 'Almacén de modelos'],
        'models.workflow' => ['icon' => 'view.models_flow', 'title' => 'Dibujos y modelos'],
        'engineering.validation' => ['icon' => 'view.engineering_validation', 'title' => 'Validación de Ingeniería'],
        'engineering.index' => ['icon' => 'view.engineering', 'title' => 'Hoja de proceso'],
        'quality.center' => ['icon' => 'view.quality', 'title' => 'Control de calidad'],
        'reports.index' => ['icon' => 'view.reports', 'title' => 'Reportes'],
        'reports.print' => ['icon' => 'view.quality', 'title' => 'Histórico y calidad'],
        'catalogs.index' => ['icon' => 'view.catalogs', 'title' => 'Catálogos'],
        'users.index' => ['icon' => 'view.users', 'title' => 'Usuarios'],
        'admin.audit' => ['icon' => 'view.audit', 'title' => 'Bitácora del sistema'],
        'ui.showcase' => ['icon' => 'action.density', 'title' => 'Sistema de Diseño Glassmorphism'],
    ];

    public static function icon(?string $routeName = null): string
    {
        $name = $routeName ?? request()->route()?->getName();

        return $name !== null && isset(self::ROUTES[$name])
            ? self::ROUTES[$name]['icon']
            : self::DEFAULT_ICON;
    }

    public static function title(?string $routeName = null): string
    {
        $name = $routeName ?? request()->route()?->getName();

        return $name !== null && isset(self::ROUTES[$name])
            ? self::ROUTES[$name]['title']
            : self::DEFAULT_TITLE;
    }

    /** @return array<string, array{icon: string, title: string}> */
    public static function all(): array
    {
        return self::ROUTES;
    }
}
