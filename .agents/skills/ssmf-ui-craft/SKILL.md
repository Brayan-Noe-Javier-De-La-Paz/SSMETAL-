---
name: ssmf-ui-craft
description: Úsala ANTES de crear o rediseñar cualquier pantalla, componente Blade/Livewire, tabla, dashboard, formulario o modal de SSMF/SFS. Define cómo decidir jerarquía, composición y texto para que la interfaz no parezca genérica ni generada por IA. Complementa ssmf-design-system-glass (tokens) y ssmf-ui-presets-and-components (x-ui.*).
---
# Criterio de diseño SSMF · SFS

Los tokens y componentes existentes mandan. Esta skill decide CÓMO usarlos.

## 1. Antes de escribir código (obligatorio)
Responde en 4 líneas:
1. Quién usa la pantalla y dónde (piso con guantes y tablet, u oficina).
2. La decisión o acción principal que debe resolver.
3. El dato que debe leerse primero, a un metro de distancia en modo piso.
4. Boceto ASCII del layout.
Si el boceto serviría igual para cualquier SaaS, rehazlo con el vocabulario del taller: OT, colada, horno, etapa, franja, folio.

## 2. Señales de interfaz genérica (prohibidas por defecto)
- Fila de 4 tarjetas KPI idénticas solo porque "es un dashboard".
- Todo dentro de tarjetas, con tarjetas anidadas, mismo radio y misma sombra.
- Gradientes, brillos o blur como decoración.
- Etiquetas en MAYÚSCULAS espaciadas sobre cada título.
- Un icono en cada título, botón y celda.
- Emojis como iconos.
- Textos de relleno: "Bienvenido", "Gestiona fácilmente", "Potencia tu flujo".
- Badges de color para todo; si todo resalta, nada resalta.

## 3. Jerarquía
- Una sola acción primaria por vista. Las demás son secundarias o de texto.
- El acento brasa significa "actúa aquí" o "en proceso caliente". No adorna.
- Los colores de estado salen del Enum (color + texto + icono), nunca solo color.
- Separa primero con espacio, después con líneas y al final con tarjetas.
- Escala de espaciado: 4, 8, 12, 16, 24, 32, 48. Dentro de un grupo, menos que entre grupos.
- Radios según jerarquía: control < panel < modal.

## 4. Glass con disciplina
- Blur solo en capas que flotan: modal, drawer, barra fija.
- En listas, tablas y tarjetas repetidas: superficie opaca o semitransparente SIN backdrop-filter.
- El contraste AA se mide sobre el fondo real, no sobre el token aislado.

## 5. Datos
- Números con `tabular-nums`, alineados a la derecha, con su unidad.
- Folios sin partirse (`whitespace-nowrap`).
- Fechas relativas solo si ayudan; la exacta siempre disponible.
- Tablas: máximo 6 columnas visibles; el resto va al drawer.

## 6. Texto
- Botones con verbo y objeto: "Liberar colada", no "Aceptar".
- El mismo nombre en botón, modal y aviso: "Liberar colada" → "Colada liberada".
- Errores: qué pasó y qué hacer. Vacíos: la siguiente acción posible.
- Mayúscula solo inicial.
