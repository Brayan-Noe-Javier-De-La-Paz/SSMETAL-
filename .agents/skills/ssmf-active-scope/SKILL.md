---
name: ssmf-active-scope
description: >-
  Define qué módulos de SSMF · SFS están ACTIVOS vs PAUSADOS temporalmente mediante
  config/ssmf_modules.php y App\Support\Modules, cómo reactivar cada uno paso a paso
  y la prohibición de borrar código pausado hasta confirmación expresa del usuario.
version: 1.2.0
---

# SSMF · SFS — Alcance Activo y Módulos Pausados

## 1. Cuándo usar esta skill

Léela **siempre** antes de:
- Agregar o quitar elementos del menú lateral (`sidebar.blade.php`), botones o pestañas en vistas.
- Decidir si una funcionalidad entra en el alcance actual o pertenece a una etapa pausada.
- Proponer limpieza o eliminación de módulos, rutas o controladores existentes.

---

## 2. Flujo objetivo activo hoy (Diagrama del pizarrón)

El cliente pidió enfocar la operación visual únicamente en el tramo del diagrama validado, junto con los tableros principales y el backlog:

1. **Tableros superiores:**
   - **Panel general** (`/dashboard/ejecutivo`)
   - **Producción hoy** (`/dashboard/produccion`)
   - **Progreso de pedidos** (`/pedidos/progreso` y `/pedidos/{order}/progreso`)
2. **01 · Comercial y Planeación:**
   - **Backlog de pedidos** (`/backlog`)
   - **Nuevo pedido** (`/comercial/alta`)
3. **02 · Modelos, Calidad e Ingeniería (flujo secuencial certificado):**
   - **Nuevo pedido (`/comercial/alta`):** exige **OC Interna obligatoria y única globalmente**; genera automáticamente el **PDF de OC Interna** (con nivel de fundición) visible en la columna **Archivos** del Backlog.
   - **Flujo de modelos (`/modelos/flujo`, `models.workflow`):** vista dedicada exclusivamente a dibujo inicial (acreditación o envío a levantamiento con Ingeniería), foto física del modelo del cliente, fabricación de modelo y atención de correcciones de CAR/SCAR:
     - **Sin modelo:** Dibujo acreditado (o envío a Ingeniería para levantamiento; regla: sin dibujo no se fabrica) → Fabricación de modelo → envío a **Validación de Ingeniería (`/ingenieria/validacion`)**.
     - **Con modelo del cliente:** Foto física de acreditación → envío a **Validación de Ingeniería (`/ingenieria/validacion`)**.
     - **Regla estricta por vista:** `/modelos/flujo` **nunca** ejecuta validación de Ingeniería, liberación de Calidad ni carga el dibujo de levantamiento de Ingeniería; cuando el pedido está en turno de otra área muestra tarjeta de estado con enlace directo a la vista dueña.
   - **Validación de Ingeniería (`/ingenieria/validacion`, `engineering.validation`):** 1ª validación técnica obligatoria de Ingeniería sobre el modelo acreditado/fabricado antes de enviarlo a Control de calidad (exige Dibujo de modelo si `es_proyecto_nuevo = true`).
   - **Control de calidad (`/calidad`, `quality.center`):** 2ª validación definitiva donde Calidad dictamina la liberación de modelos que ya aprobaron la 1ª validación de Ingeniería:
     - **No libera:** genera **CAR** con origen atómico (`fabricacion_interna`, `dano_almacen` o `dano_cliente`) o **SCAR** (`proveedor_externo` obligatorio) y regresa a corrección en `/modelos/flujo` hasta liberar.
     - **Sí libera:** avanza a **Hoja de proceso (`/ingenieria`)** (o cierra si es pedido `Solo Modelo`).
   - **Hoja de proceso (`/ingenieria`, `engineering.index`):** único lugar donde Ingeniería atiende el levantamiento de dibujo (`estado=drawing`) y elabora/aprueba la Hoja de Proceso (habilitando Planeación).
   - **Almacén de modelos (`/almacen/modelos`):** desacoplado del flujo principal; opera únicamente como catálogo e inventario físico independiente bajo **Administración**.
4. **Administración:** Catálogos, Usuarios y Bitácora.

---

## 3. Inventario de módulos (`config/ssmf_modules.php` + `App\Support\Modules`)

### A. Módulos activos (`true`)

| Clave en `config/ssmf_modules.php` | Vista / Pantalla | Ruta(s) |
|---|---|---|
| `executive_dashboard` | Panel general | `dashboard.executive` (`/dashboard/ejecutivo`) |
| `operations_dashboard` | Producción hoy | `dashboard.operations` (`/dashboard/produccion`) |
| `order_progress` | Progreso de pedidos | `orders.progress.index`, `orders.progress` |
| `backlog` | Backlog de pedidos (separado Fundición/Modelos y SS Metal/Steel) | `backlog`, `orders.create`, `orders.edit` |
| `sales_intake` | Nuevo pedido | `sales.intake` (`/comercial/alta`) |
| `models_workflow` | Flujo de modelos (solo dibujo inicial, modelo y correcciones CAR/SCAR) | `models.workflow` (`/modelos/flujo`) |
| `engineering_validation` | Validación de Ingeniería (1ª validación técnica de modelo → Calidad) | `engineering.validation` (`/ingenieria/validacion`) |
| `warehouse_models` | Almacén de modelos (Catálogo e inventario físico desacoplado) | `warehouse.models` (`/almacen/modelos`) |
| `quality_gate1` | Control de calidad · 2ª Validación y liberación de modelo | `quality.center` (`/calidad`) |
| `engineering_sheet` | Hoja de proceso y levantamientos de dibujo (Ingeniería) | `engineering.index` (`/ingenieria`) |
| `admin` | Catálogos, Usuarios, Bitácora | `catalogs.*`, `users.*`, `admin.audit` |

### B. Módulos PAUSADOS temporalmente (`false`)

> Sus rutas, componentes, servicios, tablas y pruebas **siguen intactos y funcionales**; solo están ocultos de la navegación y botones de flujo hasta que se activen uno por uno.

| Clave en `config/ssmf_modules.php` | Qué oculta / pausa | Ruta(s) y archivos principales |
|---|---|---|
| `production_ots` | Botones "Levantar OT", "Ver OT", "Nueva orden de trabajo", chip "Listos para OT" y pestaña OTs | `work-orders.create`, `WorkOrderController`, `WorkOrderFlow` |
| `melting_planner` | Menú "Armador de fusiones", columna "Fusión" en Backlog y botón en header | `melts.planner`, `MeltingPlanner`, `MeltPlannerService` |
| `floor_board` | Menú "Moldeo y Vaciado" | `floor.board`, `FloorBoard`, `FloorCheckoffService` |
| `casting_process` | Menú "Proceso de fundición" y botón en Producción hoy | `process`, `WorkOrderController@process` |
| `machining` | Menú "Maquinados", fila en atención y tarjeta "¿Esta pieza pasa a Maquinados?" | `machining.queue`, `MachiningQueue` |
| `completed_orders` | Menú "Órdenes terminadas" | `terminado`, `WorkOrderController@completed` |
| `quality_gate2` | Pestaña "Inspección final" en `/calidad` | `quality.center` (`tab=inspecciones`), `QualityGateService::inspectAndRelease` |
| `warehouse_shipping` | Pestaña "Logística y embarque" en `/almacen/modelos` y fila en atención | `warehouse.models` (`tab=embarques`), `ModelWarehouseService::completeShipping` |
| `reports` | Menú y botones de "Reportes" e "Histórico de reportes" | `reports.index`, `reports.print`, `ReportsCenter`, `ExportController` |

---

## 4. Cómo reactivar un módulo o qué cuidar al activarlo

1. Cambia la clave deseada de `false` a `true` en [`config/ssmf_modules.php`](../../../config/ssmf_modules.php).
2. En cualquier vista o menú nuevo, usa **`Modules::enabled('clave')`** o **`Modules::anyEnabled([...])`**; nunca ocultes elementos con `false` hardcodeado ni comentarios HTML.
3. **Nota crítica al reactivar `production_ots`:** al habilitar OTs de nuevo, la regla de "Levantar OT" en [`backlog-company-table.blade.php`](../../../resources/views/livewire/planning/partials/backlog-company-table.blade.php) y [`WorkOrderFlow.php`](../../../app/Services/WorkOrderFlow.php) exige que la etapa 5 (**Hoja de proceso · Ingeniería**) esté completada antes de levantar OT de fundición o planear semanas/fusiones.

---

## 5. Política estricta de NO eliminación

- **PROHIBIDO** borrar controladores, componentes Livewire, servicios, migraciones, tablas, rutas o pruebas de los módulos listados en la sección 3.B mientras su estado sea pausado.
- Solo se podrá eliminar código de un módulo pausado cuando el usuario **confirme explícitamente** que todo el flujo productivo ya quedó cerrado y señale qué módulos quedan fuera del sistema definitivo.

## Añadidos para cubrir huecos
- Antes de editar un módulo, confirma su estado en config/ssmf_modules.php.
- Un módulo pausado tampoco debe aparecer en menú, rutas, tareas programadas ni listeners.
- Prueba que sus rutas respondan 404 o 403, según la convención del proyecto.
- Al reactivar, revisa migraciones pendientes y permisos.
