---
name: ssmf-pattern-data-views
description: >-
    Recetas completas de pantallas para SSMF · SFS: listado con filtros y tabla responsiva (backlog), tablero
    Kanban de OTs por fase, tarjetas de hornos en vivo, ficha de OT en drawer, dashboard ejecutivo y de
    producción, formulario en modal y reportes. Usar al construir o migrar una pantalla completa; combina las
    skills de componentes, responsive, iconos y Livewire.
version: 1.1.0
---

# SSMF — Patrones de pantalla

Cada receta indica: **componentes**, **iconos**, **comportamiento responsive** y **reglas de negocio** que no se tocan. Antes de empezar lee `ssmf-ui-presets-and-components`, `ssmf-responsive-design` y `ssmf-livewire`.

## 0. Anatomía común de toda vista

```blade
<x-ui.page>
    <x-ui.page-header title="Pedidos" icon="view.orders" eyebrow="Planeación" subtitle="…">
        <x-ui.btn icon="action.add" :href="route('orders.create')">Agregar pedido</x-ui.btn>
    </x-ui.page-header>

    {{-- 1) filtros / resumen   2) contenido principal   3) paginación o acciones --}}
</x-ui.page>
```

1. Siempre dentro de `x-ui.page`. Título con icono de `view.*`.
2. Primero **resumen/filtros**, luego **contenido**, al final **paginación**.
3. Cada vista resuelve **cuatro estados**: cargando (`wire:loading`), vacío (`x-ui.empty`), error (toast/aviso) y datos.
4. Acción principal **una por pantalla** (botón `primary`).

## 1. Listado con filtros (Backlog, Compras, Usuarios, Catálogos)

| Zona       | Componente                                                       | Responsive                                                            |
| ---------- | ---------------------------------------------------------------- | --------------------------------------------------------------------- |
| Filtros    | `grid gap-3 sm:grid-cols-2 xl:grid-cols-4` con `x-ui.field`      | 1 → 2 → 4 columnas; en móvil se pliegan en `<details>` "Filtros"      |
| Resumen    | Fila de `x-ui.kpi` (total, kg pendientes, sin asignar)           | `grid-cols-2 xl:grid-cols-4`                                          |
| Tabla      | `x-ui.table` + slot `cards`                                      | Tarjetas `< md`, scroll interno `md–lg`, columnas secundarias ocultas |
| Paginación | `{{ $rows->links() }}`                                           | Botones ≥ 44 px, iconos `action.prev/next`                            |
| Vacío      | `x-ui.empty` con botón "Limpiar filtros" (`action.filter_clear`) | —                                                                     |

- Prioridad de columnas del backlog: **Código · Cliente/Producto · Estado · Pendiente (kg)** → luego Compra, Empresa, Semana (`Format::isoWeek`), Compromiso.
- Filtros: búsqueda, empresa, tipo de pedido, proceso, programación, rango de fechas. En la URL con `#[Url]`.
- Badges: empresa (`neutral` + `state.company`), "Sin asignar" (`warn` + `state.unassigned`), proceso (`Labels`/BD), modelo pendiente (`bad` + `state.model_pending`).
- Acciones por fila: editar (`action.edit`) y "Alta de OT" (`action.create_work_order`), con `aria-label`. Respeta `canManage()`/`canOperate()`.

## 2. Tablero de OTs (Kanban por fase)

```text
Carga │ Fusión │ Afino │ Vaciado │ Modelos
```

| Elemento      | Detalle                                                                                                                |
| ------------- | ---------------------------------------------------------------------------------------------------------------------- |
| Columna       | Título con icono `phase.*` y conteo en `x-ui.badge`                                                                    |
| Tarjeta de OT | Folio (`whitespace-nowrap`), producto (`truncate`), cliente, `Format::kg`/`pieces`, horno, `x-ui.progress`, avance `%` |
| Acción rápida | "Registrar avance" abre el drawer de la OT (no formulario inline en cada tarjeta)                                      |
| Estados       | OTI/OTE como badge (`state.internal` / `state.external`); retraso con `state.late`                                     |
| Móvil/tableta | Carrusel horizontal con `snap-x snap-mandatory`, columna `min-w-72`; ≥ `lg` todas visibles                             |
| Modo piso     | Tarjetas más altas, botones ≥ 48 px                                                                                    |

- Columnas por **fase** (derivada del avance o de `fase`), no por un campo nuevo. Las fases salen de **un** método (`phaseFor()`); no repitas los rangos en la vista.
- Refresco: `wire:poll.visible.30s` en el tablero.
- Avanzar llama a `WorkOrderFlow::advance()`; **no** mueve tarjetas con lógica propia.

## 3. Hornos en vivo

| Elemento  | Detalle                                                                                                                          |
| --------- | -------------------------------------------------------------------------------------------------------------------------------- |
| Tarjeta   | Nombre, `x-ui.badge group="furnace_status"`, temperatura (`Format::number` + ` °C`, "Sin lectura" si null), capacidad, OT activa |
| Capacidad | `x-ui.progress` con el peso de la OT sobre la capacidad                                                                          |
| Acción    | Formulario en drawer para disponibilidad y temperatura (solo `canManage()` y horno sin OT activa)                                |
| Grid      | `grid-cols-[repeat(auto-fill,minmax(min(100%,16rem),1fr))]`                                                                      |

## 4. Ficha de OT (drawer)

- Drawer a la derecha: `w-full sm:w-112 lg:w-136`, `h-dvh`, scroll interno, encabezado y acciones visibles.
- Secciones (en `<details>` o pestañas): **Resumen** (pedido, compra, cliente, material, peso/piezas, horno) · **Avance** (formulario `AdvanceWorkOrderForm`) · **Historial** (línea de tiempo: fecha, usuario, fase, % y notas) · **Calidad** (inspecciones y botón "Registrar inspección" si `canInspect()`).
- Se monta **solo** al abrir (`$openId`), con `wire:key`. Cerrar con `Esc` y botón `action.close`.

## 5. Dashboard ejecutivo (Dirección / CEO)

| Bloque        | Contenido                                                                      | Componente                                   |
| ------------- | ------------------------------------------------------------------------------ | -------------------------------------------- |
| Fila KPI      | Kg pendientes · OTs en proceso · Cumplimiento a tiempo · Compromisos en riesgo | `x-ui.kpi` ×4 (`grid-cols-2 xl:grid-cols-4`) |
| Comparativo   | SSMF vs SFS (kg pendientes, OTs, cumplimiento)                                 | 2 `x-ui.card` con `kpi` anidados             |
| Carga semanal | Kg pendientes por semana ISO (barras SVG/CSS, sin librerías)                   | `x-ui.card` + gráfico propio                 |
| Hornos        | Estado y uso                                                                   | Tarjetas mini de hornos                      |
| Riesgos       | Lista corta de compromisos próximos con pendiente                              | `x-ui.table` compacta                        |

- Lectura rápida: **máximo 8 bloques** visibles sin scroll en 1366×768; lo demás debajo.
- Cada KPI muestra valor (`Format`), etiqueta, icono `kpi.*` y una **línea de contexto** (periodo, total de partidas).
- Cifras vacías → `Format::EMPTY`, nunca `0` inventado ni "NaN".
- Definiciones de cada KPI: `ssmf-business-context` §9. Cálculo en **una consulta agregada** (Query object), no en bucles.
- Refresco `wire:poll.visible.60s`. Imprimible (`print:`).

## 6. Dashboard de producción

Hornos + tablero resumido + cola (pedidos sin programar, modelos faltantes, OTs con retraso). Prioriza **lo accionable hoy**: lista corta con enlace directo a la acción.

## 7. Formulario en modal o drawer

- Campos con `x-ui.field` en `grid gap-4 md:grid-cols-2 xl:grid-cols-3`; observaciones `md:col-span-2`.
- Acciones: `flex-col-reverse sm:flex-row sm:justify-end`; **Guardar** (primary) y **Cancelar** (ghost); `sticky bottom-0` si es largo.
- Errores: debajo de cada campo (`x-ui.field`) y un resumen arriba si hay más de 3.
- Botón con `wire:loading.attr="disabled"` y texto de progreso ("Guardando…").
- Asistente de varios pasos (Alta de OT): barra de pasos arriba, validación por paso, resumen final, botón "Atrás".

## 8. Reportes e histórico

- Filtros arriba (rango de fechas, empresa, estado). Resultados en `x-ui.table`.
- **Descargar CSV** (`action.download_csv`) e **Imprimir** (`action.print`) conservan lo existente: el CSV y la impresión incluyen **todos** los registros del filtro, no solo la página visible.
- Vista imprimible: `print:` blanco/negro, `no-print` en filtros y botones, saltos de página limpios.

## 9. Reglas transversales de pantalla

1. Todo número y fecha pasa por `Format`; todo estado por `Labels`/`x-ui.badge`.
2. Ninguna acción visible sin permiso, pero **siempre** autorizada también en servidor.
3. Texto largo siempre recortado con `title`; folios sin romperse.
4. Verifica la matriz de resoluciones de `ssmf-responsive-design` antes de cerrar.
5. Una pantalla nueva no pasa de ~150 líneas de Blade: subdivide en componentes.
6. **Una vista = su propio proceso:** nunca incrustar formularios de otra bandeja/departamento dentro de la misma pantalla; si el pedido está en turno de otra vista, enlazar hacia su ruta dueña.
7. **Opciones atómicas:** ningún `<option>`, chip o entrada de `Labels` puede juntar dos alternativas con `/` u `o`.

## 10. Checklist de entrega por pantalla

- [ ] Estructura `x-ui.page` + `x-ui.page-header` con icono `view.*`.
- [ ] Estados: cargando, vacío, error, datos.
- [ ] Tabla con `cards` para móvil y prioridad de columnas.
- [ ] Iconos por clave (`ui_icons`) y badges desde `Labels`.
- [ ] Opciones atómicas en selects, chips y etiquetas (sin `"Opción 1 / Opción 2"` ni `"A o B"`).
- [ ] Separación estricta por vista (sin mutaciones de otras áreas incrustadas).
- [ ] Permisos verificados en servidor.
- [ ] Sin scroll horizontal de página en 360, 768, 1093, 1366, 1920, 2560.
- [ ] Reglas de negocio llamadas desde `app/Services`, no reimplementadas.

## Añadidos para cubrir huecos
- Filtros, orden y página van en la URL con #[Url].
- Al volver de un detalle se conserva la posición.
- Kanban: ofrece mover sin arrastrar (menú) para teclado y guantes.
- Hornos en vivo: muestra la hora de la última actualización y avisa si el dato está viejo.
- Paneles pesados en islas con defer.
