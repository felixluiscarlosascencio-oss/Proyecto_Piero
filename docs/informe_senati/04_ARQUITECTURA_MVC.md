# Arquitectura MVC real — PIERO_SYSTEM

**Framework:** CodeIgniter 4.7.5
**Lenguaje:** PHP 8.2.12
**Base de datos:** MySQL 8.4.9 LTS (MySQLi, `utf8mb4`)
**Servidor web de desarrollo:** PHP built-in server (`php spark serve`)
**Alcance:** arquitectura implementada, verificada desde el código. No incluye diseño propuesto.

---

## 1. Vista general

PIERO_SYSTEM sigue el patrón **MVC** de CodeIgniter 4 con una capa adicional de **librerías de dominio** y **helpers**. No usa un ORM completo: los modelos extienden `CodeIgniter\Model` para operaciones simples y los controladores usan el Query Builder para consultas y transacciones.

```text
Navegador
   │
   ▼
public/index.php ──► CodeIgniter Front Controller
   │
   ├─ CSRF global (Config\Filters)
   ├─ Filtro de sesión/permisos (App\Filters\AuthFilter)
   ▼
app/Config/Routes.php
   │
   ▼
Controladores (app/Controllers)
   │        ├── Modelos (app/Models)
   │        ├── Librerías de dominio (app/Libraries)
   │        ├── Helpers (app/Helpers)
   │        └── Base de datos (MySQLi / Query Builder)
   ▼
Vistas (app/Views) ──► HTML / PDF (Dompdf)
```

---

## 2. Estructura de carpetas relevante

| Ruta | Contenido | Rol |
|---|---|---|
| `public/index.php` | Front controller | Punto de entrada único. |
| `app/Config/Routes.php` | Rutas | Define URLs, métodos HTTP y filtros por ruta. |
| `app/Config/Filters.php` | Filtros | CSRF global, `secureheaders`, alias `auth`. |
| `app/Config/Database.php` | Conexiones | Grupos `mysql`, `mysql_test` y `default`. |
| `app/Filters/AuthFilter.php` | Autenticación/autorización | Sesión, cuenta activa, cambio obligatorio de contraseña y permisos. |
| `app/Controllers` | 12 archivos (4 277 líneas) | Lógica de cada módulo. |
| `app/Models` | 5 modelos | Acceso a datos de catálogo, cotizaciones y notificaciones. |
| `app/Libraries` | 7 librerías | Reglas de dominio reutilizables. |
| `app/Helpers` | 3 helpers | Funciones de vista y contacto. |
| `app/Views` | Vistas públicas, panel, layouts y errores | Presentación. |
| `app/Database/Migrations` | 26 migraciones | Esquema versionado. |
| `app/Database/Seeds` | `MasterDataSeeder`, `SequenceSeeder` | Datos maestros y secuencias. |
| `docs/informe_senati` | Esta documentación | Evidencia académica. |

---

## 3. Capa de controladores

| Controlador | Líneas | Responsabilidad | Permiso principal |
|---|---:|---|---|
| `Home` | 93 | Inicio y catálogo público. | Público |
| `AuthController` | 153 | Login, logout, cambio de contraseña, sin acceso. | Público / sesión |
| `SolicitudCotizacionController` | 262 | Solicitud pública, validación y reCAPTCHA. | Público |
| `DashboardController` | 525 | Dashboard, reportes, búsqueda global. | `dashboard.ver`, `reportes.ver` |
| `CotizacionController` | 1 326 | Solicitudes, cotizaciones, versiones, estados, contrato y PDF. | `cotizaciones.*`, `admin` |
| `ContratoController` | 858 | Contratos, etapas, adendas por cantidad, saldos y PDFs. | `contratos.ver`, `contratos.editar` |
| `AbonoController` | 304 | Registro, anulación y corrección de abonos. | `abonos.ver`, `abonos.registrar`, `abonos.corregir` |
| `ServicioAdminController` | 340 | CRUD de servicios e imágenes. | `servicios.ver`, `admin` |
| `PortafolioAdminController` | 243 | CRUD de portafolios. | `admin` |
| `UsuarioAdminController` | 273 | Cuentas, roles, permisos y reseteo. | `usuarios.ver`, `admin` |
| `SolicitudAdminController` | 111 | Aprobación/denegación de solicitudes sensibles. | `admin` |
| `NotificacionController` | 71 | Bandeja y marcado de notificaciones. | Sesión |
| `BaseController` | 73 | Helpers comunes y respuesta 403. | — |

**Patrón de autorización:** el filtro `auth` protege todo `/admin/*`; cada controlador vuelve a validar el permiso específico con `AdminAccess::can()` o `AdminAccess::isAdmin()`. Esto evita depender solo de la ruta.

---

## 4. Capa de modelos y librerías

### 4.1 Modelos

| Modelo | Tabla | Uso |
|---|---|---|
| `CotizacionModel` | `solicitudes_cotizacion` | Cotizaciones, estados y constantes del flujo. |
| `ServicioModel` | `servicios` | Catálogo de servicios. |
| `PortafolioModel` | `portafolios` | Catálogo de portafolios. |
| `SolicitudAdminModel` | `solicitudes_admin` | Solicitudes de aprobación. |
| `NotificacionModel` | `notificaciones` | Notificaciones internas. |
| `ContratoAbonoModel` | `contrato_abonos` | Abonos válidos, total abonado y consultas del historial. |

### 4.2 Librerías de dominio

| Librería | Responsabilidad real |
|---|---|
| `AdminAccess` | Catálogo de permisos, normalización, `can()`, `isAdmin()`, ruta inicial. |
| `DocumentoCodigo` | Consecutivos `SOL/COT/CON/ADE` por año con transacción y bloqueo. |
| `ContratoEtapas` | Define e inicializa las 5 etapas del contrato. |
| `ContratoSaldos` | Calcula monto vigente, abonado, saldo, umbral del 50 %, excedente y recálculo transaccional. |
| `Notificaciones` | Crea notificaciones para administradores o usuarios. |
| `CatalogoServicios` | Normaliza los servicios seleccionados en la solicitud pública. |
| `CatalogoImagenes` | Gestión de imágenes del catálogo. |
| `Text` | Utilidades de texto. |

### 4.3 Helpers

| Helper | Uso |
|---|---|
| `servicio_helper.php` | Presentación de servicios (precios, textos, listas). |
| `panel_helper.php` | Menú, badges y utilidades del panel. |
| `contacto_helper.php` | Número de WhatsApp y enlace `wa.me`. |

---

## 5. Capa de vistas

| Grupo | Vistas principales |
|---|---|
| Público | `public/home.php`, `public/catalogo.php` |
| Layouts | `layouts/main.php`, `layouts/admin.php` |
| Dashboard | `admin/dashboard/index.php`, `admin/busqueda.php` |
| Cotizaciones | `admin/cotizaciones/index.php`, `detalle.php`, `nueva.php`, `historial.php`, `pdf.php`, `_etapa_badge.php` |
| Contratos | `admin/contratos/index.php`, `editar.php`, `_abonos.php`, `pdf.php`, `adenda_pdf.php` |
| Catálogo | `admin/servicios/index.php`, `form.php`, `admin/portafolios/form.php` |
| Cuentas | `admin/usuarios/index.php`, `admin/login.php`, `admin/cambiar_password.php` |
| Notificaciones | `admin/notificaciones/index.php` |
| Solicitudes admin | `admin/solicitudes/index.php` |
| Errores/permisos | `admin/sin-acceso.php`, `admin/sin-permiso.php` |

Los PDF se generan con **Dompdf** a partir de vistas HTML (`cotizaciones/pdf.php`, `contratos/pdf.php`, `contratos/adenda_pdf.php`), no con una librería de reportes externa.

---

## 6. Flujo de una petición (ejemplo real: crear cotización)

1. El administrador abre `GET /admin/cotizaciones/nueva`.
2. `AuthFilter` valida sesión, cuenta activa y permiso `admin`.
3. `CotizacionController::nueva()` carga portafolios y servicios.
4. El formulario hace `POST /admin/cotizaciones/crear` con token CSRF.
5. `CotizacionController::crear()` valida datos y abre una transacción.
6. `DocumentoCodigo::siguiente('COT')` reserva el consecutivo con `SELECT … FOR UPDATE`.
7. Se inserta en `solicitudes_cotizacion` y se registra un evento en `eventos_comerciales`.
8. Se confirma la transacción y se redirige a la vista de la cotización.

Flujo completo del negocio:

```text
Solicitud pública (SOL)
   → revisión administrativa
   → cotización formal (COT, con versiones)
   → envío / aceptación / rechazo
   → contrato (CON)
   → 5 etapas operativas
   → adendas (ADE) y ajustes de saldo
   → PDF de cotización y contrato
```

---

## 7. Seguridad implementada

| Control | Implementación real |
|---|---|
| Autenticación | `password_hash` / `password_verify` (bcrypt). |
| Sesión | Sesión de CodeIgniter; `logged_in`, `id_usuario`, `rol`, `permisos`. |
| Cuenta activa | `AuthFilter` consulta `usuarios.activo` en cada petición. |
| Cambio obligatorio | `debe_cambiar_password` fuerza la pantalla de cambio. |
| Autorización | `AdminAccess` + filtros por ruta + validación en controlador. |
| CSRF | Filtro global `csrf` en `Config\Filters`. |
| reCAPTCHA | Verificación server-side en la solicitud pública. |
| Honeypot | Campo `website` oculto en el formulario público. |
| Lenguaje | Lista de palabras prohibidas normalizada (sin tildes). |
| SQL | Query Builder con *binding*; sin concatenación de entrada de usuario. |
| Integridad | 15 FKs; `RESTRICT` en documentos y `SET NULL` en auditoría. |
| PDF | Generación server-side con Dompdf. |

**Limitaciones reales:** `CI_ENVIRONMENT=development` y `Cookie.secure=false` en local; MySQL escucha en todas las interfaces. Son ajustes de despliegue, no de arquitectura, y no se modificaron.

---

## 8. Separación de responsabilidades

| Responsabilidad | Dónde vive |
|---|---|
| Validación de entrada | Controladores (`$validation`, `postString`, reglas). |
| Reglas de negocio | Controladores + librerías (`ContratoEtapas`, `DocumentoCodigo`, `AdminAccess`). |
| Acceso a datos | Modelos y Query Builder. |
| Presentación | Vistas y layouts. |
| Seguridad transversal | `AuthFilter`, CSRF, `AdminAccess`. |
| Estructura de datos | Migraciones versionadas + seeders. |

**Deuda técnica identificada:** parte de la lógica de negocio (saldos, adendas, versionado) está en controladores grandes (`CotizacionController` 1 330 líneas, `ContratoController` 858 líneas). Se añadió `ContratoSaldos` para centralizar el cálculo, pero la refactorización completa no se ejecutó; se documenta como mejora futura.
