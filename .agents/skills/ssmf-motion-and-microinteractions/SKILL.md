---
name: ssmf-motion-and-microinteractions
description: >-
  Sistema oficial de movimiento, animaciones de aparición y micro-interacciones de SSMF · SFS: curvas físicas
  (deceleración, salida rápida, spring pop), utilidades CSS aceleradas por GPU para modales, drawers, alertas
  críticas, paneles condicionales, errores y botones, y distinción estricta entre notificaciones y alertas.
version: 1.0.0
---

# SSMF · SFS — Movimiento y Micro-interacciones

El movimiento en SSMF · SFS **no es adorno**: comunica jerarquía espacial, confirma acciones al instante y separa visualmente una notificación informativa de una alerta crítica.

## 1. Curvas físicas oficiales (prohibido `linear` o `ease-in-out` genérico)

| Token / Curva | Valor | Uso |
|---|---|---|
| `--ease-out-strong` | `cubic-bezier(0.22, 1, 0.36, 1)` | Entradas rápidas con aterrizaje suave (modales, drawers, paneles, menús). |
| `--ease-in-exit` | `cubic-bezier(0.55, 0.055, 0.675, 0.19)` | Salidas rápidas (150–180 ms) que se retiran sin estorbar la siguiente acción. |
| `--ease-spring-pop` | `cubic-bezier(0.34, 1.56, 0.64, 1)` | Micro-rebote sutil (~6–8 %) en iconos de alerta, badges nuevos, checks y confirmaciones. |

## 2. Catálogo de utilidades CSS (`resources/css/app.css`)

Usa siempre estas utilidades ya compiladas en Tailwind v4 (todas 100 % aceleradas por GPU):

| Utilidad | Duración | Efecto | Dónde aplicarla |
|---|---|---|---|
| `animate-backdrop-in` | `180 ms` | Fade de `opacity: 0 → 1` | Fondo oscuro (`fixed inset-0`) de modales, alertas y drawers. |
| `animate-modal-pop` | `240 ms` | `opacity: 0 → 1` + `scale(0.95) translateY(10px) → 1 / 0` (`--ease-out-strong`) | Panel principal de cualquier modal (`role="dialog"` / `role="alertdialog"`). |
| `animate-drawer-in` | `260 ms` | `translateX(28px) opacity: 0 → 0 / 1` (`--ease-out-strong`) | Drawers laterales montados dinámicamente. |
| `animate-panel-reveal` | `220 ms` | `opacity: 0 → 1` + `translateY(8px) scale(0.99) → 0 / 1` | Bloques condicionales que aparecen al elegir un modo (ej. Aprobar vs Rechazar, formularios desplegados). |
| `animate-alert-icon` | `360 ms` | `scale(0.75) → 1` con `--ease-spring-pop` (delay `90 ms`) | Icono protagonista dentro de modales de alerta crítica (`alertdialog`). |
| `animate-pop-in` | `200 ms` | `scale(0.88) opacity: 0 → 1` con `--ease-spring-pop` | Badges dinámicos, píldoras de estado (`Pre-liberación`, `Pre-rechazo`) y chips recién agregados. |
| `animate-shake-x` | `320 ms` | Sacudida horizontal breve (`±5 px`) | Alertas de error de validación recién disparadas (`data-validation-alert`). |
| `animate-fade-up` | `220 ms` | `opacity: 0 → 1` + `translateY(8px) → 0` | Alertas inline y tarjetas recién creadas por una acción del usuario. |
| `ssmf-btn-confirm` / `ssmf-btn-danger` / `ssmf-btn-cancel` | `100–150 ms` | Respuesta táctil (`scale(0.96)` al pulsar; retroceso `-2px` en cancelar) | Botones de confirmación, peligro y cancelación. |

## 3. Notificaciones vs Alertas (regla UX obligatoria)

Nunca mezcles una notificación pasiva con una alerta crítica:

| Tipo | Cuándo se usa | Componente y animación |
|---|---|---|
| **Notificación** (`toast` / aviso breve) | Confirmación no bloqueante tras guardar, descargar PDF, copiar o actualizar estado. | `window.ssmfToast` (esquina inferior derecha, 3–4 s) o badge inline con `animate-pop-in`. |
| **Alerta crítica** (`role="alertdialog"`) | Aviso que **no debe pasar por alto** (abrir pedido avanzado en Ingeniería/Calidad, pedido bloqueado en Hoja de proceso, cambio pesado con reversión, eliminación irreversible). | Modal centrado con `animate-backdrop-in` + `animate-modal-pop` + icono con `animate-alert-icon`, borde semántico (`warn`/`bad`), botones explícitos y cierre con `Esc`. |
| **Error de validación** | Faltan campos obligatorios o regla de negocio rechazada. | `<x-ui.alert variant="bad">` con `animate-shake-x` + error inline junto al campo. |

## 4. Transiciones en Livewire 4 y Alpine.js

- **Montaje condicional en Livewire (`@if ($modalOpen)`):** aplica `animate-backdrop-in` al overlay y `animate-modal-pop` al panel del modal. Al montarse el DOM desde Livewire, la animación corre automáticamente en el primer frame sin necesidad de hacks JS.
- **Alternancia local en Alpine (`x-show`):** combina `x-transition:enter="transition ease-out duration-200"` con `x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"` y `x-transition:enter-end="opacity-100 translate-y-0 scale-100"`, y salida más rápida (`duration-150 ease-in`).
- **Acordeones y listas desplegables:** icono de flecha con `transition-transform duration-150` + `rotate-180`, cuerpo con `x-show` + `x-transition`.

## 5. Reglas de rendimiento, esqueletos y accesibilidad

1. **Esqueleto 1:1 obligatorio en toda espera:**
   - **Paginación Livewire (`->links()`):** incluir siempre `gotoPage,nextPage,previousPage` en `wire:target` del esqueleto y mantener fijos el `<thead>` y la barra de paginación.
   - **Modales / drawers asíncronos:** mostrar `<x-ui.modal-skeleton />` o `<x-ui.drawer-skeleton />` en `wire:loading.flex`.
   - **Generación de PDFs / bloques dinámicos:** mostrar un bloque shimmer (`ssmf-skeleton`) mientras `wire:target` termina.
2. **Solo propiedades GPU:** anima únicamente `opacity`, `transform`, `translate`, `scale` (y `color`/`border-color`/`background-color` en hover). **Prohibido `transition-all`**, `width`, `height`, `top`, `left` o `margin`.
3. **`prefers-reduced-motion: reduce`:** obligatorio en todas las animaciones (cubierto globalmente en `resources/css/app.css` a `0.01 ms`).
4. **Cero ruido en polling:** jamás pongas `animate-fade-up` ni `animate-pop-in` dentro de filas repetidas en listas con `wire:poll` para evitar parpadeos cada 15 segundos.
5. **Duraciones cortas de planta:** micro-interacciones `100–180 ms`, apariciones `200–260 ms`, salidas `150–180 ms`. Nunca superar `400 ms` en controles operativos.

