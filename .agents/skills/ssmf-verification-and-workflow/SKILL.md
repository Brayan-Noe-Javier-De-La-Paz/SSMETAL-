---
name: ssmf-verification-and-workflow
version: 2.0.0
description: >-
  Planificación previa, entorno PowerShell PHP 8.4+, pruebas PHPUnit/Livewire, auditoría de tamaño,
  build Vite, despliegue seguro, seeders y disciplina Git/commits en SSMF · SFS.
---

# SSMF · Verificación, Testing, Git y Despliegue

## 1. Planificación previa (cambios > 3 archivos)
Si la tarea toca más de 3 archivos o altera BD / reglas de negocio, define primero un plan breve: **alcance** (qué entra y qué queda fuera), **mapa de archivos**, **impacto en BD/estados** y **verificación**. Revisa `git status` antes de empezar y no toques cambios ajenos.

## 2. Entorno Windows / PowerShell (PHP 8.4+)
El PHP global puede ser 8.2; el proyecto exige 8.4+. **Siempre** carga `runtime.ps1` en la misma invocación:

```powershell
. .\tools\runtime.ps1                       # elige PHP 8.4+, habilita pdo_pgsql y pdo_mysql
Invoke-ProjectPhp artisan test --compact    # pruebas en SQLite en memoria
Invoke-ProjectPhp tools/file-sizes.php 20   # auditoría de tamaño (aviso > 500, tope 2 000)
```

- Archivos siempre **UTF-8 sin BOM**. En PowerShell revisa `$LASTEXITCODE` tras comandos nativos.
- Nunca ejecutes `migrate:fresh` ni `db:wipe` salvo autorización expresa del usuario en entorno local.

### Búsqueda rápida en PowerShell (`rg` no está instalado)
```powershell
function Find-Code($pattern, $paths = @('app','resources','routes','tests','config')) {
    Get-ChildItem $paths -Recurse -File -ErrorAction SilentlyContinue |
        Select-String -Pattern $pattern | ForEach-Object { "{0}:{1}: {2}" -f $_.Path.Replace((Get-Location).Path + '\', ''), $_.LineNumber, $_.Line.Trim() }
}
```

## 3. Estrategia de pruebas (PHPUnit + Livewire 4)
- **Prioridad por riesgo:** Services de negocio (folios, coladas, fusiones, franjas), máquinas de estado (transición válida, prohibida y auditoría), autorización Livewire/rutas (rol autorizado 200, no autorizado 403, `#[Locked]`), y regresión obligatoria por cada bug corregido.
- **Convenciones:** `tests/Feature/<Area>/` (con `RefreshDatabase` y Factories) y `tests/Unit/<Dominio>/` (cálculos puros, utilidades nuevas como `DbSearch`, `DocumentPathResolver`, `Format`, `Labels`).
- **Aislamiento:** prohibido depender de datos previos de la BD local o llamadas externas reales (`Http::fake()`, `Storage::fake()`, `Carbon::setTestNow()`). La concurrencia real se prueba en PostgreSQL/MySQL, no solo SQLite.
- `FileSizeLimitTest` falla si cualquier archivo supera 2 000 líneas: se divide, nunca se sube el tope.

## 4. Verificación por tipo de cambio
| Cambié… | Corro |
|---|---|
| Cualquier `.php` | `Invoke-ProjectPhp -l <archivo>` + `artisan test --compact` |
| Rutas | `artisan route:list --name=<nombre>` + tests de flujo |
| Migración | `artisan migrate --pretend` → `migrate` + actualizar `database/SCHEMA.md` |
| Vistas / CSS / JS | `artisan view:clear` + `npm run build` sin errores |
| Archivo grande / refactor | `Invoke-ProjectPhp tools/file-sizes.php 20` |

## 5. Despliegue seguro y separación de seeders
- **Zero Data Loss en producción:** nunca editar una migración ya aplicada en producción; usar estrategia Expand & Contract en 2 despliegues y respaldar BD antes de `artisan migrate --force`.
- **Seeders:** catálogos de producción (`DatabaseSeeder`) son **100 % idempotentes** (`firstOrCreate`/`updateOrCreate`); datos de prueba solo en entorno local (`app()->isLocal()`).
- **Post-deploy:** `npm run build` (`public/build/` se versiona en Git), `php artisan optimize` (`config:cache`, `route:cache`, `view:cache`), `queue:restart` y smoke test revisando `storage/logs/laravel.log`. Nunca `env()` directo fuera de `config/*.php`.

## 6. Checklist de cierre y disciplina Git
- [ ] `php -l`, `artisan test --compact`, `tools/file-sizes.php` y `npm run build` (si tocó UI) ejecutados con salida comprobada.
- [ ] Sin `style=""`, hex sueltos, `dd()`, `dump()`, `console.log` ni archivos temporales (`scratch_*`, `.bak`).
- [ ] **Commit/push solo si el usuario lo pide.** Nunca `push --force`, `reset --hard` ni `clean -fd` sin autorización.
- [ ] **Formato de commit (único):** `TIPO/JAER: English description in imperative` (`FEAT`, `FIX`, `REFACTOR`, `STYLE`, `DOCS`, `TEST`, `CHORE`, `PERF`). Un commit = un cambio lógico.
- [ ] Informar al usuario qué cambió, qué se verificó y qué no.
