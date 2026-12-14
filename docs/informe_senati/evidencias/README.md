# Evidencias para las observaciones 29, 30 y 32 — PIERO_SYSTEM

**Generado:** 2026-12-11T21:55:11-05:00
**Fuente:** estructura y datos reales de MySQL 8.4 LTS, más el snapshot SQLite previo a la migración.
**Modo:** solo lectura. No se modificó código, no se ejecutaron migraciones y no se alteraron datos.

## Correspondencia solicitada

| Observación | Evidencia generada | Archivo |
|---|---|---|
| 29 — Diagrama entidad-relación actualizado | Diagrama ER de la base principal y de la base de pruebas en PNG | `ER_piero_system.png`, `ER_piero_system_test.png` |
| 30 — Esquema SQL | DDL real de ambas bases, sin datos ni credenciales | `ESQUEMA_piero_system_principal.sql`, `ESQUEMA_piero_system_test.sql` |
| 32 — Evidencia de migración SQLite → MySQL | Conteos, hashes, integridad de la cuenta admin, FKs y respaldos | `EVIDENCIA_MIGRACION_SQLITE_MYSQL.md`, `CONCILIACION_TABLAS.csv` |

## Diferencia entre base principal y base de pruebas

| Base | Tablas | Columnas | FKs | Migración de abonos |
|---|---:|---:|---:|---|
| `piero_system` (principal) | 15 | 178 | 15 | No aplicada |
| `piero_system_test` (pruebas) | 16 | 193 | 19 | Aplicada (aditiva) |

La base de pruebas añade la tabla `contrato_abonos` y las columnas `contratos.cant_alumnos_vigente` y `contrato_ajustes.pdf_generado_en`. El detalle está en `DIFERENCIAS_ESQUEMA_PRINCIPAL_TEST.md`.

## Contenido de la carpeta

| Archivo | Descripción |
|---|---|
| `ER_piero_system.png` | ER de las 15 tablas de la base principal. |
| `ER_piero_system_test.png` | ER de las 16 tablas de pruebas; resalta lo exclusivo de test. |
| `ESQUEMA_piero_system_principal.sql` | DDL de la base principal. |
| `ESQUEMA_piero_system_test.sql` | DDL de la base de pruebas. |
| `DIFERENCIAS_ESQUEMA_PRINCIPAL_TEST.md` | Comparación estructural entre ambas bases. |
| `EVIDENCIA_MIGRACION_SQLITE_MYSQL.md` | Evidencia verificable de la migración. |
| `CONCILIACION_TABLAS.csv` | Conteos por tabla en SQLite y MySQL (UTF-8 con BOM para Excel). |

## Cómo citar en el informe

- **Obs. 29:** “La Figura X presenta el modelo entidad-relación real de PIERO_SYSTEM, obtenido de `information_schema`. Se incluyen dos variantes: base principal y base de pruebas, diferenciando la estructura exclusiva de esta última.”
- **Obs. 30:** “El Anexo Y contiene el DDL real de ambas bases, generado con `mysqldump --no-data`; no incluye datos ni credenciales.”
- **Obs. 32:** “La migración SQLite → MySQL se sustenta en conteos por tabla, hashes SHA-256 de datos maestros, igualdad del hash de la cuenta administradora y verificación de integridad referencial.”

> Las capturas de pantalla del sistema deben tomarse de la ejecución real. Estos archivos son evidencia técnica de estructura y migración; no sustituyen las capturas funcionales.
