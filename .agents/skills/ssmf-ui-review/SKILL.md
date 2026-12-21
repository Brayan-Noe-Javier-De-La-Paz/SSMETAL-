---
name: ssmf-ui-review
description: Úsala después de crear o cambiar cualquier vista de SSMF/SFS y antes de decir que está terminada. También cuando se pida auditar o mejorar una pantalla existente.
---
# Revisión de interfaz

## Proceso
1. Abre la vista en el navegador (Chrome DevTools) y toma capturas a 360, 1024 (tablet) y 1440 px.
2. Míralas antes de opinar. No apruebes leyendo solo el código.
3. Recorre la lista, corrige y vuelve a capturar.

## Lista
- [ ] La acción principal se identifica en 3 segundos.
- [ ] Quitando un adorno no se pierde nada (si es así, quítalo).
- [ ] Datos reales largos: cliente de 60 caracteres, 0 filas, 500 filas.
- [ ] Estados: cargando, vacío, error, éxito, sin permiso.
- [ ] Teclado: foco visible, Esc cierra, el foco regresa al botón.
- [ ] Táctil: objetivos de 44 px o más; nada depende de hover.
- [ ] Contraste AA sobre el fondo real.
- [ ] Sin scroll horizontal de página.
- [ ] Doble clic no duplica registros.
- [ ] Consola sin errores; consultas sin N+1.

## Informe
Máximo 5 hallazgos, ordenados por impacto: qué se ve, por qué afecta al operario y el cambio concreto. Di qué NO pudiste verificar.
