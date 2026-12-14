# Diccionario de datos — PIERO_SYSTEM

**Motor:** MySQL 8.4.9 LTS (InnoDB) · **Base:** `piero_system` · **Collation:** `utf8mb4_0900_ai_ci`

**Fuente:** `information_schema` de la base activa, extraída el 2026-12-11. Sin datos personales.

> Este diccionario describe la **estructura actual** de `piero_system`. Los campos marcados como heredados, no usados o pendientes se documentan tal como existen; no se proponen cambios aquí. La estructura adicional aplicada solo en `piero_system_test` se documenta al final, en la sección «Estructura adicional en `piero_system_test`».

## Resumen

| Métrica | Valor |
|---|---|
| Tablas | 15 |
| Columnas | 178 |
| Índices (nombres distintos) | 44 |
| Claves foráneas | 15 |
| Filas totales actuales | 40 (incluye 26 de `migrations`) |

### Convenciones

- `PK` = clave primaria; `FK` = clave foránea; `UQ` = índice único; `MUL` = índice no único.
- Los montos usan `DECIMAL` con escala 2; no se usan `FLOAT`/`DOUBLE` para dinero.
- Las fechas se almacenan como `DATETIME` o `DATE`; no hay columnas con zona horaria.
- Un default `—` significa que la columna no tiene valor por defecto declarado.

## Tablas

| Tabla | Filas | Columnas | FK | Propósito |
|---|---:|---:|---:|---|
| `usuarios` | 1 | 13 | 1 | Cuentas de acceso al panel administrativo, con rol y permisos en JSON. |
| `personal` | 0 | 7 | 0 | Fichas de personal. No contiene cuentas de acceso por sí misma. |
| `portafolios` | 3 | 12 | 0 | Catálogo comercial publicado en la web (categorías de productos). |
| `servicios` | 6 | 14 | 1 | Ítems de servicio asociados a un portafolio. |
| `solicitudes_cotizacion` | 0 | 31 | 1 | Solicitudes públicas y cotizaciones formales, con versionado y estado comercial. |
| `contratos` | 0 | 24 | 1 | Contratos generados a partir de una cotización aceptada. |
| `contrato_etapas` | 0 | 9 | 1 | Avance operativo del contrato por etapa (5 etapas fijas). |
| `contrato_ajustes` | 0 | 9 | 1 | Adendas y ajustes financieros del contrato. |
| `alumnos` | 0 | 13 | 1 | Registro nominal de alumnos por contrato. Funcionalidad fuera del alcance vigente. |
| `ajuste_alumnos` | 0 | 6 | 2 | Detalle por alumno de las excepciones de precio. |
| `eventos_comerciales` | 0 | 7 | 3 | Bitácora de eventos del flujo comercial. |
| `notificaciones` | 0 | 11 | 1 | Notificaciones internas por usuario. |
| `solicitudes_admin` | 0 | 11 | 2 | Solicitudes de aprobación para acciones sensibles (por ejemplo eliminar cotizaciones). |
| `documentos_secuencia` | 4 | 4 | 0 | Consecutivos documentales por tipo y año. |
| `migrations` | 26 | 7 | 0 | Control interno de migraciones de CodeIgniter (tabla del framework). |

## `usuarios`

Cuentas de acceso al panel administrativo, con rol y permisos en JSON.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 1

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `personal_id` | `int unsigned` | Sí | — | MUL | FK a `personal.id`; `ON DELETE SET NULL`. |
| `usuario` | `varchar(50)` | No | — | UNI | Nombre de usuario único para iniciar sesión. |
| `password_hash` | `varchar(255)` | No | — |  | Hash bcrypt de la contraseña; nunca se muestra ni se documenta su valor. |
| `rol` | `enum('Dueno','Secretaria','Encargado','Fotografo','Produccion')` | No | — |  | Rol de la cuenta (ENUM de 5 valores; `Dueno` es administrador total). |
| `activo` | `tinyint(1)` | No | `1` |  | Indica si el registro está habilitado (1 = sí). |
| `ultimo_acceso` | `datetime` | Sí | — |  | Fecha y hora del último inicio de sesión correcto. |
| `creado_en` | `datetime` | Sí | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | Fecha y hora de creación del registro. |
| `nombre` | `varchar(100)` | Sí | `` |  | Nombre visible de la cuenta. |
| `cargo` | `varchar(80)` | Sí | `` |  | Cargo descriptivo de la cuenta. |
| `permisos_json` | `text` | Sí | — |  | Lista JSON de permisos efectivos de la cuenta. |
| `creado_por` | `int unsigned` | Sí | — |  | FK lógica a `usuarios.id` del creador; sin FK declarada. |
| `debe_cambiar_password` | `tinyint(1)` | No | `0` |  | Obliga a cambiar la contraseña en el siguiente acceso (1 = sí). |

**Índices:**

- `PRIMARY` (único): `id`
- `usuario` (único): `usuario`
- `usuarios_personal_id_foreign` (no único): `personal_id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `usuarios_personal_id_foreign` | `personal_id` | `personal` (`id`) | SET NULL | SET NULL |

**Observaciones verificadas:**

- `password_hash` almacena bcrypt; su valor no se reproduce en ningún documento.
- `permisos_json` se normaliza contra el catálogo de `AdminAccess`; `Dueno` tiene todos los permisos por código.

## `personal`

Fichas de personal. No contiene cuentas de acceso por sí misma.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `nombre` | `varchar(100)` | No | — |  | Nombre del integrante del personal. |
| `celular` | `varchar(20)` | Sí | — |  | Número de celular del personal. |
| `rol` | `enum('Dueno','Secretaria','Encargado','Fotografo','Camarografo','Produccion')` | No | — |  | Rol del personal (ENUM de 6 valores). |
| `activo` | `tinyint(1)` | No | `1` |  | Indica si el registro está habilitado (1 = sí). |
| `observaciones` | `varchar(255)` | Sí | — |  | Notas libres. |
| `creado_en` | `datetime` | Sí | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED | Fecha y hora de creación del registro. |

**Índices:**

- `PRIMARY` (único): `id`

## `portafolios`

Catálogo comercial publicado en la web (categorías de productos).

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 3

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `titulo` | `varchar(120)` | No | — |  | Título del portafolio. |
| `categoria` | `varchar(60)` | No | — |  | Categoría del portafolio. |
| `te_ofrecemos` | `text` | Sí | — |  | Texto de la sección "te ofrecemos"; la app lo separa en líneas. |
| `obsequios` | `text` | Sí | — |  | Texto de obsequios incluidos; la app lo separa en líneas. |
| `activo` | `tinyint(1)` | No | `1` |  | Indica si el registro está habilitado (1 = sí). |
| `orden` | `int` | No | `0` |  | Orden de presentación ascendente. |
| `creado_en` | `datetime` | Sí | — |  | Fecha y hora de creación del registro. |
| `actualizado_en` | `datetime` | Sí | — |  | Fecha y hora de la última actualización. |
| `imagen` | `varchar(255)` | Sí | — |  | Ruta relativa de la imagen en `public/uploads`. |
| `condiciones` | `text` | Sí | — |  | Texto de condiciones comerciales; la app lo separa en líneas. |
| `descripcion` | `text` | Sí | — |  | Descripción visible. |

**Índices:**

- `PRIMARY` (único): `id`

## `servicios`

Ítems de servicio asociados a un portafolio.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 6

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `nombre_item` | `varchar(100)` | No | — |  | Nombre del servicio o ítem del catálogo. |
| `descripcion` | `text` | Sí | — |  | Descripción visible. |
| `detalle_largo` | `text` | Sí | — |  | Descripción extensa del servicio. |
| `galeria_json` | `text` | Sí | — |  | Lista JSON de imágenes de la galería. |
| `etiqueta_destacada` | `varchar(100)` | Sí | — |  | Etiqueta comercial destacada. |
| `precio_interno` | `decimal(10,2)` | No | `0.00` |  | Precio interno de referencia del servicio. |
| `portafolio_id` | `int unsigned` | Sí | — | MUL | FK a `portafolios.id`; puede ser NULL por `ON DELETE SET NULL`. |
| `nivel` | `varchar(40)` | Sí | — |  | Nivel educativo al que aplica el servicio. |
| `imagen` | `varchar(255)` | Sí | — |  | Ruta relativa de la imagen en `public/uploads`. |
| `activo` | `tinyint(1)` | Sí | `1` |  | Indica si el registro está habilitado (1 = sí). |
| `orden` | `int` | Sí | `0` |  | Orden de presentación ascendente. |
| `medida` | `varchar(100)` | Sí | — |  | Medida física del producto. |
| `formato` | `varchar(100)` | Sí | — |  | Formato del producto. |

**Índices:**

- `fk_servicios_portafolio` (no único): `portafolio_id`
- `PRIMARY` (único): `id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_servicios_portafolio` | `portafolio_id` | `portafolios` (`id`) | SET NULL | CASCADE |

## `solicitudes_cotizacion`

Solicitudes públicas y cotizaciones formales, con versionado y estado comercial.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `nombre_colegio` | `varchar(150)` | No | — |  | Nombre de la institución educativa. |
| `cantidad_estudiantes` | `int unsigned` | No | — |  | Cantidad de estudiantes de la solicitud/cotización. |
| `servicios_json` | `text` | No | — |  | Instantánea JSON de los servicios y precios del documento. |
| `precio_unitario` | `decimal(12,2)` | No | `0.00` |  | Precio unitario (suma de servicios) usado en la cotización. |
| `total_seccion` | `decimal(16,2)` | No | `0.00` |  | Total de la sección (`precio_unitario × cantidad_estudiantes`). |
| `estado` | `varchar(30)` | No | `solicitud` |  | Estado comercial: `borrador`, `enviada`, `aceptada`, `rechazada`, `vencida`, `convertida` o `reemplazada`. |
| `dias_vigencia` | `int unsigned` | Sí | — |  | Días de vigencia definidos al enviar la cotización. |
| `vence_en` | `datetime` | Sí | — |  | Fecha y hora de vencimiento de la cotización. |
| `aprobado_por` | `int unsigned` | Sí | — |  | FK lógica a `usuarios.id`; sin FK declarada. |
| `pdf_generado_en` | `datetime` | Sí | — |  | Fecha y hora de la última generación de PDF. |
| `created_at` | `datetime` | Sí | — | MUL | Fecha y hora de creación del registro. |
| `updated_at` | `datetime` | Sí | — |  | Fecha y hora de la última actualización. |
| `nombre_seccion` | `varchar(120)` | Sí | — |  | Sección o aula (por ejemplo `5to A`). |
| `persona_encargada` | `varchar(150)` | Sí | — |  | Persona de contacto de la institución. |
| `telefono_contacto` | `varchar(30)` | Sí | — |  | Teléfono o WhatsApp de contacto (9 dígitos en el formulario público). |
| `cotizacion_origen_id` | `int unsigned` | Sí | — | MUL | FK a la cotización de la que deriva esta versión (autorreferencia). |
| `distrito` | `varchar(100)` | Sí | — |  | Distrito de la institución. |
| `provincia` | `varchar(100)` | Sí | — |  | Provincia de la institución. |
| `nivel` | `varchar(30)` | Sí | — |  | Nivel educativo: `Inicial`, `Primaria` o `Secundaria`. |
| `tipo_servicio` | `varchar(40)` | Sí | — |  | Tipo de servicio solicitado: `Anuario` o `Cuadros`. |
| `observaciones` | `text` | Sí | — |  | Notas libres. |
| `codigo_solicitud` | `varchar(30)` | Sí | — | UNI | Código único de la solicitud (`SOL-AAAA-NNNNNN`). |
| `codigo_cotizacion` | `varchar(30)` | Sí | — | MUL | Código de la cotización formal (`COT-AAAA-NNNNNN`); único por versión. |
| `version` | `int unsigned` | Sí | `1` |  | Versión de la cotización formal (1, 2, 3…). |
| `estado_revision` | `varchar(20)` | Sí | `SIN_REVISAR` | MUL | Estado de revisión: `SIN_REVISAR`, `EN_REVISION`, `REVISADA`. |
| `primera_sesion` | `datetime` | Sí | — |  | Fecha y hora de la primera sesión acordada. |
| `respondido_en` | `datetime` | Sí | — |  | Fecha y hora de la respuesta del cliente. |
| `respondido_por` | `int unsigned` | Sí | — |  | FK lógica a `usuarios.id` que registró la respuesta. |
| `motivo_decision` | `text` | Sí | — |  | Motivo de aceptación o rechazo. |
| `nombre_promocion` | `varchar(120)` | Sí | — |  | Nombre de la promoción. |

**Índices:**

- `fk_cotizacion_origen` (no único): `cotizacion_origen_id`
- `PRIMARY` (único): `id`
- `solicitudes_codigo_cotizacion_version_unique` (único): `codigo_cotizacion,version`
- `solicitudes_codigo_solicitud_unique` (único): `codigo_solicitud`
- `solicitudes_created_at_index` (no único): `created_at`
- `solicitudes_estado_revision_index` (no único): `estado_revision`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_cotizacion_origen` | `cotizacion_origen_id` | `solicitudes_cotizacion` (`id`) | RESTRICT | CASCADE |

**Observaciones verificadas:**

- `aprobado_por` y `respondido_por` no tienen FK declarada.
- La unicidad real es (`codigo_cotizacion`, `version`); `codigo_solicitud` es único.
- Las versiones anteriores se conservan con estado `reemplazada`.

## `contratos`

Contratos generados a partir de una cotización aceptada.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `numero_contrato` | `varchar(50)` | Sí | — |  | Número de contrato; la app usa `codigo` como identificador visible. |
| `cotizacion_id` | `int unsigned` | Sí | — | UNI | FK a `solicitudes_cotizacion.id`; única, un contrato por cotización. |
| `institucion_id` | `int unsigned` | No | `1` |  | Campo heredado con valor fijo 1; no se usa como relación real. |
| `cliente_id` | `int unsigned` | No | `1` |  | Campo heredado con valor fijo 1; no se usa como relación real. |
| `encargado_id` | `int unsigned` | Sí | — |  | Campo heredado; la app no lo completa. |
| `nivel` | `varchar(50)` | Sí | — |  | Nivel educativo heredado de la cotización. |
| `aula` | `varchar(50)` | Sí | — |  | Aula o sección heredada; la app usa `nombre_seccion`. |
| `cant_alumnos_inicial` | `int unsigned` | No | `1` |  | Cantidad de alumnos declarada al crear el contrato. |
| `monto_total` | `decimal(10,2)` | No | `0.00` |  | Monto base del contrato al momento de su creación. |
| `monto_pagado` | `decimal(10,2)` | No | `0.00` |  | Monto abonado; en `piero_system_test` se recalcula desde abonos válidos. En `piero_system` la migración de abonos no está aplicada. |
| `monto_saldo` | `decimal(10,2)` | No | `0.00` |  | Saldo recalculado por la app como `monto_total + suma de impactos de ajustes`. |
| `fecha_contrato` | `date` | No | — |  | Fecha del contrato. |
| `estado_contrato` | `varchar(50)` | No | `Activo` |  | Estado operativo del contrato; por defecto `Activo`. |
| `observaciones` | `text` | Sí | — |  | Notas libres. |
| `creado_en` | `datetime` | Sí | — |  | Fecha y hora de creación del registro. |
| `servicios_json` | `text` | Sí | — |  | Instantánea JSON de los servicios y precios del documento. |
| `agenda_json` | `text` | Sí | — |  | Instantánea JSON de la agenda/sesiones del contrato. |
| `cuadros_json` | `text` | Sí | — |  | Instantánea JSON de la configuración de cuadros/anuarios. |
| `nombre_colegio` | `varchar(150)` | Sí | — |  | Nombre de la institución educativa. |
| `nombre_seccion` | `varchar(120)` | Sí | — |  | Sección o aula (por ejemplo `5to A`). |
| `persona_encargada` | `varchar(150)` | Sí | — |  | Persona de contacto de la institución. |
| `telefono_contacto` | `varchar(30)` | Sí | — |  | Teléfono o WhatsApp de contacto (9 dígitos en el formulario público). |
| `codigo` | `varchar(30)` | Sí | — | UNI | Código único del contrato (`CON-AAAA-NNNNNN`). |

**Índices:**

- `contratos_codigo_unique` (único): `codigo`
- `contratos_cotizacion_id_unique` (único): `cotizacion_id`
- `PRIMARY` (único): `id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_contratos_cotizacion` | `cotizacion_id` | `solicitudes_cotizacion` (`id`) | RESTRICT | CASCADE |

**Observaciones verificadas:**

- `institucion_id` y `cliente_id` son columnas heredadas con valor por defecto 1; no representan una relación activa ni tienen FK.
- `encargado_id`, `nivel` y `aula` no se completan en el flujo actual; la app usa `nombre_colegio`, `nombre_seccion` y `persona_encargada`.
- `monto_pagado` se crea en 0.00 y **ningún controlador lo actualiza**. Por eso "ingresos cobrados" del dashboard siempre sería 0.00.
- `monto_saldo` se recalcula en `ContratoController::recalcularSaldoContrato()` como `monto_total + SUM(contrato_ajustes.impacto_financiero)`.

## `contrato_etapas`

Avance operativo del contrato por etapa (5 etapas fijas).

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `contrato_id` | `int unsigned` | No | — | MUL | FK al contrato relacionado. |
| `etapa_codigo` | `varchar(20)` | No | — |  | Código de etapa: `contrato`, `fotografia`, `edicion`, `cuadros`, `entrega`. |
| `estado` | `varchar(20)` | No | `pendiente` |  | Estado de la etapa: `pendiente`, `en_proceso` o `completada`. |
| `iniciado_en` | `datetime` | Sí | — |  | Fecha y hora de inicio de la etapa. |
| `completado_en` | `datetime` | Sí | — |  | Fecha y hora de finalización de la etapa. |
| `responsable_id` | `int unsigned` | Sí | — |  | FK lógica a `usuarios.id` del responsable; sin FK declarada. |
| `notas` | `text` | Sí | — |  | Notas de la etapa. |
| `evidencia_url` | `varchar(500)` | Sí | — |  | URL o ruta de evidencia de la etapa. |

**Índices:**

- `contrato_id` (no único): `contrato_id`
- `contrato_id_etapa_codigo` (único): `contrato_id,etapa_codigo`
- `PRIMARY` (único): `id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_etapas_contrato` | `contrato_id` | `contratos` (`id`) | RESTRICT | CASCADE |

## `contrato_ajustes`

Adendas y ajustes financieros del contrato.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `contrato_id` | `int unsigned` | No | — | MUL | FK al contrato relacionado. |
| `tipo` | `varchar(30)` | No | — |  | Tipo de ajuste: `alumno_alta`, `alumno_excepcion`, `servicio`, `persona`, entre otros. |
| `motivo` | `varchar(500)` | No | — |  | Motivo textual del ajuste (obligatorio). |
| `detalle_json` | `text` | No | — |  | Detalle estructurado del ajuste en JSON. |
| `impacto_financiero` | `decimal(12,2)` | No | `0.00` |  | Monto que el ajuste suma (positivo) o resta (negativo) al total del contrato. |
| `creado_por` | `int unsigned` | Sí | — |  | FK lógica a `usuarios.id` del autor; sin FK declarada. |
| `creado_en` | `datetime` | Sí | — |  | Fecha y hora de creación del registro. |
| `codigo` | `varchar(30)` | Sí | — | UNI | Código único de la adenda (`ADE-AAAA-NNNNNN`). |

**Índices:**

- `contrato_ajustes_codigo_unique` (único): `codigo`
- `contrato_ajustes_contrato_fecha_index` (no único): `contrato_id,creado_en`
- `contrato_id` (no único): `contrato_id`
- `PRIMARY` (único): `id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_ajustes_contrato` | `contrato_id` | `contratos` (`id`) | RESTRICT | CASCADE |

## `alumnos`

Registro nominal de alumnos por contrato. Funcionalidad fuera del alcance vigente.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `contrato_id` | `int unsigned` | No | — | MUL | FK al contrato relacionado. |
| `codigo_alumno` | `varchar(50)` | Sí | — |  | Código interno opcional del alumno. |
| `nombre_completo` | `varchar(150)` | No | — |  | Nombre completo del alumno (dato personal). |
| `genero` | `varchar(20)` | Sí | — |  | Género declarado del alumno; texto libre, sin catálogo. |
| `numero_lista` | `int` | Sí | — |  | Número de orden del alumno dentro del aula. |
| `tipo_registro` | `varchar(20)` | No | `Regular` |  | Tipo de registro del alumno; por defecto `Regular`. |
| `fecha_incorporacion` | `date` | Sí | — |  | Fecha en que el alumno se incorporó al contrato. |
| `sesion_incorporacion_id` | `int unsigned` | Sí | — |  | Referencia lógica a una sesión de fotografía; sin FK declarada. |
| `precio_aplicado` | `decimal(10,2)` | Sí | — |  | Precio final aplicado al alumno; si es NULL la app usa el precio base del contrato. |
| `incluir_en_cuadro` | `tinyint(1)` | No | `1` |  | Indica si el alumno se incluye en el cuadro/anuario (1 = sí). |
| `estado` | `varchar(20)` | No | `Activo` |  | Estado del alumno; por defecto `Activo`. |
| `observaciones` | `varchar(255)` | Sí | — |  | Notas libres. |

**Índices:**

- `contrato_id` (no único): `contrato_id`
- `PRIMARY` (único): `id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_alumnos_contrato` | `contrato_id` | `contratos` (`id`) | RESTRICT | CASCADE |

**Observaciones verificadas:**

- La funcionalidad de alumnos nominales sigue implementada; el alcance nuevo opera por cantidad de alumnos y conserva las tablas. Su retiro requiere propuesta y autorización.
- `sesion_incorporacion_id` no tiene FK declarada.

## `ajuste_alumnos`

Detalle por alumno de las excepciones de precio.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `ajuste_id` | `int unsigned` | No | — | MUL | FK a `contrato_ajustes.id`: ajuste que originó la excepción. |
| `alumno_id` | `int unsigned` | No | — | MUL | FK a `alumnos.id`: alumno afectado por la excepción. |
| `precio_anterior` | `decimal(10,2)` | No | — |  | Precio por alumno antes del ajuste. |
| `precio_nuevo` | `decimal(10,2)` | No | — |  | Precio por alumno después del ajuste. |
| `delta` | `decimal(12,2)` | No | — |  | Diferencia monetaria aplicada (`precio_nuevo - precio_anterior`). |

**Índices:**

- `ajuste_id` (no único): `ajuste_id`
- `ajuste_id_alumno_id` (único): `ajuste_id,alumno_id`
- `alumno_id` (no único): `alumno_id`
- `PRIMARY` (único): `id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_ajuste_alumnos_ajuste` | `ajuste_id` | `contrato_ajustes` (`id`) | RESTRICT | CASCADE |
| `fk_ajuste_alumnos_alumno` | `alumno_id` | `alumnos` (`id`) | RESTRICT | CASCADE |

## `eventos_comerciales`

Bitácora de eventos del flujo comercial.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `cotizacion_id` | `int unsigned` | Sí | — | MUL | FK a `solicitudes_cotizacion.id`; única, un contrato por cotización. |
| `contrato_id` | `int unsigned` | Sí | — | MUL | FK al contrato relacionado. |
| `tipo` | `varchar(50)` | No | — |  | Tipo de evento comercial (por ejemplo `solicitud_recibida`, `cotizacion_creada`). |
| `detalle` | `text` | Sí | — |  | Detalle JSON del evento comercial. |
| `usuario_id` | `int unsigned` | Sí | — | MUL | FK a `usuarios.id`; puede ser NULL por `ON DELETE SET NULL`. |
| `creado_en` | `datetime` | Sí | — |  | Fecha y hora de creación del registro. |

**Índices:**

- `contrato_id` (no único): `contrato_id`
- `cotizacion_id` (no único): `cotizacion_id`
- `eventos_cotizacion_fecha_index` (no único): `cotizacion_id,creado_en`
- `fk_eventos_usuario` (no único): `usuario_id`
- `PRIMARY` (único): `id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_eventos_contrato` | `contrato_id` | `contratos` (`id`) | SET NULL | CASCADE |
| `fk_eventos_cotizacion` | `cotizacion_id` | `solicitudes_cotizacion` (`id`) | SET NULL | CASCADE |
| `fk_eventos_usuario` | `usuario_id` | `usuarios` (`id`) | SET NULL | CASCADE |

## `notificaciones`

Notificaciones internas por usuario.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `usuario_id` | `int unsigned` | Sí | — | MUL | FK a `usuarios.id`; puede ser NULL por `ON DELETE SET NULL`. |
| `tipo` | `varchar(50)` | No | — |  | Tipo de notificación (por ejemplo `solicitud_recibida`, `solicitud_resuelta`). |
| `titulo` | `varchar(160)` | No | — |  | Título de la notificación. |
| `mensaje` | `text` | Sí | — |  | Cuerpo del mensaje de la notificación. |
| `enlace` | `varchar(255)` | Sí | — |  | Ruta interna a la que apunta la notificación. |
| `entidad` | `varchar(40)` | Sí | — |  | Entidad polimórfica de la notificación; sin FK. |
| `entidad_id` | `int` | Sí | — |  | ID de la entidad referenciada (relación polimórfica, sin FK). |
| `leida` | `int` | No | `0` | MUL | Indica si la notificación fue leída (1 = sí). |
| `leida_en` | `datetime` | Sí | — |  | Fecha y hora de lectura. |
| `creado_en` | `datetime` | Sí | — |  | Fecha y hora de creación del registro. |

**Índices:**

- `leida` (no único): `leida`
- `PRIMARY` (único): `id`
- `usuario_id` (no único): `usuario_id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_notificaciones_usuario` | `usuario_id` | `usuarios` (`id`) | SET NULL | CASCADE |

## `solicitudes_admin`

Solicitudes de aprobación para acciones sensibles (por ejemplo eliminar cotizaciones).

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 0

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `entidad` | `varchar(40)` | No | — |  | Entidad de la solicitud; actualmente solo `cotizacion`. |
| `entidad_id` | `int unsigned` | No | — |  | ID de la entidad referenciada (relación polimórfica, sin FK). |
| `accion` | `varchar(30)` | No | — |  | Acción solicitada: `eliminar` o `editar`. |
| `payload_json` | `text` | Sí | — |  | Datos propuestos del cambio en JSON. |
| `estado` | `varchar(20)` | No | `pendiente` | MUL | Estado de la solicitud administrativa: `pendiente`, `aprobada` o `denegada`. |
| `solicitado_por` | `int unsigned` | Sí | — | MUL | FK a `usuarios.id` que solicita; NULL si la cuenta se elimina. |
| `resuelto_por` | `int unsigned` | Sí | — | MUL | FK a `usuarios.id` que resuelve; NULL si la cuenta se elimina. |
| `resuelto_en` | `datetime` | Sí | — |  | Fecha y hora de resolución. |
| `created_at` | `datetime` | Sí | — |  | Fecha y hora de creación del registro. |
| `updated_at` | `datetime` | Sí | — |  | Fecha y hora de la última actualización. |

**Índices:**

- `estado_entidad` (no único): `estado,entidad`
- `fk_solicitudes_admin_resolutor` (no único): `resuelto_por`
- `fk_solicitudes_admin_solicitante` (no único): `solicitado_por`
- `PRIMARY` (único): `id`

**Claves foráneas:**

| Constraint | Columnas | Referencia | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_solicitudes_admin_resolutor` | `resuelto_por` | `usuarios` (`id`) | SET NULL | CASCADE |
| `fk_solicitudes_admin_solicitante` | `solicitado_por` | `usuarios` (`id`) | SET NULL | CASCADE |

## `documentos_secuencia`

Consecutivos documentales por tipo y año.

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 4

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `int unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `tipo` | `varchar(10)` | No | — | MUL | Tipo de documento: `SOL`, `COT`, `CON` o `ADE`. |
| `anio` | `int unsigned` | No | — |  | Año del consecutivo documental. |
| `ultimo` | `int unsigned` | No | `0` |  | Último número emitido para el tipo y año. |

**Índices:**

- `PRIMARY` (único): `id`
- `tipo_anio` (único): `tipo,anio`

**Observaciones verificadas:**

- Los consecutivos se generan dentro de una transacción con `SELECT … FOR UPDATE` en MySQL.

## `migrations`

Control interno de migraciones de CodeIgniter (tabla del framework).

**Motor:** InnoDB · **Collation:** utf8mb4_0900_ai_ci · **Filas actuales:** 26

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | — | PRI auto_increment | Identificador interno autoincremental (PK). |
| `version` | `varchar(255)` | No | — |  | Versión con marca de tiempo de la migración. |
| `class` | `varchar(255)` | No | — |  | Clase de la migración ejecutada. |
| `group` | `varchar(255)` | No | — |  | Grupo de conexión usado por la migración. |
| `namespace` | `varchar(255)` | No | — |  | Namespace de la clase de migración. |
| `time` | `int` | No | — |  | Marca de tiempo Unix de la migración. |
| `batch` | `int unsigned` | No | — |  | Lote de ejecución de la migración. |

**Índices:**

- `PRIMARY` (único): `id`

**Observaciones verificadas:**

- Tabla de control del framework; no forma parte del modelo de negocio.

---

## Estructura adicional en `piero_system_test`

Aplicada por la migración aditiva `2026-12-11-000001_CreateContratoAbonos.php`. **No existe en `piero_system`.** En pruebas, `piero_system_test` tiene 16 tablas y 27 migraciones.

### `contrato_abonos`

Historial de abonos administrativos por contrato. No hay borrado de filas: las correcciones anulan y reemplazan.

| Campo | Tipo | Nulo | Default | Clave | Descripción |
|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | — | PRI auto_increment | Identificador interno (PK). |
| `contrato_id` | `int unsigned` | No | — | MUL / FK | Contrato asociado (`contratos.id`, `ON DELETE RESTRICT`). |
| `fecha_abono` | `date` | No | — | MUL | Fecha del abono; no futura ni anterior al contrato. |
| `monto` | `decimal(12,2)` | No | — |  | Monto abonado; `CHECK (monto > 0)`. |
| `usuario_id` | `int unsigned` | Sí | `NULL` | MUL / FK | Usuario que registró (`usuarios.id`, `ON DELETE SET NULL`). |
| `observacion` | `varchar(500)` | Sí | `NULL` |  | Referencia administrativa. |
| `estado` | `varchar(20)` | No | `valido` | MUL | `valido` o `anulado` (`CHECK`). |
| `huella` | `char(64)` | No | — | UQ | SHA-256 de contrato, fecha, monto y observación; bloquea duplicados. |
| `anulado_en` | `datetime` | Sí | `NULL` |  | Fecha de anulación. |
| `anulado_por` | `int unsigned` | Sí | `NULL` |  | Usuario que anuló. |
| `motivo_anulacion` | `varchar(500)` | Sí | `NULL` |  | Obligatorio al anular o corregir. |
| `reemplaza_abono_id` | `bigint unsigned` | Sí | `NULL` | MUL / FK | Abono corregido (`contrato_abonos.id`, `ON DELETE RESTRICT`). |
| `creado_en` | `datetime` | No | — |  | Marca de registro. |

**Índices:** `PRIMARY` (`id`), `huella` (único), `contrato_estado_fecha` (`contrato_id`,`estado`,`fecha_abono`) y las FKs.

### Columnas añadidas en pruebas

| Tabla | Columna | Tipo | Descripción |
|---|---|---|---|
| `contratos` | `cant_alumnos_vigente` | `int unsigned` | Cantidad vigente; caché de la inicial más las adendas de cantidad. |
| `contrato_ajustes` | `pdf_generado_en` | `datetime` | Marca de emisión del PDF de adenda. |

