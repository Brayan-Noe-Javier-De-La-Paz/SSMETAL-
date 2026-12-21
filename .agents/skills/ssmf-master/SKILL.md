---
name: ssmf-master
description: >-
  Skill de arranque del proyecto SSMF · SFS (Steel Fused Solutions / SS Metal Foundry). Léela PRIMERO antes de
  tocar cualquier archivo. Define el protocolo de inicio, el stack oficial, el índice de todas las skills (qué
  skill leer según la tarea), el flujo de trabajo obligatorio, el estado de la migración de diseño y cómo
  crear o actualizar skills.
version: 1.1.0
---

# SSMF · SFS — Skill Maestra

## 1. Protocolo obligatorio de inicio

Antes de escribir código ante **cualquier** petición (error, función nueva, refactor, estilo):

1. **Identifica la skill** en la tabla de la sección 3.
2. **Léela completa** con `read_file`. No improvises un patrón que la skill ya define.
3. **Busca lo existente** (`app/Support`, `resources/views/components/ui`, `app/Livewire`, `app/Services`). Reutilizar gana a crear.
4. **Aplica el patrón al 100 %**. Autoverifica contra las reglas de la skill antes de entregar.
5. **Cierra la sesión** con el checklist de `ssmf-verification-and-workflow` y, si deduciste algo que no estaba escrito, **actualiza la skill** (sección 6).

> Ignorar una regla de una skill es una falla grave de arquitectura, no una preferencia de estilo.

## 2. Stack oficial (lista blanca)

| Capa | Herramienta | Estado |
|---|---|---|
| Backend | Laravel 13, PHP 8.4+, MySQL/MariaDB + Sanctum + DBAL + Guzzle | Activo (`Sanctum v4.5`, `DBAL 4.6`, `Guzzle 7.17`) |
| Interactividad | Livewire 4 (incluye Alpine.js) + Axios | Activo (`Livewire v4.4.10`, `Axios`) |
| Alertas y modales JS | SweetAlert2 v11 (`window.ssmfToast` / `window.ssmfConfirm`) | Activo |
| Estilos | Tailwind CSS v4 (config en CSS con `@theme`) + Vite | Activo (`4.3.5` / `8.4.0`) |
| Iconos | Lucide vía Blade Icons (`mallardduck/blade-lucide-icons`) | Activo (`2.0.55`) |
| Mezcla de clases | `gehrisandro/tailwind-merge-laravel` | Activo (`v1.4.0`) |
| Reportes PDF y Excel | DomPDF (`v3.1.2`) + OpenSpout (`v5.15.4`) + cliente (`jsPDF`, `html2canvas`, `xlsx`) | Activo |
| Calidad y formato | Laravel Pint + PHPUnit + Prettier (Blade, PHP, Tailwind) | Activo |
| Adjuntos técnicos | Carga local autenticada de **PDF y DWG** en `storage/app/documentos/` | **Fase 7 del plan** |
| UI actual | Blade + `public/css/foundry.css` + `public/js/foundry.js` | Activo hasta migrar cada vista |

**Prohibido** sin autorización expresa del usuario: React, Vue, Bootstrap, jQuery, Flux UI, códigos QR (`html5-qrcode`), otras librerías de iconos, CDNs de CSS/JS/fuentes, ORMs distintos de Eloquent, estilos `style=""` para valores estáticos.

Node/npm sirven **solo para compilar**. `public/build/` se versiona en Git para que producción no necesite Node.

## 3. Qué skill leer

| Si la tarea involucra… | Lee |
|---|---|
| Crear, dividir o refactorizar cualquier archivo; tamaño de archivos y funciones; nombres; constantes | `ssmf-modularity-and-standards` |
| Colores, vidrio (glassmorphism), sombras, tipografía, tokens de Tailwind, fondo | `ssmf-design-system-glass` |
| Maquetar vistas, grids, tablas en pantallas chicas, tamaños, overflow, tabletas, 4K | `ssmf-responsive-design` |
| Tablas, botones, badges, campos, tarjetas, KPIs, formatos (`Format`, `Labels`, `Presets`) | `ssmf-ui-presets-and-components` |
| Iconos: qué icono usar, cómo se pide, registrar uno nuevo | `ssmf-icons` |
| Componentes Livewire, formularios reactivos, filtros en vivo, polling, drawers/modales | `ssmf-livewire` |
| Controladores, servicios, modelos, validación, rutas, permisos, migraciones, rendimiento SQL | `ssmf-backend-laravel` |
| Reglas de negocio: pedidos, OTs, hornos, folios, roles, calidad, vocabulario | `ssmf-business-context` |
| Armar una pantalla completa: listado con filtros, tablero Kanban, ficha en drawer, dashboard | `ssmf-pattern-data-views` |
| Probar, compilar, comandos de PowerShell, cierre de tarea, commits | `ssmf-verification-and-workflow` |

### Ingeniería, calidad, seguridad y operación (Skills v1.1+)

| Skill | Leer obligatoriamente cuando... |
| :--- | :--- |
| `ssmf-debugging-root-cause` | Hay un error, excepción, fallo en tests, bug de Livewire o datos descuadrados. |
| `ssmf-database-and-concurrency` | Hay migraciones, índices, generación de folios, coladas parciales o fusiones concurrentes. |
| `ssmf-state-machines-and-audit` | Se tocan transiciones de las 13 etapas, Enums de estado, franjas o bitácora de auditoría. |
| `ssmf-security-and-livewire-perf` | Se crea/edita cualquier componente Livewire 4, `#[Locked]`, polling en vivo o blur en listas. |
| `ssmf-ux-edge-states-and-feedback` | Se implementan acciones interactivas, carga/vacío/error, anti-doble clic o confirmaciones críticas. |
| `ssmf-testing-strategy` | Se agregan o corrigen Services, transiciones, permisos o componentes Livewire críticos. |
| `ssmf-spec-and-git-workflow` | La tarea toca > 3 archivos (plan previo) o se preparan ramas, commits y PRs en GitHub. |
| `ssmf-deploy-and-cleanup` | Se preparan despliegues, migraciones sobre datos vivos, seeders o retiro de legado (`foundry.css`). |
| `ssmf-reports-and-files` | Se construyen exportaciones PDF/Excel/CSV o carga/descarga segura de evidencias. |
| `ssmf-active-scope` | Se tocan menús, navegación, botones de flujo o se pregunta qué módulos están activos vs pausados. |
| `ssmf-hacerlo-fino` | Se pide "hacerlo fino", pulir o mejorar cualquier menú, pantalla, formulario, tabla, botón, modal o animación. |

## 4. Flujo de trabajo para una funcionalidad completa

1. **Negocio:** ¿qué regla toca? → `ssmf-business-context`.
2. **Datos:** ¿hace falta migración? → `ssmf-backend-laravel` (migraciones incrementales).
3. **Permisos y rutas:** rol, middleware, nombre de ruta → `ssmf-backend-laravel`.
4. **Servicio:** la lógica transaccional va en `app/Services` (una acción por clase).
5. **Validación:** Form Request o `rules()` del componente Livewire.
6. **UI:** compón con los componentes `x-ui.*`; no repitas clases de Tailwind → `ssmf-ui-presets-and-components`.
7. **Responsive e iconos:** `ssmf-responsive-design` + `ssmf-icons`.
8. **Verifica:** `ssmf-verification-and-workflow`.

## 5. Mapa del proyecto (referencia rápida)

```text
app/
├─ Http/Controllers/    Controladores delgados (se reemplazan por Livewire por fases)
├─ Livewire/            Componentes por área: Dashboard, Production, Planning, Quality, Admin
├─ Models/              Eloquent (tablas y columnas en español)
├─ Services/            WorkOrderFlow, DocumentCode (+ una acción por clase al crecer)
├─ Support/             Format, Labels, Ui/Presets, Ui/Icons  ← utilidades que se usan SIEMPRE
└─ Console/Commands/    foundry:admin, foundry:import-backlog
resources/
├─ css/app.css          Tema Tailwind, utilidades glass, base responsive
├─ js/app.js            Livewire/Alpine y atajos
└─ views/
   ├─ components/ui/    Piezas visuales reutilizables (x-ui.*)
   ├─ layouts/          app, guest
   └─ livewire/         Vistas de los componentes
config/ui_icons.php     Registro único de iconos (clave semántica → nombre Lucide)
database/               migraciones incrementales, SCHEMA.md, ssmf_laravel.sql
tests/                  Unit (utilidades, límites de archivo) y Feature (flujos)
tools/                  runtime.ps1, start.ps1, install.ps1, file-sizes.php
```

## 6. Estado de la migración de diseño (Plan v3)

El Plan v3 tiene 10 fases (0–10). **Actualiza esta tabla** al terminar cada fase.

| Fase | Contenido | Estado |
|---|---|---|
| 0 | Preparación y línea base de tests | Hecha (25 pruebas en verde al iniciar) |
| — | Skills + utilidades base (`Format`, `Labels`, `Presets`, `x-ui.*`, `ui_icons`, `FileSizeAudit`) | Hecha (50 pruebas en verde, commit `eb6c056`) |
| 1 | Instalar Vite + Tailwind v4 + Livewire 4 + Lucide + DomPDF + Excel `.xlsx` | Hecha (`Livewire 4.4.10`, `Tailwind 4.3.5`, `Vite 8.4.0`, `Lucide 2.0.55`, `DomPDF 3.1.2`, `OpenSpout 5.15.4` · 57 pruebas en verde) |
| 2 | Sistema de diseño (`modal`, `drawer`, `toast`, `tabs`, `checklist`, `confirm-warning`) y página `/ui` | Hecha (17 componentes `x-ui.*`, 112+ iconos verificados, muestra `/ui` lista en local) |
| 3 | Modelo de datos (`modelos_almacen`, `fusiones`, `checklist_procesos`, `archivos_adjuntos`), perfiles exclusivos + `master` y Layout Glass | Hecha (7 tablas nuevas, perfiles exclusivos + `master`, Layout Glass, Login Glass, `GlobalSearch` Ctrl+K y Modo Piso) |
| 4 | Dashboards (CEO ejecutivo y Producción del día) | Hecha (`ExecutiveMetrics`, `ProductionSummary`, `ExecutiveDashboard`, `OperationsDashboard` y pruebas) |
| 5 | Armador de Fusiones multi-horno/multi-OT y Agenda Verde/Naranja/Roja | Hecha (`MeltCalculator`, `MeltPlannerService`, `WeeklyAgendaQuery`, `MeltingPlanner` en `/fusiones` y pruebas) |
| 6 | Piso: Moldeo, Vaciado (tachado) y Checklist de 13 etapas + Maquinados | Hecha (`ChecklistService`, `FloorCheckoffService`, `FloorBoard` `/piso`, `OrderChecklistDrawer`, `MachiningQueue` `/maquinados` y pruebas) |
| 7 | Almacén de modelos (estante/repisa, logística/embarque), Ingeniería (PDF/DWG) y Calidad (doble compuerta) | Hecha (`ModelWarehouseService`, `AttachmentService`, `QualityGateService`, `/almacen/modelos`, `/ingenieria`, `/calidad`) |
| 8 | Backlog general (multi-semana) y Ventas/Compras (con/sin modelo) | Hecha (`OrderIntakeService`, `BacklogBoard` en `/backlog`, `SalesOrderIntake` en `/comercial/alta` y pruebas) |
| 9 | Reportes PDF / Excel `.xlsx` y Administración (Catálogos, Usuarios, Bitácora) | Hecha (`ExcelExportService`, `PdfExportService`, `ExportController`, `ReportsCenter` `/reportes`, `AuditLogViewer` `/admin/bitacora`) |
| 10 | Pulido, auditoría responsive, cierre y retiro de `foundry.css` | Hecha |

Mientras una vista no se migre, **no mezcles** estilos: usa `foundry.css` en las viejas y `x-ui.*` en las nuevas.

## 7. Cómo crear o actualizar una skill

- Ubicación: `.agents/skills/<nombre>/SKILL.md`. Prefijo `ssmf-`.
- Encabezado obligatorio: `name`, `description` (cuándo activarla) y `version`.
- Estructura: *Cuándo usar* → *Reglas obligatorias* → *Patrones con código* → *Anti-patrones* → *Checklist*.
- Una skill = un tema. Si supera ~300 líneas, divídela. Nunca dupliques contenido: enlaza a la otra skill.
- Al crear una nueva: agrégala a la tabla de la sección 3 y al `AGENTS.md` si cambia una regla global.
- Si una skill quedó vacía o absorbida por otra, elimínala y quítala del índice.
- Si cometiste un error y lo corregiste, escribe la lección en la skill correspondiente (sección "Lecciones aprendidas" al final).

## Añadidos para cubrir huecos
- Antes de tocar código, lee la skill de la tarea y el archivo real afectado; no asumas nombres de clases, rutas ni columnas.
- Vista nueva: ssmf-ui-craft. Botón, modal o animación: ssmf-motion-and-controls. Lentitud: ssmf-performance-views. Cierre de cualquier vista: ssmf-ui-review.
- Si dos skills se contradicen, detente y pregunta.
- Al terminar, informa qué se verificó y qué no.
