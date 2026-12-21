---
name: ssmf-state-machines-and-audit
version: 1.0.0
description: Máquinas de estado con Enums PHP 8.4, control del checklist de 13 etapas, franjas y auditoría inmutable en SSMF.
---

# SSMF · Máquinas de Estado y Auditoría

- **Usar cuando:** Se implementan o modifican transiciones de las 13 etapas, estados de PF/PM/OTI/OTE, fusiones, coladas, retrocesos de etapa o cálculo de franjas Verde/Naranja/Roja.
- **NO usar cuando:** Catálogos simples sin ciclo de vida (ej. colores, unidades de medida).

## 1. Enums PHP 8.4 como única fuente de verdad
Toda entidad con ciclo de vida usa Backed Enums (`string`) en `app/Enums/`. Prohibido comparar cadenas sueltas (`'en_colada'`, `'terminado'`) en Services, Livewire o Blade.

```php
// BIEN: Transiciones encapsuladas en el Enum
enum EstadoOt: string
{
    case Pendiente = 'pendiente';
    case EnProceso = 'en_proceso';
    case EnColada = 'en_colada';
    case Terminada = 'terminada';
    case Cancelada = 'cancelada';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pendiente => [self::EnProceso, self::Cancelada],
            self::EnProceso => [self::EnColada, self::Cancelada],
            self::EnColada => [self::EnProceso, self::Terminada, self::Cancelada],
            self::Terminada, self::Cancelada => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
```

## 2. Reglas del checklist de 13 etapas y fusiones
- Cada avance o retroceso pasa por un Service dedicado (`AvanzarEtapaOtService`, `RevertirEtapaOtService`), nunca por `$ot->update(['etapa' => ...])`.
- **Precondiciones obligatorias antes de cambiar estado:**
  - Verificar transición válida en el Enum (`canTransitionTo`).
  - Verificar autorización del rol para esa transición específica (un operador de piso no ejecuta retrocesos o cancelaciones reservadas a supervisión).
  - Validar invariantes de dominio (ej. no cerrar OT si existen coladas pendientes o fusiones abiertas incompatibles).
- **Retrocesos de etapa:** Siempre requieren motivo obligatorio no vacío y definición explícita de qué datos derivados se conservan o recalculan.

## 3. Auditoría inmutable
Todo cambio de estado, etapa, franja manual, ajuste de colada o cancelación registra un evento inmutable (`append-only`, sin `UPDATE` ni `DELETE`):

| Campo obligatorio | Propósito |
| :--- | :--- |
| `auditable_type` / `auditable_id` | Entidad afectada (PF, PM, OTI, OTE, Fusión) |
| `user_id` | Usuario autenticado que ejecutó la acción |
| `action` | Identificador estandarizado (`etapa_avanzada`, `etapa_revertida`, `ot_cancelada`) |
| `from_state` / `to_state` | Estado o etapa anterior y nueva |
| `reason` | Obligatorio en retrocesos, cancelaciones y overrides |
| `metadata` (JSON) | Kilos, piezas, horno o IDs de fusión relacionados |
| `created_at` | Timestamp exacto del servidor |

## 4. Visibilidad en UI
Blade y Livewire **nunca** duplican la matriz de transiciones: preguntan al Enum/Policy (`$ot->estado->allowedTransitions()`, `$this->can('revertir', $ot)`) para habilitar o mostrar botones.

## Anti-patrones prohibidos
- Escribir `if ($ot->estado === 'pendiente' || $ot->estado === 'en_proceso')` en plantillas Blade.
- Permitir saltar etapas del checklist sin registro de auditoría ni permiso explícito.
- Sobrescribir la fecha/estado anterior sin dejar rastro histórico en bitácora.
- Calcular la franja (Verde/Naranja/Roja) con lógica distinta en dashboard, Kanban y reportes (centralizar en un único Service/Calculator).

## Añadidos para cubrir huecos
- Las transiciones permitidas viven en un solo lugar; la interfaz solo muestra las válidas.
- Revalida el estado actual bajo bloqueo para evitar que dos usuarios avancen la misma etapa.
- La auditoría guarda usuario, fecha, estado anterior, estado nuevo y motivo, en la misma transacción.
- Revertir es un evento nuevo, nunca se edita el historial.
