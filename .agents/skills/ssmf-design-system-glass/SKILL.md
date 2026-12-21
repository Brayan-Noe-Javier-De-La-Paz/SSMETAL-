---
name: ssmf-design-system-glass
description: >-
  Sistema de diseño oficial congelado de SSMF · SFS: glassmorphism oscuro con acentos de brasa (naranja/rojo)
  sobre grafito, tokens de Tailwind v4 (@theme), utilidades glass-1/2/3/modal, fondo de brasas, píldoras de
  semáforo, escala tipográfica industrial, regla UX 60-30-10, contraste AA, rendimiento del blur y modo piso.
  Usar al tocar colores, vidrio, sombras, fondos, tipografía o estilos globales.
version: 1.1.0
---

# SSMF — Sistema de diseño Glassmorphism (congelado)

Fuente única de verdad: [`resources/css/app.css`](../../../resources/css/app.css) y `App\Support\Ui\Presets`. **No hay `tailwind.config.js`**: Tailwind v4 se configura con `@theme` en CSS.

## 1. Principios

1. **Solo tema oscuro.** `color-scheme: dark`. El vidrio necesita fondo oscuro con brasas detrás.
2. **El texto manda.** Contraste AA mínimo (4.5:1) siempre; ningún texto directo sobre fondo sin respaldo oscuro suficiente.
3. **Regla 60-30-10 (proporción visual):**
   - **60 % Base oscura:** `ink-950` (`#0a0c0f`) con las 3 manchas radiales difuminadas + `ink-900` (`#11141a`) en sidebar/topbar.
   - **30 % Superficies y texto:** paneles `glass-1`/`glass-2`, superficies `ink-800`, bordes `ink-700` y textos `slate-*`. Las tablas permanecen neutras.
   - **10 % Acentos y semáforo:** ~**6 % marca** (`ember`/`fire`, **máximo un botón primario con degradado por pantalla o modal**, ítem activo del sidebar, focus rings y barras de avance) + ~**4 % semáforo** (`ok`, `warn`, `ember`, `bad`, `info` estricto para badges, puntos o bordes de alerta).
4. **Una pieza, un lugar.** Tarjetas, botones, tablas, badges y campos viven en `Presets` / `x-ui.*`.
5. **Sin hexadecimales sueltos.** Usa tokens (`bg-ink-900`, `text-ember-400`) y las utilidades tipográficas/semáforo.

## 2. Paleta (tokens `@theme`)

| Token | Hex | Uso |
|---|---|---|
| `ink-950` | `#0a0c0f` | Fondo base principal |
| `ink-900` | `#11141a` | Sidebar, cabeceras de tabla, base de `glass-modal` |
| `ink-800` | `#181c24` | Tablas (`glass-solid`), fallback sin `backdrop-filter` |
| `ink-700` | `#252b36` | Bordes y divisores sólidos |
| `ember-400` | `#ff9a45` | Foco, hover, enlaces, iconos destacados, texto de franja naranja |
| `ember-500` | `#ff7a1a` | Barras de avance, iconos, foco y acentos **sin texto blanco encima**; inicio hover primario |
| `ember-600` | `#ea580c` | Inicio del degradado base de botón primario (contraste AA con `slate-50`) |
| `fire-500` / `fire-600` | `#f0442a` / `#e5331f` | Énfasis medio / fin del degradado en `:hover` del botón primario |
| `fire-700` | `#dc2626` | Fin del degradado base de botón primario (contraste AA con `slate-50`) |
| `ok` | `#4ade80` | Disponible, a tiempo, aprobado, franja Verde |
| `warn` | `#fbbf24` | Mantenimiento, sin asignar, advertencia |
| `bad` | `#f87171` | Retraso, rechazado, error, franja Roja |
| `info` | `#60a5fa` | En proceso, informativo |
| Texto | `slate-50` / `slate-100` / `slate-300` / `slate-400` | KPI-H1 / cuerpo-H2-H3 / secundario / labels-metadatos |

- **Botón primario:** `linear-gradient(135deg, #ea580c 0%, #dc2626 100%)` (`bg-linear-135 from-ember-600 to-fire-700`) con texto `slate-50` (`#f8fafc`) y peso `600`. En `:hover` cambia a `#ff7a1a → #e5331f` (`hover:from-ember-500 hover:to-fire-600`).

## 3. Capas de vidrio y píldoras de semáforo

| Utilidad | Uso exclusivo | Receta |
|---|---|---|
| `glass-1` | Paneles y contenedores base | `rgb(255 255 255 / .06)`, borde `.10`, `blur(16px)` |
| `glass-2` | **Solo tarjetas flotantes** (KPIs, tarjetas de OT/horno) | `rgb(255 255 255 / .10)`, borde `.15`, `blur(24px)` |
| `glass-modal` | **Exclusiva para Modales y Drawers** (sobre tablas) | `ink-900` al 86 % (`rgb(17 20 26 / .86)`), borde `.12`, `blur(24px)` |
| `glass-3` | Sidebar y topbar | `ink-900` al 60 %, borde `.08`, `blur(24px)` |
| `glass-solid` | Tablas, listas largas e impresión | `ink-800` opaco, **sin blur** |

- **Badges de semáforo (`badge-ok`, `badge-warn`, `badge-ember`, `badge-bad`, `badge-info`):** píldoras translúcidas con **14 % fondo**, **32 % borde** (`rgba`), texto en color del estado y `font-weight: 600`. Nunca botones sólidos.

## 4. Escala tipográfica industrial (mínimo 12 px)

Aplica `tabular-nums` (`font-variant-numeric: tabular-nums`) a **todos los números, KPIs, horas, folios y columnas numéricas** (`.num`, `[data-numeric]`, `text-kpi`).

| Nivel | Utilidad | Tamaño | Peso | Line-height | Color / Extra |
|---|---|---|---|---|---|
| KPI / Métrica | `text-kpi` | `1.875rem – 2.35rem` (30–38 px) | `700` | `1.1` | `slate-50` + `tabular-nums` |
| Título vista (H1) | `text-h1` | `1.75rem – 2.25rem` (28–36 px) | `800` | `1.15` | `slate-50`, `-0.02em` |
| Subtítulo / Sección / Modal (H2) | `text-h2` | `1.3125rem – 1.625rem` (21–26 px) | `700` | `1.25` | `slate-50`, `-0.015em` |
| Título de tarjeta (H3) | `text-h3` | `1.125rem – 1.3125rem` (18–21 px) | `700` | `1.3` | `slate-50`, `-0.01em` |
| Encabezado de bloque / paso | `text-section` | `1rem – 1.125rem` (16–18 px) | `700` | `1.3` | `slate-50`, `0.01em` |
| Cuerpo y filas de tabla | `text-body` | `0.875rem` (14 px) | `400/500` | `1.5` | `slate-100` / `slate-300` |
| Cabeceras de tabla / Labels | `text-label` | `0.75rem` (12 px) | `600` | `1.2` | `slate-400` + `uppercase` + `0.05em` |
| Metadatos y Badges | `text-meta` | `0.75rem` (12 px) | `500` | `1.2` | `slate-400` (o color estado) |

*(Inputs de formulario mantienen `1rem` / `text-base` para evitar auto-zoom en iOS.)*

## 5. Rendimiento, robustez y anti-patrones

- **Presupuesto de blur:** máx. **3** capas con `backdrop-filter` visibles a la vez; **cero blur en filas de tabla**.
- **Fallback:** `@supports not (...)` pasa a sólido (`ink-800`, y `ink-900` en `.glass-modal`).
- **Modo piso** (`<html data-density="floor">`): activa `floor:`, botones ≥ 48 px, menos blur (`8–10 px`) y mayor opacidad.
- **Movimiento / Impresión / Scrollbar:** `motion-reduce:`, `print:` (blanco/negro sin vidrio) y `::-webkit-scrollbar*` + `@supports (scrollbar-width: thin)`.

| ❌ No | ✅ Sí |
|---|---|
| `glass-2` en un modal o drawer sobre tabla | `glass-modal` (`ink-900` al 86 %) |
| `#ff7a1a` como fondo de botón con texto blanco | `from-ember-600 to-fire-700` (AA) + `#ff7a1a` solo en `:hover` o sin texto encima |
| Más de 1 botón primario con degradado por pantalla | Máximo 1 por pantalla o modal; resto `ghost` |
| Badges sólidos que parecen botones | `badge-ok/warn/ember/bad/info` (14 % / 32 %) |
| Textos menores a `12px` (`0.75rem`) o cifras sin `tabular-nums` | Escala industrial `text-kpi`…`text-meta` + `.num` |

## 6. Checklist

- [ ] Regla 60-30-10 y máximo 1 botón primario con degradado por vista/modal.
- [ ] Modales/drawers usan `glass-modal`; tarjetas usan `glass-2`.
- [ ] Todo color, badge y tipografía salen de `app.css` / `Presets`; cifras con `tabular-nums`.
- [ ] ≤ 3 capas de blur simultáneas; tablas neutras y sin blur por fila.

## Añadidos para cubrir huecos
- El glass es para capas flotantes; listas y tablas usan superficie sin blur.
- El acento brasa señala acción o proceso activo, no decora.
- Define tokens de duración y curva junto a los de color.
- Verifica contraste sobre el fondo compuesto, incluido el modo piso.
- Ofrece respaldo opaco con prefers-reduced-transparency.
