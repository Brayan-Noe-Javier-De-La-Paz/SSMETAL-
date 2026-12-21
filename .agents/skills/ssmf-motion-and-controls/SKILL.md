---
name: ssmf-motion-and-controls
description: Úsala al crear o modificar botones, modales, drawers, confirmaciones, toasts, transiciones o cualquier animación en SSMF/SFS (Livewire 4, Alpine, Tailwind 4).
---
# Movimiento, botones y modales

## Regla base
Se anima solo para responder a una acción o mostrar qué cambió. Nada de entradas escalonadas al cargar, hover que levanta tarjetas ni pulsos infinitos (excepto una alarma real).

## Tokens (añadir a @theme si no existen)
```css
@theme {
  --ease-out-strong: cubic-bezier(0.22, 1, 0.36, 1);
}
```
| Interacción | Duración |
|---|---|
| Pulsar botón | 100 ms |
| Hover, foco, toggle | 150 ms |
| Menú, toast | 180 ms |
| Modal, drawer | 220–260 ms (salida más corta) |

- Anima `opacity`, `transform`, `translate`, `scale`. Evita `width`, `height`, `top`, `left`.
- Nunca `transition-all`.
- Respeta `motion-reduce`.

## Botones
- Estados: reposo, hover, `focus-visible`, pulsado, cargando, deshabilitado.
- Área táctil mínima 44 px; en modo piso 56 px.
- **Cero spinners**: en estado cargando (`wire:loading` o `submit`), nunca muestres iconos giratorios (`animate-spin`). Usa el shimmer `ssmf-btn-loading` en el botón (conserva el ancho y bloquea el doble clic) y `<x-ui.skeleton />` con la forma real del contenido para zonas que cargan.
- **Botones de confirmación** (`primary`, `danger`, `confirmButton` de SweetAlert2): llevan animación de pulso (`ssmf-btn-confirm` / `ssmf-btn-danger`) para transmitir peso en la acción.
- **Botones de cancelar** (`ghost`, `cancelButton` de SweetAlert2): llevan animación de retroceso suave (`ssmf-btn-cancel`: `translateX(-2px)` en hover y `-4px` al pulsar) para diferenciarse táctilmente de confirmar.
- Respeta `prefers-reduced-motion` (`motion-reduce:animate-none`).

## Modales: cuál usar
- Editar o ver detalle sin perder el contexto: drawer.
- Decisión corta o destructiva: modal.
- Reversible: sin modal, ejecuta y ofrece "Deshacer" si el dominio lo permite.
- Irreversible (folio, cierre de etapa): modal que nombra el objeto ("Cerrar OTI-0412") y su consecuencia.
- Nunca modal sobre modal.

## Modal accesible
Usa `<dialog>` nativo con `showModal()`: atrapa el foco y cierra con Esc. Con Livewire, `wire:ignore.self` evita que el morph quite el atributo `open`.
```blade
<dialog x-ref="dlg" wire:ignore.self class="ssmf-dialog" aria-labelledby="dlg-title">
```
```css
.ssmf-dialog {
  opacity: 0; translate: 0 8px;
  transition: opacity 160ms, translate 160ms,
    display 160ms allow-discrete, overlay 160ms allow-discrete;
}
.ssmf-dialog[open] {
  opacity: 1; translate: 0 0;
  transition-duration: 240ms;
  transition-timing-function: var(--ease-out-strong);
}
@starting-style { .ssmf-dialog[open] { opacity: 0; translate: 0 8px; } }
@media (prefers-reduced-motion: reduce) { .ssmf-dialog { transition: none; } }
```
- Pie con la acción primaria a la derecha y siempre visible; el cuerpo hace scroll.
- Si hay cambios sin guardar, no cierres al tocar fuera.

## Livewire 4
- `wire:transition` usa la View Transitions API. Los modificadores de v3 (`.opacity`, `.duration`) ya no sirven.
- Para Alpine puro sigue usando `x-transition`.
- No animes filas que se refrescan por polling.
