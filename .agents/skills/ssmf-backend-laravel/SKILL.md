---
name: ssmf-backend-laravel
description: >-
  Reglas de backend para SSMF · SFS (Laravel 13, PHP 8.4, MySQL con tablas en español): controladores
  delgados, servicios por operación, transacciones con bloqueo, Form Requests y validación, modelos y
  consultas eficientes, permisos por rol, rutas y nombres, migraciones incrementales, vistas de compatibilidad
  adaptador_*, seguridad y registro de errores. Usar al tocar controladores, servicios, modelos, rutas,
  migraciones o permisos.
version: 1.0.0
---

# SSMF — Backend Laravel

## 1. Reglas obligatorias

1. **Controlador delgado:** valida → llama al servicio → responde. Máx. ~15 líneas por método. Sin reglas de negocio ni armado de HTML.
2. **La lógica transaccional vive en `app/Services`** y **una clase por operación** al crecer (`CreateWorkOrder`, `AdvanceWorkOrder`, `FinishWorkOrder`). Hoy `WorkOrderFlow` y `DocumentCode` son la referencia; no se duplican.
3. **Escrituras multi-tabla = `DB::transaction()`** con bloqueo (`lockForUpdate()`) en lo que compite (pedido, horno, folio). Se conserva el patrón de `WorkOrderFlow`.
4. **Errores de negocio = `ValidationException`** (`->withMessages(['operation' => '…'])`), mensajes en español claros para el usuario. No `abort(500)` ni `die`.
5. **Autorización siempre en servidor:** método del usuario (`canManage`, `canOperate`, `canInspect`) o `abort_unless(...)`. Ocultar un botón **no** es autorización.
6. **Nada de SQL concatenado.** Eloquent/Query Builder con bindings. `whereRaw`/`selectRaw` solo con `?` y parámetros.
7. **Consultas eficientes:** `with([...])` contra N+1; `select([...])` en tablas grandes; paginar siempre; `DB::table()` para dropdowns y conteos; `lazyById()` para recorrer masivamente.
8. **Una función = una tarea** (≤ 60 líneas). Ternarios anidados → `match`. Ver `ssmf-modularity-and-standards`.
9. **Sin cadenas mágicas:** estados y roles en constantes o `Labels`; límites de negocio en `config/foundry.php`.
10. **Encoding UTF-8 sin BOM**, mensajes y comentarios en español (comentar el *por qué*).

## 2. Capas y qué va en cada una

| Capa | Ubicación | Hace | No hace |
|---|---|---|---|
| Ruta | `routes/web.php` | Nombre, middleware, agrupación | Lógica |
| Controlador / Livewire | `app/Http/Controllers`, `app/Livewire` | Entrada, validación, respuesta | Reglas de negocio |
| Form Request | `app/Http/Requests` | Reglas y autorización de un formulario | Escribir en BD |
| Servicio / Acción | `app/Services/<Dominio>` | Operación completa y transaccional | Formato visual, HTTP |
| Query object | `app/Queries` | Filtros y consultas de listado reutilizables | Escribir |
| Modelo | `app/Models` | Relaciones, scopes, casts de una entidad | Orquestar varias entidades |
| Soporte | `app/Support` | `Format`, `Labels`, utilidades puras | Estado, BD |

## 3. Rutas

```php
Route::middleware(['auth', ActiveUser::class])->group(function () {
    // Livewire: la página es el componente
    Route::get('/proceso', Production\WorkOrderBoard::class)->name('process');
});
```

- **Todas con `->name()`**. Formato `area.accion` en inglés (`work-orders.create`), URL en español (`/ots/nueva`).
- No renombres rutas existentes sin actualizar vistas y pruebas (`rg "route\('nombre'"`).
- Parámetros numéricos con `->whereNumber('id')`. Los POST/PUT/DELETE exigen CSRF (`@csrf` en formularios; Livewire lo maneja).
- Agrupa por área; middleware común en el grupo, no repetido por ruta.
- Cada ruta nueva: `Invoke-ProjectPhp artisan route:list --name=<nombre>` para confirmar.

## 4. Servicios y transacciones (patrón)

```php
return DB::transaction(function () use ($data, $user) {
    $order = Order::with('purchaseOrder')->lockForUpdate()->findOrFail($data['pedido_id']);
    // 1) reglas  2) escritura  3) evento/bitácora   — todo dentro de la misma transacción
    $this->guardPending($order, $weight);          // lanza ValidationException
    $ot = WorkOrder::create([...]);
    $this->event($ot, $user, 'OT creada');         // historial + AuditLog
    return $ot;
}, 3);
```

- Cada paso con nombre (`guardPending`, `pickFurnace`, `finish`). Si `create()` supera ~40 líneas, se parte en acciones.
- **Siempre** deja rastro: `WorkOrderEvent` + `AuditLog` en operaciones que cambian estado (ya existe en `event()`).
- Folios: **solo** `DocumentCode::next()` dentro de la transacción. Nunca generarlos en pantalla ni reutilizarlos.

## 5. Validación

| Caso | Dónde |
|---|---|
| ≤ 3 campos, endpoint simple | `$request->validate([...])` |
| Formulario real | `FormRequest` dedicado (`authorize()` + `rules()` + `messages()` en español) |
| Reglas cruzadas (peso vs pendiente vs horno) | **En el servicio** (necesitan bloqueo y datos frescos); el Form Request solo valida formato |
| Livewire | `#[Validate]`/`rules()` + errores del servicio con `setErrorBag` |

- Valida **antes** de cualquier lógica. Lista blanca en `in:` para estados y roles.
- Texto libre: `strip_tags` si se muestra con `{!! !!}` (no se usa; Blade escapa con `{{ }}`).
- Contraseñas: `min:12`, `confirmed`, hash con `Hash::make` (ya así en `UserController`).

## 6. Modelos y consultas

- Tablas y columnas **en español** (`ordenes_trabajo.peso_kg`); relaciones con nombre descriptivo. Fechas `creado_en` / `actualizado_en` (configuradas en los modelos).
- Scopes para filtros repetidos (`scopeActive`, `scopeSearch`); un filtro usado en 2 lugares ya es scope.
- Tablas que crecen (`ordenes_trabajo`, `historial_ordenes_trabajo`, `bitacora_sistema`): **`select([...])` + paginación**; nunca `Model::all()`.
- Dropdowns y catálogos chicos: `DB::table('clientes')->orderBy('nombre')->pluck('nombre', 'id')`.
- Grupos de condiciones: `where(function ($q) { $q->where(...)->orWhere(...); })`. Nunca `orWhere` suelto.
- Agregados para dashboards: una consulta con `selectRaw('SUM(...)')` + `groupBy`, no un bucle PHP. Índices en columnas de filtro frecuentes.
- Recorrer masivamente y modificar: `lazyById(500)`; liberar con `unset` en lotes grandes.

## 7. Permisos y roles

| Rol (`usuarios.perfil`) | Método de `User` | Alcance |
|---|---|---|
| `administrador` | `canManage()` ✓ `canOperate()` ✓ `canInspect()` ✓ + usuarios | Todo |
| `supervisor` | `canManage()` ✓ `canOperate()` ✓ `canInspect()` ✓ | Catálogos, pedidos, OTs, hornos, calidad |
| `operador` | `canOperate()` ✓ | Consulta, crear y avanzar OTs |
| `calidad` | `canInspect()` ✓ | Consulta e inspecciones |
| `consulta` | — | Solo lectura |
| `direccion` *(propuesto)* | solo lectura total | Dashboard ejecutivo y reportes |

- Usa **los métodos de `User`**, no compares textos de perfil sueltos. Si falta un permiso, agrégalo a `User` y úsalo en todos lados.
- Usuarios inactivos: bloqueados por `ActiveUser` (middleware).
- Un cambio de rol o permiso exige prueba en `FoundryFlowTest`/`UsuariosAccesoTest`.

## 8. Migraciones y base de datos

- **Esquema incremental**: nunca borres ni recrees tablas existentes (README: "No borra tablas"). Un cambio = una migración nueva `add_`/`modify_` con `down()` válido.
- Nombres: tablas plural `snake_case` español sin tildes; columnas singulares; FK `<entidad>_id` con `foreignId()->constrained()` y borrado **restringido** (trazabilidad).
- Índices en columnas de filtro y orden frecuentes; únicos donde el negocio lo exija (`codigo`).
- **Vistas de compatibilidad `adaptador_*`** (sesiones, caché, colas): **no se tocan ni se eliminan**. `migraciones` usa `RepositorioMigraciones`. Ver `database/SCHEMA.md`.
- Tras cambiar el esquema: actualizar `database/SCHEMA.md` y, si cambia el esquema inicial, regenerar con `tools/export-sql.php`.
- Las pruebas usan SQLite en memoria: la migración debe correr también en SQLite (sin SQL específico de MySQL sin guardia).

## 9. Máquinas de estado (Enums PHP 8.4) y auditoría inmutable

- **Enums como SSOT:** toda entidad con ciclo de vida o categoría tipada usa Backed Enums (`string`) en `app/Enums/` (ej. `DocumentCategory`, estados de OT/pedido/etapa). Prohibido duplicar matrices de transición en Blade o Livewire: la UI pregunta al Enum/Policy qué transiciones son válidas.
- **Checklist de 13 etapas y transiciones:** cada avance, retroceso o cierre pasa por su Service dedicado con `lockForUpdate()`, revalidando estado actual, permisos del rol e invariantes de dominio. Todo retroceso o cancelación exige motivo obligatorio.
- **Auditoría inmutable (`AuditLog`):** todo cambio de estado, etapa, franja manual, ajuste de colada, documento o cancelación registra un evento `append-only` dentro de la misma transacción (usuario, acción, entidad, ID, estado anterior/nuevo, motivo y detalles JSON **sin contraseñas ni secretos**). Revertir siempre crea un evento nuevo; nunca se edita el historial.

## 10. Seguridad

- CSRF en todo formulario; sesiones y límite de intentos de login ya configurados: no los desactives.
- Salida escapada (`{{ }}`); `{!! !!}` solo para HTML generado por el sistema, nunca por el usuario.
- Nunca registres contraseñas, tokens ni `.env` en logs o bitácora.
- No expongas IDs o datos de otros roles en JSON/Livewire: filtra en servidor.
- `APP_DEBUG=false` en producción; `.env` fuera de Git.

## 11. Errores y registro

```php
try {
    $flow->advance($id, $progress, $user, $notes);
} catch (ValidationException $e) {
    throw $e;                                   // error de negocio: se muestra al usuario
} catch (\Throwable $e) {
    Log::error('Falló el avance de OT', ['ot' => $id, 'user' => $user->id, 'error' => $e->getMessage()]);
    throw $e;                                   // nunca tragar excepciones en silencio
}
```

- Capturar `\Throwable`, registrar con contexto (usuario, entidad, error) y re-lanzar o responder con mensaje genérico.
- Acciones de negocio relevantes → `AuditLog` (acción, entidad, id, detalles sin secretos).

## 11. Checklist

- [ ] Controlador/Livewire solo orquesta; la regla está en un servicio.
- [ ] Escrituras en `DB::transaction()` con bloqueo donde compiten.
- [ ] Permiso verificado en servidor con los métodos de `User`.
- [ ] Sin `Model::all()` en tablas que crecen; sin N+1; listados paginados.
- [ ] Ruta con `->name()`, nombre estable, `route:list` revisado.
- [ ] Migración nueva e incremental; `SCHEMA.md` actualizado.
- [ ] Prueba nueva o actualizada y `artisan test` en verde.

## Añadidos para cubrir huecos
- Activa Model::preventLazyLoading fuera de producción.
- Toda acción que escribe valida y autoriza en el servidor.
- Efectos externos (correo, notificación, job) con afterCommit().
- Excepciones de dominio con mensaje útil para el usuario y detalle técnico en el log, sin datos sensibles.
