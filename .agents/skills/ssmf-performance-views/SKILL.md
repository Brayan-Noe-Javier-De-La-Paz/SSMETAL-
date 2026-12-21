---
name: ssmf-performance-views
description: Úsala al crear listados, dashboards, Kanban, hornos en vivo o reportes, y cuando una vista de SSMF/SFS cargue o responda lento. Cubre consultas, Livewire 4, assets y percepción de carga.
---
# Rendimiento de vistas

## 1. Medir antes de tocar
Anota: número de consultas, tiempo del servidor, peso de la respuesta Livewire y filas renderizadas. Cambia una cosa y vuelve a medir. Sin números no se declara "optimizado".

Objetivos iniciales (ajustar al hardware real): menos de 20 consultas por vista, respuesta de interacción bajo 300 ms, respuesta Livewire bajo 100 KB.

## 2. Consultas
- `Model::preventLazyLoading(! app()->isProduction());` para detectar N+1.
- `with()`, `withCount()`, `select()` solo de columnas usadas.
- Paginación siempre; `cursorPaginate()` en bitácoras largas.
- Índices según los filtros y órdenes reales; confirma con `EXPLAIN`.
- Agregados en la base de datos, no en colecciones PHP.

## 3. Livewire 4
- Consultas en propiedades `#[Computed]`, no en propiedades públicas con colecciones.
- Zonas caras o independientes en islas:
```blade
@island(name: 'resumen', defer: true)
    @placeholder
        <x-ui.skeleton />
    @endplaceholder
    {{ $this->resumen }}
@endisland
```
- `defer: true` carga tras pintar la página; `lazy: true` al entrar en pantalla.
- Búsqueda: `wire:model.live.debounce.300ms`.
- `wire:key` estable (ID) en cada fila.
- Polling: `wire:poll.15s.visible`, solo en la zona que cambia.
- Abrir o cerrar un menú es Alpine, sin ir al servidor.
- `wire:navigate` entre módulos; verifica que los scripts no se dupliquen.
(Si x-ui.skeleton no existe, créalo.)

## 4. Percepción de carga
- Menos de 300 ms: nada, o solo el estado del botón (`wire:loading.delay`).
- Más: skeleton con la misma forma y altura que el contenido, para que no salte.
- Al filtrar, atenúa los datos anteriores en vez de vaciar la tabla.
- Exportaciones pesadas: a cola, con aviso al terminar.

## 5. Assets y producción
- Fuentes locales `woff2`, solo pesos usados, `font-display: swap`.
- Imágenes de evidencia: miniaturas, `width`/`height`, `loading="lazy"`.
- Librerías pesadas (gráficas) con `import()` solo donde se usan.
- Despliegue: `php artisan optimize`, `npm run build`, OPcache activo.
