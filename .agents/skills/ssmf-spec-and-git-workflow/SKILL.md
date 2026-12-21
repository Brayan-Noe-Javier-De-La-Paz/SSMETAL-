---
name: ssmf-spec-and-git-workflow
version: 1.0.0
description: Planificación previa para cambios medianos/grandes y disciplina de ramas, diffs quirúrgicos y commits en GitHub.
---

# SSMF · Planificación (Spec) y Flujo Git/GitHub

- **Usar cuando:** Una tarea toca más de 3 archivos, introduce una nueva migración/pantalla/flujo, o antes de preparar commits y Pull Requests en GitHub.
- **NO usar cuando:** Micro-arreglos evidentes en 1–2 archivos (un typo, una etiqueta, un padding).

## Parte A · Protocolo de Planificación (antes de codificar)
Si la tarea toca **> 3 archivos** o altera esquema de BD / reglas de negocio, presentar primero un plan breve (máx. 15–20 líneas) y validar antes de editar:
1. **Objetivo y alcance exacto** (qué entra y qué queda fuera por YAGNI).
2. **Mapa de archivos** (crear vs modificar, respetando límites de `ssmf-modularity-and-standards`).
3. **Impacto en BD y estados** (migraciones, índices, Enums, auditoría).
4. **Riesgos y plan de verificación** (tests a correr, vistas a revisar en resoluciones clave).

## Parte B · Disciplina Git y GitHub

### Convención de ramas
- `feat/<modulo>-<resumen>` (ej. `feat/hornos-coladas-parciales`)
- `fix/<modulo>-<resumen>` (ej. `fix/kanban-folio-duplicado`)
- `refactor/<modulo>-<resumen>` (ej. `refactor/ui-retiro-foundry-css`)
- `chore/<resumen>` (ej. `chore/skills-actualizacion-v2`)

### Conventional Commits (en español, imperativo, conciso)
Formato: `<tipo>(<alcance>): <descripción corta>`
- Tipos permitidos: `feat`, `fix`, `refactor`, `style`, `test`, `docs`, `chore`, `perf`.
- Ejemplos válidos:
  - `feat(coladas): agregar bloqueo pesimista al descontar piezas pendientes`
  - `fix(livewire): agregar wire:key estable en tablero kanban de ots`
  - `refactor(ui): retirar clases legadas de foundry.css en drawer de ot`

### Higiene de diff y checklist pre-push
1. **Diff quirúrgico:** Un commit = un cambio lógico coherente. Prohibido mezclar refactor estético con fix de producción.
2. Revisar `git status` y `git diff --stat`: cero archivos temporales, `.env`, dumps SQL, logs o capturas accidentales.
3. Confirmar que el build de assets (`npm run build`) y las pruebas locales pasaron sin errores.
4. En Pull Requests incluir 3 bloques breves: **Qué cambia**, **Cómo se verificó** y **Notas de despliegue/migración** (si aplica).

## Anti-patrones prohibidos
- Empezar a modificar 8 archivos en paralelo sin listar primero el impacto en migraciones y Services.
- Hacer commits tipo `"cambios"`, `"fix"`, `"wip2"` o subir 30 archivos sin relación en un solo commit.
- Usar `git push --force` en ramas compartidas o reescribir historial ya mergeado.
- Commitear secretos, credenciales de cPanel/BD o archivos generados ignorados.

## Añadidos para cubrir huecos
- La especificación incluye criterios de aceptación y lo que queda fuera.
- Revisa git status antes de empezar y no toques cambios ajenos.
- Commits pequeños, uno por intención.
