# Steel Fused Solutions and SS Metal Foundry (SSMF · SFS)

Sistema integral de control de producción para fundición y taller de modelos en **Laravel 13**, **PHP 8.4+**, **Livewire 4**, **Tailwind CSS v4** (sistema visual Glassmorphism oscuro con acentos de brasa) y **MySQL/MariaDB** (`ssmf_laravel`).

## Stack tecnológico

- **Backend**: Laravel 13, PHP 8.4+ (`C:\php84\php.exe` vía `Invoke-ProjectPhp`), MySQL 8 / MariaDB (SQLite en memoria para pruebas).
- **Frontend**: Livewire 4, Alpine.js, Tailwind CSS v4 + Vite 8 (`resources/css/app.css`, `resources/js/app.js`), iconos Lucide (`blade-lucide-icons` mediante `<x-ui.icon>`).
- **Exportación**: DomPDF (`barryvdh/laravel-dompdf`) para checklists PDF, órdenes de fusión, recibos de modelos e inspecciones; OpenSpout (`openspout/openspout`) para hojas `.xlsx` y CSV con mitigación de inyección de fórmulas.
- **Calidad de código**: Laravel Pint y auditoría de tamaño de archivos (`tools/file-sizes.php`).

## Inicio en este equipo

1. Mantener MySQL de XAMPP iniciado (puerto `3306`).
2. Compilar recursos frontend si hubo cambios de estilos/JS:
   ```powershell
   npm run build
   ```
3. Ejecutar `iniciar_sistema.bat` (o usar `Invoke-ProjectPhp artisan serve --port=8002`).
4. Abrir <http://127.0.0.1:8002>.
5. Iniciar sesión con **usuario** y contraseña (sin requerir correo). Consultar `storage/app/acceso-local.txt` para el acceso inicial generado durante la instalación.

> `instalar_dependencias.bat` instala Composer, crea la base si falta, ejecuta migraciones incrementales y catálogos, e importa el backlog inicial de forma idempotente sin borrar tablas.

## Módulos principales (Plan Maestro v3)

- **Comercial y Backlog** (`/backlog`, `/comercial/alta`, `/pedidos/nuevo`): Pedidos de fundición **PF** y modelos **PM**, alta de compras con/sin modelo, programación semanal multi-semana, semáforo de fechas y checklist operativo de 13 etapas.
- **Ingeniería** (`/ingenieria`): Validación técnica, gestión de planos PDF/DWG con adjuntos protegidos y liberación hacia producción/almacén.
- **Almacén de Modelos** (`/almacen/modelos`): Recepción, ubicación, resguardo interno/externo, préstamo y recibos en PDF.
- **Planeador de Fusiones** (`/fusiones`): Cargas por horno y turno con franjas de ocupación Verde/Naranja/Roja y exportación semanal Excel/PDF.
- **Piso y Maquinados** (`/piso`, `/maquinados`, `/proceso`, `/ots/nueva`, `/terminadas`): OTs internas (`OTI`) y externas (`OTE`) por empresa/año (`SSMF-OTI-2026-00001`), coladas parciales transaccionales con bloqueo de horno, avance manual con historial y modo piso táctil (`data-density="floor"`).
- **Dashboards** (`/dashboard/ejecutivo`, `/dashboard/produccion`): Tableros ejecutivo y operativo con KPIs reales y estado de hornos en vivo.
- **Calidad y Reportes** (`/calidad`, `/reportes`, `/reportes/imprimir`): Centro de inspecciones (C, Si, Mn, P, S, porosidad, dictamen), reportes Excel/PDF/CSV e impresión directa.
- **Administración** (`/catalogos/{catalog}`, `/usuarios`, `/admin/bitacora`): CRUD de clientes, materiales, productos, compras, niveles de fundición, usuarios y visor filtrable de bitácora de auditoría.

## Perfiles y permisos

Los perfiles son **exclusivos por área** (`Labels::options('profile')`), salvo **`master`**, que hereda acceso total de supervisión e inspección:

| Perfil | Alcance principal |
|---|---|
| `master` | Acceso completo transversal (incluye usuarios, bitácora y todas las áreas) |
| `administrador` | Catálogos, pedidos, programación, OTs, hornos, calidad, reportes y usuarios |
| `supervisor` | Catálogos, pedidos, programación, OTs, hornos, calidad y reportes |
| `comercial` | Backlog, alta comercial de compras/pedidos y consultas |
| `ingenieria` | Validación técnica, planos/adjuntos y liberación de ingeniería |
| `almacen` | Catálogo de modelos, movimientos y recepción física |
| `produccion` / `operador` | Piso, planeador de fusiones, maquinados, alta y avance de OTs |
| `calidad` | Centro de calidad, dictámenes e inspecciones |
| `consulta` | Solo lectura en tablero, backlog, proceso, terminadas y reportes |

## Base de datos y SQL

- **Nunca ejecutar `migrate:fresh` ni `db:wipe` sobre MySQL**: el esquema evoluciona con migraciones incrementales en `database/migrations`.
- El archivo **`database/sql/ssmf_laravel.sql`** sirve únicamente como respaldo inicial para importar en una base nueva y vacía.
- Documentación de tablas y llaves foráneas en [database/SCHEMA.md](database/SCHEMA.md).

## Comandos de desarrollo y verificación (PowerShell)

En Windows, el PHP global puede ser 8.2; utilizar siempre `Invoke-ProjectPhp` (PHP 8.4+ en `C:\php84\php.exe`):

```powershell
. .\tools\runtime.ps1
Invoke-ProjectPhp artisan migrate --force
Invoke-ProjectPhp artisan db:seed --force
Invoke-ProjectPhp artisan foundry:import-backlog
Invoke-ProjectPhp artisan foundry:admin nombre_de_usuario
Invoke-ProjectPhp vendor/bin/pint --test
Invoke-ProjectPhp artisan test --compact
Invoke-ProjectPhp tools/file-sizes.php 10
```

```powershell
npm run build
```

Las pruebas automatizadas utilizan SQLite en memoria y no alteran la base MySQL `ssmf_laravel`.

## Organización del código

| Ruta | Responsabilidad |
|---|---|
| `routes/web.php` | Rutas protegidas por sesión, middleware `ActiveUser` y CSRF |
| `app/Livewire` | Componentes Livewire 4 reactivos agrupados por área |
| `app/Http/Controllers` | Controladores delegados, descargas y exportación PDF/Excel/CSV |
| `app/Services` | Reglas de negocio transaccionales, folios, fusiones, checklist y reportes |
| `app/Support` | `Format`, `Labels` y `Ui\Presets` (cero cadenas mágicas) |
| `resources/views/components/ui` | Librería de componentes Glassmorphism reutilizables (`<x-ui.*>`) |
| `resources/css` / `resources/js` | Tokens Tailwind v4 (`@theme`), utilidades `glass-*`, reloj en vivo y alertas |
| `tests/Feature` | Pruebas de flujo, permisos, reglas, módulos v3 y auditoría Glass |
