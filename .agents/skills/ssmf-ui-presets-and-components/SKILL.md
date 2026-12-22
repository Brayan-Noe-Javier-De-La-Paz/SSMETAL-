---
name: ssmf-ui-presets-and-components
description: >-
    Catálogo y reglas de uso de las utilidades que se usan SIEMPRE en SSMF · SFS: componentes Blade x-ui.*
    (page, page-header, card, table, btn, badge, field, kpi, empty, progress, icon), presets de Tailwind
    (App\Support\Ui\Presets), formato (App\Support\Format) y etiquetas (App\Support\Labels). Usar antes de
    maquetar cualquier tabla, botón, badge, campo, tarjeta o mostrar kg, fechas, estados o roles.
version: 1.0.0
---

# SSMF — Presets y componentes reutilizables

## 1. Filosofía

Hay **una sola fuente** para cada decisión visual o de formato. Si la vista necesita algo de esta lista, **usa la utilidad**; si no existe, **créala aquí primero** y luego úsala.

| Necesito…                                       | Uso                                                                                       | Nunca                                                  |
| ----------------------------------------------- | ----------------------------------------------------------------------------------------- | ------------------------------------------------------ |
| Mostrar kg, piezas, %, fechas, duración, semana | `Format::kg()`, `pieces()`, `percent()`, `date()`, `dateTime()`, `minutes()`, `isoWeek()` | `number_format()`, `->format('d/m/Y')` sueltos         |
| Texto de un estado, rol o tipo                  | `Labels::get('group', $key)`                                                              | Arrays `['disponible' => 'Disponible', …]` en la vista |
| Color de un estado                              | `Labels::badge('group', $key)` o `<x-ui.badge group value>`                               | Elegir `text-green-*` a mano                           |
| Clases repetidas de Tailwind                    | `Presets::cls('btn.base', …)` o un `x-ui.*`                                               | Copiar 25 clases a otra vista                          |
| Un icono                                        | `<x-ui.icon name="nav.users" />`                                                          | `<x-lucide-users-round>` directo                       |

Archivos: [`Format`](../../../app/Support/Format.php) · [`Labels`](../../../app/Support/Labels.php) · [`Presets`](../../../app/Support/Ui/Presets.php) · [`Icons`](../../../app/Support/Ui/Icons.php) · [`components/ui/`](../../../resources/views/components/ui) · [`ui_icons.php`](../../../config/ui_icons.php).

## 2. Componentes `x-ui.*`

| Componente         | Props principales                                                                              | Notas                                                                        |
| ------------------ | ---------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| `x-ui.page`        | —                                                                                              | Contenedor de **toda** vista: centrado, tope 1920 px, `pb-24`, sin overflow. |
| `x-ui.page-header` | `title`, `icon`, `eyebrow`, `subtitle`, `helpTitle`, `helpSteps` · slot = acciones, `help` | Título con `truncate`; guía rápida desplegable opcional. |
| `x-ui.card`            | `variant` (`flat` `raised` `modal` `accent` `solid`), `title`, `icon`, `padded`                | `solid` para contenido largo (sin blur); `raised` solo tarjetas flotantes.   |
| `x-ui.table`           | slot = `<table>` · slot nombrado `cards`                                                       | HTML plano; el contenedor estiliza. `cards` → tarjetas `< md`.               |
| `x-ui.btn`             | `variant` (`primary` `secondary` `quick` `ghost` `danger`), `size` (`sm` `md` `lg` `icon`), `icon`, `href`, `type`, `loadingTarget` | Con `href` es `<a>`. `size="icon"` exige `aria-label`. Spinner auto con `wire:click`. |
| `x-ui.alert`           | `variant` (`ok` `warn` `bad` `info` `ember`), `title`, `icon`, `dismissible`, `actionLabel`, `actionHref` | Aviso unificado con cierre opcional y botón de acción directa. |
| `x-ui.help-tip`        | `title`, `steps`, `hint`                                                                       | Guía rápida colapsable con pasos numerados para usuarios nuevos. |
| `x-ui.badge`           | `group` + `value` **o** `variant` (`ok` `warn` `ember` `bad` `info` `neutral`) + `icon`        | Etiqueta/color desde `Labels` cuando hay `group`.                            |
| `x-ui.field`           | `name`, `label`, `value`, `type`, `options`, `help`, `required`                                | Etiqueta, control, ayuda y error. Compatible con `wire:model`.               |
| `x-ui.searchable-select` | `name`, `label`, `options`, `value`, `wireModel`, `placeholder`, `emptyText`, `required`     | Selector con búsqueda instantánea en cliente por nombre y códigos (`code`, `secondaryCode`). |
| `x-ui.kpi`             | `label`, `value`, `icon`, `hint`, `trend`                                                      | `value` ya formateado con `Format`.                                          |
| `x-ui.empty`           | `title`, `icon`, `hint` · slot = acción                                                        | Úsalo cuando una lista no tiene registros.                                   |
| `x-ui.progress`        | `value` (0–100), `label`                                                                       | Accesible. `@style` solo para ancho dinámico.                                |
| `x-ui.icon`            | `name` (clave de `ui_icons`), `size` (`sm` `md` `lg` `xl`)                                     | Decorativo (`aria-hidden`).                                                  |
| `x-ui.modal`           | `name`, `title`, `subtitle`, `icon`, `maxWidth`, `closeButton` (`true`) · slot `footer`       | Usa `glass-modal`, cierra con `Esc` y clic fuera.                            |
| `x-ui.drawer`          | `name`, `title`, `subtitle`, `icon`, `closeButton` (`true`) · slot `footer`                   | Panel lateral derecho con `glass-modal` (ficha de OT).                       |
| `x-ui.confirm-warning` | `name`, `title`, `message`, `confirmLabel`, `requireReason`                                    | Advertencia con motivo obligatorio (subcarga o moldear/vaciar mismo día).    |
| `x-ui.tabs`            | `tabs` (`['clave' => ['label', 'icon']]`), `active`                                            | Pestañas accesibles con Alpine (`x-show="tab === 'clave'"`).                 |
| `x-ui.checklist`       | `steps` (array de etapas `number`, `title`, `area`, `status`, `owner`, `date`, `note`)         | Ruta de 13 etapas SSMETAL (`done`, `active`, `pending`, `skipped`).          |
| `x-ui.casting-level-spec` | `level` (instancia de `CastingLevel` o `null`)                                             | Molde con pruebas/características incluidas en el nivel de fundición elegido.|
| `x-ui.attachment-row`  | `attachment`, `showCategory` (`true`), `canDelete` (`false`), `deleteAction`                   | Fila unificada de archivo con botones vistosos `Ver`, `Descargar` y `Quitar` (nunca links planos). |
| `x-ui.toast`           | —                                                                                              | Escucha evento `toast` (usa `window.ssmfToast` si está cargado).             |

> El `<x-field>` antiguo (`components/field.blade.php`) sigue vivo para las vistas sin migrar. En vistas nuevas se usa `x-ui.field`. Se elimina en la Fase 9.

## 3. Cómo se escribe una tabla (patrón estándar)

```blade
<x-ui.table>
    <table>
        <thead>
            <tr>
                <th class="sticky-col">Código</th>
                <th>Cliente</th>
                <th>Estado</th>
                <th class="num">Pendiente</th>
                <th><span class="sr-only">Acciones</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $o)
                <tr wire:key="order-{{ $o->id }}">
                    <td class="font-medium sticky-col whitespace-nowrap">{{ $o->codigo }}</td>
                    <td class="truncate max-w-56" title="{{ $o->cliente }}">{{ $o->cliente }}</td>
                    <td><x-ui.badge group="work_order_status" :value="$o->estado" /></td>
                    <td class="num">{{ \App\Support\Format::kg($o->peso_por_fundir_kg) }}</td>
                    <td class="text-right"><x-ui.btn size="icon" variant="ghost" icon="action.edit" aria-label="Editar {{ $o->codigo }}" :href="route('orders.edit', $o)" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Móvil: una tarjeta por fila --}}
    <x-slot:cards>
        @foreach ($orders as $o)
            <x-ui.card variant="solid" wire:key="card-{{ $o->id }}">
                <div class="flex items-start justify-between gap-3">
                    <p class="min-w-0 font-medium truncate">{{ $o->codigo }}</p>
                    <x-ui.badge group="work_order_status" :value="$o->estado" />
                </div>
                <dl class="mt-2 space-y-1 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-400">Cliente</dt><dd class="min-w-0 truncate">{{ $o->cliente }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-400">Pendiente</dt><dd class="tabular-nums">{{ \App\Support\Format::kg($o->peso_por_fundir_kg) }}</dd></div>
                </dl>
            </x-ui.card>
        @endforeach
    </x-slot:cards>
</x-ui.table>
```

Reglas de tabla:

- Marcadores: `class="num"` (cifra a la derecha) y `class="sticky-col"` (primera columna fija).
- Columnas secundarias: `hidden xl:table-cell` en `<th>` **y** en `<td>`.
- Texto largo → `max-w-* truncate` + `title`. Folios → `whitespace-nowrap`.
- Sin registros → `<x-ui.empty>` fuera de la tabla, no una fila vacía.
- Cada fila/tarjeta lleva `wire:key` si es Livewire.

## 4. Crear o cambiar una utilidad

1. **¿Ya existe algo parecido?** Amplíalo (nueva variante) antes de crear otro.
2. Clases de Tailwind compartidas → entrada nueva en `Presets::MAP` (agrupada: `card`, `btn`, `table`…).
3. Pieza con marcado propio → componente en `components/ui/`, ≤ 60 líneas, `@props` documentadas, sin consultas ni servicios.
4. Etiquetas/estados → `Labels::LABELS` y `Labels::BADGES`.
5. Añade o ajusta la prueba en `tests/Unit` (`PresetsTest`, `LabelsTest`, `UiComponentsTest`).
6. Documenta la novedad en la tabla de la sección 2.

## 5. Reglas para componentes `x-ui.*`

- **Puros y tontos:** reciben props, pintan, emiten eventos. Sin `Model::`, `DB::` ni servicios.
- Siempre `{{ $attributes->class([...]) }}` para aceptar `class`, `wire:*`, `aria-*`, `id`.
- Siempre `min-w-0` + `truncate` en el texto que pueda crecer.
- Accesibilidad: solo icono → `aria-label`; estados con texto (no solo color); foco visible (ya en `Presets`).
- Sin colores hex ni `style=` (excepción: ancho dinámico de `x-ui.progress`).
- Cuando se instale `tailwind-merge-laravel` (Fase 1), cambiar `->class()` por `->twMerge()` para que una clase externa pise a la base.
- **Cierre de modales y drawers (regla única, nunca duplicar `X` + `Cancelar`):**
  - Modales/drawers de formulario, captura, confirmación o selector que ya incluyen botón `Cancelar` o `Cerrar` en el footer: pasar `:close-button="false"` para ocultar la `X` superior derecha (preferir solo `Cancelar`).
  - Modales informativos o de notificación: usar solo `Aceptar` (`:close-button="false"`) o `Aceptar` + `X` (`closeButton` en `true`). Modales/drawers de solo consulta o búsqueda sin footer usan únicamente la `X`.
- **Etiquetas, títulos y opciones atómicas (prohibido combinar dos nombres):**
  - Nunca escribir etiquetas de campo, títulos de sección ni opciones de selector combinando dos conceptos con `/` u `o` (ej. `Tratamiento / Título`, `Puesto o área`, `Dirección / planta`). Usa siempre un único nombre directo y natural del negocio (`Cargo`, `Puesto`, `Dirección de entrega`).

## 6. Iconos (Lucide vía `config/ui_icons.php` y `<x-ui.icon>`)

- **Una sola librería:** Lucide (`mallardduck/blade-lucide-icons`). Prohibido Font Awesome, Heroicons, emojis como iconos, `<i class="…">` o SVGs pegados a mano.
- **Clave semántica, nunca nombre Lucide en vistas:** usa `<x-ui.icon name="nav.furnaces" />` o la prop `icon="action.save"` en `x-ui.*`. Cambiar un icono = editar una línea en `config/ui_icons.php` (grupos `nav.*`, `view.*`, `kpi.*`, `action.*`, `state.*`, `phase.*`, `field.*`, `misc.*`).
- **Tamaños fijos:** `sm` (`size-4` botones/badges/tablas), `md` (`size-5` default menú/campos), `lg` (`size-6` títulos), `xl` (`size-8` KPIs/vacíos). Color heredado vía `currentColor` (`text-*`), hover sincronizado con `group-hover:*`.
- **Accesibilidad:** `x-ui.icon` lleva `aria-hidden="true"`. Botón de solo icono requiere `aria-label` y `size="icon"` (≥ 44 px). Un icono acompaña al texto, nunca lo sustituye para comunicar estado.

## 7. Anti-patrones

| ❌                                                               | ✅                                                          |
| ---------------------------------------------------------------- | ----------------------------------------------------------- |
| `Tratamiento / Título` · `Puesto o área`                         | `Cargo` · `Puesto` (un único nombre claro)                  |
| `{{ number_format($ot->peso_kg, 2) }} kg`                        | `{{ Format::kg($ot->peso_kg) }}`                            |
| `['disponible' => 'Disponible', …][$f->estado]`                  | `Labels::get('furnace_status', $f->estado)`                 |
| `<span class="rounded-full bg-green-500/20 …">Disponible</span>` | `<x-ui.badge group="furnace_status" :value="$f->estado" />` |
| Un `<table class="w-full text-sm …">` armado en cada vista       | `<x-ui.table><table>…</table></x-ui.table>`                 |
| Botones con clases copiadas                                      | `<x-ui.btn icon="action.save">Guardar</x-ui.btn>`           |
| Un componente de 300 líneas con toda la pantalla                 | Subcomponentes `x-ui.*` y Livewire hijos                    |

## 7. Checklist

- [ ] Ninguna vista nueva usa `number_format`, `->format()` de fechas, arrays de etiquetas ni clases de botón/tarjeta copiadas.
- [ ] Toda tabla usa `x-ui.table` con `cards` para móvil.
- [ ] Todo estado se pinta con `x-ui.badge` desde `Labels`.
- [ ] Lo nuevo y reutilizable quedó en `Presets`/`Labels`/`x-ui.*` con su prueba.

## Añadidos para cubrir huecos
- Cada x-ui.* documenta variantes, tamaños y estados: foco, cargando, deshabilitado y error.
- Los componentes propagan $attributes para no perder wire: ni aria-.
- Antes de crear una variante, confirma que hay dos usos reales.
- Mantén una pantalla interna con todos los componentes y estados para revisarlos.
