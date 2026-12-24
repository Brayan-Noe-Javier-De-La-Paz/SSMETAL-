---
name: ssmf-master
description: >-
  Skill de arranque del proyecto SSMF · SFS (Steel Fused Solutions / SS Metal Foundry). Léela PRIMERO antes de
  tocar cualquier archivo. Define el protocolo de inicio, el stack oficial, el índice limpio de las 15 skills
  vigentes, el flujo de trabajo obligatorio y el mapa del proyecto.
version: 2.0.0
---

# SSMF · SFS — Skill Maestra (v2.0)

## 1. Protocolo obligatorio de inicio

Antes de escribir código ante **cualquier** petición (error, función nueva, refactor, estilo):

1. **Identifica la skill** en la tabla de la sección 3 (y lee el archivo real afectado; no asumas nombres).
2. **Léela completa** con `read_file`. No improvises un patrón que la skill ya define.
3. **Busca lo existente** (`app/Support`, `app/Enums`, `resources/views/components/ui`, `app/Livewire`, `app/Services`). Reutilizar gana a crear.
4. **Aplica el patrón al 100 %**. Si una skill y tu intuición chocan, gana la skill; si dos skills se contradicen, pregunta.
5. **Cierra la sesión** con el checklist de `ssmf-verification-and-workflow` (y `ssmf-hacerlo-fino` si hubo UI). Informa qué se verificó y qué no.

## 2. Stack oficial (lista blanca)

| Capa | Herramienta | Estado |
|---|---|---|
| Backend | Laravel 13, PHP 8.4+, PostgreSQL 17 / MySQL + Sanctum + DBAL + Guzzle | Activo |
| Interactividad | Livewire 4 (incluye Alpine.js) + Axios | Activo |
| Alertas y confirmaciones | SweetAlert2 v11 (`window.ssmfToast` / `window.ssmfConfirm`) | Activo |
| Estilos | Tailwind CSS v4 (`@theme` en `resources/css/app.css`) + Vite (`public/build/` versionado) | Activo (`foundry.css` retirado) |
| Iconos | Lucide vía Blade Icons (`config/ui_icons.php` + `<x-ui.icon>`) | Activo |
| Mezcla de clases | `gehrisandro/tailwind-merge-laravel` | Activo |
| Reportes y archivos | DomPDF + OpenSpout (`.xlsx`) + disco privado `documents` (`storage/app/DOCUMENTACION_SSMF_AND_SFM/`) | Activo (SSOT) |
| Calidad y formato | Laravel Pint + PHPUnit + Prettier | Activo |

**Prohibido** sin autorización expresa del usuario: React, Vue, Bootstrap, jQuery, Flux UI, códigos QR (`html5-qrcode`), otras librerías de iconos, CDNs de CSS/JS/fuentes, ORMs distintos de Eloquent, estilos `style=""` para valores estáticos.

## 3. Índice de skills vigentes (16 skills, cero solapamiento)

| Área | Si la tarea involucra… | Lee |
|---|---|---|
| **Acabado y UX** | Pulir, diseñar o entregar cualquier pantalla, menú, botón, modal, drawer, esqueleto, estado límite o revisión visual | **`ssmf-hacerlo-fino`** |
| **Movimiento** | Animaciones de aparición, modales, alertas críticas vs notificaciones, micro-interacciones, curvas físicas y `prefers-reduced-motion` | **`ssmf-motion-and-microinteractions`** |
| **Diseño** | Tokens Tailwind v4 (`@theme`), colores, vidrio (`glass-1/2/3`), sombras, contraste AA, modo piso | `ssmf-design-system-glass` |
| **Componentes** | `x-ui.*`, `Presets`, `Format`, `Labels`, iconos Lucide (`config/ui_icons.php` + `<x-ui.icon>`) | `ssmf-ui-presets-and-components` |
| **Responsive** | Mobile-first 320 px → 4K, anti-overflow (`min-w-0`), tablas → tarjetas, tabletas de piso | `ssmf-responsive-design` |
| **Pantallas** | Recetas completas: backlog con filtros, Kanban, hornos en vivo, drawer 360°, dashboards | `ssmf-pattern-data-views` |
| **Livewire 4** | Componentes Livewire, filtros, `#[Locked]`, anti-IDOR, `wire:navigate`, polling, `@island`, presupuesto GPU/blur | `ssmf-livewire` |
| **Negocio** | Pedidos PF/PM, OTI/OTE, folios, hornos, franjas, checklist 13 etapas, CAR/SCAR, roles, vocabulario | `ssmf-business-context` |
| **Alcance** | Módulos activos vs pausados en `config/ssmf_modules.php` (`App\Support\Modules`) | `ssmf-active-scope` |
| **Modularidad** | Límites de líneas (50–300 óptimo, tope 2 000), SRP, cero cadenas mágicas, convenciones | `ssmf-modularity-and-standards` |
| **Backend** | Controladores delgados, Services, validación, permisos, rutas, Enums de estado y `AuditLog` inmutable | `ssmf-backend-laravel` |
| **Base de datos** | Migraciones, `lockForUpdate`, índices, `DbSearch` (`pg_trgm`/`ssmf_unaccent`), portabilidad PostgreSQL 17/MySQL/SQLite | `ssmf-database-and-concurrency` |
| **Archivos y PDF** | `DocumentCategory`, `DocumentPathResolver`, `AttachmentService`, descargas `{FORMATO}_{PEDIDO}_{OC_INTERNA}.pdf`, Excel/PDF | `ssmf-reports-and-files` |
| **Diagnóstico** | Errores, excepciones, bugs de Livewire, fallos de tests o datos descuadrados | `ssmf-debugging-root-cause` |
| **Verificación** | Plan previo, `Invoke-ProjectPhp`, PHPUnit/Livewire, `file-sizes.php`, `npm run build`, deploy/seeders y Git/commits | `ssmf-verification-and-workflow` |

## 4. Flujo de trabajo para una funcionalidad completa

1. **Negocio y alcance:** `ssmf-business-context` + `ssmf-active-scope`.
2. **Datos y búsquedas:** `ssmf-database-and-concurrency` (`DbSearch`, migraciones, índices).
3. **Backend y archivos:** `ssmf-backend-laravel` + `ssmf-reports-and-files` (Services, Enums, `AuditLog`, `AttachmentService`).
4. **UI y acabado fino:** `ssmf-hacerlo-fino` + `ssmf-ui-presets-and-components` + `ssmf-responsive-design` + `ssmf-livewire`.
5. **Verificación y cierre:** `ssmf-verification-and-workflow`.

## 5. Mapa del proyecto (referencia rápida)

```text
app/
├─ Enums/               DocumentCategory (+ estados tipados PHP 8.4)
├─ Http/Controllers/    Controladores delgados (Catalogs, Attachments, Exports)
├─ Livewire/            Componentes por área: Admin, Dashboard, Engineering, Models, Orders, Planning, Production, Quality, Reports, Shared, Warehouse
├─ Models/              Eloquent (tablas y columnas en español, HasUuid)
├─ Services/            Lógica transaccional por dominio (Planning, Models, Engineering, Quality, Floor, Melting, Reports, Warehouse)
├─ Support/             DbSearch, Format, Labels, Modules, Ui/Presets, Ui/Icons, Ui/NavBadges, Ui/FiscalAlerts
└─ Console/Commands/    foundry:admin, foundry:import-backlog, foundry:import-material-specs, foundry:import-sepomex
config/                 ui_icons.php, ssmf_modules.php, filesystems.php (disco documents)
database/               6 migraciones base consolidadas, SCHEMA.md, DatabaseSeeder.php
resources/
├─ css/app.css          Tema Tailwind v4 (@theme), utilidades glass y botones
├─ js/app.js            Livewire/Alpine, skeletons por ruta y SweetAlert2
└─ views/               components/ui/ (x-ui.*), layouts/glass, livewire/, pdf/formats/
storage/app/DOCUMENTACION_SSMF_AND_SFM/   Almacenamiento privado SSOT (01_CLIENTES .. 04_PROVEEDORES)
tests/                  Unit y Feature (SQLite en memoria)
tools/                  runtime.ps1, file-sizes.php, start.ps1, install.ps1
```

## 6. Mantenimiento de skills

- Ubicación: `.agents/skills/ssmf-<nombre>/SKILL.md`. Una skill = un tema (máx. ~250 líneas).
- Antes de crear una skill nueva, verifica si la regla pertenece a una de las 15 existentes (especialmente `ssmf-hacerlo-fino`).
- Si corriges un error recurrente o defines un patrón nuevo, actualiza la skill correspondiente y esta maestra si cambia el índice.
