# PIERO_SYSTEM — Estructura definitiva en MySQL 8.4.9 LTS

Generado desde `information_schema` de `piero_system`. Motor: InnoDB. Charset: utf8mb4. Collation: utf8mb4_0900_ai_ci.

## Tablas (15)

| Tabla | Motor | Collation | Filas actuales | Columnas |
|---|---|---|---:|---:|
| `ajuste_alumnos` | InnoDB | utf8mb4_0900_ai_ci | 0 | 6 |
| `alumnos` | InnoDB | utf8mb4_0900_ai_ci | 0 | 13 |
| `contrato_ajustes` | InnoDB | utf8mb4_0900_ai_ci | 0 | 9 |
| `contrato_etapas` | InnoDB | utf8mb4_0900_ai_ci | 0 | 9 |
| `contratos` | InnoDB | utf8mb4_0900_ai_ci | 0 | 24 |
| `documentos_secuencia` | InnoDB | utf8mb4_0900_ai_ci | 4 | 4 |
| `eventos_comerciales` | InnoDB | utf8mb4_0900_ai_ci | 0 | 7 |
| `migrations` | InnoDB | utf8mb4_0900_ai_ci | 26 | 7 |
| `notificaciones` | InnoDB | utf8mb4_0900_ai_ci | 0 | 11 |
| `personal` | InnoDB | utf8mb4_0900_ai_ci | 0 | 7 |
| `portafolios` | InnoDB | utf8mb4_0900_ai_ci | 3 | 12 |
| `servicios` | InnoDB | utf8mb4_0900_ai_ci | 6 | 14 |
| `solicitudes_admin` | InnoDB | utf8mb4_0900_ai_ci | 0 | 11 |
| `solicitudes_cotizacion` | InnoDB | utf8mb4_0900_ai_ci | 0 | 31 |
| `usuarios` | InnoDB | utf8mb4_0900_ai_ci | 1 | 13 |

## Columnas y claves

### `ajuste_alumnos`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `ajuste_id` | int unsigned | No | MUL | — |
| `alumno_id` | int unsigned | No | MUL | — |
| `precio_anterior` | decimal(10,2) | No | — | — |
| `precio_nuevo` | decimal(10,2) | No | — | — |
| `delta` | decimal(12,2) | No | — | — |

Índices: `ajuste_id` (no único: ajuste_id); `ajuste_id_alumno_id` (UNIQUE: ajuste_id,alumno_id); `alumno_id` (no único: alumno_id); `PRIMARY` (UNIQUE: id).

### `alumnos`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `contrato_id` | int unsigned | No | MUL | — |
| `codigo_alumno` | varchar(50) | Sí | — | — |
| `nombre_completo` | varchar(150) | No | — | — |
| `genero` | varchar(20) | Sí | — | — |
| `numero_lista` | int | Sí | — | — |
| `tipo_registro` | varchar(20) | No | — | Regular |
| `fecha_incorporacion` | date | Sí | — | — |
| `sesion_incorporacion_id` | int unsigned | Sí | — | — |
| `precio_aplicado` | decimal(10,2) | Sí | — | — |
| `incluir_en_cuadro` | tinyint(1) | No | — | 1 |
| `estado` | varchar(20) | No | — | Activo |
| `observaciones` | varchar(255) | Sí | — | — |

Índices: `contrato_id` (no único: contrato_id); `PRIMARY` (UNIQUE: id).

### `contrato_ajustes`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `contrato_id` | int unsigned | No | MUL | — |
| `tipo` | varchar(30) | No | — | — |
| `motivo` | varchar(500) | No | — | — |
| `detalle_json` | text | No | — | — |
| `impacto_financiero` | decimal(12,2) | No | — | 0.00 |
| `creado_por` | int unsigned | Sí | — | — |
| `creado_en` | datetime | Sí | — | — |
| `codigo` | varchar(30) | Sí | UNI | — |

Índices: `contrato_ajustes_codigo_unique` (UNIQUE: codigo); `contrato_ajustes_contrato_fecha_index` (no único: contrato_id,creado_en); `contrato_id` (no único: contrato_id); `PRIMARY` (UNIQUE: id).

### `contrato_etapas`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `contrato_id` | int unsigned | No | MUL | — |
| `etapa_codigo` | varchar(20) | No | — | — |
| `estado` | varchar(20) | No | — | pendiente |
| `iniciado_en` | datetime | Sí | — | — |
| `completado_en` | datetime | Sí | — | — |
| `responsable_id` | int unsigned | Sí | — | — |
| `notas` | text | Sí | — | — |
| `evidencia_url` | varchar(500) | Sí | — | — |

Índices: `contrato_id` (no único: contrato_id); `contrato_id_etapa_codigo` (UNIQUE: contrato_id,etapa_codigo); `PRIMARY` (UNIQUE: id).

### `contratos`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `numero_contrato` | varchar(50) | Sí | — | — |
| `cotizacion_id` | int unsigned | Sí | UNI | — |
| `institucion_id` | int unsigned | No | — | 1 |
| `cliente_id` | int unsigned | No | — | 1 |
| `encargado_id` | int unsigned | Sí | — | — |
| `nivel` | varchar(50) | Sí | — | — |
| `aula` | varchar(50) | Sí | — | — |
| `cant_alumnos_inicial` | int unsigned | No | — | 1 |
| `monto_total` | decimal(10,2) | No | — | 0.00 |
| `monto_pagado` | decimal(10,2) | No | — | 0.00 |
| `monto_saldo` | decimal(10,2) | No | — | 0.00 |
| `fecha_contrato` | date | No | — | — |
| `estado_contrato` | varchar(50) | No | — | Activo |
| `observaciones` | text | Sí | — | — |
| `creado_en` | datetime | Sí | — | — |
| `servicios_json` | text | Sí | — | — |
| `agenda_json` | text | Sí | — | — |
| `cuadros_json` | text | Sí | — | — |
| `nombre_colegio` | varchar(150) | Sí | — | — |
| `nombre_seccion` | varchar(120) | Sí | — | — |
| `persona_encargada` | varchar(150) | Sí | — | — |
| `telefono_contacto` | varchar(30) | Sí | — | — |
| `codigo` | varchar(30) | Sí | UNI | — |

Índices: `contratos_codigo_unique` (UNIQUE: codigo); `contratos_cotizacion_id_unique` (UNIQUE: cotizacion_id); `PRIMARY` (UNIQUE: id).

### `documentos_secuencia`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `tipo` | varchar(10) | No | MUL | — |
| `anio` | int unsigned | No | — | — |
| `ultimo` | int unsigned | No | — | 0 |

Índices: `PRIMARY` (UNIQUE: id); `tipo_anio` (UNIQUE: tipo,anio).

### `eventos_comerciales`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `cotizacion_id` | int unsigned | Sí | MUL | — |
| `contrato_id` | int unsigned | Sí | MUL | — |
| `tipo` | varchar(50) | No | — | — |
| `detalle` | text | Sí | — | — |
| `usuario_id` | int unsigned | Sí | MUL | — |
| `creado_en` | datetime | Sí | — | — |

Índices: `contrato_id` (no único: contrato_id); `cotizacion_id` (no único: cotizacion_id); `eventos_cotizacion_fecha_index` (no único: cotizacion_id,creado_en); `fk_eventos_usuario` (no único: usuario_id); `PRIMARY` (UNIQUE: id).

### `migrations`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | No | PRI | — |
| `version` | varchar(255) | No | — | — |
| `class` | varchar(255) | No | — | — |
| `group` | varchar(255) | No | — | — |
| `namespace` | varchar(255) | No | — | — |
| `time` | int | No | — | — |
| `batch` | int unsigned | No | — | — |

Índices: `PRIMARY` (UNIQUE: id).

### `notificaciones`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int | No | PRI | — |
| `usuario_id` | int unsigned | Sí | MUL | — |
| `tipo` | varchar(50) | No | — | — |
| `titulo` | varchar(160) | No | — | — |
| `mensaje` | text | Sí | — | — |
| `enlace` | varchar(255) | Sí | — | — |
| `entidad` | varchar(40) | Sí | — | — |
| `entidad_id` | int | Sí | — | — |
| `leida` | int | No | MUL | 0 |
| `leida_en` | datetime | Sí | — | — |
| `creado_en` | datetime | Sí | — | — |

Índices: `leida` (no único: leida); `PRIMARY` (UNIQUE: id); `usuario_id` (no único: usuario_id).

### `personal`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `nombre` | varchar(100) | No | — | — |
| `celular` | varchar(20) | Sí | — | — |
| `rol` | enum('Dueno','Secretaria','Encargado','Fotografo','Camarografo','Produccion') | No | — | — |
| `activo` | tinyint(1) | No | — | 1 |
| `observaciones` | varchar(255) | Sí | — | — |
| `creado_en` | datetime | Sí | — | CURRENT_TIMESTAMP |

Índices: `PRIMARY` (UNIQUE: id).

### `portafolios`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `titulo` | varchar(120) | No | — | — |
| `categoria` | varchar(60) | No | — | — |
| `te_ofrecemos` | text | Sí | — | — |
| `obsequios` | text | Sí | — | — |
| `activo` | tinyint(1) | No | — | 1 |
| `orden` | int | No | — | 0 |
| `creado_en` | datetime | Sí | — | — |
| `actualizado_en` | datetime | Sí | — | — |
| `imagen` | varchar(255) | Sí | — | — |
| `condiciones` | text | Sí | — | — |
| `descripcion` | text | Sí | — | — |

Índices: `PRIMARY` (UNIQUE: id).

### `servicios`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `nombre_item` | varchar(100) | No | — | — |
| `descripcion` | text | Sí | — | — |
| `detalle_largo` | text | Sí | — | — |
| `galeria_json` | text | Sí | — | — |
| `etiqueta_destacada` | varchar(100) | Sí | — | — |
| `precio_interno` | decimal(10,2) | No | — | 0.00 |
| `portafolio_id` | int unsigned | Sí | MUL | — |
| `nivel` | varchar(40) | Sí | — | — |
| `imagen` | varchar(255) | Sí | — | — |
| `activo` | tinyint(1) | Sí | — | 1 |
| `orden` | int | Sí | — | 0 |
| `medida` | varchar(100) | Sí | — | — |
| `formato` | varchar(100) | Sí | — | — |

Índices: `fk_servicios_portafolio` (no único: portafolio_id); `PRIMARY` (UNIQUE: id).

### `solicitudes_admin`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `entidad` | varchar(40) | No | — | — |
| `entidad_id` | int unsigned | No | — | — |
| `accion` | varchar(30) | No | — | — |
| `payload_json` | text | Sí | — | — |
| `estado` | varchar(20) | No | MUL | pendiente |
| `solicitado_por` | int unsigned | Sí | MUL | — |
| `resuelto_por` | int unsigned | Sí | MUL | — |
| `resuelto_en` | datetime | Sí | — | — |
| `created_at` | datetime | Sí | — | — |
| `updated_at` | datetime | Sí | — | — |

Índices: `estado_entidad` (no único: estado,entidad); `fk_solicitudes_admin_resolutor` (no único: resuelto_por); `fk_solicitudes_admin_solicitante` (no único: solicitado_por); `PRIMARY` (UNIQUE: id).

### `solicitudes_cotizacion`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `nombre_colegio` | varchar(150) | No | — | — |
| `cantidad_estudiantes` | int unsigned | No | — | — |
| `servicios_json` | text | No | — | — |
| `precio_unitario` | decimal(12,2) | No | — | 0.00 |
| `total_seccion` | decimal(16,2) | No | — | 0.00 |
| `estado` | varchar(30) | No | — | solicitud |
| `dias_vigencia` | int unsigned | Sí | — | — |
| `vence_en` | datetime | Sí | — | — |
| `aprobado_por` | int unsigned | Sí | — | — |
| `pdf_generado_en` | datetime | Sí | — | — |
| `created_at` | datetime | Sí | MUL | — |
| `updated_at` | datetime | Sí | — | — |
| `nombre_seccion` | varchar(120) | Sí | — | — |
| `persona_encargada` | varchar(150) | Sí | — | — |
| `telefono_contacto` | varchar(30) | Sí | — | — |
| `cotizacion_origen_id` | int unsigned | Sí | MUL | — |
| `distrito` | varchar(100) | Sí | — | — |
| `provincia` | varchar(100) | Sí | — | — |
| `nivel` | varchar(30) | Sí | — | — |
| `tipo_servicio` | varchar(40) | Sí | — | — |
| `observaciones` | text | Sí | — | — |
| `codigo_solicitud` | varchar(30) | Sí | UNI | — |
| `codigo_cotizacion` | varchar(30) | Sí | MUL | — |
| `version` | int unsigned | Sí | — | 1 |
| `estado_revision` | varchar(20) | Sí | MUL | SIN_REVISAR |
| `primera_sesion` | datetime | Sí | — | — |
| `respondido_en` | datetime | Sí | — | — |
| `respondido_por` | int unsigned | Sí | — | — |
| `motivo_decision` | text | Sí | — | — |
| `nombre_promocion` | varchar(120) | Sí | — | — |

Índices: `fk_cotizacion_origen` (no único: cotizacion_origen_id); `PRIMARY` (UNIQUE: id); `solicitudes_codigo_cotizacion_version_unique` (UNIQUE: codigo_cotizacion,version); `solicitudes_codigo_solicitud_unique` (UNIQUE: codigo_solicitud); `solicitudes_created_at_index` (no único: created_at); `solicitudes_estado_revision_index` (no único: estado_revision).

### `usuarios`

| Columna | Tipo | Nulo | Clave | Default |
|---|---|---|---|---|
| `id` | int unsigned | No | PRI | — |
| `personal_id` | int unsigned | Sí | MUL | — |
| `usuario` | varchar(50) | No | UNI | — |
| `password_hash` | varchar(255) | No | — | — |
| `rol` | enum('Dueno','Secretaria','Encargado','Fotografo','Produccion') | No | — | — |
| `activo` | tinyint(1) | No | — | 1 |
| `ultimo_acceso` | datetime | Sí | — | — |
| `creado_en` | datetime | Sí | — | CURRENT_TIMESTAMP |
| `nombre` | varchar(100) | Sí | — |  |
| `cargo` | varchar(80) | Sí | — |  |
| `permisos_json` | text | Sí | — | — |
| `creado_por` | int unsigned | Sí | — | — |
| `debe_cambiar_password` | tinyint(1) | No | — | 0 |

Índices: `PRIMARY` (UNIQUE: id); `usuario` (UNIQUE: usuario); `usuarios_personal_id_foreign` (no único: personal_id).

## Claves foráneas (15)

| Tabla | Columna(s) | Referencia | ON DELETE | ON UPDATE | Restricción |
|---|---|---|---|---|---|
| `ajuste_alumnos` | ajuste_id | `contrato_ajustes`(id) | RESTRICT | CASCADE | `fk_ajuste_alumnos_ajuste` |
| `ajuste_alumnos` | alumno_id | `alumnos`(id) | RESTRICT | CASCADE | `fk_ajuste_alumnos_alumno` |
| `alumnos` | contrato_id | `contratos`(id) | RESTRICT | CASCADE | `fk_alumnos_contrato` |
| `contrato_ajustes` | contrato_id | `contratos`(id) | RESTRICT | CASCADE | `fk_ajustes_contrato` |
| `contrato_etapas` | contrato_id | `contratos`(id) | RESTRICT | CASCADE | `fk_etapas_contrato` |
| `contratos` | cotizacion_id | `solicitudes_cotizacion`(id) | RESTRICT | CASCADE | `fk_contratos_cotizacion` |
| `eventos_comerciales` | contrato_id | `contratos`(id) | SET NULL | CASCADE | `fk_eventos_contrato` |
| `eventos_comerciales` | cotizacion_id | `solicitudes_cotizacion`(id) | SET NULL | CASCADE | `fk_eventos_cotizacion` |
| `eventos_comerciales` | usuario_id | `usuarios`(id) | SET NULL | CASCADE | `fk_eventos_usuario` |
| `notificaciones` | usuario_id | `usuarios`(id) | SET NULL | CASCADE | `fk_notificaciones_usuario` |
| `servicios` | portafolio_id | `portafolios`(id) | SET NULL | CASCADE | `fk_servicios_portafolio` |
| `solicitudes_admin` | resuelto_por | `usuarios`(id) | SET NULL | CASCADE | `fk_solicitudes_admin_resolutor` |
| `solicitudes_admin` | solicitado_por | `usuarios`(id) | SET NULL | CASCADE | `fk_solicitudes_admin_solicitante` |
| `solicitudes_cotizacion` | cotizacion_origen_id | `solicitudes_cotizacion`(id) | RESTRICT | CASCADE | `fk_cotizacion_origen` |
| `usuarios` | personal_id | `personal`(id) | SET NULL | SET NULL | `usuarios_personal_id_foreign` |
