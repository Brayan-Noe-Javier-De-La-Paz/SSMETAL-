<?php

/*
|--------------------------------------------------------------------------
| Alcance activo de módulos (Feature Flags de SSMF · SFS)
|--------------------------------------------------------------------------
| Controla qué secciones aparecen en el menú lateral y qué botones/pestañas
| de flujo aparecen en las vistas activas.
|
| REGLA IMPORTANTE:
| Los módulos en `false` están PAUSADOS visualmente mientras se valida el
| flujo del diagrama principal (Ventas → Modelo/Acreditación → Calidad G1 →
| Hoja de proceso). NO eliminar código, rutas ni migraciones de módulos en
| `false` hasta confirmación expresa del usuario.
*/

return [
    // Tableros superiores y seguimiento
    'executive_dashboard' => true,  // Panel general (/dashboard/ejecutivo)
    'operations_dashboard' => true, // Producción hoy (/dashboard/produccion)
    'order_progress' => true,       // Progreso de pedidos (/pedidos/progreso)

    // 01 · Comercial y Planeación
    'backlog' => true,              // Backlog de pedidos (/backlog)
    'sales_intake' => true,         // Nuevo pedido (/comercial/alta)
    'order_editor' => true,         // Editar pedidos ya generados (/comercial/editar)

    // 02 · Modelos, Calidad e Ingeniería (flujo del diagrama actual)
    'models_workflow' => true,        // Flujo dinámico de modelos (/modelos/flujo)
    'engineering_validation' => true, // 1ª Validación de Ingeniería (/ingenieria/validacion)
    'warehouse_models' => true,       // Almacén de modelos (/almacen/modelos) — Catálogo e inventario físico desacoplado
    'quality_gate1' => true,          // Control de calidad · Compuerta 1 (/calidad)
    'engineering_sheet' => true,      // Hoja de proceso · Ingeniería (/ingenieria)

    // Administración
    'admin' => true,                // Catálogos, Usuarios, Bitácora

    // ----------------------------------------------------------------------
    // Módulos PAUSADOS de momento (no borrar; activar a `true` cuando toque)
    // ----------------------------------------------------------------------
    'production_ots' => false,      // Levantar OT / Nueva orden de trabajo (/ots/nueva)
    'melting_planner' => false,     // Armador de fusiones (/fusiones)
    'floor_board' => false,         // Moldeo y Vaciado (/piso)
    'casting_process' => false,     // Proceso de fundición (/proceso)
    'machining' => false,           // Maquinados (/maquinados y decisión en progreso)
    'completed_orders' => false,    // Órdenes terminadas (/terminadas)
    'quality_gate2' => false,       // Compuerta 2 · Inspección final (/calidad?compuerta=inspecciones)
    'quality_formats' => false,     // Pestaña independiente de formatos oficiales (/calidad?compuerta=formatos)
    'warehouse_shipping' => false,  // Logística y embarque (/almacen/modelos?vista=embarques)
    'reports' => false,             // Centro de reportes (/reportes)
];

