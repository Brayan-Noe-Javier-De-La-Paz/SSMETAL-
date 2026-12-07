---
name: ssmf-active-scope
description: >-
  Define qué módulos de SSMF · SFS están ACTIVOS vs PAUSADOS temporalmente mediante
  config/ssmf_modules.php y App\Support\Modules, cómo reactivar cada uno paso a paso
  y la prohibición de borrar código pausado hasta confirmación expresa del usuario.
version: 1.0.0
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
3. **02 · Modelos, Calidad e Ingeniería (cadena del diagrama):**
   - **Ventas da de alta pedido** → pregunta *¿Fabricar modelo?*
     - **Sí (`sin_modelo`):** Dibujo/bosquejo → **Fabricación de modelo** (`/almacen/modelos`) → **Liberación de Calidad (Compuerta 1)**.
     - **No (`con_modelo`):** Acreditación visual del modelo → **Liberación de Calidad (Compuerta 1)**.
   - **Compuerta 1 (`/calidad`):**
     - **No libera:** genera **CAR** y regresa a **Fabricación de modelo**.
     - **Sí libera:** avanza a **Hoja de proceso (Ingeniería)** (`/ingenieria`).
4. **Administración:** Catálogos, Usuarios y Bitácora.

---

## 3. Inventario de módulos (`config/ssmf_modules.php` + `App\Support\Modules`)

### A. Módulos activos (`true`)

| Clave en `config/ssmf_modules.php` | Vista / Pantalla | Ruta(s) |
|---|---|---|
| `executive_dashboard` | Panel general | `dashboard.executive` (`/dashboard/ejecutivo`) |
| `operations_dashboard` | Producción hoy | `dashboard.operations` (`/dashboard/produccion`) |
| `order_progress` | Progreso de pedidos | `orders.progress.index`, `orders.progress` |
| `backlog` | Backlog de pedidos | `backlog`, `orders.create`, `orders.edit` |
| `sales_intake` | Nuevo pedido | `sales.intake` (`/comercial/alta`) |
| `warehouse_models` | Almacén de modelos (Fabricación, Por recibir, Catálogo) | `warehouse.models` (`/almacen/modelos`) |
| `quality_gate1` | Control de calidad · Compuerta 1 | `quality.center` (`/calidad`) |
| `engineering_sheet` | Hoja de proceso (Ingeniería) | `engineering.index` (`/ingenieria`) |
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
| `quality_gate2` | Pestaña "Compuerta 2 · Inspección final" en `/calidad` | `quality.center` (`tab=inspecciones`), `QualityGateService::inspectAndRelease` |
| `warehouse_shipping` | Pestaña "Logística y embarque" en `/almacen/modelos` y fila en atención | `warehouse.models` (`tab=embarques`), `ModelWarehouseService::completeShipping` |
| `reports` | Menú y botones de "Reportes" e "Histórico de reportes" | `reports.index`, `reports.print`, `ReportsCenter`, `ExportController` |

---

## 4. Cómo reactivar un módulo o qué cuidar al activarlo

1. Cambia la clave deseada de `false` a `true` en [`config/ssmf_modules.php`](../../../config/ssmf_modules.php).
2. En cualquier vista o menú nuevo, usa **`Modules::enabled('clave')`** o **`Modules::anyEnabled([...])`**; nunca ocultes elementos con `false` hardcodeado ni comentarios HTML.
3. **Nota crítica al reactivar `production_ots`:** al habilitar OTs de nuevo, alinear la regla de "Levantar OT" en [`backlog-table.blade.php`](../../../resources/views/livewire/planning/partials/backlog-table.blade.php) y [`WorkOrderFlow.php`](../../../app/Services/WorkOrderFlow.php) para exigir que la etapa 5 (**Hoja de proceso · Ingeniería**) esté completada antes de levantar OT de fundición (no solo `modelo_recibido`), respetando el diagrama del pizarrón.

---

## 5. Política estricta de NO eliminación

- **PROHIBIDO** borrar controladores, componentes Livewire, servicios, migraciones, tablas, rutas o pruebas de los módulos listados en la sección 3.B mientras su estado sea pausado.
- Solo se podrá eliminar código de un módulo pausado cuando el usuario **confirme explícitamente** que todo el flujo productivo ya quedó cerrado y señale qué módulos quedan fuera del sistema definitivo.

