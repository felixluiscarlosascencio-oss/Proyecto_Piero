-- =====================================================================
-- PIERO_SYSTEM - Esquema real (solo estructura, sin datos)
-- Base de datos: piero_system_test
-- Generado: 2026-12-11T21:55:11-05:00
-- Motor: MySQL 8.4 LTS / InnoDB / utf8mb4_0900_ai_ci
-- Tablas: 16 | Columnas: 193 | FKs: 19
-- Base de pruebas: incluye la migración aditiva de abonos.
-- No contiene datos, contraseñas ni credenciales de conexión.
-- =====================================================================


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contrato_abonos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `contrato_id` int unsigned NOT NULL,
  `fecha_abono` date NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `usuario_id` int unsigned DEFAULT NULL,
  `observacion` varchar(500) DEFAULT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'valido',
  `huella` char(64) NOT NULL,
  `anulado_en` datetime DEFAULT NULL,
  `anulado_por` int unsigned DEFAULT NULL,
  `motivo_anulacion` varchar(500) DEFAULT NULL,
  `reemplaza_abono_id` bigint unsigned DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contrato_abonos_huella_unique` (`huella`),
  KEY `contrato_abonos_contrato_estado_fecha` (`contrato_id`,`estado`,`fecha_abono`),
  KEY `contrato_abonos_usuario` (`usuario_id`),
  KEY `contrato_abonos_anulado_por` (`anulado_por`),
  KEY `contrato_abonos_reemplaza` (`reemplaza_abono_id`),
  CONSTRAINT `fk_contrato_abonos_anulado_por` FOREIGN KEY (`anulado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_contrato_abonos_contrato` FOREIGN KEY (`contrato_id`) REFERENCES `contratos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_contrato_abonos_reemplaza` FOREIGN KEY (`reemplaza_abono_id`) REFERENCES `contrato_abonos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_contrato_abonos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_contrato_abonos_estado` CHECK ((`estado` in (_utf8mb4'valido',_utf8mb4'anulado'))),
  CONSTRAINT `chk_contrato_abonos_monto` CHECK ((`monto` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contrato_ajustes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `contrato_id` int unsigned NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `motivo` varchar(500) NOT NULL,
  `detalle_json` text NOT NULL,
  `impacto_financiero` decimal(12,2) NOT NULL DEFAULT '0.00',
  `creado_por` int unsigned DEFAULT NULL,
  `creado_en` datetime DEFAULT NULL,
  `pdf_generado_en` datetime DEFAULT NULL,
  `codigo` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contrato_ajustes_codigo_unique` (`codigo`),
  KEY `contrato_id` (`contrato_id`),
  KEY `contrato_ajustes_contrato_fecha_index` (`contrato_id`,`creado_en`),
  CONSTRAINT `fk_ajustes_contrato` FOREIGN KEY (`contrato_id`) REFERENCES `contratos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
  `cant_alumnos_vigente` int unsigned NOT NULL DEFAULT '0',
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `documentos_secuencia` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tipo` varchar(10) NOT NULL,
  `anio` int unsigned NOT NULL,
  `ultimo` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `tipo_anio` (`tipo`,`anio`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int NOT NULL,
  `batch` int unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

