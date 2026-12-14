# Matriz de roles y permisos — PIERO_SYSTEM

**Fuente:** `app/Libraries/AdminAccess.php`, `app/Config/Routes.php`, `app/Filters/AuthFilter.php` y validaciones dentro de los controladores.
**Alcance:** autorización implementada. No se proponen roles nuevos.

---

## 1. Roles reales

`usuarios.rol` es un `ENUM` con 5 valores. En la práctica **solo `Dueno` tiene privilegios fijos por código**; las demás cuentas reciben permisos individuales en `permisos_json`.

| Rol | ¿Se asigna desde la UI? | Comportamiento real |
|---|---|---|
| `Dueno` | Solo la cuenta administradora existente | `AdminAccess::isAdmin() = true`; **todos** los permisos y acciones `auth:admin`. |
| `Secretaria` | No | Valor heredado del ENUM; sin privilegios automáticos. |
| `Encargado` | Sí (rol por defecto al crear cuentas) | Acceso únicamente a los permisos marcados en su ficha. |
| `Fotografo` | No | Valor heredado del ENUM; sin privilegios automáticos. |
| `Produccion` | No | Valor heredado del ENUM; sin privilegios automáticos. |

> `UsuarioAdminController::crear()` inserta siempre `rol = 'Encargado'`. Los permisos efectivos provienen de `permisos_json`, no del rol. Esto es un hallazgo de implementación, no un cambio propuesto.

---

## 2. Catálogo de permisos visible en la UI

`AdminAccess::PERMISSION_GROUPS` define **14 permisos** agrupados en 7 módulos:

| Grupo | Permiso | Etiqueta |
|---|---|---|
| Dashboard | `dashboard.ver` | Dashboard |
| Cotizaciones | `cotizaciones.solicitudes` | Solicitudes recibidas |
| Cotizaciones | `cotizaciones.creadas` | Cotizaciones creadas |
| Cotizaciones | `cotizaciones.vigentes` | Cotizaciones vigentes |
| Cotizaciones | `cotizaciones.historial` | Historial de versiones |
| Cotizaciones | `cotizaciones.eliminar` | Solicitar eliminación de cotizaciones |
| Servicios | `servicios.ver` | Servicios |
| Contratos | `contratos.ver` | Contratos |
| Contratos | `contratos.editar` | Editar contratos y adendas |
| Abonos | `abonos.ver` | Ver abonos y saldos |
| Abonos | `abonos.registrar` | Registrar abonos |
| Abonos | `abonos.corregir` | Anular y corregir abonos |
| Usuarios | `usuarios.ver` | Usuarios |
| Reportes | `reportes.ver` | Reportes |

### Permisos especiales

| Permiso | Dónde se usa | Quién lo ejerce |
|---|---|---|
| `contratos.editar` | Adendas, cantidades y etapas del contrato | `Dueno` y cuentas con el permiso marcado. |
| `cotizaciones.eliminar` | `CotizacionController::eliminar()` | `Dueno` y cuentas con el permiso marcado. |
| `abonos.ver` | Historial de abonos | `Dueno` y cuentas con el permiso marcado. |
| `abonos.registrar` | Alta de abonos | `Dueno` y cuentas con el permiso marcado. |
| `abonos.corregir` | Anulación y corrección | `Dueno` y cuentas con el permiso marcado. |

Además existe el argumento especial **`admin`**, que no es un permiso del catálogo: exige `AdminAccess::isAdmin()` (rol `Dueno`).

---

## 3. Matriz de acceso por ruta

| Ruta | Método | Filtro de ruta | Validación adicional | Dueno | Cuenta con permiso |
|---|---|---|---|---|---|
| `/` , `/catalogo/{id}` | GET | — | — | Público | Público |
| `/login`, `/cotizaciones/solicitar` | GET/POST | — | CSRF, reCAPTCHA | Público | Público |
| `/admin`, `/admin/dashboard` | GET | `auth:dashboard.ver` | `AdminAccess::can` | ✅ | Si tiene `dashboard.ver` |
| `/admin/reportes` | GET | `auth:reportes.ver` | `AdminAccess::can` | ✅ | Si tiene `reportes.ver` |
| `/admin/buscar` | GET | `auth` | Filtra resultados por permiso | ✅ | Parcial según permisos |
| `/admin/notificaciones*` | GET/POST | `auth` | Solo sesión | ✅ | Cualquier cuenta activa |
| `/admin/cotizaciones` | GET | `auth` | `AdminAccess` en controlador | ✅ | Según vista permitida |
| `/admin/cotizaciones/vigentes` | GET | `auth:cotizaciones.vigentes` | — | ✅ | `cotizaciones.vigentes` |
| `/admin/cotizaciones/historial` | GET | `auth:cotizaciones.historial` | — | ✅ | `cotizaciones.historial` |
| `/admin/cotizaciones/nueva`, `/crear` | GET/POST | `auth:admin` | — | ✅ | Solo `Dueno` |
| `/admin/cotizaciones/{id}/duplicar` | GET | `auth:admin` | — | ✅ | Solo `Dueno` |
| `/admin/cotizaciones/{id}/ver` | GET | `auth` | `canAny` de cotizaciones | ✅ | Cualquier permiso de cotizaciones |
| `/admin/cotizaciones/{id}/precios`, `/revision`, `/activar`, `/aceptar`, `/rechazar`, `/contrato` | POST | `auth:admin` | — | ✅ | Solo `Dueno` |
| `/admin/cotizaciones/{id}/eliminar` | POST | `auth` | `isAdmin` o `cotizaciones.eliminar` | ✅ | Cuenta con `cotizaciones.eliminar` |
| `/admin/cotizaciones/{id}/pdf` | GET | `auth` | `canAny` de cotizaciones | ✅ | Cualquier permiso de cotizaciones |
| `/admin/contratos`, `/contratos/{id}`, `/pdf`, `/adendas/{id}/pdf` | GET | `auth:contratos.ver` | `contratos.ver` en controlador | ✅ | `contratos.ver` |
| `/admin/contratos/{id}/abonos` | GET | `auth:abonos.ver` | `abonos.ver` + `contratos.ver` | ✅ | `abonos.ver` |
| `/admin/contratos/{id}/abonos` | POST | `auth:abonos.registrar` | `abonos.registrar` | ✅ | `abonos.registrar` |
| `/admin/contratos/{id}/abonos/{id}/anular`, `/corregir` | POST | `auth:abonos.corregir` | `abonos.corregir` | ✅ | `abonos.corregir` |
| `/admin/contratos/{id}/cambios`, `/etapas`, `/alumnos/{id}` | POST | `auth:contratos.editar` | `contratos.editar` | ✅ | Cuenta con `contratos.editar` |
| `/admin/servicios` | GET | `auth:servicios.ver` | — | ✅ | `servicios.ver` |
| `/admin/servicios/nuevo`, editar, eliminar | GET/POST | `auth:admin` | — | ✅ | Solo `Dueno` |
| `/admin/portafolios*` | GET/POST | `auth:admin` | — | ✅ | Solo `Dueno` |
| `/admin/usuarios` | GET | `auth:usuarios.ver` | — | ✅ | `usuarios.ver` |
| `/admin/usuarios` (crear/editar/eliminar/estado/reset) | POST | `auth:admin` | — | ✅ | Solo `Dueno` |
| `/admin/solicitudes` y resolver | GET/POST | `auth:admin` | — | ✅ | Solo `Dueno` |

**Leyenda:** ✅ = acceso permitido.

---

## 4. Matriz resumida por módulo

| Módulo | Ver | Crear | Editar | Eliminar | Acciones de estado |
|---|---|---|---|---|---|
| Dashboard | `dashboard.ver` | — | — | — | — |
| Reportes | `reportes.ver` | — | — | — | — |
| Cotizaciones | `cotizaciones.solicitudes/creadas/vigentes/historial` | Solo `Dueno` | Solo `Dueno` (precios) | Solo `Dueno` | Solo `Dueno` |
| Contratos | `contratos.ver` | Se crea desde cotización (solo `Dueno`) | `contratos.editar` | No permitido por FK | `contratos.editar` |
| Abonos | `abonos.ver` | `abonos.registrar` | `abonos.corregir` | No se borra historial | `abonos.corregir` |
| Servicios | `servicios.ver` | Solo `Dueno` | Solo `Dueno` | Solo `Dueno` | — |
| Portafolios | Solo `Dueno` | Solo `Dueno` | Solo `Dueno` | Solo `Dueno` | — |
| Usuarios | `usuarios.ver` | Solo `Dueno` | Solo `Dueno` | Solo `Dueno` | Solo `Dueno` |
| Solicitudes admin | Solo `Dueno` | — | — | — | Solo `Dueno` |
| Notificaciones | Sesión | — | — | — | Marcar leídas |

---

## 5. Reglas de seguridad asociadas

| Regla | Implementación |
|---|---|
| Sesión obligatoria en `/admin/*` | `AuthFilter` redirige a `/login`. |
| Cuenta desactivada | `AuthFilter` consulta `usuarios.activo` en cada petición y cierra la sesión. |
| Cambio obligatorio de contraseña | `debe_cambiar_password = 1` fuerza `/admin/cambiar-password`. |
| Fuerza bruta | 5 intentos por usuario+IP en 300 segundos (`Throttler`). |
| Contraseña | Mínimo 10 caracteres; distinta de la actual; confirmación obligatoria. |
| Cuenta `Dueno` protegida | `UsuarioAdminController::actualizar()` rechaza editar cuentas `Dueno`. |
| Permisos desconocidos | `AdminAccess::normalizePermissions()` los descarta contra el catálogo. |
| Compatibilidad | `cotizaciones.ver` se expande a los 4 permisos de cotizaciones; `usuarios.editar` a `usuarios.ver`. |
| CSRF | Filtro global en todas las peticiones. |

---

## 6. Hallazgos y riesgos de autorización

1. **Catálogo actualizado:** `contratos.editar`, `cotizaciones.eliminar` y los permisos de abonos ya están en el catálogo visible y pueden asignarse desde la UI.
2. **Rol vs permisos:** crear una cuenta siempre asigna `Encargado`; los demás valores del ENUM no se usan desde la interfaz.
3. **Rutas de contratos y abonos con filtro declarativo:** además de la validación interna, las rutas exigen `contratos.ver`, `contratos.editar`, `abonos.ver`, `abonos.registrar` o `abonos.corregir` según corresponda.
4. **Notificaciones:** accesibles a cualquier cuenta activa, sin permiso específico; cada usuario solo ve las suyas.
5. **Búsqueda global:** accesible a cualquier cuenta activa, pero los resultados se filtran por permisos en el controlador.

> `Dueno` conserva todos los permisos. Ningún permiso se asigna automáticamente al personal.
