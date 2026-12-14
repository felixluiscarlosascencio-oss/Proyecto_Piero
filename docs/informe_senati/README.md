# Informe SENATI — Documentación técnica de PIERO_SYSTEM

**Proyecto:** PIERO_SYSTEM — sistema de gestión comercial para Piero Producciones
**Fecha de actualización:** 2026-12-11
**Base activa:** MySQL 8.4.9 LTS (`piero_system`)
**Base de pruebas:** MySQL 8.4.9 LTS (`piero_system_test`)
**Framework:** CodeIgniter 4.7.5 · PHP 8.2.12

---

## 1. Contenido de esta carpeta

| # | Documento | Qué responde |
|---:|---|---|
| 1 | [`01_MODELO_ER.md`](01_MODELO_ER.md) | Diagrama entidad-relación real y cardinalidades. |
| 2 | [`ESQUEMA_ACTUAL_MYSQL.sql`](ESQUEMA_ACTUAL_MYSQL.sql) | DDL de la base principal (aún sin la migración de abonos). |
| 3 | [`02_DICCIONARIO_DATOS.md`](02_DICCIONARIO_DATOS.md) | Diccionario campo por campo. |
| 4 | [`03_CONCILIACION_SQLITE_MYSQL.md`](03_CONCILIACION_SQLITE_MYSQL.md) | Evidencia de la migración desde SQLite. |
| 5 | [`04_ARQUITECTURA_MVC.md`](04_ARQUITECTURA_MVC.md) | Arquitectura real, capas, flujo de petición y seguridad. |
| 6 | [`05_MATRIZ_PRUEBAS.md`](05_MATRIZ_PRUEBAS.md) | Suites de 23 y 32 pruebas, más concurrencia. |
| 7 | [`06_MATRIZ_ROLES_PERMISOS.md`](06_MATRIZ_ROLES_PERMISOS.md) | Roles, catálogo de permisos y acceso por ruta. |
| 8 | [`07_CATALOGO_REQUISITOS.md`](07_CATALOGO_REQUISITOS.md) | Catálogo de requisitos y estado real. |
| 9 | [`08_ABONOS_Y_SALDOS.md`](08_ABONOS_Y_SALDOS.md) | Abonos, saldos, cantidades, PDFs y evidencia de pruebas. |

---

## 2. Cifras verificadas

### 2.1 Base principal `piero_system` (sin cambios estructurales en esta entrega)

| Métrica | Valor |
|---|---:|
| Tablas | 15 |
| Columnas | 178 |
| Índices (nombres distintos) | 44 |
| Entradas columna-índice | 51 |
| Claves foráneas | 15 |
| Migraciones registradas | 26 |
| Usuarios | 1 (`admin`, rol `Dueno`) |
| Portafolios | 3 |
| Servicios | 6 |
| Cotizaciones / contratos operativos | 0 / 0 |

### 2.2 Base de pruebas `piero_system_test` (con la migración aplicada)

| Métrica | Valor |
|---|---:|
| Tablas | 16 |
| Migraciones registradas | 27 |
| Tabla `contrato_abonos` | Creada |
| Columna `contratos.cant_alumnos_vigente` | Creada |
| Columna `contrato_ajustes.pdf_generado_en` | Creada |

---

## 3. Funcionalidad implementada y verificada

- Registro administrativo de **abonos** con fecha, monto, usuario y observación.
- Historial de abonos con estado `valido` / `anulado`.
- **Corrección trazable**: se anula el original y se registra un reemplazo, sin borrar historial.
- Cálculo único de **monto vigente, total abonado, saldo y excedente**.
- Adendas de **cantidad de alumnos** (`alumnos_cantidad`) con impacto económico.
- **Excedente a favor** cuando una reducción deja el monto por debajo de lo abonado; no hay devolución automática.
- **PDF de contrato original** limpio, sin datos vigentes ni adendas.
- **PDF individual por adenda** con código `ADE`.
- Permisos granulares de abonos y edición de contratos en el catálogo de la UI.
- Rutas de contratos y abonos con filtros declarativos.

### Regla del 50 %

- El primer abono no tiene porcentaje fijo.
- Después de las sesiones fotográficas se muestra el avance acumulado hacia el 50 % del monto vigente.
- El saldo restante se presenta como **contraentrega**.
- El indicador es **no bloqueante**: no impide completar etapas.

---

## 4. Pruebas registradas

| Suite | Entorno | Resultado |
|---|---|---:|
| Abonos, cantidades, PDFs, permisos y etapas | `piero_system_test` | **32/32 PASS** |
| Regresión del flujo comercial completo | `piero_system_test` | **23/23 PASS** |
| Concurrencia de 6 abonos simultáneos | `piero_system_test` | **PASS** (6/6 abonos, saldo sin pérdida) |

La base principal **no fue migrada** ni modificada estructuralmente. La evidencia detallada está en `08_ABONOS_Y_SALDOS.md`.

---

## 5. Advertencias para la lectura

1. **Dos estados de esquema:** `piero_system` conserva 15 tablas y 26 migraciones; `piero_system_test` tiene 16 tablas y 27 migraciones. No deben confundirse.
2. **Alumnos nominales:** `alumnos` y `ajuste_alumnos` siguen existiendo. El alcance nuevo opera por cantidades, pero no se eliminaron tablas ni datos.
3. **Sin pasarela de pagos:** los abonos son registros administrativos externos; no hay cobro en línea ni devolución automática.
4. **PDF de contrato:** ahora contiene solo las condiciones originales. Las adendas tienen documentos independientes.
5. **Credenciales:** no se incluyen contraseñas, hashes ni valores de `.env` en esta carpeta.

---

## 6. Pendientes de autorización

- Aplicar la migración aditiva a `piero_system` (requiere respaldo y autorización).
- Simplificar o retirar `alumnos` / `ajuste_alumnos` (requiere propuesta y autorización).
- Evaluar bloqueo de etapas por saldo (hoy es indicador no bloqueante).
- Integrar conciliación bancaria o pasarela de pagos (fuera de alcance).

---

## 7. Cómo usar estos documentos

- **Modelo de datos:** `01_MODELO_ER.md`, `02_DICCIONARIO_DATOS.md` y `ESQUEMA_ACTUAL_MYSQL.sql` describen la base principal; `08_ABONOS_Y_SALDOS.md` describe la estructura nueva aplicada en pruebas.
- **Arquitectura:** `04_ARQUITECTURA_MVC.md`.
- **Validación:** `05_MATRIZ_PRUEBAS.md` y la sección de evidencia de `08_ABONOS_Y_SALDOS.md`.
- **Seguridad:** `06_MATRIZ_ROLES_PERMISOS.md`.
- **Alcance:** `07_CATALOGO_REQUISITOS.md`.

---

## 8. Reproducibilidad

- Estructura extraída de `information_schema` y `SHOW CREATE TABLE`.
- Suites ejecutadas por HTTP real con `curl`, cookies, CSRF y consultas SQL contra `piero_system_test`.
- Respaldos previos en `writable/backups/`:
  - `pre_abonos_main_20261211_182740.sql` — SHA-256 `a7e68e7db117cb0969ad9518f4f5094453de8c4038b47463d9dd50967bb1c7c5`.
  - `pre_abonos_test_20261211_182740.sql` — SHA-256 `49169f8e02e39d563479c20bebc07cde268e82b49ff40b24f238335363c5d52f`.
- No se hicieron commits, push ni despliegues.
