---
name: ssmf-database-and-concurrency
version: 2.0.0
description: >-
  Integridad relacional, folios consecutivos, bloqueo pesimista, índices, búsquedas con DbSearch/pg_trgm/unaccent,
  borrado seguro y portabilidad PostgreSQL 17 / MySQL / SQLite para SSMF · SFS.
---

# SSMF · Base de Datos, Búsquedas y Concurrencia

- **Usar cuando:** Se crean/modifican migraciones, consultas pesadas, buscadores, generación de folios (`PF`/`PM`/`OTI`/`OTE`/`CAR`), coladas parciales, fusiones o cierres de producción.
- **NO usar cuando:** Cambios puramente visuales en Blade/CSS o textos de interfaz.

## 1. Integridad a nivel motor (PostgreSQL 17 / MySQL mandan)
- Llaves foráneas explícitas (`foreignId()->constrained()->restrictOnDelete()` en catálogos y órdenes activas).
- Índices `UNIQUE` reales en folios, códigos de modelo y combinaciones irrepetibles.
- Pesos/montos con precisión fija (`decimal(12, 3)` kilos, `decimal(12, 2)` montos, `unsignedInteger` piezas), nunca `float`.
- Esquema limpio en **6 migraciones base consolidadas** (`database/migrations/`); todo cambio futuro sobre datos vivos va como migración incremental y se refleja en `database/SCHEMA.md`.

## 2. Concurrencia y bloqueos (`lockForUpdate`)
Operaciones críticas siempre dentro de `DB::transaction(..., 3)` (reintenta ante interbloqueo):
- Generación de folios consecutivos (`consecutivos_documentos` con índice único por empresa/serie/año).
- Registro o ajuste de coladas parciales y asignación de OTs a fusiones.
- Cambios de etapa que afectan inventario de modelos o estado del pedido.

### Orden fijo de bloqueo (anti-deadlock)
Adquirir `lockForUpdate()` siempre en este orden jerárquico:
1. `pedidos` → 2. `ordenes_trabajo` (`id ASC`) → 3. `hornos` / `fusiones` (`id ASC`) → 4. `coladas` / `modelos`.
- Prohibido hacer llamadas HTTP, generar PDFs o enviar correos dentro de una `DB::transaction()`.

## 3. Búsquedas, índices y consultas eficientes
- **Buscador unificado `App\Support\DbSearch` (obligatorio):**
  - `DbSearch::whereText()` / `orWhereText()` para columnas de texto humano: usa `ssmf_unaccent(col) ILIKE ssmf_unaccent(?)` en PostgreSQL 17 (insensible a mayúsculas y acentos, acelerado por `GIN (ssmf_unaccent(col) gin_trgm_ops)`) y `whereLike()` en MySQL/SQLite.
  - `DbSearch::whereCode()` / `orWhereCode()` para códigos/folios/RFC: usa `whereLike()` (acelerado por `GIN (col gin_trgm_ops)` en PostgreSQL).
  - `DbSearch::applyOrderSearch($query, $term)` para cualquier listado de `pedidos` (busca por UUID, folio, producto, código interno/cliente, OC interna/externa, cliente y razón social sin duplicar lógica).
- **Índices compuestos:** todo filtro combinado lleva índice compuesto (igualdad primero, rango/fecha al final), verificado con `EXPLAIN`.
- **Consolidar agregaciones:** combinar múltiples `count()`/`sum()` en un solo `selectRaw(...)` usando `IS TRUE`/`IS FALSE`. Reusar `$paginator->total()`.
- **Cero N+1:** `Model::preventLazyLoading(! app()->isProduction())`, `with([...])` con columnas explícitas, `withCount()`/`withSum()`, `cursorPaginate()` en bitácoras largas. Nunca queries dentro de `foreach`.

## 4. Portabilidad PostgreSQL 17 / MySQL / SQLite
- Nunca usar `'like'` directo para búsquedas insensibles a mayúsculas (en PostgreSQL es case-sensitive); usar `DbSearch` o `whereLike()`.
- Booleanos en SQL crudo: `IS TRUE` / `IS FALSE` (nunca `= 1`).
- Columnas no texto: enteros validando `ctype_digit($term)` + `=`; JSON con `CAST(col AS TEXT) ILIKE ?` (`pgsql`) / `CAST(col AS CHAR) LIKE ?` (`mysql`/`mariadb`).
- DDL crudo: envolver identificadores con `DB::getQueryGrammar()->wrap(...)`, nunca backticks fijos. En PostgreSQL usar `SESSION_DRIVER=file` y `CACHE_STORE=file`.
- **Optimizaciones nativas PostgreSQL 17** (protegidas con `DB::getDriverName() === 'pgsql'`): extensiones `pg_trgm` y `unaccent`, función inmutable `ssmf_unaccent(text)`, columnas `jsonb` con GIN, 34 índices GIN (trigram + jsonb), índices únicos parciales y restricciones `CHECK`.

## 5. Política de borrado y preservación histórica
- **Prohibido `DELETE` físico** en pedidos, OTs, coladas, fusiones y bitácora: usar estado terminal (`cancelado`) o `SoftDeletes` con usuario, fecha y motivo.
