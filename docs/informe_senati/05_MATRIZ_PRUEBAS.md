# Matriz de pruebas funcionales — PIERO_SYSTEM

**Entorno de ejecución:** `piero_system_test` (MySQL 8.4.9 LTS), servidor PHP en `http://localhost:8081`.
**Fecha de la corrida registrada:** 2026-12-10; **regresión y suite nueva:** 2026-12-11.
**Procedimiento:** suite HTTP real (`curl` + cookies + CSRF) y validaciones SQL directas.
**Resultado global registrado:** **23/23 PASS** en regresión y **32/32 PASS** en la suite de abonos/cantidades.
**Usuario de prueba:** cuentas temporales eliminadas al finalizar. No se usó la contraseña real de `admin`.

> Las 23 pruebas de la sección 1 se re-ejecutaron el 2026-12-11 después de implementar abonos, cantidades y PDFs, con resultado 23/23. La suite nueva se detalla en la sección 5.

---

## 1. Matriz de 23 pruebas

| # | Módulo | Entrada / acción | Resultado esperado | Resultado obtenido | Evidencia |
|---:|---|---|---|---|---|
| 1 | Autenticación | `GET /login` | HTTP 200 y formulario de login. | PASS — HTTP 200. | Código de respuesta HTTP. |
| 2 | Autenticación | `POST /login` con usuario temporal y contraseña; luego `GET /admin`. | Sesión creada y panel accesible (HTTP 200). | PASS — login correcto y `/admin` 200. | Cookie de sesión + código HTTP. |
| 3 | Dashboard | `GET /admin`. | Renderiza contenido del panel (dashboard/resumen). | PASS — contenido esperado presente. | Búsqueda de texto en HTML. |
| 4 | Solicitud pública | `POST /cotizaciones/solicitar` con datos válidos pero **sin** token de reCAPTCHA. | Rechazo controlado exigiendo reCAPTCHA. | PASS — mensaje "robot" / validación de reCAPTCHA. | Respuesta JSON/HTML. |
| 5 | Cotización | `POST /admin/cotizaciones/crear` con servicios y precios. | Cotización creada en `solicitudes_cotizacion`. | PASS — registro creado; código `COT-…` generado. | Consulta SQL por el último ID. |
| 6 | Cotización | `GET /admin/cotizaciones/{id}/ver`. | La vista muestra el código `COT-`. | PASS — código visible. | HTML de la vista. |
| 7 | Versionado | `POST /admin/cotizaciones/crear` con `duplicar_de` de la cotización anterior. | Se crea una nueva versión con ID distinto. | PASS — versión 2 creada. | Consulta SQL del nuevo ID. |
| 8 | Versionado | Consulta de `version` de la nueva cotización. | `version = 2`. | PASS — versión 2. | `SELECT version`. |
| 9 | Estados | `POST /admin/cotizaciones/{id}/activar` con `dias_vigencia=30`. | Estado `enviada`. | PASS — `enviada`. | `SELECT estado`. |
| 10 | Estados | Consulta de la versión 1 tras versionar. | Estado `reemplazada`. | PASS — `reemplazada`. | `SELECT estado`. |
| 11 | Estados | `POST /admin/cotizaciones/{id}/aceptar`. | Estado `aceptada`. | PASS — `aceptada`. | `SELECT estado`. |
| 12 | Contrato | `POST /admin/cotizaciones/{id}/contrato`. | Contrato creado. | PASS — contrato generado con ID. | `SELECT id FROM contratos`. |
| 13 | Contrato | `GET /admin/contratos/{id}`. | La vista muestra el código `CON-`. | PASS — código visible. | HTML de la vista. |
| 14 | Alumnos | `POST /admin/contratos/{id}/cambios` con `tipo_cambio=alumno_alta`. | Alumno registrado. | PASS — alumno creado. | `SELECT id FROM alumnos`. |
| 15 | Excepción de precio | `POST …/cambios` con `tipo_cambio=alumno_excepcion` y monto. | Fila de detalle en `ajuste_alumnos`. | PASS — 1 fila en `ajuste_alumnos`. | `SELECT COUNT(*)`. |
| 16 | Adendas | `POST …/cambios` con `servicio` y `persona`. | Total de 4 adendas registradas. | PASS — `contrato_ajustes = 4`. | `SELECT COUNT(*)`. |
| 17 | Etapas | `POST /admin/contratos/{id}/etapas` (`iniciar` y `completar`, etapa `contrato`). | Etapa `contrato` en estado `completada`. | PASS — `completada`. | `SELECT estado`. |
| 18 | Saldos | Comparación de `monto_saldo` con `monto_total + Σ impacto_financiero`. | Diferencia menor a 0.01. | PASS — en la corrida: 1 000 + 700 = 1 700. | Cálculo SQL + PHP. |
| 19 | PDF cotización | `GET /admin/cotizaciones/{id}/pdf`. | Respuesta `%PDF` válida. | PASS — `%PDF`, 22 453 bytes. | Cabecera y tamaño del archivo. |
| 20 | PDF contrato | `GET /admin/contratos/{id}/pdf`. | Respuesta `%PDF` válida. | PASS — `%PDF`, 27 197 bytes. | Cabecera y tamaño del archivo. |
| 21 | Protección de borrado | `POST /admin/cotizaciones/{id}/eliminar` sobre cotización con contrato. | La cotización **no** se elimina (guarda de aplicación). | PASS — registro conservado. | `SELECT COUNT(*)`. |
| 22 | Integridad FK | `DELETE FROM contratos WHERE id = …` directo en MySQL. | Bloqueado por `ON DELETE RESTRICT`. | PASS — operación bloqueada. | Excepción de MySQL capturada. |
| 23 | Integridad FK | Insertar notificación, borrar el usuario y consultar `usuario_id`. | `usuario_id = NULL` y notificación conservada. | PASS — `NULL_OK`. | `SELECT usuario_id`. |

---

## 2. Pruebas adicionales registradas

| Prueba | Resultado |
|---|---|
| Barrido de 16 pantallas públicas y del panel | Sin errores SQL. |
| `ONLY_FULL_GROUP_BY` activo | Sin errores en dashboard, reportes, listados ni búsqueda. |
| PHPUnit `HealthTest` | 2 pruebas, 3 aserciones, OK. |
| Comparación de esquema `piero_system` vs `piero_system_test` | 15 tablas, 178 columnas, 44 índices y 15 FKs iguales. |
| `php -l` en archivos modificados | Sin errores de sintaxis. |

---

## 3. Cobertura real y límites

### 3.1 Lo que sí cubre la suite

- Autenticación y sesión.
- Solicitud pública (validación y rechazo por reCAPTCHA).
- Cotización, versionado, envío, aceptación.
- Contrato y sus 5 etapas.
- Adendas, alumnos y excepciones de precio.
- Cálculo de saldo.
- PDF de cotización y contrato.
- Protecciones de borrado (`RESTRICT`, `SET NULL`).

### 3.2 Lo que no cubre

| Vacío | Motivo |
|---|---|
| Envío real del formulario público con reCAPTCHA válido | Requiere token de Google generado en navegador; se validó el rechazo y el pipeline. |
| Login con la contraseña original de `admin` | La contraseña no se conoce ni se solicitó; se probó el mecanismo con un usuario temporal. |
| Registro de abonos | Implementado y probado el 2026-12-11: 32/32 PASS. |
| Ingresos cobrados reales | `monto_pagado` se recalcula desde abonos válidos. |
| Eliminación de alumnos / reasignación masiva | No implementado; las tablas nominales se conservan. |
| Pruebas de carga y concurrencia | Concurrencia de 6 abonos simultáneos: PASS. Carga masiva no ejecutada. |
| Navegadores/dispositivos reales | Solo HTTP con `curl`; no pruebas E2E de interfaz. |

### 3.3 Pruebas 14 y 15 y el alcance por cantidades

Las aserciones **14 y 15** siguen validando el registro nominal de alumnos y la excepción por alumno (`alumnos`, `ajuste_alumnos`), que se conservan. El alcance nuevo por cantidad se prueba por separado en la suite de la sección 5.

---

## 5. Suite de abonos, cantidades, PDFs y permisos (2026-12-11)

**Resultado: 32/32 PASS.** Ejecutada contra `piero_system_test` con HTTP real, CSRF y consultas SQL.

| Grupo | Casos verificados |
|---|---|
| Abonos | Primer abono, segundo abono, acumulado, duplicado, monto cero, monto negativo, fecha futura. |
| Saldos | `monto_pagado` y `monto_saldo` recalculados; umbral del 50 %. |
| Cantidades | Adenda +2 alumnos, adenda −3 alumnos, reducción hasta generar excedente. |
| Correcciones | Anulación con motivo; reemplazo vinculado; original conservado como `anulado`. |
| Excedente | Saldo negativo mostrado “a favor”, sin devolución automática. |
| PDFs | Contrato original sin datos vigentes; PDF de adenda; marca `pdf_generado_en`. |
| Etapas | Iniciar, completar con 50 % pendiente (no bloqueante) y reabrir. |
| Permisos | Cuenta con solo `contratos.ver`: no accede a abonos ni registra pagos. |
| Cotizaciones | Cotización vencida no se acepta. |

### 5.1 Concurrencia

Seis sesiones independientes registraron S/ 10.00 cada una en paralelo:

- Abonos válidos: **6/6**.
- `monto_pagado`: **60.00**.
- Sin pérdida de actualizaciones: **PASS**.

### 5.2 Regresión

La suite de 23 pruebas de la sección 1 se re-ejecutó completa: **23/23 PASS**.

---

## 6. Conclusión

La suite demuestra que el flujo comercial completo funciona sobre MySQL: solicitud → cotización → versiones → aceptación → contrato → etapas → adendas → saldo → PDF, con integridad referencial. La suite de abonos añade registro, corrección, cantidades, excedente, PDFs independientes y permisos granulares. Las limitaciones están identificadas y ninguna se presenta como aprobada. La migración de abonos existe solo en `piero_system_test`.
