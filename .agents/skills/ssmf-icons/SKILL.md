---
name: ssmf-icons
description: >-
  Sistema de iconos de SSMF · SFS con Lucide vía Blade Icons: registro único por clave semántica
  (config/ui_icons.php), componente x-ui.icon, tamaños, accesibilidad, color/hover sincronizado y catálogo por
  grupos (nav, view, kpi, action, state, phase, field, misc). Usar al poner, cambiar o registrar cualquier icono.
version: 1.0.0
---

# SSMF — Iconos

## 1. Reglas de oro

1. **Una sola librería:** Lucide (`mallardduck/blade-lucide-icons`). Prohibido Font Awesome, Heroicons, emojis como iconos, `<i class="…">`, CDNs y SVG pegados a mano.
2. **Clave semántica, nunca el nombre real.** La vista pide `nav.dashboard`; el config decide que es `layout-dashboard`. Cambiar un icono = editar **una** línea.
3. **Siempre por `<x-ui.icon>`** (o la prop `icon="…"` de `x-ui.btn`, `x-ui.badge`, `x-ui.card`, `x-ui.kpi`, `x-ui.page-header`, `x-ui.empty`).
4. **Un icono por concepto.** El mismo concepto usa el mismo icono en todo el sistema (horno = `flame-kindling`, calidad = `microscope`).
5. **El icono acompaña, no sustituye al texto**, salvo en acciones universales (cerrar, editar) y siempre con `aria-label`.

## 2. Uso

```blade
<x-ui.icon name="nav.furnaces" />                       {{-- md (20 px) por defecto --}}
<x-ui.icon name="kpi.pending_kg" size="xl" class="text-ember-400" />
<x-ui.btn icon="action.save">Guardar</x-ui.btn>
<x-ui.btn size="icon" variant="ghost" icon="action.close" aria-label="Cerrar" />
<x-ui.badge variant="warn" icon="state.unassigned">Sin asignar</x-ui.badge>
```

| `size` | Clase | Dónde |
|---|---|---|
| `sm` | `size-4` | Botones, badges, celdas de tabla |
| `md` | `size-5` | Menú, campos, encabezados de tarjeta |
| `lg` | `size-6` | Título de vista |
| `xl` | `size-8` | KPIs, estados vacíos |

- Color: hereda `currentColor`. Se colorea con la clase del texto (`text-ember-400`), nunca con `fill`/`stroke` inline.
- Hover sincronizado: el contenedor lleva `group` y icono y texto cambian juntos (`group-hover:text-ember-400`).
- Trazo: Lucide ya usa 2 px redondeado. No lo modifiques (`stroke-width`) salvo en iconos ≥ `xl` (1.5).

## 3. Agregar o cambiar un icono

1. Busca el nombre en <https://lucide.dev/icons> (verifica que exista en la versión instalada).
2. Agrega la **clave semántica** al grupo correcto de `config/ui_icons.php` (clave en inglés, `snake_case`).
3. Úsala en la vista con `x-ui.icon`. **No** escribas el nombre de Lucide en la vista.
4. `IconsTest` valida el formato del nombre. Desde la Fase 2, la página `/ui` muestra todos los iconos y revela los inexistentes.
5. Si renombras una clave, busca y reemplaza sus usos con `Find-Code` (ver `ssmf-verification-and-workflow` §6).

Nombres que cambian entre versiones de Lucide (ejemplos): `filter` → `funnel`, `help-circle` → `circle-help`. Si un icono no pinta, revisa primero el nombre en la versión instalada.

## 4. Catálogo por grupos

| Grupo | Para | Claves (resumen) |
|---|---|---|
| `nav.*` | Menú lateral, topbar | `brand` `dashboard` `planning` `orders` `purchases` `schedule` `production` `board` `furnaces` `completed` `quality` `inspections` `history` `reports` `admin` `catalogs` `users` `audit` `collapse` `expand` `menu` `search` `notifications` `logout` `user` |
| `view.*` | Título de cada vista | `login` `executive` `operations` `orders` `order_new` `order_edit` `work_order_new` `process` `furnaces` `completed` `quality` `reports` `catalogs` `users` `audit` |
| `kpi.*` | Tarjetas de indicador | `pending_kg` `in_progress` `on_time` `at_risk` `furnaces` `unscheduled` `missing_models` `trend_up` `trend_down` `company` `pieces` |
| `action.*` | Botones y acciones | `add` `edit` `save` `close` `search` `filter` `filter_clear` `back` `prev` `next` `advance` `create_work_order` `download_csv` `print` `inspect` `refresh` `view` `hide` `purchases` `products` `login` `density` |
| `state.*` | Badges y estados | `available` `in_progress` `maintenance` `done` `late` `unassigned` `model_pending` `approved` `rejected` `user_active` `user_inactive` `internal` `external` `casting` `model` `company` `success` `error` `info` |
| `phase.*` | Fases del proceso y estados de pedido | `pending` `model_missing` `molding` `scheduled` `loading` `melting` `refining` `pouring` `heat_treatment` `machining` `finishing` `quality` `done` |
| `field.*` | Columnas de tabla y campos | `code` `client` `product` `material` `weight` `quantity` `furnace` `temperature` `capacity` `date` `week` `duration` `progress` `level` `machining` `user` `role` `email` `password` `notes` `chemistry` `porosity` `verdict` `purchase_number` |
| `misc.*` | Varios | `history` `rules` `metallurgy` `folios` `empty` `loading` `forbidden` `clock` |

La lista completa y vigente es [`config/ui_icons.php`](../../../config/ui_icons.php). Si esta tabla y el archivo difieren, **manda el archivo**.

## 5. Accesibilidad

- `x-ui.icon` es decorativo (`aria-hidden="true"`). Si es lo único dentro de un botón/enlace → `aria-label` en el botón.
- Nunca comuniques un estado **solo** con icono o color: acompáñalo de texto (`Disponible`, `Con retraso`).
- Objetivo táctil del botón de icono: `size="icon"` ya garantiza 44 px (48 en modo piso).
- Spinner de carga Livewire: `misc.loading` con `animate-spin motion-reduce:animate-none`.

## 6. Estado actual

El paquete Lucide se instala en la **Fase 1**. Hasta entonces `x-ui.icon` pinta un hueco del mismo tamaño (`data-icon="clave"`) y nada se rompe. Al instalarlo, los iconos aparecen sin tocar ninguna vista.

## 7. Anti-patrones

| ❌ | ✅ |
|---|---|
| `<x-lucide-flame class="size-5" />` en una vista | `<x-ui.icon name="nav.brand" />` |
| Dos iconos distintos para "horno" | Una clave (`nav.furnaces`) usada en todos lados |
| Emoji 🔥 como icono | `state.casting` |
| `<svg …>` copiado de internet | Registrar el icono en `ui_icons.php` |
| Icono sin texto ni `aria-label` | Texto visible o `aria-label` |

## Añadidos para cubrir huecos
- Un significado, un icono en todo el sistema.
- Icono decorativo con aria-hidden; botón de solo icono con aria-label.
- Tamaños fijos (16, 20, 24) y sin icono donde el texto basta.
