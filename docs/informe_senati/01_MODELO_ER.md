# Modelo entidad-relación real — PIERO_SYSTEM

**Base:** `piero_system` (MySQL 8.4.9 LTS, InnoDB, `utf8mb4_0900_ai_ci`)
**Fuente:** `information_schema` y `SHOW CREATE TABLE`, extraído el 2026-12-11.
**Alcance:** estructura actual de la base principal. La estructura adicional aplicada solo en `piero_system_test` se describe en la sección 6 y en [`08_ABONOS_Y_SALDOS.md`](08_ABONOS_Y_SALDOS.md).

---

## 1. Diagrama ER (Mermaid)

> El diagrama muestra las 15 tablas reales y las 15 claves foráneas declaradas. Solo se listan los campos principales; el detalle completo está en [`ESQUEMA_ACTUAL_MYSQL.sql`](ESQUEMA_ACTUAL_MYSQL.sql) y en [`02_DICCIONARIO_DATOS.md`](02_DICCIONARIO_DATOS.md).

```mermaid
erDiagram
    personal {
        int id PK
        varchar nombre
        enum rol
        tinyint activo
    }
    usuarios {
        int id PK
        int personal_id FK
        varchar usuario UK
        varchar password_hash
        enum rol
        text permisos_json
        tinyint activo
    }
    portafolios {
        int id PK
        varchar titulo
        varchar categoria
        tinyint activo
        int orden
    }
    servicios {
        int id PK
        int portafolio_id FK
        varchar nombre_item
        decimal precio_interno
        tinyint activo
    }
    solicitudes_cotizacion {
        int id PK
        int cotizacion_origen_id FK
        varchar codigo_solicitud UK
        varchar codigo_cotizacion
        int version
        varchar estado
        varchar estado_revision
        decimal precio_unitario
        decimal total_seccion
        datetime vence_en
    }
    contratos {
        int id PK
        int cotizacion_id FK "UK"
        varchar codigo UK
        decimal monto_total
        decimal monto_pagado
        decimal monto_saldo
        varchar estado_contrato
    }
    contrato_etapas {
        int id PK
        int contrato_id FK
        varchar etapa_codigo
        varchar estado
    }
    contrato_ajustes {
        int id PK
        int contrato_id FK
        varchar tipo
        decimal impacto_financiero
        varchar codigo UK
    }
    alumnos {
        int id PK
        int contrato_id FK
        varchar nombre_completo
        decimal precio_aplicado
        varchar estado
    }
    ajuste_alumnos {
        int id PK
        int ajuste_id FK
        int alumno_id FK
        decimal delta
    }
    eventos_comerciales {
        int id PK
        int cotizacion_id FK
        int contrato_id FK
        int usuario_id FK
        varchar tipo
    }
    notificaciones {
        int id PK
        int usuario_id FK
        varchar tipo
        int leida
    }
    solicitudes_admin {
        int id PK
        int solicitado_por FK
        int resuelto_por FK
        varchar entidad
        int entidad_id
        varchar estado
    }
    documentos_secuencia {
        int id PK
        varchar tipo
        int anio
        int ultimo
    }
    migrations {
        bigint id PK
        varchar version
        varchar class
        int batch
    }

    personal ||--o{ usuarios : "ficha opcional (SET NULL)"
    portafolios ||--o{ servicios : "agrupa (SET NULL)"
    usuarios ||--o{ notificaciones : "recibe (SET NULL)"
    usuarios ||--o{ eventos_comerciales : "registra (SET NULL)"
    usuarios ||--o{ solicitudes_admin : "solicita (SET NULL)"
    usuarios ||--o{ solicitudes_admin : "resuelve (SET NULL)"
    solicitudes_cotizacion ||--o| contratos : "origina"
    solicitudes_cotizacion ||--o{ solicitudes_cotizacion : "versiona (RESTRICT)"
    solicitudes_cotizacion ||--o{ eventos_comerciales : "audita (SET NULL)"
    contratos ||--o{ contrato_etapas : "avanza (RESTRICT)"
    contratos ||--o{ contrato_ajustes : "ajusta (RESTRICT)"
    contratos ||--o{ alumnos : "incluye (RESTRICT)"
    contratos ||--o{ eventos_comerciales : "audita (SET NULL)"
    contrato_ajustes ||--o{ ajuste_alumnos : "detalla (RESTRICT)"
    alumnos ||--o{ ajuste_alumnos : "recibe (RESTRICT)"
```

> `migrations` y `documentos_secuencia` no tienen relaciones: son tablas de control interno.

---

## 2. Relaciones declaradas (15 FKs)

| # | Tabla origen | Columnas | Tabla destino | Cardinalidad | ON DELETE | ON UPDATE |
|---:|---|---|---|---|---|---|
| 1 | `usuarios` | `personal_id` | `personal` | N:1 opcional | SET NULL | SET NULL |
| 2 | `servicios` | `portafolio_id` | `portafolios` | N:1 opcional | SET NULL | CASCADE |
| 3 | `solicitudes_cotizacion` | `cotizacion_origen_id` | `solicitudes_cotizacion` | N:1 opcional (autorreferencia) | RESTRICT | CASCADE |
| 4 | `contratos` | `cotizacion_id` | `solicitudes_cotizacion` | 1:1 opcional (índice único) | RESTRICT | CASCADE |
| 5 | `contrato_etapas` | `contrato_id` | `contratos` | N:1 | RESTRICT | CASCADE |
| 6 | `contrato_ajustes` | `contrato_id` | `contratos` | N:1 | RESTRICT | CASCADE |
| 7 | `alumnos` | `contrato_id` | `contratos` | N:1 | RESTRICT | CASCADE |
| 8 | `ajuste_alumnos` | `ajuste_id` | `contrato_ajustes` | N:1 | RESTRICT | CASCADE |
| 9 | `ajuste_alumnos` | `alumno_id` | `alumnos` | N:1 | RESTRICT | CASCADE |
| 10 | `eventos_comerciales` | `cotizacion_id` | `solicitudes_cotizacion` | N:1 opcional | SET NULL | CASCADE |
| 11 | `eventos_comerciales` | `contrato_id` | `contratos` | N:1 opcional | SET NULL | CASCADE |
| 12 | `eventos_comerciales` | `usuario_id` | `usuarios` | N:1 opcional | SET NULL | CASCADE |
| 13 | `notificaciones` | `usuario_id` | `usuarios` | N:1 opcional | SET NULL | CASCADE |
| 14 | `solicitudes_admin` | `solicitado_por` | `usuarios` | N:1 opcional | SET NULL | CASCADE |
| 15 | `solicitudes_admin` | `resuelto_por` | `usuarios` | N:1 opcional | SET NULL | CASCADE |

No existe ninguna FK con `ON DELETE CASCADE`. Las relaciones con `SET NULL` conservan el registro histórico cuando se elimina la referencia.

---

## 3. Relaciones lógicas sin FK declarada

Estos campos se usan en el código pero **no** tienen restricción de integridad referencial en MySQL:

| Tabla | Campo | Uso real |
|---|---|---|
| `contrato_ajustes` | `creado_por` | Autor de la adenda (ID de usuario). |
| `contrato_etapas` | `responsable_id` | Responsable de la etapa (ID de usuario). |
| `alumnos` | `sesion_incorporacion_id` | Referencia lógica a una sesión; no existe tabla de sesiones. |
| `solicitudes_cotizacion` | `aprobado_por` | Usuario que aprobó; el flujo actual usa `respondido_por`. |
| `solicitudes_cotizacion` | `respondido_por` | Usuario que registró la respuesta. |
| `usuarios` | `creado_por` | Usuario creador de la cuenta. |
| `notificaciones` | `entidad_id` | Relación polimórfica (`entidad` + `entidad_id`). |
| `solicitudes_admin` | `entidad_id` | Relación polimórfica (`entidad` + `entidad_id`). |
| `eventos_comerciales` | `detalle` | JSON libre; no es una relación. |

La validación de estas referencias se hace en la aplicación. No se propone añadir FKs en esta entrega.

---

## 4. Reglas de cardinalidad verificadas en el código

- **Cotización → contrato:** `contratos.cotizacion_id` es `UNIQUE`; una cotización genera como máximo un contrato. `CotizacionController::pasarAContrato()` rechaza duplicados.
- **Cotización → versiones:** una cotización puede tener varias versiones. La versión vigente conserva `estado` comercial; las anteriores pasan a `reemplazada`. La unicidad es (`codigo_cotizacion`, `version`).
- **Contrato → etapas:** al crear el contrato se insertan exactamente 5 etapas (`contrato`, `fotografia`, `edicion`, `cuadros`, `entrega`) mediante `ContratoEtapas::inicializar()`. La etapa `contrato` nace `completada`.
- **Contrato → ajustes:** cada adenda genera una fila en `contrato_ajustes`; el saldo se recalcula sumando `impacto_financiero`.
- **Ajuste → alumnos:** una excepción de precio genera una fila en `ajuste_alumnos` por alumno afectado (unicidad `ajuste_id` + `alumno_id`).
- **Usuario → notificaciones:** se crean notificaciones para todos los administradores en eventos comerciales; al borrar la cuenta quedan con `usuario_id = NULL`.
- **Secuencias:** `documentos_secuencia` es única por (`tipo`, `anio`). No tiene FK; su correlación con los documentos es por código.

---

## 5. Diferencias entre estructura y uso real

| Elemento | Estructura actual | Uso real |
|---|---|---|
| `contratos.institucion_id`, `cliente_id` | `INT UNSIGNED NOT NULL DEFAULT 1` | Heredados; no se usan como relación. |
| `contratos.encargado_id` | `INT UNSIGNED NULL` | No se completa. |
| `contratos.nivel`, `aula` | `VARCHAR` | No se completan; se usan `nombre_colegio`, `nombre_seccion`. |
| `contratos.monto_pagado` | `DECIMAL(10,2) NOT NULL DEFAULT 0.00` | En `piero_system` no se actualiza porque la migración de abonos no se aplicó; en `piero_system_test` se recalcula desde abonos válidos. |
| `alumnos` / `ajuste_alumnos` | Tablas completas con FKs | Funcionalidad implementada pero **fuera del alcance** aprobado (registro por cantidad). Se conservan. |
| `notificaciones.entidad_id`, `solicitudes_admin.entidad_id` | `INT` | Relación polimórfica validada en aplicación. |

> Estas diferencias son hallazgos, no cambios aplicados a la base principal.

---

## 6. Estructura adicional aplicada solo en `piero_system_test`

La migración `2026-12-11-000001_CreateContratoAbonos.php` es **aditiva** y no se aplicó a `piero_system`.

### 6.1 Tabla `contrato_abonos`

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK autoincremental. |
| `contrato_id` | `INT UNSIGNED` | FK a `contratos.id`, `ON DELETE RESTRICT`. |
| `fecha_abono` | `DATE` | Obligatoria. |
| `monto` | `DECIMAL(12,2)` | `CHECK (monto > 0)`. |
| `usuario_id` | `INT UNSIGNED NULL` | FK a `usuarios.id`, `ON DELETE SET NULL`. |
| `observacion` | `VARCHAR(500) NULL` | Referencia administrativa. |
| `estado` | `VARCHAR(20)` | `valido` o `anulado`. |
| `huella` | `CHAR(64)` | SHA-256 único; evita duplicados. |
| `anulado_en` / `anulado_por` | `DATETIME` / `INT UNSIGNED` | Auditoría de anulación. |
| `motivo_anulacion` | `VARCHAR(500)` | Obligatorio al anular o corregir. |
| `reemplaza_abono_id` | `BIGINT UNSIGNED` | FK autorreferente para correcciones trazables. |
| `creado_en` | `DATETIME` | Marca de registro. |

### 6.2 Columnas añadidas

| Tabla | Columna | Uso |
|---|---|---|
| `contratos` | `cant_alumnos_vigente INT UNSIGNED` | Caché de la cantidad; la fuente es la inicial más las adendas de cantidad. |
| `contrato_ajustes` | `pdf_generado_en DATETIME` | Marca de emisión del PDF de adenda. |

### 6.3 Relaciones nuevas en prueba

| # | Tabla origen | Columnas | Tabla destino | Cardinalidad | ON DELETE |
|---:|---|---|---|---|---|
| 1 | `contrato_abonos` | `contrato_id` | `contratos` | N:1 | RESTRICT |
| 2 | `contrato_abonos` | `usuario_id` | `usuarios` | N:1 opcional | SET NULL |
| 3 | `contrato_abonos` | `anulado_por` | `usuarios` | N:1 opcional | SET NULL |
| 4 | `contrato_abonos` | `reemplaza_abono_id` | `contrato_abonos` | N:1 opcional (autorreferencia) | SET NULL |

Con estas relaciones, `piero_system_test` tiene **19 FKs** y **16 tablas**. La base principal conserva **15 tablas** y **15 FKs**.
