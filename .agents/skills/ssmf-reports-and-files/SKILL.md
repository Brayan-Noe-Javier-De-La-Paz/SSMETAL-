---
name: ssmf-reports-and-files
version: 1.0.0
description: Generación eficiente de reportes (PDF/Excel/CSV) y manejo seguro de archivos y evidencias en SSMF.
---

# SSMF · Reportes, Exportaciones y Archivos

- **Usar cuando:** Se implementan reportes de producción/fundición, exportaciones a Excel/CSV/PDF o carga/descarga de evidencias (planos, fotos de piezas o modelos).
- **NO usar cuando:** Vistas web estándar sin descarga de archivos ni adjuntos.

## 1. Reportes y exportaciones sin timeouts
- **Prohibido `Model::all()`** para exportar: usar `chunk()` / `lazyById()` o streaming (`response()->streamDownload(...)`) para CSV/Excel.
- Reutilizar obligatoriamente los mismos **Services/Scopes de filtrado** que la vista web y las utilidades `Format` y `Labels` para garantizar que totales, fechas, pesos y etiquetas coincidan al 100 % con pantalla.
- Todo reporte descargable incluye metadatos visibles en encabezado/pie: fecha/hora de generación, filtros aplicados y usuario que generó el archivo.
- Si un reporte cruza grandes volúmenes históricos, obligar rango de fechas acotado en la validación (ej. máximo 90 o 365 días por descarga síncrona).

## 2. Almacenamiento seguro de archivos y evidencias
- Guardar evidencias y documentos internos en el disco privado (`local` / `private`), **nunca** directamente accesibles en `public/storage` sin control de sesión/rol.
- Servir descargas o previsualizaciones a través de un controlador/ruta protegida con `$this->authorize(...)` y `Storage::disk('local')->response(...)`.
- Validar siempre:
  - Extensión y MIME real (`mimes:pdf,jpg,jpeg,png,webp`).
  - Peso máximo explícito (`max:5120` o límite definido por negocio).
  - Nombre de archivo generado por el sistema (UUID/hash + extensión sanitizada), guardando el nombre original solo como metadato en BD.
- Limpiar archivos temporales generados durante exportaciones o usar `deleteFileAfterSend(true)`.

## Anti-patrones prohibidos
- Duplicar fórmulas de kilos/piezas dentro de una vista Blade de PDF en lugar de llamar al Service de negocio.
- Guardar archivos usando `$file->getClientOriginalName()` directo en disco (riesgo de colisión y path traversal).
- Exponer rutas predecibles `/storage/evidencias/ot-1042.pdf` sin verificación de rol.
- Cargar imágenes de 10 MB sin validar tamaño ni generar compresión/límite para vistas de tableta.

## Añadidos para cubrir huecos
- Reportes grandes: en cola y por fragmentos (chunkById o lazyById).
- Neutraliza celdas de CSV/Excel que empiecen con =, +, - o @ cuando vengan de usuarios.
- Evidencias en disco privado, descarga autorizada, validación de tipo y tamaño, nombre generado.
- El reporte indica filtros, fecha de emisión y zona horaria.
