---
name: ssmf-database-and-concurrency
version: 1.0.0
description: Integridad relacional, folios consecutivos, bloqueo pesimista, índices y borrado seguro en MySQL para SSMF.
---

# SSMF · Base de Datos y Concurrencia

- **Usar cuando:** Se crean/modifican migraciones, consultas pesadas, generación de folios (`PF`/`PM`/`OTI`/`OTE`), coladas parciales, fusiones multi-horno/multi-OT o cierres de producción.
- **NO usar cuando:** Cambios puramente visuales en Blade/CSS o textos de interfaz.

## 1. Integridad a nivel motor (MySQL manda)
Nunca delegues la integridad únicamente a Form Requests o Livewire:
- Llaves foráneas explícitas (`foreignId()->constrained()`) con política definida (`restrictOnDelete()` en catálogos y órdenes activas).
- Índices `UNIQUE` reales en folios (`tipo`, `folio`), códigos de modelo y combinaciones irrepetibles.
- Columnas numéricas de peso/cantidad con precisión fija (`decimal(12, 3)` para kilos, `unsignedInteger` para piezas), nunca `float`.

## 2. Concurrencia y bloqueos (`lockForUpdate`)
Operaciones críticas que **obligatoriamente** corren dentro de `DB::transaction(..., attempts: 3)`:
- Generación de folios consecutivos (`PF`, `PM`, `OTI`, `OTE`).
- Registro o ajuste de coladas parciales (descuento de piezas/kilos pendientes).
- Asignación de OTs a fusiones multi-horno / multi-OT.
- Cambios de etapa que afectan inventario de modelos o estado global del pedido.

### Orden fijo de bloqueo (anti-deadlock)
Cuando una transacción bloquee múltiples tablas, adquirir `lockForUpdate()` siempre en este orden jerárquico:
1. `pedidos` (PF / PM)
2. `ordenes_trabajo` (OTI / OTE) ordenadas por `id ASC`
3. `hornos` / `fusiones` ordenados por `id ASC`
4. `coladas` / `modelos`

```php
// BIEN: Bloqueo pesimista ordenado dentro de transacción corta
DB::transaction(function () use ($otId, $piezasColadas): void {
    $ot = OrdenTrabajo::query()
        ->whereKey($otId)
        ->lockForUpdate()
        ->firstOrFail();

    if ($piezasColadas > $ot->piezas_pendientes) {
        throw new DomainException('Las piezas exceden el saldo pendiente de la OT.');
    }

    $ot->coladas()->create(['piezas' => $piezasColadas]);
    $ot->decrement('piezas_pendientes', $piezasColadas);
}, 3);
```

## 3. Índices y consultas eficientes
- Todo filtro combinado del Kanban, backlog o reportes debe estar respaldado por un índice compuesto (columna más selectiva / igualdad primero, rango/fecha al final).
- Ejemplo típico: `index(['estado', 'franja', 'fecha_entrega_compromiso'])` y `index(['tipo', 'estado', 'created_at'])`.
- Prohibido `SELECT *` en agregaciones o listados grandes; usar `select([...])`, `with([...])` con columnas explícitas y `withCount()`/`withSum()`.
- Nunca ejecutar queries dentro de loops (`foreach`) ni dentro de accessors llamados en tablas.

## 4. Política de borrado y preservación histórica
- **Prohibido `DELETE` físico** en pedidos (`PF`/`PM`), órdenes (`OTI`/`OTE`), coladas, fusiones y bitácora de etapas.
- Usar estado terminal (`cancelado`) o `SoftDeletes` acompañado de `cancelado_por`, `cancelado_en` y `motivo_cancelacion`.

## Anti-patrones prohibidos
- Calcular el siguiente folio con `MAX(folio) + 1` fuera de transacción y sin bloqueo.
- Ejecutar llamadas HTTP, generación de PDFs o envío de correos dentro de una `DB::transaction()` (mantiene locks abiertos).
- Guardar sumas/totales en `float` o `double` provocando errores de redondeo en kilos.
- Agregar índices duplicados o indexar columnas booleanas aisladas de baja cardinalidad sin criterio.
- Modificar registros críticos con `update()` masivo saltando reglas del Service.

