# Catálogo de requisitos funcionales — PIERO_SYSTEM

**Fuente:** código implementado, rutas y base de datos actual.
**Estados:** `Implementado` · `Parcial` · `Pendiente` · `Fuera del alcance actual`.
**Regla:** un requisito solo se marca `Implementado` si existe código y evidencia verificable. Las propuestas no implementadas se separan al final.

---

## 1. Resumen

| Estado | Cantidad |
|---|---:|
| Implementado | 50 |
| Parcial | 0 |
| Pendiente | 1 |
| Fuera del alcance actual (implementado pero a revisar) | 3 |
| **Total** | **54** |

> Actualización 2026-12-11: se incorporaron abonos, cantidades, PDFs independientes, excedentes y permisos granulares. La estructura nueva se aplicó solo en `piero_system_test`.

---

## 2. Requisitos del sitio público

| ID | Requisito | Estado | Evidencia / límite |
|---|---|---|---|
| RF-01 | Mostrar página de inicio con portafolios y servicios activos ordenados. | Implementado | `Home::index()` consulta `portafolios.activo = 1` y `servicios.activo = 1`. |
| RF-02 | Mostrar catálogo por portafolio (`/catalogo/{id}`). | Implementado | `Home::catalogo()`; 404 si el portafolio no existe o está inactivo. |
| RF-03 | Permitir solicitud pública de cotización con datos de institución, nivel, servicio y cantidad de alumnos. | Implementado | `SolicitudCotizacionController::crear()`. |
| RF-04 | Validar la solicitud pública (campos, teléfono de 9 dígitos, límites, UTF-8). | Implementado | Reglas de `$validation` + `preg_match('/^[0-9]{9}$/')`. |
| RF-05 | Proteger el formulario público con honeypot, reCAPTCHA y filtro de lenguaje. | Implementado | Campo `website`, `verificarRecaptcha()`, lista de palabras prohibidas. |
| RF-06 | Generar código único de solicitud (`SOL-AAAA-NNNNNN`) y notificar a administradores. | Implementado | `DocumentoCodigo::siguiente(SOL)` + `Notificaciones::paraAdmins()`. |
| RF-07 | Ofrecer enlace a WhatsApp con el resumen prellenado de la solicitud. | Implementado | `enlace_wsp()` + `contacto_helper.php`. |
| RF-08 | Enviar la solicitud aunque falle la notificación interna. | Implementado | La notificación se ejecuta después del `commit`; no revierte la solicitud. |

> Limitación real: el envío final con reCAPTCHA válido requiere un token de Google generado en navegador. La suite validó el rechazo y el pipeline, no un envío real automatizado.

---

## 3. Autenticación y cuentas

| ID | Requisito | Estado | Evidencia / límite |
|---|---|---|---|
| RF-09 | Iniciar y cerrar sesión con usuario y contraseña. | Implementado | `AuthController` con `password_verify` y `session()->regenerate()`. |
| RF-10 | Limitar intentos de login (5 en 300 s por usuario+IP). | Implementado | `Throttler` en `processLogin()`. |
| RF-11 | Obligar cambio de contraseña temporal. | Implementado | `debe_cambiar_password` + `AuthFilter`. |
| RF-12 | Rechazar cuentas inactivas en cada petición. | Implementado | `AuthFilter` consulta `usuarios.activo`. |
| RF-13 | Gestionar cuentas: crear, editar, activar/desactivar, eliminar y resetear contraseña. | Implementado | `UsuarioAdminController` (todas las acciones exigen `Dueno`). |
| RF-14 | Asignar permisos por módulo a cada cuenta. | Implementado | `permisos_json` + `AdminAccess::normalizePermissions()`. |
| RF-15 | Proteger la cuenta `Dueno` de edición/eliminación. | Implementado | Validación en `actualizar()` y `eliminar()`. |

> Limitación real: al crear una cuenta el rol siempre es `Encargado`; los demás valores del ENUM no se asignan desde la UI.

---

## 4. Dashboard y reportes

| ID | Requisito | Estado | Evidencia / límite |
|---|---|---|---|
| RF-16 | Mostrar dashboard con documentos del periodo, pendientes, vigentes, contratos activos y montos. | Implementado | `DashboardController::mostrar(false)`. |
| RF-17 | Mostrar reportes con filtros por periodo y tabla comercial paginada. | Implementado | `mostrar(true)` + `tablaComercial()`. |
| RF-18 | Mostrar serie diaria, distribución por estado y servicios solicitados. | Implementado | `serieDiaria()`, `$estados`, `serviciosDelPeriodo()`. |
| RF-19 | Buscar globalmente en cotizaciones, contratos, servicios y usuarios según permisos. | Implementado | `DashboardController::buscar()`. |
| RF-20 | Calcular "ingresos cobrados" a partir de pagos reales. | Implementado | `monto_pagado` se recalcula desde abonos válidos (`ContratoSaldos`); dashboard sin cambios de lógica. |
| RF-21 | Notificar internamente eventos del flujo comercial. | Implementado | `Notificaciones` + `NotificacionController`. |

> RF-20 depende de RF-41 y RF-42, ya implementados y probados en `piero_system_test`.

---

## 5. Cotizaciones

| ID | Requisito | Estado | Evidencia / límite |
|---|---|---|---|
| RF-22 | Listar solicitudes recibidas, cotizaciones creadas, vigentes e historial. | Implementado | `CotizacionController::index/vigentes/historial` con permisos por vista. |
| RF-23 | Crear cotización directa con servicios y precios. | Implementado | `nueva()` + `crear()`; solo `Dueno`. |
| RF-24 | Duplicar una cotización formal como nueva versión. | Implementado | `duplicar()` + `siguienteVersion()`. |
| RF-25 | Versionar y conservar versiones anteriores como `reemplazada`. | Implementado | `CotizacionModel` + unicidad (`codigo_cotizacion`, `version`). |
| RF-26 | Actualizar precios de una cotización formal. | Implementado | `actualizarPrecios()`; solo `Dueno`. |
| RF-27 | Marcar cotización en revisión / revisada. | Implementado | `marcarEnRevision()` + `estado_revision`. |
| RF-28 | Enviar cotización con días de vigencia y fecha de vencimiento. | Implementado | `activar()`; estado `enviada`. |
| RF-29 | Aceptar o rechazar una cotización con motivo. | Implementado | `aceptar()`, `rechazar()`, `responder()`, `motivo_decision`. |
| RF-30 | Generar PDF de cotización. | Implementado | `descargarPdf()` + Dompdf; prueba 19 (`%PDF`, 22 453 B). |
| RF-31 | Convertir cotización aceptada en contrato. | Implementado | `pasarAContrato()`; crea contrato y 5 etapas. |
| RF-32 | Impedir eliminar cotizaciones con contrato o versiones históricas. | Implementado | `puedeEliminar()` + guardas; prueba 21. |
| RF-33 | Solicitar aprobación del administrador para eliminar cotizaciones sensibles. | Implementado | `solicitudes_admin` + `SolicitudAdminController::resolver()`. |

---

## 6. Contratos y operación

| ID | Requisito | Estado | Evidencia / límite |
|---|---|---|---|
| RF-34 | Listar contratos con avance de etapas. | Implementado | `ContratoController::index()` + `etapasPorContrato()`. |
| RF-35 | Ver y editar contrato: datos, servicios, agenda, cuadros y saldos. | Implementado | `editar()` + vista `admin/contratos/editar.php`. |
| RF-36 | Inicializar y actualizar 5 etapas fijas del contrato. | Implementado | `ContratoEtapas` + `actualizarEtapa()`; prueba 17. |
| RF-37 | Registrar adendas: alta de alumno, excepción de precio, servicio adicional y cambio de persona. | Implementado | `registrarCambio()`; prueba 16 (4 adendas). |
| RF-38 | Generar código único de adenda (`ADE-AAAA-NNNNNN`). | Implementado | `DocumentoCodigo::siguiente(ADE)`. |
| RF-39 | Recalcular saldo del contrato con los impactos de adendas. | Implementado | `ContratoSaldos::recalcular()`; probado en suites 32/32 y 23/23. |
| RF-40 | Generar PDF de contrato con las condiciones originales. | Implementado | `descargarPdf()` solo con datos originales; sin adendas ni datos vigentes. |
| RF-41 | Registrar abonos/pagos y descontarlos del saldo. | Implementado | `contrato_abonos` + `AbonoController` + `ContratoSaldos`; suite 32/32. |
| RF-42 | Actualizar `monto_pagado` al registrar un pago. | Implementado | Recalculado transaccionalmente desde abonos válidos. |
| RF-43 | Bloquear etapas ya completadas o contratos cerrados. | **Pendiente** | `actualizarEtapa()` valida transición, pero no bloquea por saldo ni por estado del contrato. |
| RF-50 | Gestionar cantidad inicial/vigente de alumnos y adendas de incorporación/retiro. | Implementado | Tipo `alumnos_cantidad`; impacto = delta × precio unitario. |
| RF-51 | Emitir un PDF individual por cada adenda. | Implementado | `descargarAdendaPdf()` + vista `adenda_pdf.php`; marca `pdf_generado_en`. |
| RF-52 | Identificar excedente a favor sin devolución automática. | Implementado | `ContratoSaldos::resumen()` calcula `excedente`; vista lo muestra “a favor”. |
| RF-53 | Asignar permisos granulares para abonos. | Implementado | `abonos.ver`, `abonos.registrar`, `abonos.corregir` en el catálogo UI y rutas. |
| RF-54 | Mostrar el avance acumulado del 50 % sin bloquear etapas. | Implementado | Indicador en la vista; completar fotografía no exige el 50 %. |

---

## 7. Alumnos (implementado, alcance en revisión)

| ID | Requisito | Estado | Evidencia / límite |
|---|---|---|---|
| RF-44 | Registrar alumnos nominales por contrato con precio individual. | **Fuera del alcance actual** | `alumnos` + `actualizarAlumno()`; pruebas 14–15. |
| RF-45 | Aplicar excepciones de precio por alumno. | **Fuera del alcance actual** | `ajuste_alumnos`; prueba 15. |
| RF-46 | Incluir o excluir alumnos del cuadro/anuario. | **Fuera del alcance actual** | `alumnos.incluir_en_cuadro`. |

> Estas funciones están implementadas y probadas, pero el alcance aprobado es por **cantidad de alumnos**. Su simplificación (eliminar registro nominal) sigue pendiente de aprobación. No se eliminó nada.

---

## 8. Catálogo administrativo

| ID | Requisito | Estado | Evidencia / límite |
|---|---|---|---|
| RF-47 | Gestionar portafolios (crear, editar, eliminar). | Implementado | `PortafolioAdminController`; solo `Dueno`. |
| RF-48 | Gestionar servicios con imagen, precio interno, medida, formato y galería. | Implementado | `ServicioAdminController`; solo `Dueno` para escritura. |
| RF-49 | Mostrar servicios activos en la web pública. | Implementado | `Home::index()` filtra `activo = 1`. |

---

## 9. Requisitos parciales y en revisión: detalle del vacío

| ID | Qué existe | Qué falta |
|---|---|---|
| RF-44 | Tabla y CRUD nominal de alumnos. | Definición para retirar el registro nominal; el alcance nuevo opera por cantidad, pero las tablas se conservan. |
| RF-45 | Excepciones por alumno. | Retiro seguro, sujeto a autorización; ya no es el mecanismo del alcance vigente. |
| RF-46 | Marca `incluir_en_cuadro`. | Definición de cómo se usa en la producción de cuadros. |
| RF-43 | Validación de transición de etapas. | Falta bloqueo adicional por saldo o estado de contrato; por decisión, el 50 % no bloquea. |

---

## 10. Requisitos pendientes (no implementados)

| ID | Requisito | Motivo de estado |
|---|---|---|
| RF-43 | Bloqueo de etapas por saldo o contrato cerrado. | Solo existe validación de transición; no hay bloqueo económico ni por estado. El 50 % es indicador no bloqueante por decisión aprobada. |

---

## 11. Propuestas NO implementadas (separadas del alcance)

Estas ideas se evaluaron, pero **no forman parte del sistema actual** y no deben presentarse como requisitos cumplidos:

| Propuesta | Estado |
|---|---|
| Eliminar tablas `alumnos` / `ajuste_alumnos`. | **No ejecutada.** Requiere propuesta y autorización; las tablas se conservan. |
| Eliminar `monto_pagado` / `monto_saldo` y calcular solo desde abonos. | **No ejecutada.** Se conservan como cachés recalculadas para no romper dashboard ni reportes. |
| Bloqueo de etapas por saldo o estado. | **No ejecutada.** El 50 % es indicador no bloqueante por decisión aprobada. |
| Pasarela de pagos, conciliación bancaria y devolución automática. | **Fuera de alcance.** |
| Aplicar la migración de abonos a `piero_system`. | **No ejecutada.** Solo se aplicó en `piero_system_test`. |

---

## 12. Trazabilidad con pruebas

| Requisito | Prueba(s) |
|---|---|
| RF-09, RF-10, RF-11, RF-12 | P-01, P-02 |
| RF-16 | P-03 |
| RF-03, RF-04, RF-05 | P-04 |
| RF-23, RF-24, RF-25 | P-05, P-06, P-07, P-08 |
| RF-28, RF-29 | P-09, P-10, P-11 |
| RF-31 | P-12, P-13 |
| RF-37, RF-38 | P-14, P-15, P-16 |
| RF-36 | P-17 |
| RF-39 | P-18 |
| RF-30, RF-40 | P-19, P-20 |
| RF-32 | P-21 |
| Integridad FK | P-22, P-23 |
| RF-41, RF-42 | Suite de abonos: 32/32 PASS (2026-12-11). |
| RF-50, RF-52, RF-54 | Suite de abonos: cantidades, excedente y 50 % no bloqueante. |
| RF-40, RF-51 | Suite de abonos: PDFs independientes. |
| RF-53 | Suite de abonos: permisos granulares. |
| RF-20 | Recálculo verificado por la suite de abonos. |

> La suite de 32 pruebas se ejecutó en `piero_system_test`; la regresión de 23 pruebas también se re-ejecutó con 23/23 PASS. Ver [`05_MATRIZ_PRUEBAS.md`](05_MATRIZ_PRUEBAS.md).

---

## 13. Conclusión

El sistema cumple el flujo comercial completo, la administración de catálogo, cuentas y reportes, y —en `piero_system_test`— el registro de abonos, el cálculo de saldos, las adendas por cantidad y los PDFs independientes. El único requisito funcional pendiente es el **bloqueo de etapas por saldo o contrato cerrado**, que por decisión aprobada no se implementó (el 50 % es un indicador no bloqueante). El registro nominal de alumnos sigue existiendo y su retiro requiere autorización.
