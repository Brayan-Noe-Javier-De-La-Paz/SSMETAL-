# Tablas y relaciones

```mermaid
erDiagram
    empresas ||--o{ ordenes_compra : empresa
    clientes ||--o{ ordenes_compra : cliente
    clientes o|--o{ modelos_almacen : dueno
    productos o|--o{ modelos_almacen : producto_base
    modelos_almacen ||--o{ movimientos_modelos : historial_ubicacion
    modelos_almacen o|--o{ pedidos : modelo_asignado
    ordenes_compra ||--o{ pedidos : partidas
    materiales ||--o{ productos : material_catalogo
    productos ||--o{ pedidos : producto
    materiales ||--o{ pedidos : material_requerido
    niveles_fundicion o|--o{ pedidos : nivel
    estados_proceso ||--o{ pedidos : proceso
    pedidos ||--o{ ordenes_trabajo : coladas_o_modelos
    pedidos ||--o{ checklist_procesos : etapas_1_a_13
    hornos o|--o{ ordenes_trabajo : horno
    materiales ||--o{ fusiones : aleacion_base
    fusiones ||--o{ fusion_hornos : hornos_combinados
    hornos ||--o{ fusion_hornos : participa_en
    fusiones ||--o{ fusion_partidas : partidas_colada
    pedidos ||--o{ fusion_partidas : pedido
    ordenes_trabajo o|--o{ fusion_partidas : ot
    usuarios ||--o{ ordenes_trabajo : creador
    ordenes_trabajo ||--o{ historial_ordenes_trabajo : avances
    usuarios ||--o{ historial_ordenes_trabajo : operador
    ordenes_trabajo ||--o{ inspecciones_calidad : inspecciones
    usuarios ||--o{ inspecciones_calidad : inspector
    empresas ||--o{ consecutivos_documentos : consecutivos
```

| Tabla | Datos y reglas |
|---|---|
| `empresas` | SSMF: SS Metal Foundry. SFS: Steel Fused Solutions. Código único. |
| `usuarios` | Nombre, **usuario único** (identificador de acceso; minúsculas, números, `.`, `-`, `_`), correo opcional y único si se captura, contraseña cifrada con hash, rol (`master`, perfiles exclusivos por departamento y legados), estado activo, preferencia `modo_piso` y adscripción opcional. |
| `clientes` | Nombre comercial único, razón social, RFC, Uso de CFDI (`uso_cfdi`), correo de la empresa (`correo_empresa`), fecha de emisión de Constancia de Situación Fiscal (`fecha_constancia_fiscal`, indexada en `clientes_fecha_constancia_fiscal_indice`), correo del contacto, teléfono, contacto (`contacto_titulo` con sigla, `contacto_nombres`, `contacto_apellido_paterno`, `contacto_apellido_materno`, `contacto_nombre` compuesto y `contacto_puesto`), direcciones fiscal y de entrega (texto compuesto y desglose JSON en `direccion_fiscal_datos` / `direccion_entrega_datos`), ciudad/estado, condiciones de pago y notas opcionales. |
| `codigos_postales` | Catálogo híbrido de códigos postales mexicanos (`codigo_postal`, `colonia`, `tipo_asentamiento`, `municipio`, `ciudad`, `estado`, `origen` `sepomex` \| `remoto`) indexado por `codigo_postal` para autocompletado offline y auto-aprendizaje en línea. |
| `materiales` | Nombre único, descripción, `tipo` (`fundicion` \| `modelo`) y `familia_carga` (`VARCHAR(60)`, ej. `hierro_gris`, `acero` u otros grupos de carga personalizados para fundición). |
| `especificaciones_material` | Especificaciones técnicas versionadas por material (`material_id`, `numero_version`, `codigo_documento`, `version_documento`, `fecha_revision`, `grupo`, `norma`, `grado`, `composicion_quimica` JSON, `propiedades_mecanicas` JSON, `tratamiento_termico`, `soldadura`, `pruebas_ndt`, `identificacion`, `estado` `pendiente` \| `autorizada` \| `obsoleta`, `motivo_cambio`, `creado_por`, `autorizado_por`, `autorizado_en`). Solo `master` autoriza nuevas versiones. |
| `niveles_fundicion` | Niveles numéricos (1–255) con nombre/descripción, `caracteristicas` (JSON con lista de pruebas/inspecciones incluidas) y `es_predeterminado` (booleano, Nivel 3 por defecto); se permite repetir número con distinta descripción (`unique(nivel, nombre)`). |
| `estados_proceso` | Pendiente, modelo faltante, modelado/moldeo, programado, fundición, tratamiento térmico, maquinado, acabados, calidad y terminado. |
| `productos` | Código interno, `codigo_cliente` opcional, nombre, material por FK, peso sugerido y booleano de maquinado. Variantes por código + nombre + material. |
| `modelos_almacen` | Catálogo físico de modelos/herramentales: código interno único, nombre, cliente/producto opcionales, propiedad (`cliente` \| `interno`), estado (`en_resguardo`, `en_ingenieria`, `en_produccion`, `entregado_cliente`, `baja`), ubicación (`estante`, `repisa`, `zona`, `descripcion_ubicacion`) y notas. |
| `movimientos_modelos` | Trazabilidad de movimientos de cada modelo (ingreso, traslado, préstamos a ingeniería/producción, devolución, entrega o baja), ubicación anterior/nueva y usuario responsable. |
| `ordenes_compra` | FK de empresa y cliente, números de compra interno y externo, fechas de compra y compromiso. **Número interno único globalmente** en todo el sistema (obligatorio en toda alta nueva; el número externo del cliente es opcional y puede repetirse). |
| `pedidos` | Partida del backlog: código, compra, producto, material requerido, nivel, proceso, tipo fundición/modelo, cantidad, peso por pieza, pendientes, maquinado (`requiere_maquinado` y `maquinado_confirmado`), disponibilidad del modelo, `dibujo_estado` (`pendiente` \| `levantamiento_ingenieria` \| `acreditado`), `dibujo_acreditado_en`, `dibujo_acreditado_por`, `modelo_estado` (`pendiente` \| `en_fabricacion` \| `acreditado` \| `liberado`), `modelo_origen` (`cliente` \| `fabricacion_interna` \| `proveedor_externo`), `modelo_acreditado_en`, `es_proyecto_nuevo` (activa doble liberación Ingeniería → Calidad y candado de `dibujo_modelo`), `modelo_ingenieria_liberado_en`, `modelo_ingenieria_liberado_por`, `modelo_ingenieria_notas`, `modelo_almacen_id` (opcional desacoplado), `flujo_entrada` (`con_modelo` \| `sin_modelo`), `ruta_flujo` (`completa` \| `solo_modelo`), `pedido_padre_id`, `medidas_bosquejo`, `acreditacion_visual_notas`, `excepcion_evidencia_motivo`, `excepcion_evidencia_usuario_id`, `excepcion_evidencia_en`, `hoja_proceso_datos`, `hoja_proceso_generada_en`, `bloqueo_motivo`, `bloqueo_desde`, condiciones de pago (`tipo_pago`, `monto_total`, `monto_anticipo`, `saldo_pendiente`, `fecha_proximo_pago`) y programación manual. |
| `solicitudes_car` | Solicitudes de Acción Correctiva (`CAR` interno o `SCAR` de proveedor externo) generadas por Calidad cuando rechaza un modelo (`codigo`, `pedido_id`, `numero_ciclo`, `tipo` `CAR` \| `SCAR`, `categoria_origen` `fabricacion_interna` \| `dano_almacen` \| `dano_cliente` \| `proveedor_externo`, `proveedor_externo`, `origen`, `estado` `abierto` \| `atendido` \| `cerrado`, `motivo`, `accion_requerida`, `solucion_aplicada`, `creado_por`, `atendido_por`, `cerrado_por`). |
| `hornos` | Horno, capacidad kg, disponible/en proceso/mantenimiento y última temperatura manual. La OT activa se consulta por relación y las fusiones multi-horno vía `fusion_hornos`. |
| `fusiones` | Programación de fusiones/coladas combinadas (multi-horno y multi-OT): código único, material, creador, fecha, horario (`hora_inicio`, `hora_fin`), franja (`verde` \| `naranja` \| `roja`), estado, capacidad combinada, peso asignado, `alerta_subcarga` y `motivo_excepcion`. |
| `fusion_hornos` | Tabla pivote entre `fusiones` y `hornos` con la `capacidad_kg` aportada por cada horno. |
| `fusion_partidas` | Partidas programadas en una fusión (pedido + OT opcional, piezas programadas/moldeadas/vaciadas, pesos, `fecha_moldeo`, `alerta_mismo_dia`, `motivo_mismo_dia`, `moldeado_en`, `vaciado_en`). |
| `checklist_procesos` | Seguimiento de las 13 etapas de proceso por pedido (`numero` 1–13, código de etapa, nombre, área, estado `pendiente` \| `en_curso` \| `completado` \| `omitido`, responsable y marca de tiempo). |
| `archivos_adjuntos` | Adjuntos polimórficos por entidad (`entidad_tipo`, `entidad_id`), categoría (`orden_compra_interna`, `dibujo_bosquejo`, `dibujo_modelo`, `acreditacion_visual`, `hoja_proceso`, `evidencia_car`, `plano`, `programa`, `simulacion`, `certificado`, `constancia_situacion_fiscal`, `otro`), usuario, ruta de almacenamiento estructurada bajo `storage/app/DOCUMENTACION_SSMF_AND_SFM`, extensión (`pdf`, `dwg`, `jpg`, `jpeg`, `png`, `webp`), MIME y tamaño. |
| `consecutivos_documentos` | Empresa + serie + año únicos; último consecutivo. El bloqueo de empresa protege el primer uso y la numeración concurrente. |
| `ordenes_trabajo` | Pedido, creador, horno opcional, tipo interna/externa, código único, peso, piezas para modelos, porcentaje, fase, estimación, inicio, fin y cumplimiento. |
| `historial_ordenes_trabajo` | Bitácora de porcentaje, fase, fecha, responsable y notas por avance. |
| `inspecciones_calidad` | OT, inspector, composición química opcional, porosidad, dictamen y observaciones. Permite varias inspecciones por OT. |
| `formatos_validacion` | Formatos técnicos de ingeniería y calidad (`F-ING-RDM`, `F-CCL-RDM`, `F-CCL-LDM`, `F-CCL-MTL`, `F-CCL-RRI`) con folio único por empresa/tipo, estatus (`borrador` \| `generado` \| `firmado`), `cotas_fuera_json` y `datos_json` en `jsonb`, y enlace opcional a PDF firmado (`adjunto_firmado_id`). |
| `bitacora_sistema` | Acción administrativa u operativa, entidad, ID, usuario y detalles sin contraseñas. |
| `sesiones`, `tokens_recuperacion_contrasena` | Infraestructura de autenticación Laravel. No hay envío de recuperación configurado. |
| `migraciones`, `datos_cache`, `bloqueos_cache`, `trabajos_cola`, `lotes_trabajos`, `trabajos_fallidos` | Infraestructura Laravel; el entorno local usa caché de archivos y cola síncrona. |

## Identificadores

- Claves primarias numéricas para relaciones; el folio visible es una columna única independiente.
- Las 21 tablas de entidades de negocio incluyen una columna `uuid` (`CHAR(36)` `UNIQUE`, UUIDv7 ordenado por tiempo generado automáticamente mediante el trait `App\Models\Concerns\HasUuid`) para búsquedas indexadas rápidas (`Model::findByUuid()`, `whereUuid()`, búsqueda global y backlog) y referencias externas, además de índices simples y compuestos sobre columnas frecuentes de filtro y orden.
- `SSMF-PF-2026-00001`: pedido de fundición.
- `SFS-PM-2026-00001`: pedido de modelo.
- `SSMF-OTI-2026-00001`: OT interna.
- `SFS-OTE-2026-00001`: OT externa.
- `SSMF-CAR-2026-00001` / `SSMF-SCAR-2026-00001`: Solicitud de Acción Correctiva (`CAR` interna o `SCAR` a proveedor externo) de Calidad.
- Los números de compra se capturan como referencias del cliente y de la empresa, sin generar ni confundirlos con folios de OT.

## Integridad y cantidades

Las FKs de negocio restringen eliminaciones para conservar trazabilidad. No hay eliminación de catálogos desde la interfaz. Crear y terminar OTs utiliza transacciones y bloqueos. La finalización de una colada no declara automáticamente que el producto está listo para entrega: pasa a maquinado o acabados según el pedido. Un modelo terminado descuenta piezas y queda terminado cuando no tiene pendientes.

Fundición controla pendientes por kg. El pendiente estimado en piezas se deriva del peso unitario; no sustituye una inspección o conteo físico. Modelos controla pendientes por piezas; puede tener peso cero. La programación utiliza año y semana ISO opcionales juntos, con fechas de lunes a domingo derivadas únicamente cuando se asigna manualmente.

Las compras se consideran cabeceras: sus fechas se comparten entre sus partidas. Si una compra requiere compromisos distintos por partida, se debe extender el modelo con fechas en `pedidos` mediante una migración incremental.

## Idioma y compatibilidad con Laravel

Las 34 tablas físicas (incluyendo `migraciones`, `codigos_postales`, `especificaciones_material` y `formatos_validacion`), sus columnas, índices y llaves foráneas tienen nombres en español, sin tildes en los identificadores SQL. Se conservan `id`, `uuid`, `token` y unidades como `kg`, por ser identificadores técnicos. Los códigos de documento y los nombres de las empresas se conservan.

Ejemplos de campos: `clientes.nombre`, `usuarios.usuario`, `usuarios.correo`, `usuarios.contrasena`, `usuarios.modo_piso`, `pedidos.cantidad`, `pedidos.modelo_recibido`, `pedidos.peso_unitario_kg`, `pedidos.peso_por_fundir_kg`, `pedidos.flujo_entrada`, `ordenes_trabajo.avance`, `fusiones.franja`, `modelos_almacen.codigo_interno`, `sesiones.ultima_actividad` y `migraciones.nombre`.

Las fechas de los modelos Eloquent se llaman `creado_en` y `actualizado_en`. Los perfiles, tipos y estados también usan claves en español: `master`, `administrador`, `direccion`, `ventas`, `compras`, `almacen`, `ingenieria`, `produccion`, `supervisor`, `operador`, `calidad`, `maquinados`, `consulta`, `fundicion`, `modelo`, `interna`, `externa`, `en_proceso` y `terminado`.

Laravel necesita ciertos nombres de columna en su interfaz interna. Para conservar esa interfaz sin alterar el código del framework se usan siete vistas actualizables de MySQL:

| Tabla física en español | Vista de compatibilidad |
|---|---|
| `sesiones` | `adaptador_sesiones` |
| `tokens_recuperacion_contrasena` | `adaptador_tokens_recuperacion_contrasena` |
| `datos_cache` | `adaptador_datos_cache` |
| `bloqueos_cache` | `adaptador_bloqueos_cache` |
| `trabajos_cola` | `adaptador_trabajos_cola` |
| `lotes_trabajos` | `adaptador_lotes_trabajos` |
| `trabajos_fallidos` | `adaptador_trabajos_fallidos` |

Estas vistas no duplican información. Exponen alias técnicos al framework y escriben sobre las tablas con columnas en español. No deben eliminarse. `migraciones` usa el repositorio adaptado `app/Database/RepositorioMigraciones.php` y no requiere una vista.

El despliegue local y en producción soporta **PostgreSQL 17** (con `SESSION_DRIVER=file` y `CACHE_STORE=file`) y **MySQL / MariaDB**; SQLite en memoria se utiliza para probar los flujos de negocio en `artisan test`.

Las 6 migraciones base consolidadas mantienen el esquema completo en español (sin migraciones incrementales de columnas y con las 7 vistas `adaptador_*` generadas por `VistasLaravel::crear()`). En **PostgreSQL 17** activan automáticamente extensiones nativas (`pg_trgm`, `unaccent`), la función inmutable `ssmf_unaccent(text)`, almacenamiento `jsonb` con índices GIN (`pedidos.hoja_proceso_datos`, `bitacora_sistema.detalles`), 32 índices trigram (`gin_trgm_ops` y `ssmf_unaccent(col) gin_trgm_ops`) aprovechados por `App\Support\DbSearch` para búsquedas insensibles a mayúsculas y acentos, índices únicos parciales (`ordenes_trabajo_una_activa_por_pedido_horno`, `solicitudes_car_un_abierto_por_pedido`) y restricciones `CHECK` (`pedidos`, `ordenes_trabajo`, `solicitudes_car`).
