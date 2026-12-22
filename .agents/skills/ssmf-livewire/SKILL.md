---
name: ssmf-livewire
description: >-
  Patrones de Livewire 4 para SSMF · SFS: componentes delgados que llaman a app/Services, estructura por
  área, filtros en vivo con debounce, paginación, wire:key, polling, drawers y modales, autorización por rol,
  validación, estados de carga y reglas de tamaño. Usar al crear o modificar cualquier componente Livewire
  o al migrar un controlador+vista a Livewire.
version: 1.1.0
---

# SSMF — Livewire

> Livewire se instala en la **Fase 1**. Esta skill define cómo escribir componentes desde el primero. Antes de usar una API, confirma la sintaxis de la versión instalada (`composer show livewire/livewire`) en la documentación oficial.

## 1. Reglas obligatorias

1. **Componente delgado.** Un componente administra estado de UI y **llama** a `app/Services/*`. Nunca contiene reglas de negocio ni SQL complejo (eso es `WorkOrderFlow`, `DocumentCode`, Query objects).
2. **Un componente = una pieza** (tabla, filtros, formulario, drawer, tablero). Una pantalla es una **página** que compone hijos. Archivo > 300 líneas → dividir.
3. **Autoriza siempre**, en `mount()` y en **cada acción pública** (el cliente puede invocar cualquier método público).
4. **Valida en el servidor** (`#[Validate]` o `rules()`), aunque el HTML también valide.
5. **Propiedades públicas = datos serializables y no sensibles.** Nada de modelos enteros con datos privados ni secretos. Usa IDs y recarga el modelo en la acción.
6. **`wire:key` en cada elemento de un `@foreach`.** Sin excepción.
7. **Solo UI en la vista:** formato con `Format`, etiquetas con `Labels`, piezas con `x-ui.*`.
8. **Reutiliza servicios** en vez de duplicar reglas: la misma `WorkOrderFlow::advance()` sirve a Livewire, API o comandos.

## 2. Estructura

```text
app/Livewire/
├─ Dashboard/        ExecutiveDashboard, OperationsDashboard
├─ Production/       WorkOrderBoard, FurnaceBoard, WorkOrderDrawer, CreateWorkOrderWizard
├─ Planning/         OrdersTable, OrderFilters, OrderForm, PurchaseOrders, WeeklySchedule
├─ Quality/          InspectionQueue, InspectionForm
├─ Reports/          ReportsView
├─ Admin/            CatalogManager, UsersTable, UserForm, AuditLog
└─ Shared/           GlobalSearch, Toasts, ConfirmDialog
resources/views/livewire/<área>/<componente>.blade.php   ← misma jerarquía
```

- Rutas con el componente como página: `Route::get('/proceso', Production\WorkOrderBoard::class)->name('process');` (mismos nombres de ruta que hoy, para no romper enlaces ni tests).
- Layout de página: `layouts/app` (con `x-ui.page` dentro de la vista del componente).

## 3. Esqueleto de un componente

```php
<?php

namespace App\Livewire\Production;

use App\Services\WorkOrderFlow;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Component;

class AdvanceWorkOrderForm extends Component
{
    public int $workOrderId;

    #[Validate('required|integer|min:1|max:100')]
    public int $progress = 10;

    #[Validate('nullable|string|max:500')]
    public ?string $notes = null;

    public function mount(int $workOrderId): void
    {
        abort_unless(auth()->user()->canOperate(), 403);
        $this->workOrderId = $workOrderId;
    }

    public function save(WorkOrderFlow $flow): void
    {
        abort_unless(auth()->user()->canOperate(), 403);   // se re-autoriza en cada acción
        $this->validate();

        try {
            $flow->advance($this->workOrderId, $this->progress, auth()->user(), $this->notes);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());   // reglas del servicio → errores del formulario
            return;
        }

        $this->dispatch('work-order-advanced', id: $this->workOrderId);
        $this->dispatch('toast', type: 'success', message: 'Avance registrado.');
    }

    public function render()
    {
        return view('livewire.production.advance-work-order-form');
    }
}
```

## 4. Listas, filtros y paginación

| Necesidad | Patrón |
|---|---|
| Búsqueda en vivo | `wire:model.live.debounce.400ms="search"` |
| Filtros (select, fechas) | `wire:model.live="company"`; reiniciar página con `updatedCompany()` → `$this->resetPage()` |
| Estado en la URL | `#[Url(as: 'q', except: '')] public string $search = '';` (compartible y sobrevive al recargar) |
| Paginación | `use WithPagination;` y `{{ $orders->links() }}`; **no** cargar todo y paginar en memoria |
| Consulta | Query object o método privado `query()`; `with([...])` para evitar N+1; `select([...])` en tablas grandes |
| Propiedad calculada | `#[Computed]` para listas/cifras que se recalculan por petición |
| Orden | `public string $sort = 'creado_en'; public string $dir = 'desc';` con lista blanca de columnas |
| Limpiar filtros | Método `clearFilters()` que hace `reset()` y `resetPage()` |

```blade
<div class="min-w-0 space-y-4">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.field name="search" label="Buscar" wire:model.live.debounce.400ms="search" placeholder="Cliente, producto, folio…" />
        <x-ui.field name="company" label="Empresa" :options="$companies" wire:model.live="company" />
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="search,company">
        {{-- tabla de x-ui.table con wire:key por fila --}}
    </div>
    {{ $orders->links() }}
</div>
```

## 5. Interacción: modales, drawers, toasts

- **Drawer/modal** controlado por estado: `public ?int $openId = null;` + `wire:click="open({{ $id }})"`. Se monta **solo** cuando `$openId` existe (`@if ($openId) <livewire:production.work-order-drawer :work-order-id="$openId" :key="'wo-'.$openId" /> @endif`).
- **Eventos entre componentes:** `$this->dispatch('evento', id: $x)` y `#[On('evento')]` en el receptor. Nombres en `kebab-case`.
- **Toasts:** un componente `Shared\Toasts` escucha `toast`. Prohibido `session('success')` + recarga en pantallas Livewire.
- **Confirmaciones destructivas:** diálogo `x-ui` con texto explícito de la acción (fricción positiva); nunca `confirm()` del navegador.

## 6. Seguridad, rendimiento y GPU (Livewire 4)

- **Propiedades inmutables con `#[Locked]`:** todo ID de registro (`$otId`, `$pedidoId`, `$hornoId`), tipo de operación o contexto no editable lleva `#[Locked]`.
- **Autorización por acción (anti-IDOR):** todo método público es invocable vía `/livewire/update`; autorizar dentro de cada mutación (`abort_unless` / `$this->authorize()`), nunca solo en `mount()`. Los auxiliares van como `private`/`protected`. Nunca exponer modelos Eloquent completos en propiedades públicas.
- **Medir antes de optimizar:** metas iniciales < 20 consultas por vista, < 300 ms por interacción, respuesta Livewire < 100 KB.
- **Pestañas en Livewire:** consultar **solo** los datos de la pestaña activa; nunca cargar colecciones de pestañas ocultas.
- **Caché seguro en Laravel 13:** `Cache::remember()` (30–60 s, omitido en `runningUnitTests()`) **solo con arrays planos y escalares** (`cache.serializable_classes = false`: nunca cachear `Model`, `Collection` ni `Carbon`).
- **Presupuesto de GPU/blur:** `backdrop-blur` solo en capas estructurales fijas (sidebar, topbar, drawer, modal); **prohibido** dentro de `@foreach` (tablas, tarjetas Kanban, botones repetidos). Prohibido listeners `wheel` globales con `{ passive: false }` o `MutationObserver` sobre `document.body`.

| Tema | Regla |
|---|---|
| Navegación SPA | `wire:navigate` entre módulos (`wire:navigate:scroll` en v4); verificar que scripts no se dupliquen |
| Carga diferida | `#[Lazy]` o `@island(name: '...', defer: true)` + `@placeholder` con `<x-ui.skeleton />` |
| Polling en vivo | `wire:poll.visible.15s` (o `30s`), solo en la zona que cambia; nunca sin `.visible` ni < 5s |
| Cargando | `wire:loading` / `wire:target` + deshabilitar botón; cero spinners (`ssmf-btn-loading`) |
| Listas largas | Paginar (`cursorPaginate()` en bitácoras); `wire:key="entidad-{{ $x->id }}"` estable |
| Cálculos repetidos | `#[Computed]` (cacheado por petición; nunca guardar `Collection` en propiedades públicas) |
| Entradas rápidas | `wire:model.live.debounce.350ms` para búsqueda o `.blur` en formularios |
| Archivos | Subir con `WithFileUploads` + validación real en servidor (`AttachmentService`) |

## 7. Migrar un controlador a Livewire (checklist)

1. Deja el **servicio** y las **reglas** como están. Solo cambia la capa de presentación.
2. Crea el componente (página) y los hijos; la vista usa `x-ui.*`, `Format`, `Labels`.
3. Apunta la ruta (mismo `name()`) al componente. Conserva middlewares `auth` y `ActiveUser`.
4. Mueve la autorización por rol al componente (y a cada acción).
5. Actualiza `FoundryFlowTest`: las peticiones HTTP a ese flujo pasan a `Livewire::test(Componente::class)` o se mantienen si el endpoint sigue existiendo.
6. Borra el método del controlador, su vista antigua y los estilos de `foundry.css` que ya nadie usa.
7. `Invoke-ProjectPhp artisan test --compact` y `npm run build`.

## 8. Anti-patrones

| ❌ | ✅ |
|---|---|
| Reglas de negocio dentro del componente | `app/Services/*` |
| Método público sin autorización | `abort_unless(...)` al inicio |
| Modelo Eloquent completo como propiedad pública | ID + recarga en la acción |
| `@foreach` sin `wire:key` | `wire:key="fila-{{ $x->id }}"` |
| `wire:model.live` en cada tecla sin debounce | `.live.debounce.400ms` o `.blur` |
| Un componente "pantalla completa" de 600 líneas | Página + hijos (tabla, filtros, drawer) |
| Duplicar consultas en `render()` y en acciones | `#[Computed]` o método `query()` |
| `session()->flash` + redirect para avisos | Evento `toast` |
| Incrustar acciones/mutaciones de otra área en un componente ajeno | Cada componente ejecuta solo su proceso y enlaza con `route()` a la vista dueña |

## 9. Lecciones aprendidas

- **Cada vista ejecuta su propio proceso:** `ModelWorkflowBoard` (`/modelos/flujo`) no debe exponer `releaseInQuality()` ni capturar dictámenes de Calidad ni subidas de levantamiento de Ingeniería; cuando una orden está en turno de Calidad o Ingeniería muestra tarjeta de estado con enlace a `quality.center` o `engineering.index`, y `QualityCenter` solo muestra controles de dictamen cuando `gate1Step->estado === 'en_curso'`.
- **Nombres reales de rutas antes de usar `route()`:** confirmar siempre el nombre exacto en `routes/web.php` (ej. `quality.center`, `models.workflow`, `engineering.index`) para evitar `RouteNotFoundException` por asumir sufijos como `*.index`.

## Añadidos para cubrir huecos
- Livewire 4: wire:model ignora eventos de hijos (usa .deep si los necesitas).
- wire:scroll pasa a wire:navigate:scroll.
- Las etiquetas de componentes deben cerrarse.
- wire:transition usa View Transitions; los modificadores de v3 no aplican.
- Usa @island, defer o lazy en zonas caras y data-loading para el estado de carga.
- Un modal con <dialog> necesita abrirse con showModal(), no escribiendo el atributo open.
