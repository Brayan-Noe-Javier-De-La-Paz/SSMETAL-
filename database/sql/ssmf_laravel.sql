-- Steel Fused Solutions and SS Metal Foundry
-- Esquema y datos iniciales. No contiene usuarios ni contraseñas.
-- Importar en una base nueva; para actualizar una instalación usa php artisan migrate.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
CREATE TABLE IF NOT EXISTS `archivos_adjuntos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `entidad_tipo` varchar(60) NOT NULL,
  `entidad_id` bigint(20) unsigned NOT NULL,
  `subido_por` bigint(20) unsigned NOT NULL,
  `categoria` varchar(30) NOT NULL DEFAULT 'plano',
  `nombre_original` varchar(255) NOT NULL,
  `ruta_storage` varchar(255) NOT NULL,
  `extension` varchar(15) NOT NULL,
  `mime_type` varchar(120) DEFAULT NULL,
  `tamano_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `archivos_adjuntos_uuid_unico` (`uuid`),
  KEY `archivos_adjuntos_subido_por_foreign` (`subido_por`),
  KEY `archivos_adjuntos_entidad_tipo_entidad_id_index` (`entidad_tipo`,`entidad_id`),
  KEY `archivos_adjuntos_entidad_categoria_indice` (`entidad_tipo`,`entidad_id`,`categoria`),
  CONSTRAINT `archivos_adjuntos_subido_por_foreign` FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bitacora_sistema` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `accion` varchar(255) NOT NULL,
  `entidad` varchar(255) NOT NULL,
  `entidad_id` bigint(20) unsigned DEFAULT NULL,
  `detalles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bitacora_sistema_uuid_unico` (`uuid`),
  KEY `bitacora_sistema_usuario_id_indice` (`usuario_id`),
  KEY `bitacora_sistema_entidad_id_indice` (`entidad`,`entidad_id`),
  KEY `bitacora_sistema_entidad_creado_en_indice` (`entidad`,`creado_en`),
  KEY `bitacora_sistema_accion_indice` (`accion`),
  KEY `bitacora_sistema_creado_en_indice` (`creado_en`),
  CONSTRAINT `bitacora_sistema_usuario_id_foranea` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bloqueos_cache` (
  `clave` varchar(255) NOT NULL,
  `propietario` varchar(255) NOT NULL,
  `expira_en` bigint(20) NOT NULL,
  PRIMARY KEY (`clave`),
  KEY `bloqueos_cache_expira_en_indice` (`expira_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `checklist_procesos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `pedido_id` bigint(20) unsigned NOT NULL,
  `numero` tinyint(3) unsigned NOT NULL,
  `codigo_etapa` varchar(40) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `area` varchar(30) NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'pendiente',
  `responsable_id` bigint(20) unsigned DEFAULT NULL,
  `completado_en` timestamp NULL DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `checklist_procesos_pedido_id_numero_unique` (`pedido_id`,`numero`),
  UNIQUE KEY `checklist_procesos_uuid_unico` (`uuid`),
  KEY `checklist_procesos_responsable_id_foreign` (`responsable_id`),
  KEY `checklist_procesos_area_estado_indice` (`area`,`estado`),
  KEY `checklist_procesos_etapa_estado_indice` (`codigo_etapa`,`estado`),
  CONSTRAINT `checklist_procesos_pedido_id_foreign` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`),
  CONSTRAINT `checklist_procesos_responsable_id_foreign` FOREIGN KEY (`responsable_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clientes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `razon_social` varchar(255) DEFAULT NULL,
  `rfc` varchar(255) DEFAULT NULL,
  `correo` varchar(255) DEFAULT NULL,
  `telefono` varchar(40) DEFAULT NULL,
  `contacto_nombre` varchar(180) DEFAULT NULL,
  `contacto_puesto` varchar(120) DEFAULT NULL,
  `direccion_fiscal` varchar(500) DEFAULT NULL,
  `direccion_entrega` varchar(500) DEFAULT NULL,
  `ciudad_estado` varchar(160) DEFAULT NULL,
  `condiciones_pago` varchar(120) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clientes_nombre_unico` (`nombre`),
  UNIQUE KEY `clientes_uuid_unico` (`uuid`),
  KEY `clientes_rfc_indice` (`rfc`),
  KEY `clientes_razon_social_indice` (`razon_social`),
  KEY `clientes_ciudad_estado_indice` (`ciudad_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `consecutivos_documentos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `serie` varchar(20) NOT NULL,
  `anio` smallint(5) unsigned NOT NULL,
  `ultimo_numero` bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `consecutivos_documentos_empresa_id_serie_anio_unico` (`empresa_id`,`serie`,`anio`),
  CONSTRAINT `consecutivos_documentos_empresa_id_foranea` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `datos_cache` (
  `clave` varchar(255) NOT NULL,
  `valor` mediumtext NOT NULL,
  `expira_en` bigint(20) NOT NULL,
  PRIMARY KEY (`clave`),
  KEY `datos_cache_expira_en_indice` (`expira_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `empresas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `codigo` varchar(10) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `empresas_codigo_unico` (`codigo`),
  UNIQUE KEY `empresas_uuid_unico` (`uuid`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `estados_proceso` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `codigo` varchar(255) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `posicion` smallint(5) unsigned NOT NULL DEFAULT 0,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `estados_proceso_codigo_unico` (`codigo`),
  UNIQUE KEY `estados_proceso_uuid_unico` (`uuid`),
  KEY `estados_proceso_posicion_indice` (`posicion`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fusion_hornos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fusion_id` bigint(20) unsigned NOT NULL,
  `horno_id` bigint(20) unsigned NOT NULL,
  `capacidad_kg` decimal(12,3) NOT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fusion_hornos_fusion_id_horno_id_unique` (`fusion_id`,`horno_id`),
  KEY `fusion_hornos_horno_id_foreign` (`horno_id`),
  CONSTRAINT `fusion_hornos_fusion_id_foreign` FOREIGN KEY (`fusion_id`) REFERENCES `fusiones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fusion_hornos_horno_id_foreign` FOREIGN KEY (`horno_id`) REFERENCES `hornos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fusion_partidas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `fusion_id` bigint(20) unsigned NOT NULL,
  `pedido_id` bigint(20) unsigned NOT NULL,
  `orden_trabajo_id` bigint(20) unsigned DEFAULT NULL,
  `piezas_programadas` int(10) unsigned NOT NULL DEFAULT 1,
  `piezas_moldeadas` int(10) unsigned NOT NULL DEFAULT 0,
  `piezas_vaciadas` int(10) unsigned NOT NULL DEFAULT 0,
  `peso_unitario_kg` decimal(12,3) NOT NULL DEFAULT 0.000,
  `peso_total_kg` decimal(14,3) NOT NULL DEFAULT 0.000,
  `fecha_moldeo` date DEFAULT NULL,
  `alerta_mismo_dia` tinyint(1) NOT NULL DEFAULT 0,
  `motivo_mismo_dia` text DEFAULT NULL,
  `moldeado_en` timestamp NULL DEFAULT NULL,
  `vaciado_en` timestamp NULL DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fusion_partidas_uuid_unico` (`uuid`),
  KEY `fusion_partidas_fusion_id_foreign` (`fusion_id`),
  KEY `fusion_partidas_orden_trabajo_id_foreign` (`orden_trabajo_id`),
  KEY `fusion_partidas_pedido_fusion_indice` (`pedido_id`,`fusion_id`),
  KEY `fusion_partidas_fecha_moldeo_indice` (`fecha_moldeo`),
  CONSTRAINT `fusion_partidas_fusion_id_foreign` FOREIGN KEY (`fusion_id`) REFERENCES `fusiones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fusion_partidas_orden_trabajo_id_foreign` FOREIGN KEY (`orden_trabajo_id`) REFERENCES `ordenes_trabajo` (`id`),
  CONSTRAINT `fusion_partidas_pedido_id_foreign` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fusiones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `material_id` bigint(20) unsigned NOT NULL,
  `creado_por` bigint(20) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `hora_inicio` varchar(5) NOT NULL,
  `hora_fin` varchar(5) NOT NULL,
  `franja` varchar(15) NOT NULL DEFAULT 'verde',
  `estado` varchar(20) NOT NULL DEFAULT 'programada',
  `capacidad_total_kg` decimal(14,3) NOT NULL DEFAULT 0.000,
  `peso_asignado_kg` decimal(14,3) NOT NULL DEFAULT 0.000,
  `alerta_subcarga` tinyint(1) NOT NULL DEFAULT 0,
  `motivo_excepcion` text DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fusiones_codigo_unique` (`codigo`),
  UNIQUE KEY `fusiones_uuid_unico` (`uuid`),
  KEY `fusiones_material_id_foreign` (`material_id`),
  KEY `fusiones_creado_por_foreign` (`creado_por`),
  KEY `fusiones_fecha_estado_index` (`fecha`,`estado`),
  KEY `fusiones_fecha_franja_indice` (`fecha`,`franja`),
  CONSTRAINT `fusiones_creado_por_foreign` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fusiones_material_id_foreign` FOREIGN KEY (`material_id`) REFERENCES `materiales` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `historial_ordenes_trabajo` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `orden_trabajo_id` bigint(20) unsigned NOT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `avance` tinyint(3) unsigned NOT NULL,
  `fase` varchar(255) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `historial_ordenes_trabajo_uuid_unico` (`uuid`),
  KEY `historial_ordenes_trabajo_orden_trabajo_id_indice` (`orden_trabajo_id`),
  KEY `historial_ordenes_trabajo_usuario_id_indice` (`usuario_id`),
  KEY `historial_ot_orden_creado_indice` (`orden_trabajo_id`,`creado_en`),
  CONSTRAINT `historial_ordenes_trabajo_orden_trabajo_id_foranea` FOREIGN KEY (`orden_trabajo_id`) REFERENCES `ordenes_trabajo` (`id`),
  CONSTRAINT `historial_ordenes_trabajo_usuario_id_foranea` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hornos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `capacidad_kg` decimal(12,3) NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'disponible',
  `temperatura_actual` int(10) unsigned DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hornos_nombre_unico` (`nombre`),
  UNIQUE KEY `hornos_uuid_unico` (`uuid`),
  KEY `hornos_estado_indice` (`estado`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inspecciones_calidad` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `orden_trabajo_id` bigint(20) unsigned NOT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `carbono` decimal(7,4) DEFAULT NULL,
  `silicio` decimal(7,4) DEFAULT NULL,
  `manganeso` decimal(7,4) DEFAULT NULL,
  `fosforo` decimal(7,4) DEFAULT NULL,
  `azufre` decimal(7,4) DEFAULT NULL,
  `porosidad` tinyint(1) NOT NULL DEFAULT 0,
  `dictamen` varchar(30) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inspecciones_calidad_uuid_unico` (`uuid`),
  KEY `inspecciones_calidad_orden_trabajo_id_indice` (`orden_trabajo_id`),
  KEY `inspecciones_calidad_usuario_id_indice` (`usuario_id`),
  KEY `inspecciones_calidad_ot_dictamen_indice` (`orden_trabajo_id`,`dictamen`),
  KEY `inspecciones_calidad_dictamen_creado_indice` (`dictamen`,`creado_en`),
  CONSTRAINT `inspecciones_calidad_orden_trabajo_id_foranea` FOREIGN KEY (`orden_trabajo_id`) REFERENCES `ordenes_trabajo` (`id`),
  CONSTRAINT `inspecciones_calidad_usuario_id_foranea` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lotes_trabajos` (
  `id` varchar(255) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `total_trabajos` int(11) NOT NULL,
  `trabajos_pendientes` int(11) NOT NULL,
  `trabajos_fallidos` int(11) NOT NULL,
  `ids_trabajos_fallidos` longtext NOT NULL,
  `opciones` mediumtext DEFAULT NULL,
  `cancelado_en` int(11) DEFAULT NULL,
  `creado_en` int(11) NOT NULL,
  `terminado_en` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `materiales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  `tipo` varchar(20) NOT NULL DEFAULT 'fundicion',
  PRIMARY KEY (`id`),
  UNIQUE KEY `materiales_nombre_unico` (`nombre`),
  UNIQUE KEY `materiales_uuid_unico` (`uuid`),
  KEY `materiales_tipo_index` (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `migraciones` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) NOT NULL,
  `lote` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `modelos_almacen` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `codigo_interno` varchar(60) NOT NULL,
  `nombre` varchar(180) NOT NULL,
  `cliente_id` bigint(20) unsigned DEFAULT NULL,
  `producto_id` bigint(20) unsigned DEFAULT NULL,
  `propiedad` varchar(20) NOT NULL DEFAULT 'cliente',
  `estado` varchar(30) NOT NULL DEFAULT 'en_resguardo',
  `estante` varchar(40) DEFAULT NULL,
  `repisa` varchar(40) DEFAULT NULL,
  `zona` varchar(60) DEFAULT NULL,
  `descripcion_ubicacion` text DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `modelos_almacen_codigo_interno_unique` (`codigo_interno`),
  UNIQUE KEY `modelos_almacen_uuid_unico` (`uuid`),
  KEY `modelos_almacen_cliente_id_foreign` (`cliente_id`),
  KEY `modelos_almacen_producto_id_foreign` (`producto_id`),
  KEY `modelos_almacen_nombre_indice` (`nombre`),
  KEY `modelos_almacen_estado_indice` (`estado`),
  KEY `modelos_almacen_ubicacion_indice` (`zona`,`estante`,`repisa`),
  CONSTRAINT `modelos_almacen_cliente_id_foreign` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `modelos_almacen_producto_id_foreign` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `movimientos_modelos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `modelo_id` bigint(20) unsigned NOT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `ubicacion_anterior` varchar(160) DEFAULT NULL,
  `ubicacion_nueva` varchar(160) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `movimientos_modelos_uuid_unico` (`uuid`),
  KEY `movimientos_modelos_usuario_id_foreign` (`usuario_id`),
  KEY `movimientos_modelos_modelo_creado_indice` (`modelo_id`,`creado_en`),
  KEY `movimientos_modelos_tipo_indice` (`tipo`),
  CONSTRAINT `movimientos_modelos_modelo_id_foreign` FOREIGN KEY (`modelo_id`) REFERENCES `modelos_almacen` (`id`),
  CONSTRAINT `movimientos_modelos_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `niveles_fundicion` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `nivel` tinyint(3) unsigned NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `niveles_fundicion_nivel_nombre_unico` (`nivel`,`nombre`),
  UNIQUE KEY `niveles_fundicion_uuid_unico` (`uuid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ordenes_compra` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `empresa_id` bigint(20) unsigned NOT NULL,
  `cliente_id` bigint(20) unsigned NOT NULL,
  `numero_interno` varchar(255) DEFAULT NULL,
  `numero_externo` varchar(255) DEFAULT NULL,
  `fecha_compra` date DEFAULT NULL,
  `fecha_compromiso` date DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ordenes_compra_uuid_unico` (`uuid`),
  UNIQUE KEY `ordenes_compra_empresa_id_numero_interno_unico` (`empresa_id`,`numero_interno`),
  KEY `ordenes_compra_cliente_id_indice` (`cliente_id`),
  KEY `ordenes_compra_empresa_id_numero_externo_indice` (`empresa_id`,`numero_externo`),
  KEY `ordenes_compra_fecha_compromiso_indice` (`fecha_compromiso`),
  KEY `ordenes_compra_numero_interno_indice` (`numero_interno`),
  KEY `ordenes_compra_numero_externo_indice` (`numero_externo`),
  CONSTRAINT `ordenes_compra_cliente_id_foranea` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `ordenes_compra_empresa_id_foranea` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ordenes_trabajo` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `codigo` varchar(255) NOT NULL,
  `pedido_id` bigint(20) unsigned NOT NULL,
  `horno_id` bigint(20) unsigned DEFAULT NULL,
  `creado_por` bigint(20) unsigned NOT NULL,
  `tipo` varchar(20) NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'en_proceso',
  `avance` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `fase` varchar(255) NOT NULL DEFAULT '''Carga inicial''',
  `peso_kg` decimal(14,3) NOT NULL,
  `minutos_estimados` int(10) unsigned NOT NULL DEFAULT 180,
  `iniciado_en` timestamp NULL DEFAULT NULL,
  `terminado_en` timestamp NULL DEFAULT NULL,
  `terminado_a_tiempo` tinyint(1) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  `cantidad` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ordenes_trabajo_codigo_unico` (`codigo`),
  UNIQUE KEY `ordenes_trabajo_uuid_unico` (`uuid`),
  KEY `ordenes_trabajo_creado_por_indice` (`creado_por`),
  KEY `ordenes_trabajo_horno_id_indice` (`horno_id`),
  KEY `ordenes_trabajo_pedido_id_indice` (`pedido_id`),
  KEY `ordenes_trabajo_estado_tipo_indice` (`estado`,`tipo`),
  KEY `ordenes_trabajo_pedido_estado_indice` (`pedido_id`,`estado`),
  KEY `ordenes_trabajo_terminado_en_indice` (`terminado_en`),
  CONSTRAINT `ordenes_trabajo_creado_por_foranea` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `ordenes_trabajo_horno_id_foranea` FOREIGN KEY (`horno_id`) REFERENCES `hornos` (`id`),
  CONSTRAINT `ordenes_trabajo_pedido_id_foranea` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pedidos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `codigo` varchar(255) NOT NULL,
  `clave_origen` varchar(255) DEFAULT NULL,
  `orden_compra_id` bigint(20) unsigned NOT NULL,
  `producto_id` bigint(20) unsigned NOT NULL,
  `material_id` bigint(20) unsigned NOT NULL,
  `nivel_fundicion_id` bigint(20) unsigned DEFAULT NULL,
  `estado_proceso_id` bigint(20) unsigned NOT NULL,
  `tipo_pedido` varchar(20) NOT NULL DEFAULT 'fundicion',
  `cantidad` int(10) unsigned NOT NULL,
  `peso_unitario_kg` decimal(12,3) NOT NULL,
  `peso_por_fundir_kg` decimal(14,3) NOT NULL,
  `requiere_maquinado` tinyint(1) NOT NULL DEFAULT 0,
  `modelo_recibido` tinyint(1) NOT NULL DEFAULT 1,
  `anio_programacion` smallint(5) unsigned DEFAULT NULL,
  `semana_programacion` tinyint(3) unsigned DEFAULT NULL,
  `inicio_programacion` date DEFAULT NULL,
  `fin_programacion` date DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `bloqueo_motivo` varchar(140) DEFAULT NULL,
  `bloqueo_desde` timestamp NULL DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  `cantidad_pendiente` int(10) unsigned NOT NULL DEFAULT 0,
  `modelo_almacen_id` bigint(20) unsigned DEFAULT NULL,
  `flujo_entrada` varchar(20) NOT NULL DEFAULT 'con_modelo',
  `maquinado_confirmado` tinyint(1) DEFAULT NULL,
  `medidas_bosquejo` text DEFAULT NULL,
  `acreditacion_visual_notas` text DEFAULT NULL,
  `excepcion_evidencia_motivo` text DEFAULT NULL,
  `hoja_proceso_datos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`hoja_proceso_datos`)),
  `hoja_proceso_generada_en` timestamp NULL DEFAULT NULL,
  `ruta_flujo` varchar(30) NOT NULL DEFAULT 'completa',
  `pedido_padre_id` bigint(20) unsigned DEFAULT NULL,
  `excepcion_evidencia_usuario_id` bigint(20) unsigned DEFAULT NULL,
  `excepcion_evidencia_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pedidos_codigo_unico` (`codigo`),
  UNIQUE KEY `pedidos_uuid_unico` (`uuid`),
  UNIQUE KEY `pedidos_clave_origen_unico` (`clave_origen`),
  KEY `pedidos_tipo_pedido_inicio_programacion_indice` (`tipo_pedido`,`inicio_programacion`),
  KEY `pedidos_estado_proceso_id_fin_programacion_indice` (`estado_proceso_id`,`fin_programacion`),
  KEY `pedidos_material_id_indice` (`material_id`),
  KEY `pedidos_nivel_fundicion_id_indice` (`nivel_fundicion_id`),
  KEY `pedidos_orden_compra_id_indice` (`orden_compra_id`),
  KEY `pedidos_producto_id_indice` (`producto_id`),
  KEY `pedidos_modelo_almacen_id_foreign` (`modelo_almacen_id`),
  KEY `pedidos_pedido_padre_id_foreign` (`pedido_padre_id`),
  KEY `pedidos_excepcion_evidencia_usuario_id_foreign` (`excepcion_evidencia_usuario_id`),
  KEY `pedidos_tipo_modelo_recibido_indice` (`tipo_pedido`,`modelo_recibido`),
  KEY `pedidos_flujo_ruta_indice` (`flujo_entrada`,`ruta_flujo`),
  KEY `pedidos_cantidad_pendiente_indice` (`cantidad_pendiente`),
  KEY `pedidos_anio_semana_indice` (`anio_programacion`,`semana_programacion`),
  KEY `pedidos_maquinado_indice` (`requiere_maquinado`,`maquinado_confirmado`),
  KEY `pedidos_creado_en_indice` (`creado_en`),
  CONSTRAINT `pedidos_estado_proceso_id_foranea` FOREIGN KEY (`estado_proceso_id`) REFERENCES `estados_proceso` (`id`),
  CONSTRAINT `pedidos_excepcion_evidencia_usuario_id_foreign` FOREIGN KEY (`excepcion_evidencia_usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `pedidos_material_id_foranea` FOREIGN KEY (`material_id`) REFERENCES `materiales` (`id`),
  CONSTRAINT `pedidos_modelo_almacen_id_foreign` FOREIGN KEY (`modelo_almacen_id`) REFERENCES `modelos_almacen` (`id`),
  CONSTRAINT `pedidos_nivel_fundicion_id_foranea` FOREIGN KEY (`nivel_fundicion_id`) REFERENCES `niveles_fundicion` (`id`),
  CONSTRAINT `pedidos_orden_compra_id_foranea` FOREIGN KEY (`orden_compra_id`) REFERENCES `ordenes_compra` (`id`),
  CONSTRAINT `pedidos_pedido_padre_id_foreign` FOREIGN KEY (`pedido_padre_id`) REFERENCES `pedidos` (`id`),
  CONSTRAINT `pedidos_producto_id_foranea` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `productos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `codigo_interno` varchar(255) NOT NULL,
  `nombre` varchar(500) NOT NULL,
  `material_id` bigint(20) unsigned NOT NULL,
  `peso_unitario_kg` decimal(12,3) NOT NULL DEFAULT 0.000,
  `requiere_maquinado` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  `codigo_cliente` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `productos_codigo_interno_nombre_material_id_unico` (`codigo_interno`,`nombre`,`material_id`),
  UNIQUE KEY `productos_uuid_unico` (`uuid`),
  KEY `productos_material_id_indice` (`material_id`),
  KEY `productos_codigo_interno_indice` (`codigo_interno`),
  KEY `productos_codigo_cliente_indice` (`codigo_cliente`),
  KEY `productos_nombre_indice` (`nombre`),
  CONSTRAINT `productos_material_id_foranea` FOREIGN KEY (`material_id`) REFERENCES `materiales` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sesiones` (
  `id` varchar(255) NOT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `direccion_ip` varchar(45) DEFAULT NULL,
  `agente_usuario` text DEFAULT NULL,
  `contenido` longtext NOT NULL,
  `ultima_actividad` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sesiones_ultima_actividad_indice` (`ultima_actividad`),
  KEY `sesiones_usuario_id_indice` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `solicitudes_car` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `pedido_id` bigint(20) unsigned NOT NULL,
  `numero_ciclo` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `origen` varchar(30) NOT NULL DEFAULT 'liberacion_modelo',
  `estado` varchar(20) NOT NULL DEFAULT 'abierto',
  `motivo` text NOT NULL,
  `accion_requerida` text DEFAULT NULL,
  `solucion_aplicada` text DEFAULT NULL,
  `creado_por` bigint(20) unsigned NOT NULL,
  `atendido_por` bigint(20) unsigned DEFAULT NULL,
  `cerrado_por` bigint(20) unsigned DEFAULT NULL,
  `atendido_en` timestamp NULL DEFAULT NULL,
  `cerrado_en` timestamp NULL DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `solicitudes_car_codigo_unique` (`codigo`),
  UNIQUE KEY `solicitudes_car_uuid_unico` (`uuid`),
  KEY `solicitudes_car_creado_por_foreign` (`creado_por`),
  KEY `solicitudes_car_atendido_por_foreign` (`atendido_por`),
  KEY `solicitudes_car_cerrado_por_foreign` (`cerrado_por`),
  KEY `solicitudes_car_pedido_id_estado_index` (`pedido_id`,`estado`),
  KEY `solicitudes_car_estado_origen_indice` (`estado`,`origen`),
  CONSTRAINT `solicitudes_car_atendido_por_foreign` FOREIGN KEY (`atendido_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `solicitudes_car_cerrado_por_foreign` FOREIGN KEY (`cerrado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `solicitudes_car_creado_por_foreign` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `solicitudes_car_pedido_id_foreign` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tokens_recuperacion_contrasena` (
  `correo` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trabajos_cola` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cola` varchar(255) NOT NULL,
  `contenido` longtext NOT NULL,
  `intentos` tinyint(3) unsigned NOT NULL,
  `reservado_en` int(10) unsigned DEFAULT NULL,
  `disponible_en` int(10) unsigned NOT NULL,
  `creado_en` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `trabajos_cola_cola_indice` (`cola`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trabajos_fallidos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `conexion` text NOT NULL,
  `cola` text NOT NULL,
  `contenido` longtext NOT NULL,
  `excepcion` longtext NOT NULL,
  `fallido_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `trabajos_fallidos_uuid_unico` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `correo` varchar(255) DEFAULT NULL,
  `correo_verificado_en` timestamp NULL DEFAULT NULL,
  `contrasena` varchar(255) NOT NULL,
  `token_recordar` varchar(100) DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL,
  `empresa_id` bigint(20) unsigned DEFAULT NULL,
  `perfil` varchar(20) NOT NULL DEFAULT 'consulta',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `modo_piso` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuarios_usuario_unico` (`usuario`),
  UNIQUE KEY `usuarios_uuid_unico` (`uuid`),
  UNIQUE KEY `usuarios_correo_unico` (`correo`),
  KEY `usuarios_empresa_id_indice` (`empresa_id`),
  KEY `usuarios_perfil_activo_indice` (`perfil`,`activo`),
  KEY `usuarios_nombre_indice` (`nombre`),
  CONSTRAINT `usuarios_empresa_id_foranea` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `migraciones` (`id`,`nombre`,`lote`) VALUES ('14','0001_01_01_000001_crear_tablas_infraestructura_laravel','1');
INSERT IGNORE INTO `migraciones` (`id`,`nombre`,`lote`) VALUES ('15','2026_01_01_000100_crear_tablas_empresas_y_usuarios','1');
INSERT IGNORE INTO `migraciones` (`id`,`nombre`,`lote`) VALUES ('16','2026_01_01_000200_crear_tablas_catalogos_y_almacen_modelos','1');
INSERT IGNORE INTO `migraciones` (`id`,`nombre`,`lote`) VALUES ('17','2026_01_01_000300_crear_tablas_compras_y_pedidos','1');
INSERT IGNORE INTO `migraciones` (`id`,`nombre`,`lote`) VALUES ('18','2026_01_01_000400_crear_tablas_produccion_y_fusiones','1');
INSERT IGNORE INTO `migraciones` (`id`,`nombre`,`lote`) VALUES ('19','2026_01_01_000500_crear_tablas_calidad_car_y_adjuntos','1');

INSERT IGNORE INTO `empresas` (`id`,`uuid`,`codigo`,`nombre`,`creado_en`,`actualizado_en`) VALUES ('1','01a25136-04c9-7051-bd46-6eb6b9e3c088','SSMF','SS Metal Foundry','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `empresas` (`id`,`uuid`,`codigo`,`nombre`,`creado_en`,`actualizado_en`) VALUES ('2','01a25136-04cd-711e-9538-7ac165603446','SFS','Steel Fused Solutions','2026-11-30 08:39:13','2026-11-30 08:39:13');



INSERT IGNORE INTO `niveles_fundicion` (`id`,`uuid`,`nivel`,`nombre`,`creado_en`,`actualizado_en`) VALUES ('1','01a25136-060e-7ff7-987e-8b822238f3ef','1','Nivel 1','2026-12-03 14:55:56','2026-12-03 14:55:56');

INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('1','01a25136-064c-77db-9615-661a75b086e7','pendiente','Por fundir / pendiente','0','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('2','01a25136-064e-7781-ae4f-45847fc4c7bd','modelo_pendiente','Modelo faltante','1','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('3','01a25136-0650-7a31-9e28-e0ed2ba9d085','moldeo','Modelado / moldeo','2','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('4','01a25136-0652-77f3-aec5-62ee01e9d764','programado','Programado','3','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('5','01a25136-0654-7620-844c-aaab21795bdf','fusion','Fundición en proceso','4','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('6','01a25136-0656-7a08-8aed-8aa69b85321e','tratamiento_termico','Tratamiento térmico','5','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('7','01a25136-0658-786e-913c-60daee041880','maquinado','Maquinado','6','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('8','01a25136-065a-77b6-98cd-d765d870a157','acabados','Acabados','7','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('9','01a25136-065c-78ed-8eb2-3ded19834424','calidad','Inspección de calidad','8','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `estados_proceso` (`id`,`uuid`,`codigo`,`nombre`,`posicion`,`creado_en`,`actualizado_en`) VALUES ('10','01a25136-065e-782d-899d-5910741748f9','terminado','Terminado','9','2026-11-30 08:39:13','2026-11-30 08:39:13');




INSERT IGNORE INTO `hornos` (`id`,`uuid`,`nombre`,`capacidad_kg`,`estado`,`temperatura_actual`,`observaciones`,`creado_en`,`actualizado_en`) VALUES ('1','01a25136-06f2-774b-b5f5-e3330d76adb2','HORNO A','1500.000','disponible',NULL,'Temperatura pendiente de captura manual. Sin conexión a sensores.','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `hornos` (`id`,`uuid`,`nombre`,`capacidad_kg`,`estado`,`temperatura_actual`,`observaciones`,`creado_en`,`actualizado_en`) VALUES ('2','01a25136-06f4-7f3f-88e7-52059c4d8ac0','HORNO B','1800.000','disponible',NULL,'Temperatura pendiente de captura manual. Sin conexión a sensores.','2026-11-30 08:39:13','2026-11-30 08:39:13');
INSERT IGNORE INTO `hornos` (`id`,`uuid`,`nombre`,`capacidad_kg`,`estado`,`temperatura_actual`,`observaciones`,`creado_en`,`actualizado_en`) VALUES ('3','01a25136-06f7-74a7-8d0c-105f5945f855','HORNO C','2000.000','disponible',NULL,'Temperatura pendiente de captura manual. Sin conexión a sensores.','2026-11-30 08:39:13','2026-11-30 08:39:13');


CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `adaptador_sesiones` AS SELECT `id` AS `id`, `usuario_id` AS `user_id`, `direccion_ip` AS `ip_address`, `agente_usuario` AS `user_agent`, `contenido` AS `payload`, `ultima_actividad` AS `last_activity` FROM `sesiones`;
CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `adaptador_tokens_recuperacion_contrasena` AS SELECT `correo` AS `email`, `token` AS `token`, `creado_en` AS `created_at` FROM `tokens_recuperacion_contrasena`;
CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `adaptador_datos_cache` AS SELECT `clave` AS `key`, `valor` AS `value`, `expira_en` AS `expiration` FROM `datos_cache`;
CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `adaptador_bloqueos_cache` AS SELECT `clave` AS `key`, `propietario` AS `owner`, `expira_en` AS `expiration` FROM `bloqueos_cache`;
CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `adaptador_trabajos_cola` AS SELECT `id` AS `id`, `cola` AS `queue`, `contenido` AS `payload`, `intentos` AS `attempts`, `reservado_en` AS `reserved_at`, `disponible_en` AS `available_at`, `creado_en` AS `created_at` FROM `trabajos_cola`;
CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `adaptador_lotes_trabajos` AS SELECT `id` AS `id`, `nombre` AS `name`, `total_trabajos` AS `total_jobs`, `trabajos_pendientes` AS `pending_jobs`, `trabajos_fallidos` AS `failed_jobs`, `ids_trabajos_fallidos` AS `failed_job_ids`, `opciones` AS `options`, `cancelado_en` AS `cancelled_at`, `creado_en` AS `created_at`, `terminado_en` AS `finished_at` FROM `lotes_trabajos`;
CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `adaptador_trabajos_fallidos` AS SELECT `id` AS `id`, `uuid` AS `uuid`, `conexion` AS `connection`, `cola` AS `queue`, `contenido` AS `payload`, `excepcion` AS `exception`, `fallido_en` AS `failed_at` FROM `trabajos_fallidos`;
SET FOREIGN_KEY_CHECKS=1;
