---
name: ssmf-security-and-livewire-perf
version: 1.0.0
description: Seguridad en acciones Livewire 4 (Locked, autorización, IDOR) y rendimiento frontend/GPU para glassmorphism, polling y tabletas de piso.
---

# SSMF · Seguridad y Rendimiento Livewire 4

- **Usar cuando:** Se crea o edita cualquier componente Livewire 4, drawer 360°, modal, tabla filtrable, Kanban o pantalla con polling en vivo (hornos).
- **NO usar cuando:** Migraciones puras, seeders o comandos Artisan sin capa web.

## Parte A · Seguridad en Livewire 4

1. **Propiedades inmutables con `#[Locked]`**
   - Todo ID de registro (`$otId`, `$pedidoId`, `$hornoId`), tipo de operación o dato de contexto que el usuario no deba alterar desde DevTools lleva `#[Locked]`.
2. **Autorización en cada acción pública, no solo en `mount()`**
   - Un atacante puede invocar cualquier método público directamente vía `/livewire/update`.
   - Toda mutación (`guardar()`, `avanzarEtapa()`, `cancelar()`) ejecuta `$this->authorize(...)` y valida entrada antes de llamar al Service.
3. **Anti-IDOR y alcance por rol**
   - Nunca hacer `Model::find($id)` sin comprobar pertenencia/permiso sobre el registro.
   - Prohibido exponer modelos Eloquent completos con atributos sensibles en propiedades públicas; exponer DTOs, arrays reducidos o usar `#[Computed]`.

```php
// MAL: ID modificable desde cliente y sin autorización en la acción
public int $otId;
public function cancelar(): void {
    OrdenTrabajo::findOrFail($this->otId)->update(['estado' => 'cancelada']);
}

// BIEN: ID bloqueado, autorización explícita y delegación al Service
#[Locked]
public int $otId;

public function cancelar(CancelarOtService $service): void
{
    $ot = OrdenTrabajo::findOrFail($this->otId);
    $this->authorize('cancel', $ot);
    $this->validate(['motivo' => ['required', 'string', 'min:10', 'max:500']]);

    $service->execute($ot, $this->motivo, auth()->user());
}
```

## Parte B · Rendimiento Livewire 4 y GPU (Glassmorphism)

| Área | Regla obligatoria |
| :--- | :--- |
| **Navegación SPA (`wire:navigate`)** | Usar `wire:navigate` en enlaces internos del sidebar y navegación principal para evitar recargas completas de página y mantener CSS/JS en memoria. |
| **Polling en vivo (hornos / Kanban)** | Usar siempre `wire:poll.visible.15s` (o intervalo acordado). **Prohibido** `wire:poll` sin `.visible` o menor a `5s` salvo justificación medida. |
| **Consultas y estado** | Usar `#[Computed]` para listas y catálogos; nunca guardar `Collection` de Eloquent en propiedades públicas. |
| **Carga diferida** | Usar `#[Lazy]` en el drawer de ficha 360° de OT, gráficas del dashboard y modales pesados hasta que se abran. |
| **Inputs de filtro** | Usar `wire:model.live.debounce.350ms` para búsqueda de texto y `.change` / sin `.live` en filtros combinados con botón "Aplicar". |
| **Presupuesto de `backdrop-blur`** | Aplicar blur **solo** en capas estructurales fijas (sidebar, topbar, drawer, modal). **Prohibido** poner `backdrop-blur` dentro de `@foreach` (filas de tabla, 30+ tarjetas Kanban o botones repetitivos como `btn.ghost`); usar superficie semitransparente sin blur (`bg-white/6 border-white/12`). |
| **Scroll y observers JS** | **Prohibido** adjuntar listeners `wheel` con `{ passive: false }` globalmente cuando no hay un modal abierto, o `MutationObserver` sobre `document.body` que dispare `getComputedStyle` en cada mutación de hover/Livewire. |
| **Caché de layout y tableros** | Todo View Composer global (`NavBadges`, `FiscalAlerts`) puede usar `Cache::remember(...)` (30–60 s, omitido en `runningUnitTests()`), pero **solo con arrays planos y escalares** (Laravel 13 fija `cache.serializable_classes = false`: nunca cachear `Model`, `Collection` ni `Carbon`; usar `getAttributes()` + `Model::hydrate()` si se requieren modelos). |
| **Pestañas en Livewire** | En componentes con pestañas (`$tab`), consultar **solo** los datos de la pestaña activa; nunca cargar colecciones completas de pestañas ocultas. |
| **Estabilidad DOM** | Todo elemento en `@foreach` lleva `wire:key="entidad-{{ $item->id }}"` único y estable (nunca `$loop->index`). |

## Anti-patrones prohibidos
- Confiar en que un botón oculto con `@can` protege el método público de Livewire.
- Usar `wire:model.live` sin debounce en inputs de búsqueda conectados a MySQL.
- Renderizar 10 modales pesados ocultos dentro de un bucle de tabla en lugar de un solo modal/drawer controlado por ID.
- Apilar `backdrop-blur` en cada fila de tabla o card repetitiva (mata FPS en laptops al 125–150 % y tabletas de piso).

## Añadidos para cubrir huecos
- #[Locked] no sustituye la autorización: autoriza cada acción pública.
- Todo método público es invocable desde el navegador; los auxiliares van como protected.
- No expongas en propiedades públicas datos que el usuario no deba ver.
- Limita la frecuencia de acciones costosas y valida subidas en el servidor.
- En tabletas, sin backdrop-filter en elementos repetidos.
