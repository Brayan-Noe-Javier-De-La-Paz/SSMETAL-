---
name: ssmf-hacerlo-fino
description: >-
  Hacerlo Fino: estándar de acabado, calidad y diseño de SSMF · SFS. Úsala cuando se pida 'hacerlo fino',
  pulir o mejorar algo, y antes de entregar cualquier menú, pantalla, formulario, tabla, botón, modal,
  animación o flujo.
version: 1.0.0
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

## 6. Formularios
- Etiqueta visible, una columna, teclado adecuado.
- Valida al salir del campo y al enviar; error junto al campo sin borrar lo escrito.
- Avisa antes de perder cambios.

## 7. Tablas y listados
- Máximo 6 columnas visibles; tarjetas en móvil; siempre paginado.
- Filtros en la URL (`#[Url]`), total de resultados y botón para limpiar.

## 8. Modales, drawers y avisos
- Drawer para detalle o edición; modal para decisiones cortas; nunca apilados.
- Confirma solo lo irreversible, nombrando objeto y consecuencia.
- `Esc` cierra y el foco regresa. Toast para éxito; errores persistentes.

## 9. Animación
- Solo responde a acciones o muestra cambios.
- Pulsar `100 ms`, hover `150 ms`, menú `180 ms`, modal `240 ms`; salida más corta.
- Sin `transition-all`; respeta `prefers-reduced-motion`.

## 10. Estados
- Cargando (skeleton específico de la vista, cero spinners), vacío, sin resultados, error, éxito, sin permiso, sin conexión, sesión expirada, dato viejo, conflicto de edición.

## 11. Texto
- Vocabulario del taller; mismo nombre en botón, modal y aviso; ortografía revisada.

## 12. Rendimiento
- Mide antes y después. Metas iniciales: menos de 20 consultas y 300 ms por interacción.
- Sin N+1; índices, columnas necesarias, zonas pesadas diferidas con skeleton.

## 13. Código y datos
- Componentes delgados, reglas en servicios, sin cadenas mágicas ni código muerto.
- Validar y autorizar en servidor; transacciones; pruebas de caso válido, prohibido y no autorizado.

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

