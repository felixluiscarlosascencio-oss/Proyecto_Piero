# Conciliación SQLite → MySQL — PIERO_SYSTEM

**Fecha de corte:** 2026-12-11
**Origen:** `writable/database.db` (SQLite, respaldo histórico)
**Destino:** `piero_system` (MySQL 8.4.9 LTS, InnoDB)
**Alcance:** verificación de lo migrado. **No se volvió a ejecutar la migración.**

---

## 1. Resultado de la conciliación

| Criterio | SQLite | MySQL | Resultado |
|---|---|---|---|
| Tablas totales | 15 | 15 | ✅ Iguales |
| Columnas | 178 | 178 | ✅ Iguales |
| Claves foráneas | 1 declarada (`usuarios.personal_id`), enforcement apagado | 15 declaradas y activas | ✅ Mejora aplicada en MySQL |
| Integridad | `PRAGMA integrity_check = ok` | Sin huérfanos | ✅ |
| Cuenta administradora | 1 | 1 | ✅ Idéntica campo a campo |
| Portafolios | 3 | 3 | ✅ Idénticos |
| Servicios | 6 | 6 | ✅ Idénticos |
| Secuencias documentales | 4 | 4 | ✅ En 0 |
| Datos operativos de prueba | 168 filas | 0 | ⚠️ No transferidos (decisión aprobada) |
| Migraciones registradas | 25 | 26 | ✅ +1 (migración de integridad MySQL) |
| **Total de filas** | **207** | **40** | ⚠️ Diferencia explicada abajo |

> La diferencia de filas **no es una pérdida de datos**: la base nueva se creó limpia y solo recibió cuenta administradora, datos maestros y secuencias. Los datos operativos de prueba de SQLite se conservan intactos en el respaldo.

> **Integridad referencial:** SQLite solo declara una FK (`usuarios.personal_id`) y su verificación estaba desactivada (`PRAGMA foreign_keys = 0`). MySQL declara y aplica 15 FKs. Esta es una mejora real de la migración.

---

## 2. Conteo por tabla

| Tabla | SQLite | MySQL | ¿Transferida? | Explicación |
|---|---:|---:|---|---|
| `usuarios` | 1 | 1 | Sí | Cuenta `admin` (rol `Dueno`) restaurada con el mismo hash bcrypt. |
| `personal` | 0 | 0 | — | Sin registros en origen. |
| `portafolios` | 3 | 3 | Sí | Catálogo real (`MasterDataSeeder`). |
| `servicios` | 6 | 6 | Sí | Catálogo real; se retiró un texto de prueba de `servicios.id = 3`. |
| `documentos_secuencia` | 4 | 4 | Sí | `SOL/COT/CON/ADE-2026` en 0. |
| `solicitudes_cotizacion` | 10 | 0 | No | Datos de prueba; no forman parte de la entrega. |
| `contratos` | 2 | 0 | No | Datos de prueba. |
| `contrato_etapas` | 10 | 0 | No | Datos de prueba (5 etapas × 2 contratos). |
| `contrato_ajustes` | 1 | 0 | No | Dato de prueba. |
| `alumnos` | 0 | 0 | — | Vacía en origen. |
| `ajuste_alumnos` | 0 | 0 | — | Vacía en origen. |
| `eventos_comerciales` | 19 | 0 | No | Bitácora de pruebas. |
| `notificaciones` | 124 | 0 | No | Notificaciones de pruebas. |
| `solicitudes_admin` | 2 | 0 | No | Solicitudes de prueba. |
| `migrations` | 25 | 26 | Estructura | MySQL añade la migración `AddIntegrityConstraints`. |
| **Total** | **207** | **40** | | 40 = 1 usuario + 3 portafolios + 6 servicios + 4 secuencias + 26 migraciones. |

Los 49 registros huérfanos detectados en SQLite (notificaciones/eventos sin referencia válida) **no se trasladaron**; MySQL no contiene huérfanos.

---

## 3. Verificaciones realizadas

### 3.1 Estructura

- Comparación automática `information_schema` entre `piero_system` y `piero_system_test`: mismas 15 tablas, 178 columnas, 44 índices (51 entradas columna-índice) y 15 FKs.
- Todas las tablas: motor `InnoDB`, collation `utf8mb4_0900_ai_ci`.
- Tipos monetarios con precisión explícita: `DECIMAL(10,2)`, `DECIMAL(12,2)` y `DECIMAL(16,2)`.
- `notificaciones.usuario_id` normalizado de `INTEGER` con signo a `INT UNSIGNED NULL` para poder aplicar la FK.
- `solicitudes_admin.solicitado_por` pasó a `NULL` para permitir `ON DELETE SET NULL`.
- `usuarios.creado_en` y `personal.creado_en` conservan `DEFAULT CURRENT_TIMESTAMP`.

### 3.2 Datos maestros

- 3 portafolios y 6 servicios comparados campo por campo contra SQLite: idénticos (incluidos saltos CRLF).
- Las 6 imágenes referenciadas existen en `public/uploads/servicios/`:

```
039debf95797a566ef9b1cbe88db046a.jpg
06f1d2a6fc925c87c0050696c8a5fc49.jpg
30ca60bf19fafb321e8e63b1c4a14dbd.jpg
4a1337a8cf84446e4e09f7065b2a955f.jpg
c087652f815905dc3098242769587b21.jpg
d394c9d9fcb2072e478623d56aa5e8cf.jpg
```

### 3.3 Cuenta administradora

- `id = 1`, usuario `admin`, rol `Dueno`, `activo = 1`.
- `password_hash` bcrypt de 60 caracteres: idéntico al de SQLite, sin regenerar.
- `permisos_json`, `personal_id`, `nombre`, `cargo`, `creado_en` y `debe_cambiar_password`: idénticos.
- La contraseña original no se solicitó, descifró ni se muestra en este documento.

### 3.4 Pruebas funcionales

- 23/23 aserciones HTTP aprobadas sobre `piero_system_test` (detalle en [`05_MATRIZ_PRUEBAS.md`](05_MATRIZ_PRUEBAS.md)).
- Barrido de 16 pantallas sin errores SQL.
- `ONLY_FULL_GROUP_BY` activo durante las pruebas.
- PHPUnit `HealthTest`: 2 pruebas, 3 aserciones, OK.

---

## 4. Respaldos e integridad

| Archivo | Tamaño | SHA-256 |
|---|---:|---|
| `writable/database.db` (actual) | 221 184 B | `47a9d0f118a846af50ea6bfa1c58f55aaae120c9c7c30b1f8c347b10a828bde5` |
| `writable/backups/pre_transfer_20261210_224156.db` | 204 800 B | `1ae19163ed65c82405f3355ce4077cddf6e2c231b9b860b9931ee537d503b08b` |
| `writable/backups/pre_mysql_20261210_215015.db` | 204 800 B | `1ae19163ed65c82405f3355ce4077cddf6e2c231b9b860b9931ee537d503b08b` |

- `PRAGMA integrity_check` sobre `writable/database.db`: **ok**.
- Los respaldos `pre_mysql_*` y `pre_transfer_*` son idénticos entre sí (mismo SHA-256).
- El archivo actual difiere del respaldo porque SQLite siguió recibiendo escrituras después de la copia; **no se modificó durante esta documentación**.

---

## 5. Elementos que no se pueden conciliar (y por qué)

1. **Datos operativos:** cotizaciones, contratos, etapas, adendas, eventos, notificaciones y solicitudes de prueba no se transfirieron por decisión aprobada (base limpia).
2. **Contraseña de `admin`:** solo se conserva el hash; no es posible (ni necesario) comparar la contraseña en texto plano.
3. **Imágenes:** se verificó su existencia física, no su contenido binario contra SQLite (las rutas son las mismas).
4. **Secuencias:** ambos inician en 0; no hay historial de códigos emitidos que conciliar.

---

## 6. Conclusión

La conciliación confirma que **MySQL contiene exactamente la estructura y los datos maestros previstos**, sin huérfanos, con integridad referencial y con la cuenta administradora intacta. Las diferencias de filas corresponden a datos de prueba excluidos de forma deliberada y están respaldadas en SQLite.
