---
name: ssmf-responsive-design
description: >-
    Reglas de diseño responsivo multiplataforma y multirresolución de SSMF · SFS: mobile-first con Tailwind,
    matriz de resoluciones objetivo (de 320 px a 4K y ultra-wide, laptops con escala 125-150 %, tabletas de piso),
    anti-overflow (min-w-0, truncate, wrap), tablas que se vuelven tarjetas, ergonomía táctil, sidebar y modales
    adaptables. Usar al maquetar CUALQUIER vista, componente, tabla o formulario.
version: 1.0.0
---

# SSMF — Diseño responsivo universal

**Meta:** que ningún elemento se oculte, se corte, se amontone ni genere scroll horizontal de página, en ninguna pantalla que use la gente de oficina, dirección o planta.

## 1. Quién usa qué pantalla

| Perfil                  | Dispositivo típico                          | Resolución efectiva            |
| ----------------------- | ------------------------------------------- | ------------------------------ |
| Dirección (CEO)         | Laptop, monitor 24"+, celular para consulta | 1366×768 a 2560×1440 · 360×800 |
| Producción / supervisor | Monitor de oficina y tableta en piso        | 1920×1080 · 1280×800           |
| Operador (piso)         | Tableta 8–11", pantalla táctil industrial   | 1024×768 a 1280×800            |
| Calidad                 | Laptop o PC de laboratorio                  | 1366×768 a 1920×1080           |

Las laptops de Windows con **escala 125 % o 150 %** reducen el espacio útil: 1366×768 al 125 % ≈ **1093×614 px**. Diseña para eso, no para el monitor ideal.

## 2. Matriz de verificación (obligatoria al terminar una vista)

| Ancho × alto          | Representa         | Qué debe pasar                                                   |
| --------------------- | ------------------ | ---------------------------------------------------------------- |
| 360×640               | Celular compacto   | 1 columna, sin scroll horizontal, botones ≥ 44 px                |
| 390×844               | Celular estándar   | Igual; tabla en tarjetas                                         |
| 768×1024              | Tableta vertical   | 2 columnas; sidebar como cajón                                   |
| 1024×768              | Tableta horizontal | Sidebar en riel (solo iconos); tabla completa con scroll interno |
| 1093×614              | 1366×768 al 125 %  | Sin cortes verticales; formularios con scroll interno            |
| 1366×768              | Laptop básica      | Sidebar compacta; 12 columnas sin amontonar                      |
| 1920×1080             | Monitor estándar   | Contenido hasta `max-w-480` centrado                             |
| 2560×1440             | 2K                 | No se estira: tope de ancho y más columnas de tarjetas           |
| 3440×1440 / 3840×2160 | Ultra-wide / 4K    | Contenido centrado, márgenes simétricos, sin "islas" diminutas   |

## 3. Reglas de oro

### 3.1 Mobile-first con Tailwind

- Las clases **sin prefijo** son para la pantalla más chica. `sm:` `md:` `lg:` `xl:` `2xl:` solo **amplían**.
- ✅ `flex-col md:flex-row` · ❌ `flex-row max-md:flex-col`.

| Prefijo  | Desde                  | Uso en este sistema                    |
| -------- | ---------------------- | -------------------------------------- |
| (base)   | 0                      | Celular: 1 columna                     |
| `sm:`    | 640                    | Celular horizontal, 2 columnas simples |
| `md:`    | 768                    | Tableta: 2 columnas, tabla visible     |
| `lg:`    | 1024                   | Sidebar en riel, 3 columnas            |
| `xl:`    | 1280                   | Sidebar completa, 4 columnas           |
| `2xl:`   | 1536                   | Más densidad (5–6 tarjetas)            |
| `floor:` | `data-density="floor"` | Modo piso: objetivos táctiles grandes  |

### 3.2 Anti-overflow (la causa nº 1 de elementos cortados)

| Problema                                       | Solución obligatoria                                                |
| ---------------------------------------------- | ------------------------------------------------------------------- |
| Hijo de `flex`/`grid` desborda por texto largo | Añadir **`min-w-0`** al hijo que contiene el texto                  |
| Nombre de cliente o producto largo             | `truncate` (una línea) o `line-clamp-2`, y `title="{{ $texto }}"`   |
| Folios (`SSMF-OTI-2026-00001`) sin espacios    | `break-all` o `whitespace-nowrap` en una celda con ancho propio     |
| Ancho fijo en píxeles en un contenedor         | **Prohibido** (`w-[1200px]`). Usa `w-full max-w-*`                  |
| Altura fija en formularios/paneles             | **Prohibido** (`h-[600px]`). Usa `min-h-*` + scroll interno         |
| `100vh` en móviles (barra del navegador)       | `min-h-dvh` / `h-dvh`                                               |
| Imagen o SVG que desborda                      | `max-w-full h-auto`, SVG con `viewBox`                              |
| Scroll horizontal accidental de página         | Raíz con `overflow-x-clip`; solo el contenedor de tabla hace scroll |

### 3.3 Contenedor de página

```blade
{{-- Contenedor estándar: x-ui.page (centra, limita y respeta zonas seguras) --}}
<div class="w-full min-w-0 px-4 pb-24 mx-auto max-w-480 sm:px-6 lg:px-8">
    {{ $slot }}
</div>
```

- `pb-24`: **despeje inferior** para toasts, botón flotante y barra de gestos (tabletas/celular).
- Respeta zonas seguras: `pb-[max(1.5rem,env(safe-area-inset-bottom))]`.

### 3.4 Grids fluidos (sin saltos bruscos)

```html
<!-- Tarjetas: tantas columnas como quepan, mínimo 16rem -->
<div
    class="grid gap-4 grid-cols-[repeat(auto-fill,minmax(min(100%,16rem),1fr))]"
>
    <!-- KPIs: 1 → 2 → 4 -->
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <!-- Contenido + panel lateral: apilado en chico, 2/3 + 1/3 desde lg -->
        <div
            class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(18rem,1fr)]"
        ></div>
    </div>
</div>
```

Usa **`minmax(0, 1fr)`** (o `min-w-0`) en columnas con tablas o texto largo para que no revienten el grid.

### 3.5 Tablas (la parte más delicada)

| Ancho       | Estrategia                                                                                                                                    |
| ----------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| `< md`      | **Tarjetas apiladas** (`<x-ui.table>` con slot `cards`): cada fila es una tarjeta con el dato clave arriba y detalles en pares etiqueta/valor |
| `md` – `lg` | Tabla con **scroll horizontal interno** (`overflow-x-auto` en el contenedor), primera columna fija (`sticky left-0`)                          |
| `≥ lg`      | Tabla completa; columnas secundarias con `hidden xl:table-cell` según prioridad                                                               |

- Prioriza columnas: **1** identificador (folio/cliente) · **2** estado · **3** cifra clave (kg, %) · el resto es secundario y se oculta primero.
- El encabezado se queda fijo (`sticky top-0`) cuando la tabla tiene scroll vertical.
- Celdas numéricas: alineadas a la derecha, `tabular-nums`, `whitespace-nowrap`.
- **Nunca** una tabla de más de 5 columnas visibles en `< md`.

### 3.6 Ergonomía táctil

| Elemento                                               | Mínimo normal                         | Modo piso (`floor:`)                   |
| ------------------------------------------------------ | ------------------------------------- | -------------------------------------- |
| Botones, enlaces de navegación, chips, filas clicables | **44×44 px**                          | **48×48 px** (acciones principales 56) |
| Separación entre objetivos adyacentes                  | 8 px                                  | 12 px                                  |
| Campo de texto (`input`, `select`, `textarea`)         | altura 44 px, `text-base` (**16 px**) | altura 52 px                           |
| Botones +/- de avance                                  | 40×40 px                              | 48×48 px                               |

`text-base` en campos evita el **auto-zoom de iOS Safari** (se activa con fuentes < 16 px).

### 3.7 Navegación adaptable

| Ancho       | Sidebar                                                               | Topbar                           |
| ----------- | --------------------------------------------------------------------- | -------------------------------- |
| `< lg`      | Cajón (`drawer`) que se abre con botón hamburguesa; cierra al navegar | Logo, búsqueda (icono), usuario  |
| `lg` – `xl` | **Riel** de iconos (64 px) con tooltip                                | Título de vista                  |
| `≥ xl`      | Completa (256 px), colapsable                                         | Título, búsqueda, reloj, usuario |

El contenido se acomoda con `lg:pl-16 xl:pl-64` (o flex), nunca con anchos fijos.

### 3.8 Modales y drawers

- Modal: `max-h-[90dvh] overflow-y-auto w-[min(100%-2rem,40rem)]`. El cuerpo hace scroll, **encabezado y botones quedan visibles**.
- Drawer (ficha de OT): `w-full sm:w-112 lg:w-136`, alto `h-dvh`.
- En `< sm` ambos ocupan pantalla completa. Trampa de foco y `Esc` para cerrar.

### 3.9 Formularios

- Una columna en `< md`, dos en `md`, hasta tres en `xl`. Campos largos (observaciones) ocupan toda la fila: `md:col-span-2`.
- Acciones (Guardar/Cancelar): apiladas en móvil (`flex-col-reverse sm:flex-row`), `sticky bottom-0` con fondo si el formulario es largo.
- Etiquetas siempre visibles (no solo placeholder).

### 3.10 Kanban y tableros

- `< lg`: columnas en carrusel horizontal con `snap-x snap-mandatory`, cada columna `min-w-72`.
- `≥ lg`: todas las columnas visibles con `grid-flow-col auto-cols-[minmax(16rem,1fr)]`.
- Solo el tablero hace scroll horizontal; la página no.

### 3.11 Tipografía y espacios fluidos

```html
<h1 class="text-xl font-semibold sm:text-2xl lg:text-3xl">…</h1>
<p class="text-sm md:text-base text-slate-300">…</p>
<!-- Espaciado que crece con la pantalla -->
<section class="space-y-4 md:space-y-6 lg:space-y-8"></section>
```

### 3.12 Encabezado compacto, cero scroll global innecesario y guía en la barra base

- **Encabezado compacto (`<x-ui.page-header>`):** eyebrow + icono + título en una sola fila; en el slot derecho van **las acciones, chips de filtro y buscador propios de la vista** — **NO** botones de navegación que redirijan a otras pantallas del menú (para eso ya existe el sidebar).
- **Cero scroll global innecesario en escritorio (`≥ lg`):** el layout `layouts/glass.blade.php` fija `lg:h-dvh lg:overflow-hidden` con topbar y footer `shrink-0`, y `#ssmf-page-content` lleva `lg:h-full`. Toda vista de tablero, listado con panel lateral o tarjetas usa `lg:h-full lg:overflow-hidden` dentro de `<main>` (nunca `calc(100dvh - ...)` manuales que provocan doble scroll) y aplica **scroll interno** (`flex-1 min-h-0 overflow-y-auto`) a los subcontenedores, adaptándose a cualquier zoom del navegador sin generar scroll de página completa.
- **Contenedores autoajustables sin huecos vacíos (`items-start` + `lg:max-h-full`):** en tarjetas de formularios, editores y paneles laterales, usa `items-start` en el grid padre y `flex flex-col min-h-0 lg:max-h-full overflow-hidden` en la tarjeta (en vez de forzar `lg:h-full`). Así, cuando hay pocos elementos la tarjeta se ajusta exactamente a su contenido sin dejar espacio muerto antes del botón de guardar; y cuando el contenido crece hasta el límite de la vista, se activa el scroll **solo dentro del cuerpo de la tarjeta** (`flex-1 min-h-0 overflow-y-auto`) manteniendo fijos su encabezado y pie (`shrink-0`).
- **Guía `¿Cómo usar esta vista?` en el footer:** nunca se renderiza como bloque arriba robando alto útil; `<x-ui.page-header :help-steps="[...]">` la envía automáticamente a la barra base (footer) mediante el evento `ssmf-view-help`, cambiando dinámicamente según la vista actual.

Para casos especiales usa `clamp()`: `text-[clamp(1.25rem,1rem+1vw,2rem)]`.

## 4. Patrones listos (copiar)

```blade
{{-- Fila de encabezado que se acomoda --}}
<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0"><h1 class="text-xl font-semibold truncate sm:text-2xl">Pedidos</h1></div>
    <div class="flex flex-wrap gap-2">…acciones…</div>
</div>

{{-- Par etiqueta/valor que no se corta --}}
<div class="flex items-baseline justify-between gap-3">
    <dt class="shrink-0 text-slate-400">Cliente</dt>
    <dd class="min-w-0 text-right truncate" title="{{ $cliente }}">{{ $cliente }}</dd>
</div>
```

## 5. Anti-patrones

| ❌                                        | ✅                                                         |
| ----------------------------------------- | ---------------------------------------------------------- |
| `width: 1200px`, `w-[800px]`, `h-[600px]` | `w-full max-w-*`, `min-h-*`                                |
| `overflow-x: scroll` en `body`            | `overflow-x-clip` en raíz, scroll solo en la tabla         |
| Texto largo en `flex` sin `min-w-0`       | `min-w-0` + `truncate`                                     |
| Ocultar información clave en móvil        | Reordenar o convertir en tarjeta                           |
| Botones de 28 px en tabletas              | ≥ 44 px (48 en `floor:`)                                   |
| Tabla de 10 columnas en 768 px sin plan   | Prioridad de columnas + scroll interno + tarjetas en móvil |
| Probar solo en tu monitor                 | Matriz de la sección 2 (DevTools)                          |

## 6. Checklist de entrega (por vista)

- [ ] Sin scroll horizontal de página en 360, 768, 1093, 1366, 1920 y 2560 px.
- [ ] Texto largo recortado con `truncate`/`line-clamp` y `title`; folios no se cortan.
- [ ] Tablas: tarjetas `< md`, scroll interno `md–lg`, columnas secundarias ocultables.
- [ ] Objetivos táctiles ≥ 44 px; campos con `text-base`.
- [ ] Modales/drawers con scroll interno y acciones visibles.
- [ ] Contenido centrado con tope en 1920+ px; despeje inferior `pb-24`.
- [ ] Sin `px` fijos en contenedores ni alturas rígidas.

## Añadidos para cubrir huecos
- Prueba 360, 768, 1024 y 1440 px, en ambas orientaciones de tablet.
- Usa 100dvh en vistas de pantalla completa.
- El teclado virtual no debe tapar la acción primaria.
- En contenedores flex con texto largo usa min-w-0.
- Prueba zoom al 200 %.
