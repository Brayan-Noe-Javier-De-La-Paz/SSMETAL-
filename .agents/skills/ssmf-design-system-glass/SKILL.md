---
name: ssmf-design-system-glass
description: >-
  Sistema de diseño oficial de SSMF · SFS: glassmorphism oscuro con acentos de brasa (naranja/rojo) sobre
  grafito, tokens de Tailwind v4 (@theme), utilidades glass-1/2/3, fondo de brasas, estados, tipografía, reglas
  de contraste, rendimiento del blur y modo piso. Usar al tocar colores, vidrio, sombras, fondos o estilos
  globales.
version: 1.0.0
---

# SSMF — Sistema de diseño Glassmorphism

Fuente única de verdad: [`resources/css/app.css`](../../../resources/css/app.css) (tokens y utilidades) y `App\Support\Ui\Presets` (clases compuestas). **No hay `tailwind.config.js`**: Tailwind v4 se configura con `@theme` dentro del CSS.

## 1. Principios

1. **Solo tema oscuro.** `color-scheme: dark`. El vidrio necesita un fondo oscuro con color detrás para notarse.
2. **El texto manda.** El vidrio nunca reduce la legibilidad: el texto siempre tiene una capa oscura debajo (contraste AA, 4.5:1).
3. **Acento escaso.** El degradado brasa (`ember → fire`) se reserva para la acción principal y el foco. Todo lo demás es vidrio y neutros.
4. **Una pieza, un lugar.** El estilo de tarjetas, botones, tablas, badges y campos se define **una vez** (`Presets`/`x-ui.*`).
5. **Sin hexadecimales sueltos.** Usa tokens (`bg-ink-900`, `text-ember-400`). Un color nuevo se agrega primero al `@theme`.

## 2. Paleta (tokens `@theme`)

| Token | Hex | Uso |
|---|---|---|
| `ink-950` | `#0a0c0f` | Fondo base |
| `ink-900` | `#11141a` | Sidebar, superficies hundidas |
| `ink-800` | `#181c24` | Fallback sólido del vidrio, tablas |
| `ink-700` | `#252b36` | Bordes y divisores sólidos |
| `ember-400` | `#ff9a45` | Foco, hover, enlaces, iconos activos |
| `ember-500` | `#ff7a1a` | Acento principal (inicio del degradado) |
| `fire-500` / `fire-600` | `#f0442a` / `#e5331f` | Fin del degradado, énfasis fuerte |
| `ok` | `#4ade80` | Disponible, a tiempo, aprobado |
| `warn` | `#fbbf24` | Mantenimiento, sin asignar, advertencia |
| `bad` | `#f87171` | Retraso, rechazado, error |
| `info` | `#60a5fa` | En proceso, informativo |
| Texto | `slate-100` / `slate-300` / `slate-400` | Principal / secundario / atenuado (≥ 4.5:1) |

## 3. Capas de vidrio

| Utilidad | Para | Receta |
|---|---|---|
| `glass-1` | Paneles y secciones grandes | fondo blanco 6 %, blur 16 px, borde blanco 10 % |
| `glass-2` | Tarjetas, modales, drawers | fondo blanco 10 %, blur 24 px, borde blanco 15 % |
| `glass-3` | Sidebar y topbar | `ink-900` 60 %, blur 24 px, borde blanco 8 % |
| `glass-solid` | Tablas, listas largas, impresión | `ink-800` opaco, **sin blur** |

Fondo: grafito (`ink-950`) con 2–3 manchas difuminadas rojo/naranja fijas (`aurora`) detrás de todo. Sin imágenes pesadas.

```css
/* Orden de prefijos: SIEMPRE -webkit- antes del estándar. */
@utility glass-1 {
  background: rgb(255 255 255 / .06);
  border: 1px solid rgb(255 255 255 / .10);
  border-radius: var(--radius-glass);
  box-shadow: var(--shadow-glass);
  -webkit-backdrop-filter: blur(16px) saturate(140%);
  backdrop-filter: blur(16px) saturate(140%);
}
```

## 4. Reglas de rendimiento y robustez

| Regla | Detalle |
|---|---|
| **Presupuesto de blur** | Máximo **3** capas con `backdrop-filter` visibles a la vez. |
| **Nada de blur en filas** | Filas de tabla, items de lista y celdas usan `glass-solid` o transparencia simple. |
| **Respaldo** | `@supports not (backdrop-filter: blur(1px))` → fondo sólido `ink-800`. |
| **Movimiento** | Toda transición lleva `motion-reduce:transition-none` y animaciones `motion-reduce:animate-none`. |
| **Impresión** | `print:` quita vidrio, sombras y fondo: texto negro sobre blanco. |
| **Modo piso** | `<html data-density="floor">` activa la variante `floor:`: blur menor, contraste mayor, botones ≥ 48 px. |
| **Foco visible** | `focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ember-400` en todo interactivo. |
| **Scrollbar** | Pseudo-elementos `::-webkit-scrollbar*` + `@supports (scrollbar-width: thin)` (Safari/Firefox). |

## 5. Tipografía

- Fuente: **Inter Variable** local (`@fontsource-variable/inter`), sin CDN. Cifras tabulares (`tabular-nums`) en pesos, folios y KPIs.
- Escala fluida y mobile-first (ver `ssmf-responsive-design`): títulos `text-2xl sm:text-3xl`, cuerpo `text-sm md:text-base`, **inputs siempre `text-base`** (evita zoom en iOS).
- Mayúsculas con `tracking-wider` solo para *eyebrows* y encabezados de tabla.

## 6. Estados (semántica de color)

| Estado de negocio | Variante | Icono |
|---|---|---|
| Horno disponible, OT terminada, aprobado, a tiempo | `ok` | ver `ssmf-icons` |
| Horno en proceso, OT en proceso, informativo | `info` | |
| Mantenimiento, sin asignar, modelo pendiente | `warn` | |
| Con retraso, rechazado, error | `bad` | |
| Neutro (empresa, tipo, etiquetas) | `neutral` | |

El mapeo valor → variante vive en `Labels::badge()`. **Nunca** elijas colores de estado a mano en una vista.

## 7. Anti-patrones

| ❌ No | ✅ Sí |
|---|---|
| `style="background:#181b20"` | `class="bg-ink-800"` |
| Blur en cada fila de tabla | `glass-solid` en la tabla, `glass-1` solo en el contenedor |
| Texto `slate-500` sobre vidrio claro | `slate-300`+ sobre capa oscura |
| Degradado de acento en 5 botones por pantalla | Uno por pantalla (acción principal) |
| Colores de estado distintos por vista | `Labels::badge()` + `<x-ui.badge>` |
| Inventar sombras/radios | Tokens `--shadow-glass`, `--radius-glass` |

## 8. Checklist

- [ ] Todo color sale de un token; ningún `#hex` en vistas ni en CSS de módulo.
- [ ] Texto principal ≥ 4.5:1 sobre su fondo real.
- [ ] ≤ 3 capas de blur simultáneas; tablas sin blur por fila.
- [ ] Probado con `prefers-reduced-motion` y en modo piso.
- [ ] Impresión limpia (blanco/negro) en vistas imprimibles.

