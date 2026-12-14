# Abonos, saldos y cantidades — implementación verificada

**Fecha:** 2026-12-11
**Base de pruebas:** `piero_system_test` (MySQL 8.4.9 LTS)
**Base principal:** `piero_system` — **sin migración aplicada** en esta entrega
**Entorno:** PHP 8.2.12 · CodeIgniter 4.7.5 · servidor local `http://127.0.0.1:8081`

---

## 1. Alcance implementado

| Elemento | Estado | Ubicación |
|---|---|---|
| Tabla de abonos con historial y anulación | Implementado y probado | `contrato_abonos` |
| Registro administrativo de abonos | Implementado y probado | `AbonoController` |
| Corrección por anulación + reemplazo | Implementado y probado | `AbonoController::corregir()` |
| Cálculo central de totales y saldo | Implementado y probado | `app/Libraries/ContratoSaldos.php` |
| Cantidad vigente de alumnos por adenda | Implementado y probado | `alumnos_cantidad` |
| Excedente a favor sin devolución automática | Implementado y probado | `ContratoSaldos::resumen()` |
| PDF de contrato solo con condiciones originales | Implementado y probado | `ContratoController::descargarPdf()` |
| PDF individual por adenda | Implementado y probado | `ContratoController::descargarAdendaPdf()` |
| Permisos de abonos y edición de contratos | Implementado | `AdminAccess` + rutas |
| Regla del 50 % como indicador | Implementado | Vista de contrato |
| Eliminación de `alumnos` / `ajuste_alumnos` | **No ejecutada** | Se conservan |
| Pasarela de pagos o devoluciones automáticas | **No implementado** | Fuera de alcance |
| Bloqueo de etapas por saldo | **No implementado** | Decisión aprobada: no bloqueante |

---

## 2. Estructura nueva (solo prueba)

La migración `2026-12-11-000001_CreateContratoAbonos.php` es **aditiva**: no elimina tablas ni columnas.

### 2.1 `contrato_abonos`

| Columna | Tipo | Regla |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK autoincremental. |
| `contrato_id` | `INT UNSIGNED` | FK `contratos.id`, `ON DELETE RESTRICT`. |
| `fecha_abono` | `DATE` | Obligatoria, no futura ni anterior al contrato. |
| `monto` | `DECIMAL(12,2)` | `CHECK (monto > 0)`. |
| `usuario_id` | `INT UNSIGNED NULL` | FK `usuarios.id`, `ON DELETE SET NULL`. |
| `observacion` | `VARCHAR(500) NULL` | Referencia administrativa. |
| `estado` | `VARCHAR(20)` | `valido` o `anulado` (`CHECK`). |
| `huella` | `CHAR(64)` | SHA-256 único; bloquea duplicados accidentales. |
| `anulado_en` / `anulado_por` | `DATETIME` / `INT UNSIGNED` | Auditoría de anulación. |
| `motivo_anulacion` | `VARCHAR(500)` | Obligatorio al anular o corregir. |
| `reemplaza_abono_id` | `BIGINT UNSIGNED` | FK autorreferente (`ON DELETE SET NULL`); trazabilidad de correcciones. |
| `creado_en` | `DATETIME` | Marca de registro. |

Índices: PK, único por `huella`, compuesto `(contrato_id, estado, fecha_abono)` y FKs.

### 2.2 Columnas añadidas

| Tabla | Columna | Uso |
|---|---|---|
| `contratos` | `cant_alumnos_vigente INT UNSIGNED` | Caché de la cantidad; la fuente es la cantidad inicial + adendas de cantidad. |
| `contrato_ajustes` | `pdf_generado_en DATETIME` | Marca de emisión del PDF de adenda. |

`monto_pagado` y `monto_saldo` **se conservan** como cachés recalculadas desde abonos válidos, para no romper dashboard, vistas ni reportes existentes.

---

## 3. Fórmulas aplicadas

```
total_original   = contratos.monto_total
total_ajustes    = Σ contrato_ajustes.impacto_financiero
monto_vigente    = total_original + total_ajustes
total_abonado    = Σ contrato_abonos.monto  (estado = 'valido')
saldo            = monto_vigente - total_abonado
umbral_50        = round(monto_vigente * 0.50, 2)
excedente        = max(0, total_abonado - monto_vigente)
cantidad_vigente = cantidad_inicial + Σ delta de adendas 'alumnos_cantidad'
impacto_cantidad = (cantidad_nueva - cantidad_vigente) × precio_unitario
```

- El primer abono **no exige porcentaje fijo**.
- Después de las sesiones fotográficas se muestra el avance acumulado hacia el 50 %.
- El saldo restante se presenta como pago **contraentrega**.
- El 50 % es un **indicador no bloqueante**; no impide completar etapas.
- Si una reducción deja el monto vigente por debajo de lo abonado, el excedente se muestra “a favor” y **no se devuelve automáticamente**.

---

## 4. Reglas de negocio

### Abonos

1. Monto obligatorio, mayor que cero y máximo 99 999 999.99.
2. Fecha válida, no futura y no anterior a `fecha_contrato`.
3. Duplicado accidental bloqueado por `huella` única (contrato + fecha + monto + observación).
4. Registro, recálculo y evento comercial dentro de una transacción.
5. El contrato se bloquea con `SELECT … FOR UPDATE` antes de recalcular.
6. Anulación: no se borra la fila; se marca `anulado` con usuario, fecha y motivo.
7. Corrección: se anula el original y se inserta un reemplazo con `reemplaza_abono_id`.
8. Los abonos anulados no suman al total abonado.
9. No hay pasarela de pago, conciliación bancaria ni devolución automática.

### Cantidades de alumnos

1. No se registran nombres ni datos personales.
2. La adenda guarda cantidad anterior, nueva, delta, precio unitario e impacto.
3. Se rechaza una cantidad igual a la vigente, menor a 1 o mayor a 999.
4. El impacto se calcula con el precio unitario acordado del contrato.
5. La cantidad vigente y el saldo se actualizan en la misma transacción.
6. Las tablas nominales `alumnos` y `ajuste_alumnos` se conservan; no se eliminaron.

---

## 5. Permisos y rutas

| Permiso | Uso |
|---|---|
| `contratos.ver` | Ver contratos y PDFs. |
| `contratos.editar` | Registrar adendas, cantidades y etapas. |
| `abonos.ver` | Ver historial de abonos. |
| `abonos.registrar` | Registrar abonos. |
| `abonos.corregir` | Anular y corregir abonos. |
| `cotizaciones.eliminar` | Solicitar eliminación de cotizaciones. |

Rutas:

| Método | Ruta | Filtro |
|---|---|---|
| GET | `/admin/contratos` | `auth:contratos.ver` |
| GET | `/admin/contratos/{id}` | `auth:contratos.ver` |
| GET | `/admin/contratos/{id}/pdf` | `auth:contratos.ver` |
| GET | `/admin/contratos/{id}/adendas/{ajuste}/pdf` | `auth:contratos.ver` |
| GET | `/admin/contratos/{id}/abonos` | `auth:abonos.ver` |
| POST | `/admin/contratos/{id}/abonos` | `auth:abonos.registrar` |
| POST | `/admin/contratos/{id}/abonos/{abono}/anular` | `auth:abonos.corregir` |
| POST | `/admin/contratos/{id}/abonos/{abono}/corregir` | `auth:abonos.corregir` |
| POST | `/admin/contratos/{id}/cambios` | `auth:contratos.editar` |
| POST | `/admin/contratos/{id}/etapas` | `auth:contratos.editar` |

`Dueno` conserva todos los permisos. Ningún permiso se asigna automáticamente al personal.

---

## 6. PDFs

| Documento | Contenido | Comportamiento |
|---|---|---|
| Contrato original | Datos, servicios, agenda y cuadros originales | No incluye adendas, datos vigentes ni excepciones. |
| Adenda | Código `ADE`, contrato, tipo, motivo, detalle, impacto y usuario | Documento independiente; al generarlo se actualiza `pdf_generado_en`. |

La vista del contrato enlaza cada adenda con su PDF individual.

---

## 7. Evidencia de pruebas

### 7.1 Suite de abonos y cantidades

Ejecutada contra `piero_system_test` con servidor local real, sesión, CSRF y MySQL:

**Resultado: 32/32 PASS.**

Casos cubiertos:

| Grupo | Casos |
|---|---|
| Abonos | Primer abono, segundo abono, acumulado, duplicado, cero, negativo, fecha futura. |
| Cantidades | Aumento +2, reducción −3, reducción hasta excedente. |
| Correcciones | Anulación con motivo, reemplazo vinculado, recálculo. |
| PDFs | Contrato original limpio, PDF de adenda, marca `pdf_generado_en`. |
| Etapas | Iniciar, completar sin bloqueo del 50 %, reabrir. |
| Permisos | Cuenta con solo `contratos.ver`: no accede a abonos ni registra pagos. |
| Cotizaciones | Cotización vencida no se acepta. |

### 7.2 Concurrencia

Seis sesiones independientes registraron un abono de S/ 10.00 cada una en paralelo:

- Abonos válidos: **6/6**.
- `monto_pagado`: **60.00** (sin pérdida de actualizaciones).
- Resultado: **PASS**.

### 7.3 Regresión

La suite previa de 23 pruebas se ejecutó nuevamente tras la implementación:

**Resultado: 23/23 PASS.**

Incluye flujo de cotización, versionado, aceptación, contrato, 5 etapas, adendas, saldo, PDFs e integridad `RESTRICT`/`SET NULL`.

### 7.4 Respaldos previos

| Base | Archivo | SHA-256 |
|---|---|---|
| `piero_system` | `writable/backups/pre_abonos_main_20261211_182740.sql` | `a7e68e7db117cb0969ad9518f4f5094453de8c4038b47463d9dd50967bb1c7c5` |
| `piero_system_test` | `writable/backups/pre_abonos_test_20261211_182740.sql` | `49169f8e02e39d563479c20bebc07cde268e82b49ff40b24f238335363c5d52f` |

---

## 8. Estado final de las bases

| Base | Tablas | Migraciones | `contrato_abonos` | `cant_alumnos_vigente` |
|---|---:|---:|---|---|
| `piero_system` | 15 | 26 | No aplicada | No aplicada |
| `piero_system_test` | 16 | 27 | Sí | Sí |

La base principal quedó intacta, según la decisión aprobada de aplicar la migración solo en pruebas.

---

## 9. Límites y pendientes

1. La migración **no se aplicó** a `piero_system`; para producción requiere respaldo y autorización.
2. No hay integración con pasarela de pagos ni conciliación bancaria.
3. El 50 % no bloquea etapas; si se quisiera bloqueo, requiere una decisión y cambio adicional.
4. `alumnos` y `ajuste_alumnos` siguen existiendo. Su simplificación requiere propuesta y autorización aparte.
5. No se ejecutaron commits, push ni despliegues.
