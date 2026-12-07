---
name: ssmf-ux-edge-states-and-feedback
version: 1.0.0
description: Estados límite (carga, vacío, error, éxito), protección anti-doble clic, confirmaciones graduadas y ergonomía de planta en SSMF.
---

# SSMF · UX de Estados Límite y Feedback Industrial

- **Usar cuando:** Se diseña o ajusta cualquier pantalla interactiva, formulario en modal/drawer, acción de producción, tabla o flujo en tableta de piso.
- **NO usar cuando:** Jobs de consola, migraciones o helpers internos sin interfaz.

## 1. Los 4 estados obligatorios en cada vista/widget
Ninguna pantalla o drawer se entrega solo con el "camino feliz":

1. **Cargando:** Skeleton o estado `wire:loading` con dimensiones fijas (cero saltos de layout / CLS).
2. **Vacío:** Usar `x-ui.empty` diferenciando *"no existen registros todavía"* vs *"ningún resultado coincide con los filtros"* (incluyendo botón para limpiar filtros).
3. **Error:** Mensajes accionables en español claro (validación inline bajo cada campo + banner/toast para errores de dominio o red). Nunca mostrar trazas ni códigos crudos al operador.
4. **Éxito:** Toast breve confirmando qué ocurrió (ej. *"Colada registrada en OTI-1042 (12 pzas)"*), cerrando el modal/drawer solo cuando la operación terminó correctamente.

## 2. Protección anti-doble clic e idempotencia
En planta con red intermitente o pantallas táctiles, el doble clic es habitual:
- Todo botón de mutación usa `wire:loading.attr="disabled"` + `wire:target="accion"` y cambia etiqueta/spinner mientras procesa.
- El texto del botón en carga refleja la acción (`Guardando...`, `Registrando colada...`).
- En acciones críticas (registrar colada, crear OT, avanzar etapa), complementar en backend evitando duplicados inmediatos o validando estado actual con `lockForUpdate()`.

## 3. Confirmación graduada por riesgo

| Nivel de riesgo | Ejemplos en SSMF | Interacción requerida |
| :--- | :--- | :--- |
| **Bajo / reversible** | Filtrar, cambiar vista, abrir drawer, guardar borrador | 1 clic + feedback visual inmediato |
| **Medio / operativo** | Avanzar etapa normal, asignar OT a horno | 1 clic con botón deshabilitado durante carga + toast |
| **Alto / destructivo o crítico** | Cancelar PF/PM/OT, revertir etapa, cerrar horno con saldo pendiente | Modal de confirmación explícito (`x-ui.modal`) + campo de motivo obligatorio + botón de peligro etiquetado con el verbo exacto (`Cancelar OT`, nunca solo `Aceptar`) |

## 4. Legibilidad bajo luz de planta (Glassmorphism seguro)
- Nunca usar texto gris muy tenue sobre superficies translúcidas para datos críticos (folio, fecha de entrega, franja roja, piezas pendientes).
- Semáforo (Verde/Naranja/Roja) siempre acompañado de **texto o icono** (`x-ui.badge` + `x-ui.icon`), nunca depender únicamente del color.
- Preservar foco visible (`focus-visible:ring-*`) y objetivos táctiles ≥ 44×44 px en controles usados en piso.

## Anti-patrones prohibidos
- Botones de submit sin estado `wire:loading` que permiten enviar dos veces la misma colada.
- Modales con texto genérico `"¿Estás seguro?"` y botones `"Sí" / "No"`.
- Dejar un formulario abierto tras guardar con éxito o cerrarlo antes de confirmar si falló la validación.
- Usar `alert()` o `confirm()` nativos del navegador.

