---
name: ssmf-ux-edge-states-and-feedback
version: 1.2.0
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

## 5. Opciones atómicas (regla estricta: nunca mezclar dos opciones en una)
- Todo `<option>`, botón de radio, chip de filtro y etiqueta de `App\Support\Labels` debe representar **una sola opción atómica**.
- Está estrictamente prohibido combinar dos alternativas en la misma opción usando `/` u `o` (por ejemplo: `"Fabricación / reparación"`, `"Daño en almacén o cliente"`, `"Interno / Almacén / Cliente"`, `"Modelo / Foto"`).
- Si existen dos orígenes o casos reales, deben separarse en opciones individuales (ej. `Daño en almacén` y `Daño en modelo del cliente`), o mostrarse de forma contextual según el estado del flujo (ej. `Reparación interna` cuando hay un CAR abierto, `Fabricación interna` cuando es modelo nuevo).

## 6. Separación estricta de procesos por vista (una vista = un dueño operativo)
- Cada vista ejecuta **únicamente** las acciones del departamento dueño de ese paso; nunca se mezclan acciones de otras pantallas en una sola vista.
  - Ejemplo: `Flujo de modelos` (`/modelos/flujo`) gestiona dibujo inicial, foto física del modelo del cliente, fabricación y correcciones CAR/SCAR, pero **nunca** ejecuta liberación de Calidad ni sube el levantamiento de Ingeniería.
  - Ejemplo: `Control de calidad` (`/calidad`) solo habilita controles de dictamen cuando el pedido ya fue enviado y está en turno (`estado === 'en_curso'`).
- Cuando un pedido se encuentra en turno de otra área, la vista actual muestra una tarjeta informativa de solo estado + botón de enlace directo con filtro URL hacia la vista dueña (`route('quality.center', ...)`, `route('engineering.index', ...)`, `route('models.workflow', ...)`).

## 7. Lenguaje directo de planta (sin jerga interna ni paréntesis innecesarios)
- Prohibido mostrar en la interfaz jerga interna del código como `"Compuerta 1"`, `"Compuerta 2"`, `"Calidad G1"` o `"(G1)"`. Usar siempre términos reales de operación: **Liberación de modelo**, **Control de calidad** e **Inspección final**.
- Evitar aclaraciones entre paréntesis en títulos, botones, chips, badges y descripciones. Redactar la idea de forma natural en la propia frase o descripción y reservar los paréntesis únicamente cuando sean estrictamente indispensables (por ejemplo unidades de medida como `(kg)`).

## Anti-patrones prohibidos
- Jerga interna como `"Compuerta 1"`, `"Compuerta 2"` o `"G1"` visible en pantallas, botones o mensajes al usuario.
- Abusar de paréntesis explicativos en etiquetas y botones en lugar de describirlo en la frase.
- Incrustar formularios o acciones de otra área dentro de una vista distinta (hacer "todo en una sola pantalla").
- Opciones combinadas tipo `"Opción 1 / Opción 2"` o `"A o B"` en `<select>`, radios, chips o `Labels`.
- Botones de submit sin estado `wire:loading` que permiten enviar dos veces la misma colada.
- Modales con texto genérico `"¿Estás seguro?"` y botones `"Sí" / "No"`.
- Dejar un formulario abierto tras guardar con éxito o cerrarlo antes de confirmar si falló la validación.
- Usar `alert()` o `confirm()` nativos del navegador.

## Añadidos para cubrir huecos
- Distingue "sin datos" de "sin resultados con estos filtros".
- Estados sin conexión (wire:offline), sesión expirada y conflicto de edición.
- Errores junto al campo y foco en el primero.
- Toasts para éxito; los errores que exigen acción no desaparecen solos.
- El anti-doble clic de la interfaz se respalda con idempotencia en el servidor.
