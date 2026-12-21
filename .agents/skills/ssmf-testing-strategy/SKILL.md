---
name: ssmf-testing-strategy
version: 1.0.0
description: Estrategia de pruebas automatizadas en Laravel 13 y Livewire 4 para reglas críticas de fundición, permisos y regresiones.
---

# SSMF · Estrategia de Testing

- **Usar cuando:** Se agrega lógica de negocio en `app/Services`, transiciones de estado, componentes Livewire con mutaciones, permisos por rol o se corrige un bug.
- **NO usar cuando:** Ajustes menores de espaciado CSS o cambio de iconos sin lógica condicional.

> Para ejecutar pruebas en Windows/PowerShell usar siempre `ssmf-verification-and-workflow` (`Invoke-ProjectPhp`).

## 1. Qué lleva test obligatorio (prioridad por riesgo)
No desperdiciar tiempo testeando getters triviales; cubrir primero lo que rompe producción:
1. **Reglas de negocio en Services:** generación de folios (`PF`/`PM`/`OTI`/`OTE`), coladas parciales, fusiones multi-horno/multi-OT, cálculo de franjas Verde/Naranja/Roja.
2. **Máquina de estados:** transiciones válidas, transiciones prohibidas (deben lanzar excepción) y escritura en bitácora de auditoría.
3. **Autorización Livewire y Rutas:** probar tanto el rol autorizado (200 / éxito) como el rol no autorizado (403) y el intento de manipular propiedades `#[Locked]`.
4. **Regresiones:** todo bug encontrado en desarrollo o producción debe quedar blindado con un test que reproduzca el fallo original.

## 2. Estructura y convenciones
- `tests/Feature/<Area>/<Accion>Test.php` para flujo completo (Livewire + Service + BD).
- `tests/Unit/<Dominio>/<Clase>Test.php` para cálculos puros (Enums, cálculo de franjas, `Format`, `Labels`).
- Usar `RefreshDatabase` en Feature tests y Factories dedicadas con estados expresivos (`OrdenTrabajo::factory()->interna()->enColada()->create()`).
- Nombres de test descriptivos en español o formato consistente que indique **qué pasa bajo qué condición**.

```php
// BIEN: Test de comportamiento real en Livewire 4 con permisos y BD
public function test_operador_no_puede_cancelar_ot_desde_livewire(): void
{
    $operador = User::factory()->rolOperador()->create();
    $ot = OrdenTrabajo::factory()->interna()->pendiente()->create();

    Livewire::actingAs($operador)
        ->test(OtDrawer::class, ['otId' => $ot->id])
        ->set('motivo', 'Error de captura en planta')
        ->call('cancelar')
        ->assertForbidden();

    $this->assertDatabaseHas('ordenes_trabajo', [
        'id' => $ot->id,
        'estado' => EstadoOt::Pendiente->value,
    ]);
}
```

## 3. Reglas de aislamiento y velocidad
- Prohibido depender de datos previos de la BD local o del orden de ejecución entre tests.
- Controlar el reloj con `Carbon::setTestNow(...)` al probar fechas límite y franjas Verde/Naranja/Roja.
- Ningún test debe realizar llamadas HTTP externas reales (`Http::fake()`, `Mail::fake()`, `Storage::fake()`).

## Anti-patrones prohibidos
- Escribir tests que solo hacen `$this->assertTrue(true)` o mockean tanto el Service que ya no prueban nada real.
- Modificar un test existente para hacerlo pasar sin verificar si el cambio rompió una regla de negocio.
- Usar `sleep()` en tests o depender de la fecha/hora real del sistema para calcular atrasos.
- Crear registros manuales con 20 campos repetidos en cada test en lugar de mejorar la Factory.

## Añadidos para cubrir huecos
- Cada regla de negocio prueba el camino válido, el prohibido y el no autorizado.
- Cubre transiciones de estado y folios duplicados.
- La concurrencia real se prueba contra MySQL o PostgreSQL, no solo SQLite.
- Cada error corregido deja una prueba de regresión.
