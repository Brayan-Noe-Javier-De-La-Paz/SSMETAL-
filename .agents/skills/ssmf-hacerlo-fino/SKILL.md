---
name: ssmf-hacerlo-fino
description: >-
  Hacerlo Fino: estándar estrella de acabado, diseño, UX, movimiento, estados límite y revisión visual de
  SSMF · SFS. Úsala SIEMPRE antes de crear, pulir o entregar cualquier menú, pantalla, formulario, tabla,
  botón, modal, drawer, animación o flujo.
version: 2.0.0
---

# Hacerlo Fino · Estándar de Acabado SSMF · SFS

Fino significa **claro, rápido, coherente y sin detalles rotos**. No significa más adornos. Las reglas de negocio, tokens (`ssmf-design-system-glass`) y componentes `x-ui.*` (`ssmf-ui-presets-and-components`) mandan.

## 1. Método y criterio previo
- Lee el código real antes de tocar; no inventes clases, rutas ni columnas.
- Antes de diseñar una pantalla nueva, responde en 4 líneas: **quién** la usa y **dónde** (piso con tablet/guantes u oficina), **acción principal**, **dato prioritario a 1 metro**, y **boceto ASCII** con vocabulario del taller (OT, colada, horno, etapa, franja, folio).
- Corrige en orden: **funciona → se entiende → responde → se ve bien → se mueve bien**.

## 2. Composición, jerarquía y tipografía
- Una sola acción primaria por vista; lo importante se ve en 3 segundos.
- Separa primero con espacio (`4, 8, 12, 16, 24, 32, 48`), luego con líneas y al final con tarjetas. Sin tarjetas anidadas ni KPIs de relleno.
- Radios según jerarquía: `control < panel < modal`.
- Una familia tipográfica, 2–3 pesos; **jerarquía obligatoria de 4 niveles** (nunca todo del mismo tamaño ni texto menor a `12 px`):
  1. **Títulos (grande):** `text-h1` (`28–36 px`, peso 800) para el título de vista (`x-ui.page-header`) y `text-h2` (`21–26 px`, peso 700) para el título principal de un panel, ficha o modal.
  2. **Subtítulos / encabezados de bloque (mediano):** `text-h3` (`18–21 px`, peso 700) o `text-section` (`16–18 px`, peso 700) para encabezados de tarjeta, columna o sección interna (nunca usar `text-label` para títulos de sección).
  3. **Lecturas e información (texto normal):** `text-body` / `text-sm` (`14 px`; `16 px` en modo piso) para valores, descripciones, motivos, acciones, botones principales y datos de lectura (nunca reducir lecturas principales a `text-xs`).
  4. **Detalles y etiquetas (pequeño pero siempre visible):** `text-label` / `text-meta` / `text-xs` (**mínimo `12 px`**, con contraste legible `text-slate-300`/`text-slate-400`); **prohibido** usar `text-[10px]` o `text-[11px]` en etiquetas, datos o avisos.
- Cifras con `tabular-nums`, alineadas a la derecha y con unidad. Folios sin partirse (`whitespace-nowrap`).
- **Prohibido lo genérico:** gradientes/brillos decorativos, emojis como iconos, etiquetas en mayúsculas espaciadas sobre cada sección, textos vacíos ("Bienvenido", "Gestiona fácilmente"), badges de color para todo.

## 3. Color, glass y contraste
- Solo tokens oficiales; acento brasa (`--color-ember-500` / `--color-ember-400`) solo para acción principal o proceso caliente activo.
- Semáforo (Verde/Naranja/Roja) y estados siempre con **color + texto o icono** (`x-ui.badge` + `x-ui.icon`), nunca solo color. Contraste AA (4.5:1 texto, 3:1 controles) medido sobre el fondo real.
- `backdrop-blur` **solo** en capas flotantes/fijas (modal, drawer, sidebar, topbar). En listas, tablas y tarjetas repetidas: superficie semitransparente **sin** `backdrop-filter`.

## 4. Botones y confirmaciones
- Estados completos: reposo, hover, `focus-visible`, pulsado, cargando y deshabilitado (con motivo visible).
- Área táctil mínima **44 px** (**56 px** en modo piso). Verbo y objeto exactos (`Liberar colada`, nunca solo `Aceptar`).
- **Anti-doble clic y cero spinners:** `wire:loading.attr="disabled"` + `wire:target="accion"`; nunca `animate-spin`. Usa shimmer `ssmf-btn-loading` (mismo ancho) y respalda con idempotencia/`lockForUpdate()` en servidor.
- Confirmar: pulso táctil (`ssmf-btn-confirm` / `ssmf-btn-danger`). Cancelar: retroceso suave (`ssmf-btn-cancel`: `-2px` hover / `-4px` active).
- **Guardar deshabilitado sin cambios reales (obligatorio):** en todo formulario (alta o edición), el botón Guardar inicia deshabilitado mientras no existan cambios reales o datos mínimos válidos, mostrando aviso discreto (`Sin cambios pendientes por guardar`) y volviendo a deshabilitarse tras guardar.
- **Botones de generación de formato/PDF explícitos, centrados y con aire superior:** siempre nombran el formato exacto (`Guardar y generar PDF F-ING-RDM`, `Guardar y generar PDF F-CCL-RDM`, `Guardar corrección y generar PDF CAR`), nunca un genérico «Guardar y generar PDF». Cuando cierran un formulario o bloque de texto fuera de un pie fijo de modal, van centrados (`flex flex-col items-center gap-2`) con separación superior clara (`mt-6`).
- **Confirmación graduada por riesgo:** reversible = 1 clic + toast; irreversible/destructivo (cancelar PF/PM/OT, revertir etapa, cerrar horno con saldo) = modal que nombra el objeto y consecuencia + motivo obligatorio + botón de peligro con verbo exacto (nunca `alert()`/`confirm()` nativos).

## 5. Formularios y separación de procesos
- Etiqueta visible, una columna, teclado adecuado, validación inline junto al campo sin borrar lo escrito y aviso antes de perder cambios.
- **Operador / Responsable / Inspector automático (solo lectura):** se toma de `auth()->user()->nombre`, se muestra en solo lectura y se fuerza en servidor (`#[Locked]`); nunca input editable.
- **Una vista = un dueño operativo:** cada vista ejecuta solo las acciones de su departamento. Si el pedido está en turno de otra área, muestra estado informativo + enlace directo con filtro URL hacia la vista dueña.

## 6. Tablas y listados
- Máximo 6 columnas visibles (el resto va al drawer); tarjetas en móvil; siempre paginado.
- Filtros en URL (`#[Url]`), total de resultados y botón para limpiar filtros.
- **Colorimetría en tablas y formularios tabulares:** los encabezados de columna llevan tinte brasa/semántico (`Presets::get('table.wrapper')`) con zebra sutil y divisores limpios; en tablas de captura (cotas, moldes), cada fila/columna clave lleva su color semántico (`ember` captura/cota, `info` nominal/macho, `warn` tolerancias/hembra, `ok`/`bad` desviación) e iconos Lucide (`<x-ui.icon>`) en títulos y subtítulos de sección.

## 7. Modales, drawers y avisos
- **Drawer** para ver detalle o editar sin perder contexto; **modal** para decisiones cortas o destructivas; nunca apilados.
- `<dialog>` nativo (`showModal()` + `wire:ignore.self` en Livewire), cierra con `Esc` y devuelve el foco al disparador; no cerrar al tocar fuera si hay cambios sin guardar. Pie fijo con acción primaria visible; cuerpo con scroll.
- **Esqueleto inmediato (`0 ms`):** toda acción que abra modal o drawer Livewire muestra `<x-ui.modal-skeleton />` o `<x-ui.drawer-skeleton />` (o `loading-target="..."`).
- Toast breve para éxito; errores accionables persistentes (sin trazas ni códigos crudos).

## 8. Movimiento y transiciones
- Solo responde a acciones o muestra cambios; sin entradas escalonadas al cargar ni animar filas en polling.
- Duraciones: pulsar `100 ms`, hover/foco `150 ms`, menú/toast `180 ms`, modal/drawer `220–260 ms` (salida más corta), `--ease-out-strong: cubic-bezier(0.22, 1, 0.36, 1)`.
- Anima solo `opacity`, `transform`, `translate`, `scale`. **Prohibido `transition-all`**. Respeta `prefers-reduced-motion`.
- Livewire 4: `wire:transition` usa View Transitions API (sin modificadores `.opacity`/`.duration` de v3); Alpine usa `x-transition`.

## 9. Estados límite y esqueletos 1:1 en todo cambio de vista
- Cubre siempre los 4 estados (+ red): **cargando**, **vacío** (diferenciando *sin datos* vs *sin resultados con estos filtros* + botón limpiar), **error**, **éxito**, **sin permiso**, **sin conexión** (`wire:offline`) y **sesión expirada**.
- **Esqueletos fieles 1:1 (prohibido genéricos):** replica la geometría real del destino (chips, columnas, secciones, filas, barras de acción) para evitar CLS:
  - **Cambio de ruta:** `<x-ui.page-skeleton />` con variante dedicada en `resolveSkeletonVariant()` (`resources/js/app.js`).
  - **Cambio de vista interna:** `wire:loading` + `wire:loading.remove` con `<x-ui.skeleton variant="quality-board|dimensional-form|order-form|engineering-card|table|cards|tabs|panel" />`.
  - **Hijo → padre («Volver al tablero»):** invoca directamente `$wire.$parent.closeValidationForm()` / `$wire.$parent.closeDimensionalForm()` (con respaldo `$wire.close()`) para disparar el esqueleto padre al instante (`0 ms`).

## 10. Texto y lenguaje de planta
- Vocabulario del taller; mismo nombre en botón, modal y aviso (`Liberar colada` → `Colada liberada`); ortografía revisada; mayúscula solo inicial.
- **Opciones atómicas:** prohibido combinar dos opciones con `/` u `o` en `<option>`, radios, chips o `Labels` (ej. nada de «Fabricación / reparación»).
- **Cero jerga interna ni paréntesis innecesarios:** nunca mostrar «Compuerta 1/2» ni «G1» al usuario (usar *Liberación de modelo*, *Control de calidad*, *Inspección final*). Reservar paréntesis solo para unidades (`(kg)`). **Contadores siempre en píldora** (`<x-ui.count-pill :value="..." />`, igual que los contadores del menú lateral), nunca entre paréntesis como `(9)`.

## 11. Menú, navegación y scroll interno (`≥ lg`)
- **Secuencia del menú (`.ssmf-nav`):** clic se hunde (`scale: 0.98`, `100 ms`) → indicador izquierdo brasa `::before` crece (`scale: 1 0 → 1 1`, `200 ms`) → si tarda muestra `<x-ui.page-skeleton />` → en móvil cierra `mobileMenu = false`. Submenús y **contenedores desplegables** (historiales, acordeones, ciclos anteriores) siempre son clicables en todo su ancho (`button w-full`), con icono Lucide, `<x-ui.count-pill />`, etiqueta `Ver`/`Ocultar`, `aria-expanded`, `x-show` y flecha `rotate-180` (nunca `<summary>` de texto pequeño que parezca un aviso estático).
- **Viewport fijo en escritorio (`≥ lg`):** `layouts/glass.blade.php` fija `lg:h-dvh lg:overflow-hidden`. Cada vista usa raíz `min-w-0 w-full lg:h-full flex flex-col` y `<x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">`; el scroll vive dentro de subcontenedores (`flex-1 min-h-0 lg:overflow-y-auto pr-1`).
- **Tarjetas autoajustables:** `items-start` en el grid padre y `flex flex-col min-h-0 lg:max-h-full overflow-hidden` en la tarjeta para evitar huecos muertos y mantener fijos encabezado y pie (`shrink-0`). Guía `:help-steps="[...]"` al footer.

## 12. Propiedad de archivos y nombres de PDFs oficiales
- **Ver / Reemplazar / Eliminar:** solo en la vista dueña del archivo/formato (mientras el paso esté abierto o con rol Master). En vistas de consulta: únicamente **Ver / Descargar**.
- **Nombres de descarga de PDFs oficiales (SSOT):** todo PDF generado ligado a un pedido (actual o futuro) usa `DocumentPathResolver::buildOrderDocumentFilename()` con patrón `{FORMATO}_{FOLIO_PEDIDO}_{OC_INTERNA}.pdf` (ej. `F-ING-RDM_SSMF-PF-2026-00001_OCI-2026-001.pdf`), sin prefijos duplicados ni `_GENERADO`.
- **Descarga automática al guardar formatos oficiales:** al guardar o generar un formato oficial (`F-ING-RDM`, `F-CCL-*`, `CAR`/`SCAR`, actas de liberación/rechazo), despachar `$this->dispatch('ssmf-download-pdf', url: ...)` para descargar el PDF automáticamente sin obligar un clic extra, dejando el botón «Descargar PDF» visible solo como respaldo por si el usuario lo pierde.
- **Carga de formatos firmados (obligatorio y colapsable tras subir):** si todavía no existe archivo firmado cargado, el dropzone se muestra abierto y obligatorio; en cuanto se sube el archivo firmado, el dropzone se oculta y solo se muestra la fila del documento con sus acciones (**Ver**, **Reemplazar** —que reabre el dropzone bajo demanda con botón Cancelar— y **Eliminar**). Si eliminan el archivo, el dropzone reaparece automáticamente.

## 13. Puerta de salida y revisión visual
Antes de declarar una vista terminada, revisar (en código y/o navegador a **360, 768, 1024 y 1440 px**):
- [ ] Acción principal identificable en 3 s; cero adornos sobrantes ni scroll horizontal.
- [ ] Datos reales largos (cliente de 60 caracteres), 0 y 500 registros; doble clic no duplica.
- [ ] Estados completos (cargando, vacío, error, éxito, sin permiso), foco visible, `Esc` cierra, táctil ≥ 44 px, contraste AA.
- [ ] Consola limpia, sin N+1, pruebas y `npm run build` ejecutados. Informar qué se verificó y qué no.
