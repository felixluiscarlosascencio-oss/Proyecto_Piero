# Evidencia de migración SQLite → MySQL

**Generado:** 2026-12-11T21:55:11-05:00
**Alcance:** verificación de solo lectura. No se ejecutaron migraciones, `refresh`, `rollback` ni cambios de datos.
**Fuente SQLite (snapshot previo):** `writable/backups/pre_mysql_20261210_215015.db`
**SQLite actual:** `writable/database.db` (conserva los datos de prueba)
**Destino MySQL:** `piero_system` (principal) y `piero_system_test` (pruebas)

## 1. Archivos y huellas

| Archivo | Bytes | SHA-256 |
|---|---:|---|
| `writable/backups/pre_mysql_20261210_215015.db` | 204,800 | `1ae19163ed65c82405f3355ce4077cddf6e2c231b9b860b9931ee537d503b08b` |
| `writable/database.db` | 221,184 | `47a9d0f118a846af50ea6bfa1c58f55aaae120c9c7c30b1f8c347b10a828bde5` |

### Respaldos usados como evidencia

| Archivo | Bytes | SHA-256 |
|---|---|---|
| pre_mysql_20261210_215015.db | 204,800 | 1ae19163ed65c82405f3355ce4077cddf6e2c231b9b860b9931ee537d503b08b |
| pre_transfer_20261210_224156.db | 204,800 | 1ae19163ed65c82405f3355ce4077cddf6e2c231b9b860b9931ee537d503b08b |
| pre_abonos_main_20261211_182740.sql | 29,249 | a7e68e7db117cb0969ad9518f4f5094453de8c4038b47463d9dd50967bb1c7c5 |
| pre_abonos_test_20261211_182740.sql | 29,404 | 49169f8e02e39d563479c20bebc07cde268e82b49ff40b24f238335363c5d52f |

## 2. Conteos por tabla

| Tabla | SQLite snapshot pre-migración | SQLite actual | MySQL principal | MySQL test |
|---|---|---|---|---|
| ajuste_alumnos | 0 | 0 | 0 | 0 |
| alumnos | 0 | 0 | 0 | 0 |
| contrato_abonos | — | — | — | 0 |
| contrato_ajustes | 1 | 1 | 0 | 0 |
| contrato_etapas | 10 | 10 | 5 | 0 |
| contratos | 2 | 2 | 1 | 0 |
| documentos_secuencia | 4 | 4 | 4 | 4 |
| eventos_comerciales | 19 | 19 | 7 | 0 |
| migrations | 25 | 25 | 26 | 27 |
| notificaciones | 124 | 124 | 8 | 0 |
| personal | 0 | 0 | 0 | 0 |
| portafolios | 3 | 3 | 3 | 3 |
| servicios | 6 | 6 | 6 | 6 |
| solicitudes_admin | 2 | 2 | 0 | 0 |
| solicitudes_cotizacion | 10 | 10 | 3 | 0 |
| usuarios | 1 | 1 | 2 | 1 |

**Totales:** snapshot SQLite = **207 filas**; SQLite actual = **207**; MySQL principal = **65**; MySQL test = **41**.

> La base principal contiene actividad posterior a la migración (cotizaciones, contrato, etapas, notificaciones y una cuenta adicional creada después). Por eso sus conteos operativos no deben compararse fila a fila con el snapshot. La migración inicial solo trasladó cuenta administradora, catálogo maestro y secuencias; el resto de datos de prueba de SQLite se conservó en SQLite, no se copió a MySQL.

## 3. Integridad de la cuenta administradora

| Verificación | Resultado |
|---|---|
| Usuario `admin` existe en MySQL | Sí (id 1) |
| Rol | `Dueno` |
| Activo | 1 |
| Longitud del hash bcrypt | 60 caracteres |
| Hash igual entre SQLite snapshot y MySQL | **Sí** |
| Hash igual entre MySQL principal y test | **Sí** |

> El hash no se reproduce en este documento. Solo se verifica su igualdad criptográfica.

## 4. Integridad de datos maestros

| Tabla | Alcance | Filas snapshot | Filas MySQL | ¿Hash SHA-256 igual? |
|---|---|---|---|---|
| usuarios | solo fila admin | 1 | 1 | Sí |
| portafolios | tabla completa | 3 | 3 | Sí |
| servicios | tabla completa | 6 | 6 | No |
| documentos_secuencia | tabla completa | 4 | 4 | No |

### Explicación de las diferencias verificadas

- **`servicios`:** las 6 filas existen; el hash completo difiere porque `detalle_largo` de los 6 servicios está vacío en MySQL, mientras que en SQLite el servicio id 3 tenía un texto de relleno de 85 caracteres. Excluyendo `detalle_largo`, los hashes coinciden: **Sí**.
- **`documentos_secuencia`:** los 4 tipos (`SOL`, `COT`, `CON`, `ADE`) y sus años coinciden; excluyendo `ultimo`, los hashes coinciden: **Sí**. La diferencia en `ultimo` es avance operativo posterior a la migración (por ejemplo, `CON` pasó a 1 tras emitir un contrato).
- **`portafolios`:** 3 de 3 filas con hash idéntico; solo se normalizaron saltos de línea CRLF/LF.
- **`usuarios`:** se compara únicamente la fila `admin`; su hash de fila (incluido `password_hash`) coincide entre SQLite y MySQL.

## 5. Integridad estructural

| Verificación | SQLite snapshot | MySQL principal | MySQL test |
|---|---|---|---|
| Tablas | 15 | 15 | 16 |
| Claves foráneas declaradas | No aplica (SQLite sin enforcement) | 15 | 19 |
| Motor / integridad | SQLite | InnoDB + FKs activas | InnoDB + FKs activas |

**Hallazgo:** MySQL declara y aplica 15 FKs en la base principal y 19 en pruebas, frente a una única FK histórica en SQLite con verificación desactivada. Esto representa una mejora de integridad, no una pérdida de datos.

## 6. Datos de prueba conservados

El snapshot SQLite conserva **207 filas**, incluidas las tablas operativas de prueba (`contratos`, `contrato_etapas`, `eventos_comerciales`, `notificaciones`, `solicitudes_cotizacion`, etc.). La migración a MySQL fue **selectiva y documentada**: solo se trasladaron datos maestros y la cuenta administradora. Los datos operativos de prueba permanecen en SQLite y no se presentan como datos productivos.

## 7. Reproducibilidad

1. Estructura MySQL extraída con `information_schema` y `mysqldump --no-data`.
2. Conteos y hashes calculados con PDO (MySQL y SQLite) en modo solo lectura.
3. Comparaciones normalizadas: saltos de línea CRLF/LF y formato decimal; sin alterar los datos de origen.
4. No se ejecutaron `migrate`, `migrate:refresh`, `migrate:rollback` ni seeders durante esta verificación.
