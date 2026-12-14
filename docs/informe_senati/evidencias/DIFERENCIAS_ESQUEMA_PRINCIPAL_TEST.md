# Diferencias de esquema: base principal vs base de pruebas

**Generado:** 2026-12-11T21:55:11-05:00
**Fuente:** `information_schema` de ambas bases MySQL. Solo lectura.

## 1. Métricas comparadas

| Métrica | `piero_system` (principal) | `piero_system_test` (pruebas) | Diferencia |
|---|---:|---:|---:|
| Tablas | 15 | 16 | +1 |
| Columnas | 178 | 193 | +15 |
| Índices (nombres distintos) | 44 | 50 | +6 |
| Claves foráneas | 15 | 19 | +4 |

## 2. Elementos exclusivos de la base de pruebas

| Tabla | Elemento | Tipo / detalle | Observación |
|---|---|---|---|
| contrato_abonos | Tabla completa | 13 columnas, 4 FKs | Solo existe en piero_system_test |
| contrato_ajustes | Columna `pdf_generado_en` | datetime | Solo existe en piero_system_test |
| contratos | Columna `cant_alumnos_vigente` | int unsigned | Solo existe en piero_system_test |

## 3. Consecuencia

- `piero_system` conserva **15 tablas** y el esquema previo a abonos.
- `piero_system_test` añade `contrato_abonos`, `contratos.cant_alumnos_vigente` y `contrato_ajustes.pdf_generado_en`.
- La migración es **aditiva**: no elimina tablas ni columnas de la base principal.
- Los DDL completos están en `ESQUEMA_piero_system_principal.sql` y `ESQUEMA_piero_system_test.sql`.
