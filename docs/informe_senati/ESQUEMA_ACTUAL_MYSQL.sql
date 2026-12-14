-- =====================================================================
-- PIERO_SYSTEM - Esquema de estructura actual (MySQL 8.4 LTS)
-- Generado desde information_schema / SHOW CREATE TABLE
-- Base: piero_system
-- Motor: InnoDB - Charset: utf8mb4 - Collation: utf8mb4_0900_ai_ci
-- Sin datos personales ni datos operativos.
-- NOTA: esta base NO tiene aplicada la migracion de abonos.
-- La estructura adicional (contrato_abonos, cant_alumnos_vigente,
-- pdf_generado_en) se aplico solo en piero_system_test y se documenta
-- en 08_ABONOS_Y_SALDOS.md y en 01_MODELO_ER.md, seccion 6.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
-- Tabla: ajuste_alumnos
CREATE TABLE `ajuste_alumnos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ajuste_id` int unsigned NOT NULL,
  `alumno_id` int unsigned NOT NULL,
  `precio_anterior` decimal(10,2) NOT NULL,
  `precio_nuevo` decimal(10,2) NOT NULL,
  `delta` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ajuste_id_alumno_id` (`ajuste_id`,`alumno_id`),
  KEY `ajuste_id` (`ajuste_id`),
  KEY `alumno_id` (`alumno_id`),
  CONSTRAINT `fk_ajuste_alumnos_ajuste` FOREIGN KEY (`ajuste_id`) REFERENCES `contrato_ajustes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ajuste_alumnos_alumno` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: alumnos
CREATE TABLE `alumnos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `contrato_id` int unsigned NOT NULL,
  `codigo_alumno` varchar(50) DEFAULT NULL,
  `nombre_completo` varchar(150) NOT NULL,
  `genero` varchar(20) DEFAULT NULL,
  `numero_lista` int DEFAULT NULL,
  `tipo_registro` varchar(20) NOT NULL DEFAULT 'Regular',
  `fecha_incorporacion` date DEFAULT NULL,
  `sesion_incorporacion_id` int unsigned DEFAULT NULL,
  `precio_aplicado` decimal(10,2) DEFAULT NULL,
  `incluir_en_cuadro` tinyint(1) NOT NULL DEFAULT '1',
  `estado` varchar(20) NOT NULL DEFAULT 'Activo',
  `observaciones` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contrato_id` (`contrato_id`),
  CONSTRAINT `fk_alumnos_contrato` FOREIGN KEY (`contrato_id`) REFERENCES `contratos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: contrato_ajustes
CREATE TABLE `contrato_ajustes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `contrato_id` int unsigned NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `motivo` varchar(500) NOT NULL,
  `detalle_json` text NOT NULL,
  `impacto_financiero` decimal(12,2) NOT NULL DEFAULT '0.00',
  `creado_por` int unsigned DEFAULT NULL,
  `creado_en` datetime DEFAULT NULL,
  `codigo` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contrato_ajustes_codigo_unique` (`codigo`),
  KEY `contrato_id` (`contrato_id`),
  KEY `contrato_ajustes_contrato_fecha_index` (`contrato_id`,`creado_en`),
  CONSTRAINT `fk_ajustes_contrato` FOREIGN KEY (`contrato_id`) REFERENCES `contratos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: contrato_etapas
CREATE TABLE `contrato_etapas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `contrato_id` int unsigned NOT NULL,
  `etapa_codigo` varchar(20) NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'pendiente',
  `iniciado_en` datetime DEFAULT NULL,
  `completado_en` datetime DEFAULT NULL,
  `responsable_id` int unsigned DEFAULT NULL,
  `notas` text,
  `evidencia_url` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contrato_id_etapa_codigo` (`contrato_id`,`etapa_codigo`),
  KEY `contrato_id` (`contrato_id`),
  CONSTRAINT `fk_etapas_contrato` FOREIGN KEY (`contrato_id`) REFERENCES `contratos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: contratos
CREATE TABLE `contratos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `numero_contrato` varchar(50) DEFAULT NULL,
  `cotizacion_id` int unsigned DEFAULT NULL,
  `institucion_id` int unsigned NOT NULL DEFAULT '1',
  `cliente_id` int unsigned NOT NULL DEFAULT '1',
  `encargado_id` int unsigned DEFAULT NULL,
  `nivel` varchar(50) DEFAULT NULL,
  `aula` varchar(50) DEFAULT NULL,
  `cant_alumnos_inicial` int unsigned NOT NULL DEFAULT '1',
  `monto_total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `monto_pagado` decimal(10,2) NOT NULL DEFAULT '0.00',
  `monto_saldo` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fecha_contrato` date NOT NULL,
  `estado_contrato` varchar(50) NOT NULL DEFAULT 'Activo',
  `observaciones` text,
  `creado_en` datetime DEFAULT NULL,
  `servicios_json` text,
  `agenda_json` text,
  `cuadros_json` text,
  `nombre_colegio` varchar(150) DEFAULT NULL,
  `nombre_seccion` varchar(120) DEFAULT NULL,
  `persona_encargada` varchar(150) DEFAULT NULL,
  `telefono_contacto` varchar(30) DEFAULT NULL,
  `codigo` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contratos_cotizacion_id_unique` (`cotizacion_id`),
  UNIQUE KEY `contratos_codigo_unique` (`codigo`),
  CONSTRAINT `fk_contratos_cotizacion` FOREIGN KEY (`cotizacion_id`) REFERENCES `solicitudes_cotizacion` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: documentos_secuencia
CREATE TABLE `documentos_secuencia` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tipo` varchar(10) NOT NULL,
  `anio` int unsigned NOT NULL,
  `ultimo` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `tipo_anio` (`tipo`,`anio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: eventos_comerciales
CREATE TABLE `eventos_comerciales` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `cotizacion_id` int unsigned DEFAULT NULL,
  `contrato_id` int unsigned DEFAULT NULL,
  `tipo` varchar(50) NOT NULL,
  `detalle` text,
  `usuario_id` int unsigned DEFAULT NULL,
  `creado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cotizacion_id` (`cotizacion_id`),
  KEY `contrato_id` (`contrato_id`),
  KEY `eventos_cotizacion_fecha_index` (`cotizacion_id`,`creado_en`),
  KEY `fk_eventos_usuario` (`usuario_id`),
  CONSTRAINT `fk_eventos_contrato` FOREIGN KEY (`contrato_id`) REFERENCES `contratos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_eventos_cotizacion` FOREIGN KEY (`cotizacion_id`) REFERENCES `solicitudes_cotizacion` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_eventos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: migrations
CREATE TABLE `migrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int NOT NULL,
  `batch` int unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: notificaciones
CREATE TABLE `notificaciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int unsigned DEFAULT NULL,
  `tipo` varchar(50) NOT NULL,
  `titulo` varchar(160) NOT NULL,
  `mensaje` text,
  `enlace` varchar(255) DEFAULT NULL,
  `entidad` varchar(40) DEFAULT NULL,
  `entidad_id` int DEFAULT NULL,
  `leida` int NOT NULL DEFAULT '0',
  `leida_en` datetime DEFAULT NULL,
  `creado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `leida` (`leida`),
  CONSTRAINT `fk_notificaciones_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: personal
CREATE TABLE `personal` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `rol` enum('Dueno','Secretaria','Encargado','Fotografo','Camarografo','Produccion') NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `observaciones` varchar(255) DEFAULT NULL,
  `creado_en` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: portafolios
CREATE TABLE `portafolios` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `titulo` varchar(120) NOT NULL,
  `categoria` varchar(60) NOT NULL,
  `te_ofrecemos` text,
  `obsequios` text,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `orden` int NOT NULL DEFAULT '0',
  `creado_en` datetime DEFAULT NULL,
  `actualizado_en` datetime DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `condiciones` text,
  `descripcion` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: servicios
CREATE TABLE `servicios` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre_item` varchar(100) NOT NULL,
  `descripcion` text,
  `detalle_largo` text,
  `galeria_json` text,
  `etiqueta_destacada` varchar(100) DEFAULT NULL,
  `precio_interno` decimal(10,2) NOT NULL DEFAULT '0.00',
  `portafolio_id` int unsigned DEFAULT NULL,
  `nivel` varchar(40) DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT '1',
  `orden` int DEFAULT '0',
  `medida` varchar(100) DEFAULT NULL,
  `formato` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_servicios_portafolio` (`portafolio_id`),
  CONSTRAINT `fk_servicios_portafolio` FOREIGN KEY (`portafolio_id`) REFERENCES `portafolios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: solicitudes_admin
CREATE TABLE `solicitudes_admin` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `entidad` varchar(40) NOT NULL,
  `entidad_id` int unsigned NOT NULL,
  `accion` varchar(30) NOT NULL,
  `payload_json` text,
  `estado` varchar(20) NOT NULL DEFAULT 'pendiente',
  `solicitado_por` int unsigned DEFAULT NULL,
  `resuelto_por` int unsigned DEFAULT NULL,
  `resuelto_en` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `estado_entidad` (`estado`,`entidad`),
  KEY `fk_solicitudes_admin_solicitante` (`solicitado_por`),
  KEY `fk_solicitudes_admin_resolutor` (`resuelto_por`),
  CONSTRAINT `fk_solicitudes_admin_resolutor` FOREIGN KEY (`resuelto_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitudes_admin_solicitante` FOREIGN KEY (`solicitado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: solicitudes_cotizacion
CREATE TABLE `solicitudes_cotizacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre_colegio` varchar(150) NOT NULL,
  `cantidad_estudiantes` int unsigned NOT NULL,
  `servicios_json` text NOT NULL,
  `precio_unitario` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_seccion` decimal(16,2) NOT NULL DEFAULT '0.00',
  `estado` varchar(30) NOT NULL DEFAULT 'solicitud',
  `dias_vigencia` int unsigned DEFAULT NULL,
  `vence_en` datetime DEFAULT NULL,
  `aprobado_por` int unsigned DEFAULT NULL,
  `pdf_generado_en` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `nombre_seccion` varchar(120) DEFAULT NULL,
  `persona_encargada` varchar(150) DEFAULT NULL,
  `telefono_contacto` varchar(30) DEFAULT NULL,
  `cotizacion_origen_id` int unsigned DEFAULT NULL,
  `distrito` varchar(100) DEFAULT NULL,
  `provincia` varchar(100) DEFAULT NULL,
  `nivel` varchar(30) DEFAULT NULL,
  `tipo_servicio` varchar(40) DEFAULT NULL,
  `observaciones` text,
  `codigo_solicitud` varchar(30) DEFAULT NULL,
  `codigo_cotizacion` varchar(30) DEFAULT NULL,
  `version` int unsigned DEFAULT '1',
  `estado_revision` varchar(20) DEFAULT 'SIN_REVISAR',
  `primera_sesion` datetime DEFAULT NULL,
  `respondido_en` datetime DEFAULT NULL,
  `respondido_por` int unsigned DEFAULT NULL,
  `motivo_decision` text,
  `nombre_promocion` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `solicitudes_codigo_solicitud_unique` (`codigo_solicitud`),
  UNIQUE KEY `solicitudes_codigo_cotizacion_version_unique` (`codigo_cotizacion`,`version`),
  KEY `solicitudes_created_at_index` (`created_at`),
  KEY `solicitudes_estado_revision_index` (`estado_revision`),
  KEY `fk_cotizacion_origen` (`cotizacion_origen_id`),
  CONSTRAINT `fk_cotizacion_origen` FOREIGN KEY (`cotizacion_origen_id`) REFERENCES `solicitudes_cotizacion` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla: usuarios
CREATE TABLE `usuarios` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `personal_id` int unsigned DEFAULT NULL,
  `usuario` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('Dueno','Secretaria','Encargado','Fotografo','Produccion') NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `ultimo_acceso` datetime DEFAULT NULL,
  `creado_en` datetime DEFAULT CURRENT_TIMESTAMP,
  `nombre` varchar(100) DEFAULT '',
  `cargo` varchar(80) DEFAULT '',
  `permisos_json` text,
  `creado_por` int unsigned DEFAULT NULL,
  `debe_cambiar_password` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`),
  KEY `usuarios_personal_id_foreign` (`personal_id`),
  CONSTRAINT `usuarios_personal_id_foreign` FOREIGN KEY (`personal_id`) REFERENCES `personal` (`id`) ON DELETE SET NULL ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

SET FOREIGN_KEY_CHECKS = 1;
