# PIERO_SYSTEM — Informe técnico de migración a MySQL 8.4.9 LTS

**Fecha:** 2026-12-10
**Estado:** migración ejecutada y validada. Conexión activa: MySQL (`piero_system`).
**Alcance:** migración de motor y base limpia; sin funcionalidades nuevas.
**Sin commits ni push.** El respaldo de SQLite se conserva intacto.

---

## 1. Resultado general

| Elemento | Resultado |
|---|---|
| MySQL Community Server | 8.4.9 LTS, InnoDB |
| Bases | `piero_system` (principal) y `piero_system_test` (pruebas) |
| Usuario de aplicación | `piero_app` (sin root) |
| Charset / collation | `utf8mb4` / `utf8mb4_0900_ai_ci` |
| Tablas | 15 |
| Columnas | 178 |
| Índices | 51 |
| Claves foráneas | 15 |
| Migraciones aplicadas | 26 registros (25 históricas + integridad) |
| Seeders | `MasterDataSeeder`, `SequenceSeeder` |
| Cuenta administradora | conservada, hash bcrypt idéntico |
| Datos maestros | 6 servicios + 3 portafolios |
| Datos operativos de prueba | no transferidos |
| Pruebas funcionales | 23/23 aprobadas |

La estructura completa, columna por columna, está en
[`ESTRUCTURA_DEFINITIVA.md`](ESTRUCTURA_DEFINITIVA.md).

---

## 2. Qué se conservó y qué no

### 2.1 Cuenta administradora

Se copió desde SQLite a MySQL con los mismos valores:

- `id = 1`, usuario `admin`, rol `Dueno`, `activo = 1`.
- `password_hash` bcrypt `$2y$` de 60 caracteres: **idéntico, sin regenerar ni mostrar**.
- `permisos_json`, `personal_id`, `creado_en`, `nombre`, `cargo` y estado: idénticos.
- No existe columna de correo en `usuarios`; no se inventó ningún dato.

Verificación: comparación campo por campo entre SQLite y MySQL → todas iguales.
El mecanismo de login (`password_verify` + sesión + permisos) se probó con un usuario
temporal y luego se eliminó. La contraseña original no se solicitó, descifró ni mostró.

### 2.2 Datos maestros

- **3 portafolios**: `Cuadros Inicial`, `Cuadros Primaria y Secundaria`, `Anuarios`.
- **6 servicios** (ids 3–8): textos, precios, etiquetas, medidas y rutas de imagen.
- Comparación campo por campo contra SQLite: **idénticos** (incluidos saltos CRLF).
- `servicios.id = 3`: se eliminó el texto de prueba `aSSSS…` de `detalle_largo` (decisión aprobada); el resto del servicio se conserva.
- Las 6 imágenes referenciadas existen en `public/uploads/servicios/`.

### 2.3 No transferido

Cotizaciones, contratos, etapas, adendas, alumnos, ajustes, notificaciones, eventos y
solicitudes administrativas de prueba. Tampoco los 49 registros huérfanos detectados
en SQLite. La base nueva no contiene huérfanos.

### 2.4 Secuencias documentales

`SOL-2026`, `COT-2026`, `CON-2026`, `ADE-2026` inician en `0`.
Los códigos se generan con `DocumentoCodigo` (`TIPO-AAAA-000000`), sin cambios.

---

## 3. Cambios implementados

| Archivo | Cambio |
|---|---|
| `app/Config/Database.php` | Grupos `mysql` y `mysql_test` (MySQLi, utf8mb4, `utf8mb4_0900_ai_ci`). `default` sigue tomando sus valores de `.env`. |
| `.env` (local, no versionado) | Conexión activa a MySQL `piero_system`; credenciales de `piero_app`; grupos de prueba. |
| `.env.example` | Plantilla MySQL sin credenciales; alternativa SQLite comentada. |
| `app/Database/Migrations/2026-10-31-000001_AddCommerceRequestFields.php` | Se retiraron 5 servicios embebidos: la migración solo crea estructura. |
| `app/Database/Migrations/2026-12-04-000001_CreatePortafoliosCatalog.php` | Se retiraron 3 portafolios y limpieza de datos embebidos. |
| `app/Database/Migrations/2026-11-20-000001_ProfessionalizeCommercialModule.php` | Se retiró `seedSequences()`. |
| `app/Database/Migrations/2026-11-20-000002_FixCommercialDocumentCodes.php` | Se retiró `recalcularSecuencias()`. |
| `app/Database/Migrations/2026-10-17-204443_CreateUsuariosTable.php` | `DEFAULT CURRENT_TIMESTAMP` real en `creado_en` (`RawSql`). |
| `app/Database/Migrations/2026-10-17-204443_CreatePersonalTable.php` | `DEFAULT CURRENT_TIMESTAMP` real en `creado_en` (`RawSql`). |
| `app/Database/Migrations/2026-12-10-000001_AddIntegrityConstraints.php` | Nuevas FKs, columnas compatibles y normalización de `usuario_id`. Solo MySQLi. |
| `app/Database/Seeds/MasterDataSeeder.php` | Catálogo real idempotente (3 portafolios + 6 servicios). |
| `app/Database/Seeds/SequenceSeeder.php` | Secuencias del año en 0, idempotente. |
| `app/Commands/DbMigrateGroup.php` | Migra un grupo de conexión real (`-g`). Evita el comportamiento de `migrate -g` en CI 4.7, que no reconecta. |
| `app/Commands/DbSeedGroup.php` | Ejecuta un seeder sobre un grupo de conexión real. |
| `docs/migracion_mysql/*` | Inventario, estrategia, estructura e informe. |

### Hallazgos corregidos durante la migración

1. **`migrate -g` no cambiaba de conexión** en CodeIgniter 4.7.5: seguía usando SQLite.
   Se corrigió con un comando propio que construye el `MigrationRunner` con el grupo real.
2. **`FieldExists()` con caché obsoleta** para columnas añadidas con `addColumn` en el mismo lote.
   La migración de integridad consulta `information_schema` para evitar que se omitieran FKs.
3. **Tipo incompatible**: `notificaciones.usuario_id` era `INTEGER` con signo frente a
   `usuarios.id` `INT UNSIGNED`. Se normalizó a `INT UNSIGNED NULL`.
4. **`solicitudes_admin.solicitado_por`** era `NOT NULL`; se volvió nullable para `ON DELETE SET NULL`.
5. **Defaults perdidos**: SQLite tenía `DEFAULT CURRENT_TIMESTAMP` en `usuarios.creado_en` y
   `personal.creado_en`; ahora MySQL también.

---

## 4. Estructura y relaciones

- 15 tablas, todas InnoDB y `utf8mb4_0900_ai_ci`.
- 178 columnas, 51 índices, 15 claves foráneas.
- Columnas monetarias con precisión explícita: `DECIMAL(10,2)`, `(12,2)`, `(16,2)`.
- `usuarios.rol` conserva el `ENUM` con el valor `Dueno`.

### 4.1 Política de claves foráneas

| Relación | ON DELETE | Justificación |
|---|---|---|
| `contratos → solicitudes_cotizacion` | RESTRICT | Un contrato no debe perder su cotización origen. |
| `solicitudes_cotizacion → solicitudes_cotizacion` | RESTRICT | Conservar la cadena de versiones. |
| `contrato_etapas → contratos` | RESTRICT | Trazabilidad operativa. |
| `contrato_ajustes → contratos` | RESTRICT | Historial de adendas. |
| `alumnos → contratos` | RESTRICT | Trazabilidad del alumnado. |
| `ajuste_alumnos → contrato_ajustes` / `alumnos` | RESTRICT | Detalle histórico de ajustes. |
| `usuarios → personal` | SET NULL | La cuenta sobrevive sin ficha de personal. |
| `servicios → portafolios` | SET NULL | El servicio sobrevive si se elimina el portafolio. |
| `notificaciones → usuarios` | SET NULL | Notificación histórica sin usuario. |
| `eventos_comerciales → cotizaciones/contratos/usuarios` | SET NULL | Auditoría comercial conservada. |
| `solicitudes_admin → usuarios` | SET NULL | Historial de aprobación. |

`ON UPDATE CASCADE` solo aplica a claves internas; los IDs no se modifican en la operación normal.

No se usa `ON DELETE CASCADE` en cotizaciones, contratos, etapas, adendas ni alumnos.

Las referencias polimórficas (`notificaciones.entidad_id`, `solicitudes_admin.entidad/entidad_id`)
no admiten FK convencional; se mantiene su validación en aplicación.

---

## 5. Pruebas ejecutadas

### 5.1 Instalación limpia

Se vació únicamente `piero_system_test` (tablas, no la base), se ejecutaron las 26 migraciones
desde cero, los seeders y la restauración de admin. Resultado: 15 FKs, 15 tablas, esquema
idéntico a `piero_system` (comparación automática de columnas, índices y FKs: **iguales**).

### 5.2 Suite funcional real (HTTP, MySQL)

Servidor PHP contra MySQL; usuario temporal de pruebas eliminado al finalizar.

| # | Prueba | Resultado |
|---|---|---|
| 1 | `GET /login` y login con credenciales | PASS |
| 2 | Acceso al panel y renderizado | PASS |
| 3 | Solicitud pública: validación y exigencia de reCAPTCHA | PASS |
| 4 | Creación de cotización y código `COT-2026-…` | PASS |
| 5 | Versionado: versión 2 y versión 1 `reemplazada` | PASS |
| 6 | Envío (`enviada`) y aceptación (`aceptada`) | PASS |
| 7 | Generación de contrato y código `CON-2026-…` | PASS |
| 8 | Alta de alumno | PASS |
| 9 | Excepción de precio con detalle en `ajuste_alumnos` | PASS |
| 10 | Servicio adicional y cambio de persona (4 adendas) | PASS |
| 11 | Etapa de contrato iniciada y completada | PASS |
| 12 | Saldo: total 1000 + ajustes 700 = 1700, saldo 1700 | PASS |
| 13 | PDF de cotización (`%PDF`, 22 453 bytes) | PASS |
| 14 | PDF de contrato (`%PDF`, 27 197 bytes) | PASS |
| 15 | Cotización con contrato no se elimina (guarda de aplicación) | PASS |
| 16 | `DELETE` directo de contrato bloqueado por RESTRICT | PASS |
| 17 | `SET NULL` conserva notificación al borrar usuario | PASS |
| 18 | Borrado autorizado de cotización en borrador | PASS |
| 19 | Barrido de 16 pantallas públicas/panel sin errores SQL | PASS |
| 20 | PHPUnit `HealthTest` (2 pruebas, 3 aserciones) | OK |

**Total suite HTTP: 23/23 PASS, 0 FAIL.**

### 5.3 Verificaciones adicionales

- `ONLY_FULL_GROUP_BY` activo durante todas las pruebas; sin errores en dashboard, reportes,
  listados ni búsqueda.
- Integridad de SQLite: `ok`, 15 tablas, 207 filas, 1 usuario, 6 servicios, 3 portafolios.
- Respaldo: `writable/backups/pre_transfer_20261210_224156.db`,
  SHA-256 `1ae19163ed65c82405f3355ce4077cddf6e2c231b9b860b9931ee537d503b08b`.
- `public/uploads/servicios/`: 6 imágenes verificadas, sin modificar.
- Sintaxis PHP validada (`php -l`) en todos los archivos modificados.
- Git: sin commits ni push.

---

## 6. Limitaciones y pendientes reales

1. **Abonos/pagos**: el sistema actual **no tiene módulo de registro de abonos**. Solo existen
   los campos `monto_pagado` (se crea en 0 al generar el contrato) y `monto_saldo` (recalculado).
   No se agregó funcionalidad porque está fuera del alcance de la migración. El cálculo de saldo
   sí se probó con adendas.
2. **Solicitud pública completa**: no se puede automatizar el envío final sin un token válido de
   Google reCAPTCHA. Se validó el pipeline y el rechazo correcto; la creación real desde el
   formulario debe probarse manualmente con el reCAPTCHA del navegador.
3. **Contraseña original de `admin`**: no se solicitó ni se conoce. Se verificó que el hash es
   idéntico y que el mecanismo de autenticación funciona con un usuario de prueba. El login real
   con las credenciales originales queda para tu comprobación manual.
4. **Endurecimiento de MySQL**: el servicio sigue escuchando en `0.0.0.0:3306`/`33060` y no se
   modificaron `my.ini` ni el firewall. Recomendado para VPS: `bind-address=127.0.0.1`,
   `mysqlx_bind_address=127.0.0.1` y restringir reglas de entrada. **No aplicado** (requiere tu autorización).
5. **GD**: sigue deshabilitada (`;extension=gd`). Los PDF se generaron correctamente sin ella;
   si se requiere procesamiento de imágenes, habilitarla y reiniciar PHP. **No aplicado**.
6. **SQLite y respaldo**: se conservan. No se eliminó ni se vació ninguna base SQLite.
7. Las credenciales no se incluyen en este documento ni en archivos versionados.

---

## 7. Reproducir una instalación limpia

```bash
# 1) Estructura (base de pruebas)
php spark db:migrate-group -g mysql_test

# 2) Datos maestros y secuencias
php spark db:seed-group MasterDataSeeder -g mysql_test
php spark db:seed-group SequenceSeeder -g mysql_test

# 3) Restaurar la cuenta administradora con el procedimiento privado
#    (lee el hash desde el respaldo y lo inserta sin mostrarlo)

# 4) Producción
php spark db:migrate-group -g mysql
php spark db:seed-group MasterDataSeeder -g mysql
php spark db:seed-group SequenceSeeder -g mysql
```

En `.env`, `database.default` debe apuntar a `piero_system` con `piero_app`.
La contraseña se coloca solo en `.env` (ignorado por Git).

### Volver temporalmente a SQLite

Editar en `.env`:

```ini
database.default.database = database.db
database.default.DBDriver = SQLite3
database.default.charset = utf8
database.default.DBCollat = utf8_general_ci
```

El archivo SQLite y el respaldo siguen disponibles. No se recomienda para producción.

---

## 8. Conclusión

La migración a MySQL 8.4.9 LTS quedó funcional y reproducible: base limpia, cuenta
administradora conservada, datos maestros idénticos, integridad referencial verificada y
flujo comercial probado de extremo a extremo (solicitud → cotización → versionado → contrato →
adendas/alumnos → saldos → PDF). Las limitaciones indicadas son las únicas pendientes y están
fuera del alcance de la migración.
