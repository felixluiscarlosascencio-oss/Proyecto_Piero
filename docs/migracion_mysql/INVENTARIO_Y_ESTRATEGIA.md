# PIERO_SYSTEM — Preparación de migración a MySQL 8.4.9 LTS

> Documento de trabajo. No contiene credenciales ni hashes de contraseña.
> **Estado: estrategia ejecutada el 2026-12-10.** La instalación limpia, los seeders,
> la integridad referencial y las pruebas están documentados en
> [`INFORME_MIGRACION_MYSQL.md`](INFORME_MIGRACION_MYSQL.md) y la estructura real en
> [`ESTRUCTURA_DEFINITIVA.md`](ESTRUCTURA_DEFINITIVA.md).

## 1. Nueva estrategia

- MySQL inicia **limpio**: solo cuenta administradora + datos maestros reales.
- No se transfieren cotizaciones, contratos, adendas, alumnos, etapas, notificaciones, eventos ni solicitudes administrativas de prueba.
- SQLite original y respaldos se conservan intactos.
- El cambio de conexión activa se hará solo tras validar `piero_system_test`.

## 2. Inventario y clasificación de datos (SQLite actual)

### 2.1 Conservar — Autenticación / autorización

| Tabla | Filas | Decisión |
|---|---:|---|
| `usuarios` | 1 | Conservar únicamente la cuenta administradora |

Cuenta administradora identificada (única cuenta existente):

| Campo | Valor (sin datos sensibles) |
|---|---|
| `id` | 1 |
| `usuario` | `admin` |
| `rol` | `Dueno` |
| `activo` | 1 |
| `debe_cambiar_password` | 0 |
| `permisos_json` | `NULL` (rol Dueno = acceso total por código) |
| `personal_id` | `NULL` |
| `nombre` / `cargo` | vacíos |
| `password_hash` | bcrypt `$2y$`, longitud 60 (se conserva sin modificar) |
| `creado_en` | 2026-10-23 01:45:15 |
| `ultimo_acceso` | 2026-12-10 15:12:31 |

Hecho comprobado: la tabla `usuarios` **no tiene columna de correo electrónico**. No se inventará ese dato.

### 2.2 Conservar — Datos maestros

| Tabla | Filas | Observación |
|---|---:|---|
| `servicios` | 6 (ids 3–8) | Catálogo real de PIERO PRODUCCIONES; imágenes verificadas en `public/uploads/servicios/` |
| `portafolios` | 3 (ids 1–3) | Cuadros Inicial, Cuadros Primaria y Secundaria, Anuarios; textos reales |
| `personal` | 0 | Sin registros; se conserva la estructura |
| `public/uploads/` | 8 archivos | Se conservan todos; no se modifica ningún archivo |

Ambiguo a confirmar: `servicios.id = 3` tiene `detalle_largo = "aSSSS…"` (texto de prueba). El resto de sus campos parece real. No se descartará sin confirmación.

### 2.3 No transferir — Datos operativos de prueba

| Tabla | Filas |
|---|---:|
| `solicitudes_cotizacion` | 10 |
| `contratos` | 2 |
| `contrato_etapas` | 10 |
| `contrato_ajustes` | 1 |
| `alumnos` | 0 |
| `ajuste_alumnos` | 0 |
| `notificaciones` | 124 |
| `eventos_comerciales` | 19 |
| `solicitudes_admin` | 2 |

Incluye los 49 registros huérfanos y las referencias polimórficas colgantes detectadas.

### 2.4 Regenerar — Metadatos de framework

| Tabla | Decisión |
|---|---|
| `migrations` | No se importa desde SQLite; MySQL la genera al ejecutar las migraciones |

## 3. Secuencias documentales

Estado actual en SQLite: `SOL-2026=3`, `COT-2026=914`, `CON-2026=19`, `ADE-2026=1`.

Como todos los documentos emitidos son de prueba, se **reinician a 0** para el año en curso. `DocumentoCodigo` crea la fila si no existe, por lo que una tabla vacía también funciona. Formato de código sin cambios (`TIPO-AAAA-000000`).

## 4. Respaldo de SQLite

- Respaldo consistente creado con `VACUUM INTO`.
- Archivo: `writable/backups/pre_transfer_20261210_224156.db`.
- SHA-256: `1ae19163ed65c82405f3355ce4077cddf6e2c231b9b860b9931ee537d503b08b`.
- Tamaño: 204800 bytes. Integridad: `ok`. 15 tablas / 207 filas / 22 índices / 1 FK.
- Prueba de restauración: copia abierta correctamente, `integrity_check = ok`, conteos coincidentes.
- `writable/` está fuera de `public/`; `.gitignore` cubre `.env`, `writable/*.db` y `writable/backups/`.
- El respaldo se conserva; no se elimina ni se vacía SQLite.

## 5. Collation

- Bases creadas por el usuario: `utf8mb4_unicode_ci`.
- Recomendación para MySQL 8.4.9: `utf8mb4_0900_ai_ci`.
  - Es la collation Unicode 9.0 por defecto de MySQL 8.x; más moderna y con mejor rendimiento.
  - Los códigos y usuarios son ASCII, por lo que los índices UNIQUE no cambian de comportamiento práctico.
  - Ambas son insensibles a mayúsculas y acentos; no se esperan diferencias funcionales en español.
- Como las bases están vacías, cambiar el default del esquema es seguro (no hay columnas existentes que alterar).

Comandos de verificación y unificación (ejecutar el usuario como root; no los ejecuta el asistente):

```sql
-- 1) Verificar que no haya tablas (debe devolver 0)
SELECT COUNT(*) AS tablas
FROM information_schema.tables
WHERE table_schema IN ('piero_system','piero_system_test');

-- 2) Unificar collation a nivel de base (seguro si está vacía)
ALTER DATABASE piero_system      CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
ALTER DATABASE piero_system_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- 3) Verificar
SELECT schema_name, default_character_set_name, default_collation_name
FROM information_schema.schemata
WHERE schema_name IN ('piero_system','piero_system_test');
```

CodeIgniter se alineará con `charset = utf8mb4` y `DBCollat = utf8mb4_0900_ai_ci`.

> Si se prefiere mantener `utf8mb4_unicode_ci`, es funcionalmente válido; la decisión debe quedar coherente en base, tablas, columnas y `.env`.

## 6. Extensión GD (PHP)

Hechos:
- PHP activo: `C:\xampp\php\php.exe` (8.2.12).
- `php.ini` activo: `C:\xampp\php\php.ini`.
- DLL presente: `C:\xampp\php\ext\php_gd.dll`.
- Línea 931 de `php.ini`: `;extension=gd` (comentada).

Pasos propuestos (no aplicados):
1. Editar `C:\xampp\php\php.ini` y cambiar `;extension=gd` por `extension=gd`.
2. Reiniciar el proceso PHP que sirve la app (`php spark serve` o Apache).
3. Verificar: `php -m | findstr /i gd` y `php -r "var_dump(function_exists('imagecreate'));"`.
4. Probar generación real de PDF con logo/imágenes.

## 7. Seguridad de MySQL (propuesta, no aplicada)

Hechos:
- `mysqld` escucha en `0.0.0.0:3306` y `0.0.0.0:33060`.
- `my.ini` (`C:\ProgramData\MySQL\MySQL Server 8.4\my.ini`) no define `bind-address`.
- Existen reglas de firewall de entrada que permiten `mysqld`.

Recomendación para uso local:
- En `my.ini` (`[mysqld]`): `bind-address = 127.0.0.1` y `mysqlx_bind_address = 127.0.0.1`.
- Reiniciar servicio `MySQL84`.
- Opcional: deshabilitar reglas de firewall de entrada de `mysqld` mientras sea solo local.

Usuario de aplicación:
- `piero_app` solo sobre `piero_system` y `piero_system_test`.
- En desarrollo: DDL + DML sobre ambas bases (necesario para migraciones).
- En producción/VPS: separar usuario de migraciones (DDL) de usuario de aplicación (solo DML).

## 8. Compatibilidad de migraciones (hallazgos)

| Migración | Hallazgo | Acción propuesta |
|---|---|---|
| `AddCommerceRequestFields` | Inserta 5 servicios genéricos si `servicios` está vacía | Mover datos a seeder (recomendado) |
| `CreatePortafoliosCatalog` | Inserta 3 portafolios si está vacía; borra "basura" ids 3–4 | Mover datos a seeder |
| `ProfessionalizeCommercialModule` | `seedSequences()` inserta secuencias | Mover a seeder o dejar tabla vacía |
| `FixCommercialDocumentCodes` | `recalcularSecuencias()` inserta/actualiza secuencias | Idem |
| `CreatePortafoliosCatalog` / `AddImagen…` | Actualizan datos existentes | No aplica en base limpia; inocuo |
| `CreateNotificacionesAndAuditoria` | Usa tipo `INTEGER` | Válido en MySQL; opcional normalizar a `INT` |
| `DropAuditoriaTable` | `DROP TRIGGER/TABLE IF EXISTS` | Válido en MySQL |
| `AddCommerceRequestFields` | `getIndexData()` espera `type = UNIQUE` | Verificado: MySQLi devuelve `UNIQUE`; correcto |
| `usuarios` / `personal` | `creado_en` sin default en la migración, pero SQLite real tiene `DEFAULT CURRENT_TIMESTAMP` | Añadir `RawSql('CURRENT_TIMESTAMP')` para no perder el default |
| `Professionalize…` | `where($col !=, null)` genera `!= NULL` | Comportamiento igual en MySQL; se elimina al mover el seeding |
| Reglas de dinero | `DECIMAL(10,2)`, `(12,2)`, `(16,2)` | Correcto, no se pierde precisión |
| `ENUM` (`rol`) | Valores incluyen `Dueno` | Válido en MySQL |
| InnoDB | Forge no fija ENGINE | MySQL 8.4 usa InnoDB por defecto; se verificará en la estructura creada |

## 9. Estrategia de migraciones y seeders (propuesta)

Orden recomendado para instalación limpia:

1. `php spark migrate` en `piero_system_test` → solo estructura.
2. `MasterDataSeeder` → portafolios y servicios reales, idempotente por clave natural.
3. Restauración privada de la cuenta administradora (fuera de seeders versionados).
4. Verificación de estructura, datos, login y funcionalidades.
5. Repetir en `piero_system` cuando se autorice.

Seeders propuestos:

| Seeder | Contenido | Idempotencia |
|---|---|---|
| `MasterDataSeeder` | Portafolios 1–3 y servicios reales | `updateOrInsert` por `categoria` / `nombre_item` |
| `SequenceSeeder` | 4 secuencias del año con `ultimo = 0` | `updateOrInsert` por `(tipo, anio)` |
| `DemoSeeder` | Solo desarrollo, nunca en `piero_system` | No se ejecuta por defecto |

La cuenta administradora **no** se crea con seeder versionado. Se restaura con un procedimiento local que lee el hash de SQLite y lo inserta sin mostrarlo ni versionarlo.

## 10. Integridad referencial (propuesta para aprobación)

Sin ejecutar todavía. Para una base limpia no hay huérfanos.

| Relación | Política propuesta | Motivo |
|---|---|---|
| `solicitudes_cotizacion.cotizacion_origen_id → id` | RESTRICT | Conservar historial de versiones |
| `contratos.cotizacion_id → solicitudes_cotizacion.id` | RESTRICT | Un contrato no debe perder su origen |
| `contrato_etapas.contrato_id → contratos.id` | RESTRICT | Trazabilidad operativa |
| `contrato_ajustes.contrato_id → contratos.id` | RESTRICT | Adendas históricas |
| `alumnos.contrato_id → contratos.id` | RESTRICT | Trazabilidad |
| `ajuste_alumnos.ajuste_id → contrato_ajustes.id` | RESTRICT | Detalle histórico |
| `ajuste_alumnos.alumno_id → alumnos.id` | RESTRICT | Detalle histórico |
| `usuarios.personal_id → personal.id` | SET NULL | Cuenta sobrevive sin ficha |
| `servicios.portafolio_id → portafolios.id` | SET NULL | Servicio sobrevive sin portafolio |
| `notificaciones.usuario_id → usuarios.id` | SET NULL | Notificación histórica |
| `eventos_comerciales.cotizacion_id → solicitudes_cotizacion.id` | SET NULL o CASCADE (decidir) | Auditoría vs. borrado actual de eventos |
| `eventos_comerciales.contrato_id → contratos.id` | SET NULL | Auditoría |
| `eventos_comerciales.usuario_id → usuarios.id` | SET NULL | Auditoría |
| `solicitudes_admin.solicitado_por → usuarios.id` | SET NULL (columna nullable) | Historial de aprobación |
| `solicitudes_admin.resuelto_por → usuarios.id` | SET NULL | Historial |

No se usará CASCADE en contratos, etapas, adendas ni alumnos salvo justificación aprobada.

Referencias polimórficas (`notificaciones.entidad_id`, `solicitudes_admin.entidad/entidad_id`): no admiten FK convencional; se propone validación en aplicación y no cascada.

## 11. Prevención de huérfanos (propuesta)

- `UsuarioAdminController::eliminar()`: con FK `SET NULL` las notificaciones se conservan sin usuario; evaluar además eliminar/anonimizar solicitudes.
- `CotizacionController::eliminar()` y `SolicitudAdminController::resolver()`: con FK la base impide borrar cotizaciones con contrato o versiones.
- Eventos: decidir si se conservan (SET NULL) o se eliminan con la cotización (CASCADE).
- Validar en aplicación las referencias polimórficas antes de insertar.

Ningún cambio de comportamiento de borrado se aplicará sin aprobación.

## 12. Pendientes antes de ejecutar

1. Confirmar `piero_app` y sus credenciales cargadas en `.env` (sin enviarlas por chat).
2. Confirmar datos maestros (servicios/portafolios) y el texto ambiguo de `servicios.id = 3`.
3. Aprobar estrategia de seeders y refactor de datos embebidos en migraciones.
4. Aprobar matriz de claves foráneas y política de eventos.
5. Aprobar collation `utf8mb4_0900_ai_ci`.
6. Aprobar habilitación de GD y endurecimiento local de MySQL.

## 13. Estado de Git

- Rama `main`, sin cambios pendientes al iniciar este documento.
- Sin commits ni push.
- `.env`, `writable/*.db` y `writable/backups/` están ignorados por Git.
