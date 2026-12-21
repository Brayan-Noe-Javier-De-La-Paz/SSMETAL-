---
name: ssmf-verification-and-workflow
description: >-
  Cómo verificar, compilar y cerrar una tarea en SSMF · SFS en Windows/PowerShell: Invoke-ProjectPhp (PHP
  8.4+), php -l, artisan test, auditoría de tamaño de archivos, build de Vite/Tailwind cuando exista, limpieza
  de archivos temporales, checklist de cierre, convención de commits y disciplina de git. Usar al terminar
  cualquier cambio y antes de reportar éxito.
version: 1.1.0
---

# SSMF — Verificación y flujo de trabajo

## 1. Entorno (importante en esta máquina)

El PHP global puede ser **8.2**; el proyecto exige **8.4+** (Symfony 8 en `composer.lock`). Todo comando PHP/Artisan/Composer pasa por el runtime del proyecto (`tools/runtime.ps1` habilita automáticamente `pdo_pgsql` + `pgsql` y `pdo_mysql`):

```powershell
. .\tools\runtime.ps1                       # elige PHP 8.4+, configura pdo_mysql local
Invoke-ProjectPhp artisan test --compact    # pruebas (SQLite en memoria; no toca MySQL)
Invoke-ProjectPhp artisan route:list --name=process
Invoke-ProjectPhp tools/file-sizes.php      # auditoría de tamaño de archivos
```

- Cada llamada del agente corre en una sesión nueva: **vuelve a cargar** `runtime.ps1` en el mismo comando.
- Nunca ejecutes `migrate:fresh`, `db:wipe` ni borres tablas: la base `ssmf_laravel` tiene datos importados. Solo `migrate` incremental.
- Archivos siempre **UTF-8 sin BOM**. Si ves `Ã¡`, `â€¦` o `?` en lugar de acentos, es mojibake: corrige el archivo, no lo "adornes".

## 2. Verificación por tipo de cambio

| Cambié… | Corro |
|---|---|
| Cualquier `.php` | `Invoke-ProjectPhp -l <archivo>` + `artisan test --compact` |
| Utilidades (`Format`, `Labels`, `Presets`, `ui_icons`) o `x-ui.*` | `artisan test --compact` (`tests/Unit/*`) |
| Rutas | `artisan route:list --name=<nombre>` + tests de flujo |
| Migración | `artisan migrate --pretend` y luego `migrate`; actualizar `database/SCHEMA.md` |
| Vistas/CSS/JS (con Vite instalado) | `npm run build` sin errores |
| Cualquier archivo grande o dividido | `Invoke-ProjectPhp tools/file-sizes.php` (nada > 500 sin motivo, nunca > 2 000) |
| Servicio de negocio | Prueba nueva en `tests/Feature` que cubra la regla (incluye el caso de error) |

La verificación **visual** (se ve bien, responsive, glass) la valida el usuario en su navegador, salvo que pida expresamente una revisión con navegador. Aun así, el agente revisa la matriz de `ssmf-responsive-design` leyendo el marcado.

## 3. Pruebas

- Ubicación: `tests/Unit` (utilidades puras, componentes, límites) y `tests/Feature` (flujos HTTP/Livewire).
- Línea base actual: **133 pruebas en verde**. Un cambio nunca deja menos pruebas ni rojas.
- Convención: nombre descriptivo (`test_progress_is_clamped_and_accessible`), un comportamiento por prueba, datos generados (no dependas de filas reales).
- Una utilidad nueva (`Format`, `Labels`, `Presets`, `x-ui.*`) **trae su prueba** en el mismo cambio.
- Bug corregido → prueba que lo reproduce **antes** del arreglo.
- `FileSizeLimitTest` falla si un archivo supera 2 000 líneas: se divide, no se sube el tope.

## 4. Checklist de cierre (antes de decir "listo")

- [ ] Leí la skill aplicable y respeté sus reglas.
- [ ] `php -l` de cada PHP tocado y `artisan test --compact` en verde.
- [ ] `tools/file-sizes.php`: ningún archivo nuevo > 500 líneas ni > 2 000.
- [ ] Sin duplicar utilidades: usé `Format`, `Labels`, `Presets`, `x-ui.*`, `ui_icons`.
- [ ] Sin `style=""`, hex sueltos, `dd()`, `dump()`, `console.log` ni código muerto/comentado.
- [ ] Sin archivos temporales (`scratch_*`, `test_*.php`, `.bak`); `git status` solo muestra lo intencional.
- [ ] Si cambió el esquema: migración incremental + `SCHEMA.md`.
- [ ] Si descubrí una regla nueva: actualicé la skill (y la tabla de estado en `ssmf-master`).
- [ ] Resumen al usuario: qué cambió, qué verifiqué y qué debe revisar él en pantalla.

## 5. Git y commits

- Trabaja en rama (no en `main`/`master`). El rediseño va en `rediseno-glass` (ramas por fase si crece).
- **Commit solo si el usuario lo pide.** Nunca `push --force`, nunca `reset --hard` ni `clean -fd` sin autorización.
- Mensaje: `TIPO/JAER: English description in imperative` — tipos `FEAT`, `FIX`, `REFACTOR`, `STYLE`, `DOCS`, `TEST`, `CHORE`, `PERF` (siempre en inglés).
  Ejemplo: `FEAT/JAER: add model warehouse, engineering PDF/DWG uploads and quality double gate`.
- Un commit = un cambio lógico y verificable. No mezcles refactor con funcionalidad.
- `public/build/` (assets compilados) **sí** se versiona; `node_modules/` y `.env` no.

## 6. Búsqueda eficiente (ahorra tiempo y contexto)

`rg` (ripgrep) **no está instalado** en esta máquina; usa PowerShell (o `rg` si algún día se instala, con la misma intención):

```powershell
# Función de búsqueda recursiva (pégala al inicio del comando)
function Find-Code($pattern, $paths = @('app','resources','routes','tests','config')) {
    Get-ChildItem $paths -Recurse -File -ErrorAction SilentlyContinue |
        Select-String -Pattern $pattern | ForEach-Object { "{0}:{1}: {2}" -f $_.Path.Replace((Get-Location).Path + '\', ''), $_.LineNumber, $_.Line.Trim() }
}

Find-Code 'number_format' @('resources\views')        # vistas que aún no usan Format
Find-Code "route\('process'"                           # impacto de renombrar una ruta
Find-Code 'nav\.viejo'                                 # usos de una clave de icono
Invoke-ProjectPhp tools/file-sizes.php 20              # archivos más grandes
```

- Busca antes de crear (regla de reutilización). Lee solo los fragmentos que necesitas (rangos de líneas).
- Para entender impacto de un cambio, busca usos con `rg` en `app`, `resources`, `routes` y `tests`.

## 7. Cuando algo falla

1. Lee el **mensaje completo** (archivo y línea). No adivines.
2. Reproduce con la prueba más pequeña posible (`artisan test --filter=NombrePrueba`).
3. Corrige la **causa**, no el síntoma; agrega la prueba que lo cubre.
4. Si el fallo fue por no seguir una regla, **escribe la lección** en la skill correspondiente.
5. Si estás bloqueado por permisos, red o infraestructura: repórtalo; no lo rodees.

## 8. Lecciones aprendidas

_(Formato: fecha — síntoma → causa → regla nueva.)_

- 2026-11-30 — `composer`/`artisan` fallan con el PHP global (8.2) → el proyecto exige 8.4+ → usar siempre `Invoke-ProjectPhp` tras cargar `tools/runtime.ps1`.
- 2026-11-30 — `bootstrap/cache/services.php` aparecía como "archivo grande" → es generado → la auditoría de tamaño no escanea `bootstrap/`.

## Añadidos para cubrir huecos
- No declares terminado sin mostrar la salida de los comandos.
- En PowerShell revisa $LASTEXITCODE después de cada comando nativo.
- Cambios visuales: capturas con ssmf-ui-review.
- No hagas commit ni push sin autorización.
