---
name: ssmf-reports-and-files
version: 2.0.0
description: >-
  Generación eficiente de reportes (PDF/Excel/CSV) y arquitectura SSOT de archivos y evidencias en SSMF · SFS
  (DocumentCategory Enum, DocumentPathResolver, AttachmentService, disco documents y nombres oficiales).
---

# SSMF · Reportes, Exportaciones y Archivos (SSOT)

- **Usar cuando:** Se implementan o modifican reportes PDF/Excel/CSV, subidas/descargas de evidencias o nuevas categorías documentales.
- **NO usar cuando:** Vistas web estándar sin descarga de archivos ni adjuntos.

## 1. Arquitectura SSOT de almacenamiento (`DOCUMENTACION_SSMF_AND_SFM`)
Todos los adjuntos y PDFs de negocio viven en el disco privado `documents` (`storage/app/DOCUMENTACION_SSMF_AND_SFM/`, definido en `config/filesystems.php`). **Ningún controlador, Livewire o Job concatena rutas manualmente.**

- **Categorías tipadas:** [`app/Enums/DocumentCategory.php`](../../../app/Enums/DocumentCategory.php) es la única fuente de verdad (incluye categorías actuales y futuras de `05_PRODUCCION`, `06_LOGISTICA` y `04_PROVEEDORES`).
- **Resolvedor de rutas y nombres:** [`app/Services/Engineering/DocumentPathResolver.php`](../../../app/Services/Engineering/DocumentPathResolver.php) sanitiza estrictamente segmentos/slugs (ASCII, sin acentos, sin `..`, `/`, `\`, ni caracteres inválidos en Windows/Linux).
- **Servicio único de persistencia:** [`app/Services/Engineering/AttachmentService.php`](../../../app/Services/Engineering/AttachmentService.php) (`store`, `storeBinary`, `replace`, `delete`) con **creación perezosa (lazy)**: nunca se crean carpetas vacías por adelantado.

### Estructura estándar de directorios
```text
DOCUMENTACION_SSMF_AND_SFM/
├── 01_CLIENTES/{cliente_id}-{SLUG}/          (FISCAL, COMERCIAL)
├── 02_PEDIDOS/{ANIO}/{EMPRESA}/{FOLIO}/
│   ├── 01_COMERCIAL/                         (OC_CLIENTE, OC_INTERNA, BOSQUEJOS)
│   ├── 02_INGENIERIA/                        (PLANOS_TECNICOS, DIBUJO_MODELO, HOJAS_PROCESO, F_ING_RDM/{GENERADOS,FIRMADOS})
│   ├── 03_MODELOS_Y_ALMACEN/                 (ACREDITACION_VISUAL, RESGUARDOS)
│   ├── 04_CALIDAD/                           (F_CCL_*/{GENERADOS,FIRMADOS}, LIBERACIONES/{GENERADOS,FIRMADOS}, CAR_SCAR/{FOLIO_CAR}, CERTIFICADOS)
│   ├── 05_PRODUCCION/                        (LABORATORIO, EVIDENCIAS_PROCESO)
│   └── 06_LOGISTICA/                         (REMISIONES, EVIDENCIA_ENTREGA)
├── 03_CATALOGOS/
│   ├── MATERIALES/{material_id}-{SLUG}/      (ESPECIFICACIONES, CERTIFICADOS)
│   └── MODELOS/{codigo_interno}/             (FOTOS, PLANOS_BASE, MANTENIMIENTO)
└── 04_PROVEEDORES/{proveedor_id}-{SLUG}/     (FISCAL, ORDENES_COMPRA)
```

### Convención de nombres
- **En disco (auditoría):** `{YYYY-MM-DD}_{TIPO_DOC}_{REFERENCIA}_{short_uuid}.{ext}` (vía `DocumentPathResolver::buildFilename()`).
- **En descarga de PDFs oficiales ligados a pedido:** `{FORMATO}_{FOLIO_PEDIDO}_{OC_INTERNA}.pdf` (vía `DocumentPathResolver::buildOrderDocumentFilename()`), ej. `F-ING-RDM_SSMF-PF-2026-00001_OCI-2026-001.pdf`.
- **Descarga y vista previa:** siempre vía rutas protegidas (`AttachmentController` / `ExportController`) con autorización activa; nunca exponer evidencias en `public/storage`.

## 2. Validación de archivos
- Validar siempre extensión real y peso máximo (`AttachmentService::MAX_BYTES` = 20 MB; `ALLOWED_EXTENSIONS` = `pdf, dwg, jpg, jpeg, png, webp`; `constancia_situacion_fiscal` solo `pdf, jpg, jpeg, png, webp`).
- Nunca guardar archivos con `$file->getClientOriginalName()` directo en disco (solo se conserva como metadato `nombre_original`).

## 3. Reportes PDF y Excel sin timeouts
- **Prohibido `Model::all()`** en exportaciones: usar `chunkById()` / `lazyById()` o streaming (`response()->streamDownload(...)`).
- Reutilizar los mismos Services/Queries de filtrado que la vista web y `Format`/`Labels`.
- Todo reporte incluye metadatos visibles (fecha/hora, zona horaria, filtros y usuario) y acota rangos de fechas en descargas síncronas.
- En CSV/Excel, neutralizar celdas que inicien con `=`, `+`, `-` o `@` cuando provengan de entrada de usuario.
- Limpiar temporales tras descargar (`deleteFileAfterSend(true)`).
