---
name: ssmf-debugging-root-cause
version: 1.0.0
description: Protocolo sistemático de diagnóstico de causa raíz para errores de Laravel, Livewire, MySQL, Vite y PowerShell en SSMF.
---

# SSMF · Debugging y Causa Raíz

- **Usar cuando:** Hay un bug, excepción 500/419/403, fallo en `artisan test`, error de Livewire/Alpine, problema de hidratación o discrepancia de datos en BD.
- **NO usar cuando:** Se construye una feature nueva desde cero sin errores previos.

## Regla de oro
**Prohibido aplicar parches por intuición.** No modifiques código hasta reproducir o confirmar la causa raíz con evidencia real (log, stack trace, consulta SQL o dump puntual).

## Protocolo obligatorio de 5 pasos

1. **Recolectar evidencia antes de opinar**
   - Revisar `storage/logs/laravel.log` (últimas entradas relevantes, ignorar ruido viejo).
   - En fallos de UI/Livewire: inspeccionar respuesta HTTP (status, payload JSON de `/livewire/update`) y errores de consola JS.
   - En fallos de SQL/datos: revisar la consulta generada y el estado real de las tablas implicadas.

2. **Aislar la capa exacta del fallo**

| Síntoma | Capa probable | Dónde mirar primero |
| :--- | :--- | :--- |
| `419 Page Expired` / sesión perdida | Middleware / CSRF / Cookies | `SESSION_DRIVER`, `APP_URL`, dominio y expiración de sesión |
| Componente Livewire "no actualiza" o mezcla filas | Frontend / Morphdom | Falta `wire:key` único, raíces HTML múltiples o `@if` mal cerrado |
| `Property not found` / `Cannot assign` | Livewire 4 / PHP 8.4 | Tipos estrictos en propiedades públicas, `#[Locked]`, hidratación de Enums |
| Totales, kilos o estados descuadrados | Service / BD | Concurrencia sin `lockForUpdate()`, transacción ausente o transición fuera del Enum |
| Clases Tailwind no aplican | Vite / Tailwind v4 | Clases construidas dinámicamente (`bg-{$color}-500`), falta `npm run build` |
| Fallo solo en Windows/PowerShell | Entorno local | Usar `Invoke-ProjectPhp`, rutas con `/` vs `\`, permisos de `storage/` |

3. **Formular hipótesis verificable**
   - Declarar explícitamente: *"Hipótesis: falla X porque Y ocurre en `Archivo::metodo()` línea N"*.
   - Si una hipótesis se descarta, no acumular código del intento anterior: revertir el cambio fallido antes de probar la siguiente.

4. **Corrección quirúrgica**
   - Tocar solo los archivos responsables de la causa raíz.
   - Si el bug nace en un `Service`, no maquillarlo en Blade ni en un `try/catch` silencioso.
   - Si el error expone una regla de negocio faltante, agregar test de regresión que falle antes del fix y pase después.

5. **Verificación de cierre**
   - Ejecutar `php -l` (vía `Invoke-ProjectPhp`), suite afectada de `artisan test` y confirmar que el log no registra nuevos warnings/deprecations.

## Ejemplos: Bien vs Mal

```php
// MAL: Ocultar un bug con fallback silencioso en la vista
{{ $ot->horno?->nombre ?? 'Sin horno' }} // cuando el bug era que el Service no guardó horno_id

// BIEN: Corregir la persistencia en el Service, validar en FormRequest y proteger la vista solo si es nullable por negocio
```

## Anti-patrones prohibidos
- Envolver bloques en `try { ... } catch (\Throwable $e) { return null; }` para "quitar el error".
- Reintentar 3 cambios al azar en distintos archivos sin leer el stack trace completo.
- Cambiar permisos, desactivar CSRF o quitar validación para "probar si así pasa" y dejarlo así.
- Dejar `dd()`, `dump()`, `ray()` o `console.log()` en el diff final.
- Reformatear archivos completos mientras se corrige un bug puntual.

## Añadidos para cubrir huecos
- Reproduce antes de cambiar y lee el error completo.
- Una hipótesis y un cambio a la vez.
- En Livewire revisa la petición en la pestaña Network y storage/logs.
- Tras tres intentos fallidos, detente y replantea.
