---
name: ssmf-database-and-concurrency
version: 1.1.0
description: Integridad relacional, folios consecutivos, bloqueo pesimista, índices, borrado seguro y portabilidad PostgreSQL 17 / MySQL para SSMF.
---

# SSMF · Base de Datos y Concurrencia

- **Usar cuando:** Se crean/modifican migraciones, consultas pesadas, generación de folios (`PF`/`PM`/`OTI`/`OTE`), coladas parciales, fusiones multi-horno/multi-OT o cierres de producción.
- **NO usar cuando:** Cambios puramente visuales en Blade/CSS o textos de interfaz.

## 1. Integridad a nivel motor (PostgreSQL 17 / MySQL mandan)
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
- Todo filtro combinado del Kanban, backlog, checklist o reportes debe estar respaldado por un índice compuesto (columna más selectiva / igualdad primero, rango/fecha al final).
- Índices clave mantenidos: `checklist_procesos(numero, estado, pedido_id)`, `pedidos(pedido_padre_id, actualizado_en)`, `pedidos(cantidad_pendiente, inicio_programacion)`, `ordenes_compra(empresa_id, fecha_compromiso)` y `ordenes_trabajo(estado, terminado_en)`.
- **Consolidar agregaciones:** múltiples `count()` / `sum()` sobre la misma tabla o filtro deben consolidarse en una sola consulta con `selectRaw('COUNT(*) ..., SUM(CASE WHEN ... THEN 1 ELSE 0 END) ...')` usando `IS TRUE`/`IS FALSE`. Reusar `$paginator->total()` en lugar de repetir `count()`.
- **Cero N+1:** eager-load obligatorio con `with([...])` (incluyendo `checklistSteps` antes de evaluar `ensureForOrder`, y `material`/`company`/`client` en listados de catálogos). En controladores multi-catálogo, cargar solo los dropdowns que usa la pestaña activa.
- Prohibido `SELECT *` en agregaciones o listados grandes; usar `select([...])`, `with([...])` con columnas explícitas y `withCount()`/`withSum()`.
- Nunca ejecutar queries dentro de loops (`foreach`) ni dentro de accessors llamados en tablas.

## 4. Política de borrado y preservación histórica
- **Prohibido `DELETE` físico** en pedidos (`PF`/`PM`), órdenes (`OTI`/`OTE`), coladas, fusiones y bitácora de etapas.
- Usar estado terminal (`cancelado`) o `SoftDeletes` acompañado de `cancelado_por`, `cancelado_en` y `motivo_cancelacion`.

## 5. Portabilidad PostgreSQL 17 / MySQL / SQLite
- **Búsquedas insensibles a mayúsculas:** usar `whereLike()` / `orWhereLike()` (genera `ILIKE` en PostgreSQL y `LIKE` en MySQL/SQLite), nunca `'like'` directo cuando deba ignorar mayúsculas.
- **Expresiones booleanas SQL:** usar `IS TRUE` / `IS FALSE` en `selectRaw`/`whereRaw`, nunca comparar booleano contra entero (`= 1`).
- **Columnas no texto en buscadores:** nunca aplicar `LIKE`/`ILIKE` directo sobre `integer`/`smallint` o `json` — para enteros validar `ctype_digit($term)` y usar `=`; para `json` usar `CAST(col AS TEXT) ILIKE ?` en `pgsql` y `CAST(col AS CHAR) LIKE ?` en `mysql`/`mariadb`.
- **DDL y vistas adaptadoras:** en SQL crudo envolver identificadores con `DB::getQueryGrammar()->wrap(...)`, nunca comillas invertidas fijas `` `...` ``. En PostgreSQL usar `SESSION_DRIVER=file` y `CACHE_STORE=file` para evitar `ON CONFLICT` sobre vistas `adaptador_*`.
- **Optimizaciones nativas PostgreSQL 17 (protegidas con `DB::getDriverName() === 'pgsql'`):**
  - Extensiones `pg_trgm` y `unaccent` habilitadas en la migración base.
  - Columnas JSON (`pedidos.hoja_proceso_datos`, `bitacora_sistema.detalles`) en `jsonb` con índices `GIN`.
  - Búsquedas parciales respaldadas por índices trigram `GIN (col gin_trgm_ops)`.
  - Reglas de unicidad condicional e invariantes en el motor mediante índices únicos parciales (`WHERE estado = 'abierto'`, `WHERE estado = 'en_proceso' AND horno_id IS NOT NULL`) y restricciones `CHECK` (`avance BETWEEN 0 AND 100`, `SCAR` con `proveedor_externo` obligatorio, cantidades/pesos no negativos).

## Anti-patrones prohibidos
- Usar backticks `` `tabla` ``, `col = 1` sobre booleanos, o `LIKE` sobre columnas `json`/`smallint` en SQL crudo.
- Calcular el siguiente folio con `MAX(folio) + 1` fuera de transacción y sin bloqueo.
- Ejecutar llamadas HTTP, generación de PDFs o envío de correos dentro de una `DB::transaction()` (mantiene locks abiertos).
- Guardar sumas/totales en `float` o `double` provocando errores de redondeo en kilos.
- Agregar índices duplicados o indexar columnas booleanas aisladas de baja cardinalidad sin criterio.
- Modificar registros críticos con `update()` masivo saltando reglas del Service.

## Añadidos para cubrir huecos
- lockForUpdate() solo protege dentro de una transacción.
- Si aún no existe fila que bloquear (primer folio del año), usa una tabla de contadores y un índice único.
- Reintenta ante interbloqueo: DB::transaction($fn, 3).
- Cada filtro u orden frecuente tiene un índice comprobado con EXPLAIN.
- Prueba la portabilidad en ambos motores antes de afirmarla.
