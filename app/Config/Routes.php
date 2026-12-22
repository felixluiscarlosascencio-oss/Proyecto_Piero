<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('catalogo/(:num)', 'Home::catalogo/$1');

$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::processLogin');
$routes->post('logout', 'AuthController::logout');
$routes->post('cotizaciones/solicitar', 'SolicitudCotizacionController::crear');

$routes->group('admin', ['filter' => 'auth'], static function ($routes): void {
    $routes->get('/', 'DashboardController::index', ['filter' => 'auth:dashboard.ver']);
    $routes->get('dashboard', 'DashboardController::index', ['filter' => 'auth:dashboard.ver']);
    $routes->get('sin-acceso', 'AuthController::sinAcceso');
    $routes->get('cambiar-password', 'AuthController::mostrarCambioPassword');
    $routes->post('cambiar-password', 'AuthController::cambiarPassword');
    $routes->get('reportes', 'DashboardController::reportes', ['filter' => 'auth:reportes.ver']);
    $routes->get('buscar', 'DashboardController::buscar');
    $routes->get('notificaciones', 'NotificacionController::index');
    $routes->post('notificaciones/leer-todas', 'NotificacionController::marcarTodas');
    $routes->post('notificaciones/(:num)/leer', 'NotificacionController::marcarLeida/$1');
    $routes->get('cotizaciones', 'CotizacionController::index');
    $routes->get('cotizaciones/historial', 'CotizacionController::historial', ['filter' => 'auth:cotizaciones.historial']);
    $routes->get('cotizaciones/vigentes', 'CotizacionController::vigentes', ['filter' => 'auth:cotizaciones.vigentes']);
    $routes->get('cotizaciones/nueva', 'CotizacionController::nueva', ['filter' => 'auth:admin']);
    $routes->get('cotizaciones/(:num)/duplicar', 'CotizacionController::duplicar/$1', ['filter' => 'auth:admin']);
    $routes->post('cotizaciones/crear', 'CotizacionController::crear', ['filter' => 'auth:admin']);
    $routes->get('cotizaciones/(:num)/ver', 'CotizacionController::ver/$1');
    $routes->get('cotizaciones/(:num)', 'CotizacionController::ver/$1');
    $routes->post('cotizaciones/(:num)/eliminar', 'CotizacionController::eliminar/$1');
    $routes->post('cotizaciones/(:num)/precios', 'CotizacionController::actualizarPrecios/$1', ['filter' => 'auth:admin']);
    $routes->post('cotizaciones/(:num)/revision', 'CotizacionController::marcarEnRevision/$1', ['filter' => 'auth:admin']);
    $routes->post('cotizaciones/(:num)/activar', 'CotizacionController::activar/$1', ['filter' => 'auth:admin']);
    $routes->post('cotizaciones/(:num)/aceptar', 'CotizacionController::aceptar/$1', ['filter' => 'auth:admin']);
    $routes->post('cotizaciones/(:num)/rechazar', 'CotizacionController::rechazar/$1', ['filter' => 'auth:admin']);
    $routes->post('cotizaciones/(:num)/contrato', 'CotizacionController::pasarAContrato/$1', ['filter' => 'auth:admin']);
    $routes->get('cotizaciones/(:num)/pdf', 'CotizacionController::descargarPdf/$1');

    $routes->get('usuarios', 'UsuarioAdminController::index', ['filter' => 'auth:usuarios.ver']);
    $routes->post('usuarios', 'UsuarioAdminController::crear', ['filter' => 'auth:admin']);
    $routes->post('usuarios/(:num)', 'UsuarioAdminController::actualizar/$1', ['filter' => 'auth:admin']);
    $routes->post('usuarios/(:num)/eliminar', 'UsuarioAdminController::eliminar/$1', ['filter' => 'auth:admin']);
    $routes->post('usuarios/(:num)/estado', 'UsuarioAdminController::cambiarEstado/$1', ['filter' => 'auth:admin']);
    $routes->post('usuarios/(:num)/reset-password', 'UsuarioAdminController::resetPassword/$1', ['filter' => 'auth:admin']);

    $routes->get('solicitudes', 'SolicitudAdminController::index', ['filter' => 'auth:admin']);
    $routes->post('solicitudes/(:num)/aprobar', 'SolicitudAdminController::resolver/$1/aprobar', ['filter' => 'auth:admin']);
    $routes->post('solicitudes/(:num)/denegar', 'SolicitudAdminController::resolver/$1/denegar', ['filter' => 'auth:admin']);

    $routes->get('portafolios', 'PortafolioAdminController::index', ['filter' => 'auth:admin']);
    $routes->get('portafolios/nuevo', 'PortafolioAdminController::nuevo', ['filter' => 'auth:admin']);
    $routes->post('portafolios', 'PortafolioAdminController::crear', ['filter' => 'auth:admin']);
    $routes->get('portafolios/(:num)/editar', 'PortafolioAdminController::editar/$1', ['filter' => 'auth:admin']);
    $routes->post('portafolios/(:num)', 'PortafolioAdminController::actualizar/$1', ['filter' => 'auth:admin']);
    $routes->post('portafolios/(:num)/eliminar', 'PortafolioAdminController::eliminar/$1', ['filter' => 'auth:admin']);

    $routes->get('servicios', 'ServicioAdminController::index', ['filter' => 'auth:servicios.ver']);
    $routes->get('servicios/nuevo', 'ServicioAdminController::nuevo', ['filter' => 'auth:admin']);
    $routes->post('servicios', 'ServicioAdminController::crear', ['filter' => 'auth:admin']);
    $routes->get('servicios/(:num)/editar', 'ServicioAdminController::editar/$1', ['filter' => 'auth:admin']);
    $routes->post('servicios/(:num)', 'ServicioAdminController::actualizar/$1', ['filter' => 'auth:admin']);
    $routes->post('servicios/(:num)/eliminar', 'ServicioAdminController::eliminar/$1', ['filter' => 'auth:admin']);

    $routes->get('contratos', 'ContratoController::index', ['filter' => 'auth:contratos.ver']);
    $routes->get('contratos/(:num)', 'ContratoController::editar/$1', ['filter' => 'auth:contratos.ver']);
    $routes->get('contratos/(:num)/pdf', 'ContratoController::descargarPdf/$1', ['filter' => 'auth:contratos.ver']);
    $routes->get('contratos/(:num)/adendas/(:num)/pdf', 'ContratoController::descargarAdendaPdf/$1/$2', ['filter' => 'auth:contratos.ver']);
    $routes->post('contratos/(:num)/cambios', 'ContratoController::registrarCambio/$1', ['filter' => 'auth:contratos.editar']);
    $routes->post('contratos/(:num)/etapas', 'ContratoController::actualizarEtapa/$1', ['filter' => 'auth:contratos.editar']);
    $routes->post('contratos/(:num)/cerrar', 'ContratoController::cerrar/$1', ['filter' => 'auth:contratos.cerrar']);
    $routes->post('contratos/(:num)/alumnos/(:num)', 'ContratoController::actualizarAlumno/$1/$2', ['filter' => 'auth:contratos.editar']);
    $routes->get('contratos/(:num)/abonos', 'AbonoController::index/$1', ['filter' => 'auth:abonos.ver']);
    $routes->post('contratos/(:num)/abonos', 'AbonoController::store/$1', ['filter' => 'auth:abonos.registrar']);
    $routes->post('contratos/(:num)/abonos/(:num)/anular', 'AbonoController::anular/$1/$2', ['filter' => 'auth:abonos.corregir']);
    $routes->post('contratos/(:num)/abonos/(:num)/corregir', 'AbonoController::corregir/$1/$2', ['filter' => 'auth:abonos.corregir']);
});
