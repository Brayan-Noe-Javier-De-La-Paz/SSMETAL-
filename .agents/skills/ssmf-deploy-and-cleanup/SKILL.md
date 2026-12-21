---
name: ssmf-deploy-and-cleanup
version: 1.0.0
description: Migraciones seguras sin pérdida de datos, separación de seeders, checklist de despliegue y retiro limpio de código legado (ej. foundry.css).
---

# SSMF · Despliegue, Migraciones Seguras y Limpieza

- **Usar cuando:** Se preparan cambios para producción, se modifican tablas existentes con datos vivos, se escriben seeders o se retira código/CSS legado (como `foundry.css`).
- **NO usar cuando:** Trabajo puramente exploratorio en una feature nueva sin impacto en tablas existentes ni código legado.

## 1. Migraciones seguras (Zero Data Loss)
- **Prohibido editar una migración ya aplicada** en producción/staging; siempre crear una migración nueva incremental.
- Para renombrar o cambiar tipo de columna con datos vivos, usar estrategia en 2 pasos (Expand & Contract):
  1. Agregar nueva columna nullable + backfill controlado (migración o comando idempotente).
  2. Cambiar el código para leer/escribir la nueva columna y, en un despliegue posterior, retirar la vieja.
- Toda migración debe tener un `down()` coherente o documentar explícitamente si es irreversible por pérdida de datos.

## 2. Separación estricta de Seeders

| Seeder | Uso | Regla obligatoria |
| :--- | :--- | :--- |
| **Catálogos / Producción** (`RolesSeeder`, `EtapasSeeder`, `CatalogosBaseSeeder`) | Local, Staging y Producción | **100 % idempotente** usando `updateOrCreate()` / `firstOrCreate()`. Seguro correrlo múltiples veces. |
| **Datos de prueba** (`DemoSeeder`) | Solo desarrollo local | Protegido con chequeo de entorno (`app()->isLocal()`). Nunca invocado desde despliegues productivos. |

## 3. Protocolo para retirar código o CSS legado (ej. retiro de `foundry.css`)
Antes de eliminar un archivo CSS, componente Blade, ruta o método:
1. Buscar referencias globales en `resources/`, `app/`, `config/` y `routes/` (incluyendo clases construidas en `Presets`, `Labels` o JS).
2. Confirmar que el reemplazo oficial (`x-ui.*` + tokens `@theme` de Tailwind v4) cubre todos los estados (hover, focus, disabled, responsive).
3. Eliminar el archivo legado y su importación en `app.css` / `vite.config.js` / layouts.
4. Correr `npm run build` y revisar visualmente las pantallas clave (Kanban, hornos, drawer 360°, login, reportes) en desktop y móvil.

## 4. Checklist de despliegue seguro
- [ ] Respaldo previo de BD antes de ejecutar `artisan migrate --force`.
- [ ] Variables `.env` nuevas documentadas en `.env.example` (sin valores reales).
- [ ] Compilación limpia de Vite (`npm run build`) sin warnings críticos.
- [ ] Refrescar cachés de producción en orden: `config:cache`, `route:cache`, `view:cache` (y `queue:restart` si hay workers).
- [ ] Verificación smoke post-deploy: login, listado principal, apertura de drawer y revisión de `storage/logs/laravel.log`.

## Anti-patrones prohibidos
- Usar `migrate:fresh` o `truncate()` en scripts que puedan ejecutarse fuera de entorno local.
- Borrar `foundry.css` o helpers viejos sin auditar clases dinámicas en PHP (`Presets`, `Format`, `Labels`).
- Depender de `env()` directo fuera de `config/*.php` (rompe con `config:cache`).
- Dejar `APP_DEBUG=true` o rutas de prueba expuestas al pasar a producción.

## Añadidos para cubrir huecos
- Respalda y prueba la restauración antes de migrar.
- Cambios destructivos en dos despliegues: agregar y migrar datos; después retirar.
- Tras desplegar: php artisan optimize y queue:restart.
- Ten un plan de reversa y una prueba rápida de las pantallas críticas.
