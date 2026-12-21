---
name: ssmf-modularity-and-standards
description: >-
  Estándares de modularidad de SSMF · SFS: un archivo = una responsabilidad, una función = una tarea, límites de
  líneas (tope absoluto 2 000, óptimo 50-300), protocolo de descomposición por capa (Livewire, Blade, servicios,
  CSS), reutilización obligatoria, erradicación de cadenas mágicas y convenciones de nombres. Usar SIEMPRE antes
  de crear, dividir o refactorizar cualquier archivo.
version: 1.0.0
---

# SSMF — Modularidad y estándares de código

## 1. Límites (la regla principal)

| Medida | Objetivo | Revisar | **Dividir ya** | **Tope absoluto** |
|---|---|---|---|---|
| Líneas por **archivo** | 50 – 300 | 400 | 500 | **2 000** (un test falla) |
| Líneas por **función/método** | 5 – 30 | 40 | 60 | 80 |
| Niveles de anidación | ≤ 2 | 3 | — | 4 |
| Parámetros por función | ≤ 3 | 4 | 5 (usa un objeto/array tipado) | — |
| Clases de Tailwind repetidas | — | 2 veces | 3 veces → componente o preset | — |

- **2 000 líneas es un tope de emergencia, no una meta.** Todo archivo que pase de 500 se divide en la misma tarea, sin pedir permiso.
- Los archivos **generados** (`database/sql/ssmf_laravel.sql`, `composer.lock`, `database/data/backlog.json`) están exentos.
- Medir: `Invoke-ProjectPhp tools/file-sizes.php` lista los archivos más grandes y marca los que pasan de 500.

## 2. Un archivo, una responsabilidad

| Capa | Un archivo contiene… | Nunca contiene… |
|---|---|---|
| **Controlador** | Un recurso; métodos delgados (validar → servicio → respuesta) | Reglas de negocio, HTML, consultas largas |
| **Componente Livewire (página)** | Estado de la pantalla y orquestación de hijos | Reglas de negocio, SQL complejo |
| **Componente Livewire (hijo)** | Una pieza: tabla, filtros, formulario, drawer | Otras piezas de la pantalla |
| **Servicio / Acción** | **Una operación** de negocio (`CreateWorkOrder`, `AdvanceWorkOrder`) | Validación de HTTP, formato visual |
| **Modelo** | Relaciones, scopes, casts de **una** entidad | Lógica de varias entidades |
| **Form Request** | Reglas de un formulario | Lógica de negocio |
| **Vista Blade / Livewire** | Maquetación con componentes `x-ui.*` | `@php` con lógica, consultas, `style=""` |
| **Componente Blade `x-ui.*`** | Una pieza visual con `@props` | Llamadas a BD o servicios |
| **CSS** | Tokens, utilidades y base. Lo demás es Tailwind | Colores hexadecimales sueltos |
| **JS** | Un comportamiento (reloj, atajo de teclado) | Lógica de negocio (va en PHP/Livewire) |

> **Una función = una tarea.** Si para describirla necesitas "y" ("valida *y* crea *y* notifica"), son tres funciones.

## 3. Protocolo de descomposición (cuando un archivo crece)

1. **Estado y consultas** → mover a un método privado con nombre claro o a un **Query object** (`app/Queries/...`).
2. **Operaciones de negocio** → una **clase Acción/Servicio** por operación en `app/Services/<Dominio>/`.
3. **Bloques de interfaz** → subcomponentes `x-ui.*` o componentes Livewire hijos.
4. **Listas estáticas, mapas de etiquetas, colores** → `Labels`, `Presets`, `config/*.php`.
5. **Formato (kg, fechas, tiempos)** → `App\Support\Format`.
6. **Condicionales anidados** → *early return* o `match`. Prohibido encadenar ternarios.

```php
// ❌ ternario anidado (así está hoy WorkOrderFlow::advance para la fase)
$fase = $avance < 30 ? 'Carga' : ($avance < 70 ? 'Fusión' : ($avance < 90 ? 'Afino' : 'Vaciado'));

// ✅ una función, una tarea, legible
private function phaseFor(int $progress): string
{
    return match (true) {
        $progress < 30 => 'Carga',
        $progress < 70 => 'Fusión',
        $progress < 90 => 'Afino',
        default => 'Vaciado',
    };
}
```

### Deuda conocida (refactorizar cuando se toque)

| Archivo | Problema | Destino |
|---|---|---|
| `app/Services/WorkOrderFlow.php` | `create()` y `advance()` pasan de 55 líneas y mezclan validación, cálculo y escritura | `Services/WorkOrders/CreateWorkOrder`, `AdvanceWorkOrder`, `FinishWorkOrder` + `phaseFor()` |
| `app/Http/Controllers/BacklogController.php` (215) | Consulta, filtros y guardado juntos | `Queries/BacklogQuery` + componente Livewire de tabla |
| `public/css/foundry.css` (705) | Monolito global | Se elimina en la Fase 9 |
| `resources/views/backlog/index.blade.php` (178) | Filtros, tabla y paginación juntos | Fase 6, subcomponentes |

## 4. Reutilizar antes de crear

Antes de escribir algo nuevo, **busca** (`Find-Code`, ver `ssmf-verification-and-workflow` §6) en este orden:

1. `app/Support/` (`Format`, `Labels`, `Ui/Presets`, `Ui/Icons`)
2. `resources/views/components/ui/`
3. `app/Livewire/` y `app/Services/`
4. Scopes y relaciones en `app/Models/`

Si lo vas a usar en un segundo lugar, **extráelo en ese momento** (regla de los 2 usos; para clases de Tailwind, de 3).

## 5. Cadenas mágicas prohibidas

| Qué | Dónde vive |
|---|---|
| Etiquetas de estado, rol, tipo | `App\Support\Labels` |
| Variante de color de un badge | `Labels::badge()` |
| Clases de Tailwind compartidas | `App\Support\Ui\Presets` o un componente `x-ui.*` |
| Nombre de un icono | `config/ui_icons.php` (clave semántica) |
| Formato de números, fechas, kg, tiempos | `App\Support\Format` |
| Límites de negocio (capacidad, mínimos) | `config/foundry.php` o constante de clase |
| URLs y rutas | `route('nombre')`, nunca texto |
| Secretos, hosts, credenciales | `.env` (documentados en `.env.example`) |

Un literal repetido en **2 o más** lugares es una constante pendiente.

## 6. Convenciones de nombres

| Elemento | Convención | Ejemplo |
|---|---|---|
| Tablas y columnas SQL | Español, `snake_case`, sin tildes | `ordenes_trabajo.peso_kg` |
| Claves de dominio (valores guardados) | Español, minúsculas | `en_proceso`, `fundicion` |
| Clases y métodos PHP | Inglés, `PascalCase`/`camelCase` | `WorkOrderFlow::advance()` |
| Componentes Livewire | `PascalCase` por área | `Production\FurnaceBoard` |
| Componentes Blade | `kebab-case`, carpeta por tipo | `x-ui.page-header` |
| Rutas (URL) | Español | `/ots/nueva` |
| Nombres de ruta | Inglés `area.accion` | `work-orders.create` |
| Textos visibles | Español, tono directo | "Registrar avance" |
| Archivos | UTF-8 sin BOM, fin de línea LF o CRLF según `.editorconfig` | — |

## 7. Anti-sobreingeniería (YAGNI)

1. Si el usuario no lo pidió y no aporta valor inmediato, **no lo construyas**.
2. Plataforma nativa primero: HTML5, `<details>`, `<dialog>`, CSS de Tailwind y Alpine antes que un componente nuevo.
3. Sin clases vacías, repositorios genéricos ni wrappers de una línea.
4. Una abstracción nace con **dos** usos reales, no con la promesa de un tercero.

## 8. Checklist antes de entregar

- [ ] Ningún archivo nuevo o tocado pasa de 500 líneas; ninguno pasa de 2 000.
- [ ] Ninguna función pasa de 60 líneas ni tiene ternarios anidados.
- [ ] No dupliqué lógica: reutilicé `Format`, `Labels`, `Presets`, `x-ui.*`.
- [ ] Sin literales repetidos de estados, colores o iconos.
- [ ] La lógica de negocio sigue en `app/Services`, no en controlador, Livewire ni vista.
- [ ] `Invoke-ProjectPhp artisan test --compact` en verde.

## Añadidos para cubrir huecos
- Antes de crear un helper o componente, busca uno existente.
- No dividas un archivo solo por contar líneas; divide por responsabilidad.
- No agregues dependencias sin justificar qué resuelven y cuánto pesan.
- No mezcles refactor con cambio de comportamiento en el mismo diff.
