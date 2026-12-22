---
name: ssmf-hacerlo-fino
description: >-
  Hacerlo Fino: estándar de acabado, calidad y diseño de SSMF · SFS. Úsala cuando se pida 'hacerlo fino',
  pulir o mejorar algo, y antes de entregar cualquier menú, pantalla, formulario, tabla, botón, modal,
  animación o flujo.
version: 1.1.0
---

# Hacerlo Fino

Fino significa claro, rápido, coherente y sin detalles rotos. No significa más adornos. Las reglas de negocio, tokens y componentes `x-ui.*` del proyecto mandan. Si algo los contradice, pregunta.

## 1. Método
- Lee el código real; no inventes clases, rutas ni columnas. Captura el antes.
- Define usuario, lugar de uso, tarea principal y criterio de terminado.
- Corrige en orden: **funciona → se entiende → responde → se ve bien → se mueve bien**.

## 2. Composición y tipografía
- Una acción primaria por vista; lo importante se ve en 3 segundos.
- Espaciado `4, 8, 12, 16, 24, 32, 48`; lo relacionado va junto.
- Una familia, 2 o 3 pesos; escala `12, 14, 16, 20, 24, 32`; cuerpo de 16 px en piso.
- Cifras con `tabular-nums`, a la derecha y con unidad.
- Sin tarjetas anidadas; densidad amplia en piso, compacta en oficina.

## 3. Color y superficie
- Solo tokens; acento brasa (`--color-ember-500` / `--color-ember-400`) para acción o proceso activo.
- Estado con color más texto o icono. Contraste 4.5:1 en texto, 3:1 en controles.
- Blur solo en modales, drawers y barras fijas.

## 4. Evitar lo genérico
- KPIs de relleno, gradientes decorativos, emojis como iconos.
- Etiquetas en mayúsculas sobre cada sección, entradas animadas al cargar, frases vacías.

## 5. Botones
- Estados: reposo, hover, foco, pulsado, cargando y deshabilitado (con motivo visible).
- 44 px mínimo, 56 en piso. Verbo y objeto. Al cargar, mismo ancho, shimmer `ssmf-btn-loading` (cero spinners) y sin doble envío.
- Confirmar: pulso táctil (`ssmf-btn-confirm` / `ssmf-btn-danger`). Cancelar: retroceso suave (`ssmf-btn-cancel`).
- **Guardar deshabilitado sin cambios reales (obligatorio en toda vista ya creada y por crear):** en cualquier formulario (edición o alta nueva), el botón Guardar / Guardar y generar PDF debe iniciar **deshabilitado** mientras no existan modificaciones reales respecto al estado inicial (o mientras no se haya capturado información válida en un formato nuevo), mostrando un aviso discreto (`Sin cambios pendientes por guardar` / `Captura al menos una medición o dato para guardar`), y volver a deshabilitarse automáticamente después de guardar.

## 6. Formularios
- Etiqueta visible, una columna, teclado adecuado.
- Valida al salir del campo y al enviar; error junto al campo sin borrar lo escrito.
- Avisa antes de perder cambios.
- **Operador / Responsable / Inspector automático (solo lectura):** el usuario que está registrando, editando o dictaminando un reporte siempre se toma automáticamente de la sesión activa (`auth()->user()->nombre`), se muestra en solo lectura y se fuerza en servidor (`#[Locked]`); nunca como input editable.

## 7. Tablas y listados
- Máximo 6 columnas visibles; tarjetas en móvil; siempre paginado.
- Filtros en la URL (`#[Url]`), total de resultados y botón para limpiar.

## 8. Modales, drawers y avisos
- Drawer para detalle o edición; modal para decisiones cortas; nunca apilados.
- **Esqueleto obligatorio al abrir modales y drawers Livewire:** toda acción que monte o cargue un modal o drawer desde el servidor (`openValidationForm`, `openChecklist`, `openModal`, eventos `open-quick-catalog`, etc.) debe mostrar al instante (`0 ms`) `<x-ui.modal-skeleton />` o `<x-ui.drawer-skeleton />` (o `loading-target="..."` en `<x-ui.modal>` / `<x-ui.drawer>`). Nunca dejar la pantalla congelada esperando la respuesta del servidor.
- Confirma solo lo irreversible, nombrando objeto y consecuencia.
- `Esc` cierra y el foco regresa. Toast para éxito; errores persistentes.

## 9. Animación
- Solo responde a acciones o muestra cambios.
- Pulsar `100 ms`, hover `150 ms`, menú `180 ms`, modal `240 ms`; salida más corta.
- Sin `transition-all`; respeta `prefers-reduced-motion`.

## 10. Estados y esqueletos en todo cambio de vista
- Cargando (skeleton específico de la vista, cero spinners), vacío, sin resultados, error, éxito, sin permiso, sin conexión, sesión expirada, dato viejo, conflicto de edición.
- **Todo cambio de vista lleva esqueleto fiel a los contenedores reales del destino (prohibido usar esqueletos genéricos):**
  - Antes de armar un esqueleto, inspecciona la estructura real de la vista destino (barra de chips/filtros, número de columnas, secciones contenedoras como PF/PM, filas de documentos, barras de acción, tablas o formularios) y replica esa misma geometría 1:1 para evitar saltos visuales (CLS).
  - **Cambio de ruta:** `<x-ui.page-skeleton />` con variante dedicada en `resolveSkeletonVariant()` (`resources/js/app.js`) — nunca mezcles dos rutas con layouts distintos bajo una misma variante.
  - **Cambio de vista interna** (pestañas, filtros, lista ↔ detalle, tablero ↔ formato, semana anterior/siguiente): `wire:loading` + `wire:loading.remove` mostrando el esqueleto con la **geometría exacta de la vista destino** (`<x-ui.skeleton variant="quality-board|dimensional-form|order-form|engineering-card|table|cards|tabs|panel" />`).
  - **Regla hijo → padre (ej. «Volver al tablero»):** cuando un subcomponente Livewire regresa a la vista padre, el botón debe invocar directamente al método del padre (`$wire.$parent.closeValidationForm()` / `$wire.$parent.closeDimensionalForm()`, con respaldo a `$wire.close()`), para hacer una sola petición y disparar el esqueleto del tablero padre al instante (`0 ms`), evitando el congelamiento.
  - **Apertura de modales y drawers Livewire:** usar `<x-ui.modal-skeleton />` (variantes `form`, `search`, `compact`) y `<x-ui.drawer-skeleton />` mientras se monta el componente, sin ocultar la vista de fondo cuando el destino es un overlay.

## 11. Texto
- Vocabulario del taller; mismo nombre en botón, modal y aviso; ortografía revisada.
- Una sola etiqueta clara por campo: nunca mezclar dos conceptos con `/` (nada de «Motivo / No conformidad» ni «Contención / Causa raíz»). Si existen dos alternativas, usa un selector exclusivo o elige un solo nombre preciso.

## 12. Rendimiento
- Mide antes y después. Metas iniciales: menos de 20 consultas y 300 ms por interacción.
- Sin N+1; índices, columnas necesarias, zonas pesadas diferidas con skeleton.

## 13. Código y datos
- Componentes delgados, reglas en servicios, sin cadenas mágicas ni código muerto.
- Validar y autorizar en servidor; transacciones; pruebas de caso válido, prohibido y no autorizado.
- **Propiedad de archivos y formatos (Ver / Reemplazar / Eliminar):** en la vista dueña donde se genera o sube un archivo/formato, los archivos propios permiten **Ver**, **Reemplazar** y **Eliminar** (mientras el paso esté abierto, o con permiso Master). En cualquier otra vista donde esos documentos solo se consultan como referencia, únicamente se permite **Ver / Descargar** — nunca reemplazar ni eliminar archivos de otra área.

## 14. Accesibilidad
- Teclado completo, foco visible, zoom 200 %, etiquetas en botones de solo icono.

## 15. Puerta de salida
- Capturas a 360, 768, 1024 y 1440 px sin desbordes.
- Datos largos, 0 y 500 registros; teclado y táctil; clics repetidos sin duplicar.
- Consola y logs limpios; pruebas y build ejecutados.
- Informa qué cambió, qué verificaste, qué no y qué queda pendiente.

## 16. Menú y navegación
Al hacer clic, en este orden:
1. **Al instante (0–100 ms)**: el elemento se hunde (`scale: 0.98`).
2. **Al cambiar la página (150–200 ms)**: el indicador activo izquierdo (`::before` en color brasa `--color-ember-500`) crece suavemente (`scale: 1 0 → 1 1`) y el texto cambia de tono.
3. **Si tarda**: muestra el esqueleto específico de la vista destino (`<x-ui.page-skeleton />`). Sin spinners a pantalla completa ni barra superior genérica.
4. **En móvil/tablet**: el menú se cierra automáticamente (`mobileMenu = false`) y muestra el destino.

```css
.ssmf-nav {
  position: relative;
  transition: background-color 150ms, color 150ms, scale 100ms;
}
.ssmf-nav::before {
  content: "";
  position: absolute;
  left: 0;
  top: 8px;
  bottom: 8px;
  width: 3px;
  border-radius: 0 3px 3px 0;
  background: var(--color-ember-500);
  scale: 1 0;
  transition: scale 200ms var(--ease-out-strong);
}
.ssmf-nav[data-current],
.ssmf-nav[aria-current="page"] {
  background: rgb(255 122 26 / 0.14);
  font-weight: 600;
}
.ssmf-nav[data-current]::before,
.ssmf-nav[aria-current="page"]::before {
  scale: 1 1;
}
.ssmf-nav:active {
  scale: 0.98;
}
.ssmf-nav:focus-visible {
  outline: 2px solid var(--color-ember-400);
  outline-offset: -2px;
}
@media (prefers-reduced-motion: reduce) {
  .ssmf-nav,
  .ssmf-nav::before {
    transition: none;
  }
}
```

- Submenús: botón con `aria-expanded`, `x-show` + transición suave, flecha que rota (`rotate-180`). El grupo de la página actual inicia abierto.
- No escalones la entrada de las opciones ni repitas la animación del menú al navegar.

## 17. Contenedores con scroll interno y cero scroll global (`≥ lg`)
- **Viewport fijo en escritorio (`≥ lg`):** el layout `layouts/glass.blade.php` fija `lg:h-dvh lg:overflow-hidden` con topbar y footer `shrink-0`, y `#ssmf-page-content` lleva `lg:h-full`.
- **Scroll dentro de contenedores, no en la página:** toda vista de tablero, listado, dashboard, editor o panel usa raíz `min-w-0 w-full lg:h-full flex flex-col` y `<x-ui.page class="max-w-none w-full py-0! pb-0! flex flex-col gap-3 lg:h-full lg:overflow-hidden">` (nunca `calc(100dvh - ...)` manuales que provocan doble scroll). El scroll vive dentro de cada subcontenedor (`flex-1 min-h-0 lg:overflow-y-auto pr-1`).
- **Tarjetas autoajustables sin huecos muertos (`items-start` + `lg:max-h-full`):** en formularios, editores y paneles laterales, usa `items-start` en el grid padre y `flex flex-col min-h-0 lg:max-h-full overflow-hidden` en la tarjeta (no `lg:h-full` fijo). Si hay pocos campos se ajusta al contenido sin espacio vacío antes del botón guardar; si crece, hace scroll **solo el cuerpo interno** (`flex-1 min-h-0 overflow-y-auto`) manteniendo fijos encabezado y pie (`shrink-0`).
- **Encabezado compacto y guía en el footer:** el `<x-ui.page-header>` queda fijo (`shrink-0`) arriba; la guía `:help-steps="[...]"` se envía automáticamente al footer sin robar alto útil.

