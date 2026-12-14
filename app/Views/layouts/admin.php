<?php
$rutaActual = trim(uri_string(), '/');
$esFormularioCotizacion = $rutaActual === 'admin/cotizaciones/nueva'
    || preg_match('#^admin/cotizaciones/[0-9]+/duplicar$#', $rutaActual) === 1;
$enCotizaciones = str_starts_with($rutaActual, 'admin/cotizaciones');
$pendientesRevision = panel_contar_solicitudes_pendientes();
$notificacionesNoLeidas = panel_notificaciones_no_leidas();
$notificacionesPanel = panel_notificaciones(6);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($this->renderSection('titulo')) ?> | Administración - Piero Producciones</title>
    <?php if (str_starts_with($rutaActual, 'admin/servicios') || str_starts_with($rutaActual, 'admin/portafolios') || $esFormularioCotizacion): ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= base_url('css/admin.css') ?>">
</head>
<body>
    <div class="admin-shell<?= in_array($rutaActual, ['admin', 'admin/dashboard', 'admin/reportes'], true) ? ' dashboard-shell' : '' ?>">
        <aside class="admin-sidebar">
            <header class="admin-sidebar-head">
                <a class="admin-brand" href="<?= \App\Libraries\AdminAccess::landingUrl() ?>">PIERO <span>PRODUCCIONES</span></a>
            </header>
            <nav class="admin-nav" aria-label="Menú administrativo">
                <?php if (\App\Libraries\AdminAccess::can('dashboard.ver')): ?>
                <div class="admin-nav-group">
                    <h2 class="admin-nav-heading">General</h2>
                    <a href="<?= base_url('admin/dashboard') ?>" <?= $rutaActual === 'admin/dashboard' || $rutaActual === 'admin' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="11" width="7" height="10" rx="1"/><rect x="3" y="14" width="8" height="7" rx="1"/></svg>
                        Dashboard
                    </a>
                </div>
                <?php endif; ?>
                <?php if (\App\Libraries\AdminAccess::canAny(['cotizaciones.solicitudes', 'cotizaciones.creadas', 'cotizaciones.vigentes', 'cotizaciones.historial'])): ?>
                <div class="admin-nav-group">
                    <h2 class="admin-nav-heading">Comercial</h2>
                    <details class="admin-nav-details" <?= $enCotizaciones ? 'open' : '' ?>>
                        <summary class="<?= $enCotizaciones ? 'is-active' : '' ?>">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h8l4 4v14H7z"/><path d="M15 3v5h5M10 13h6M10 17h6"/></svg>
                            <span>Cotizaciones</span>
                            <?php if (\App\Libraries\AdminAccess::can('cotizaciones.solicitudes') && $pendientesRevision > 0): ?>
                                <span class="nav-count" aria-label="<?= $pendientesRevision ?> solicitudes pendientes"><?= $pendientesRevision > 99 ? '99+' : $pendientesRevision ?></span>
                            <?php endif; ?>
                            <span class="nav-chevron" aria-hidden="true">⌄</span>
                        </summary>
                        <div class="admin-subnav">
                            <?php if (\App\Libraries\AdminAccess::can('cotizaciones.solicitudes')): ?>
                            <a href="<?= base_url('admin/cotizaciones?vista=solicitudes') ?>" <?= $rutaActual === 'admin/cotizaciones' && service('request')->getGet('vista') === 'solicitudes' ? 'aria-current="page"' : '' ?>>
                                Solicitudes recibidas
                                <?php if ($pendientesRevision > 0): ?><span class="nav-count"><?= $pendientesRevision ?></span><?php endif; ?>
                            </a>
                            <?php endif; ?>
                            <?php if (\App\Libraries\AdminAccess::can('cotizaciones.creadas')): ?>
                            <a href="<?= base_url('admin/cotizaciones?vista=creadas') ?>" <?= $rutaActual === 'admin/cotizaciones' && service('request')->getGet('vista') === 'creadas' ? 'aria-current="page"' : '' ?>>Cotizaciones creadas</a>
                            <?php endif; ?>
                            <?php if (\App\Libraries\AdminAccess::can('cotizaciones.vigentes')): ?>
                            <a href="<?= base_url('admin/cotizaciones/vigentes') ?>" <?= $rutaActual === 'admin/cotizaciones/vigentes' ? 'aria-current="page"' : '' ?>>Cotizaciones vigentes</a>
                            <?php endif; ?>
                            <?php if (\App\Libraries\AdminAccess::can('cotizaciones.historial')): ?>
                            <a href="<?= base_url('admin/cotizaciones/historial') ?>" <?= $rutaActual === 'admin/cotizaciones/historial' ? 'aria-current="page"' : '' ?>>Historial de versiones</a>
                            <?php endif; ?>
                        </div>
                    </details>
                </div>
                <?php endif; ?>
                <?php if (\App\Libraries\AdminAccess::can('servicios.ver') || \App\Libraries\AdminAccess::can('contratos.ver') || \App\Libraries\AdminAccess::isAdmin()): ?>
                    <div class="admin-nav-group">
                        <h2 class="admin-nav-heading">Operación</h2>
                        <?php if (\App\Libraries\AdminAccess::can('servicios.ver')): ?>
                            <a href="<?= base_url('admin/servicios') ?>" <?= str_starts_with($rutaActual, 'admin/servicios') || str_starts_with($rutaActual, 'admin/portafolios') ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16l-1 13H5L4 7zM9 7a3 3 0 0 1 6 0"/></svg>Servicios</a>
                        <?php endif; ?>
                        <?php if (\App\Libraries\AdminAccess::isAdmin()): ?>
                            <a href="<?= base_url('admin/solicitudes') ?>" <?= str_starts_with($rutaActual, 'admin/solicitudes') ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v13H8l-4 3zM8 9h8M8 13h5"/></svg>Solicitudes del equipo</a>
                        <?php endif; ?>
                        <?php if (\App\Libraries\AdminAccess::can('contratos.ver')): ?>
                            <a href="<?= base_url('admin/contratos') ?>" <?= str_starts_with($rutaActual, 'admin/contratos') ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18H5zM8 8h8M8 12h8M8 16h5"/></svg>Contratos</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if (\App\Libraries\AdminAccess::can('usuarios.ver') || \App\Libraries\AdminAccess::can('reportes.ver')): ?>
                    <div class="admin-nav-group">
                        <h2 class="admin-nav-heading">Administración</h2>
                        <?php if (\App\Libraries\AdminAccess::can('usuarios.ver')): ?>
                        <a href="<?= base_url('admin/usuarios') ?>" <?= str_starts_with($rutaActual, 'admin/usuarios') ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M17 8h4M19 6v4"/></svg>Usuarios</a>
                        <?php endif; ?>
                        <?php if (\App\Libraries\AdminAccess::can('reportes.ver')): ?>
                            <a href="<?= base_url('admin/reportes') ?>" <?= $rutaActual === 'admin/reportes' ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>Reportes</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </nav>
        </aside>
        <main class="admin-main">
            <header class="admin-topbar">
                <form class="global-search" action="<?= base_url('admin/buscar') ?>" method="get" role="search">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                    <?php $busquedaActual = service('request')->getGet('q'); ?>
                    <input type="search" name="q" value="<?= esc(is_string($busquedaActual) ? $busquedaActual : '') ?>" placeholder="Buscar en el panel" aria-label="Búsqueda global">
                    <button type="submit">Buscar</button>
                </form>
                <?php
                $nombreAdmin = session()->get('nombre') ?: session()->get('username') ?: 'Usuario';
                $cargoAdmin = session()->get('cargo') ?: (session()->get('rol') === 'Dueno' ? 'Dueño' : (session()->get('rol') ?: 'Usuario'));
                ?>
                <div class="topbar-actions">
                    <?php if (\App\Libraries\AdminAccess::isAdmin() && in_array($rutaActual, ['admin', 'admin/dashboard'], true)): ?><a class="button primary compact" href="<?= base_url('admin/cotizaciones/nueva') ?>">+ Nueva cotización</a><?php endif; ?>
                    <details class="admin-notifications">
                        <summary aria-label="Abrir notificaciones">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                            <?php if ($notificacionesNoLeidas > 0): ?><span class="notif-badge"><?= $notificacionesNoLeidas > 99 ? '99+' : $notificacionesNoLeidas ?></span><?php endif; ?>
                        </summary>
                        <div class="notification-popover">
                            <header class="notification-popover-head">
                                <strong>Notificaciones</strong>
                                <a href="<?= base_url('admin/notificaciones') ?>">Ver todas</a>
                            </header>
                            <?php if ($notificacionesPanel === []): ?>
                                <p class="notification-empty">No tienes notificaciones.</p>
                            <?php else: ?>
                                <ul class="notification-list">
                                    <?php foreach ($notificacionesPanel as $notificacion): ?>
                                        <?php $destinoNotif = (string) ($notificacion['enlace'] ?: 'admin/notificaciones'); ?>
                                        <li class="<?= (int) $notificacion['leida'] === 0 ? 'is-unread' : '' ?>">
                                            <?php if ((int) $notificacion['leida'] === 0): ?>
                                                <form action="<?= base_url('admin/notificaciones/' . (int) $notificacion['id'] . '/leer') ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="destino" value="<?= esc($destinoNotif) ?>">
                                                    <button type="submit">
                                                        <strong><?= esc($notificacion['titulo']) ?></strong>
                                                        <small><?= esc($notificacion['creado_en'] ? date('d/m/Y H:i', strtotime($notificacion['creado_en'])) : '') ?></small>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <a href="<?= esc(base_url($destinoNotif)) ?>">
                                                    <strong><?= esc($notificacion['titulo']) ?></strong>
                                                    <small><?= esc($notificacion['creado_en'] ? date('d/m/Y H:i', strtotime($notificacion['creado_en'])) : '') ?></small>
                                                </a>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if ($notificacionesNoLeidas > 0): ?>
                                    <form class="notification-mark-all" action="<?= base_url('admin/notificaciones/leer-todas') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <button type="submit">Marcar todas como leídas</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </details>
                    <details class="admin-menu">
                        <summary aria-label="Abrir menú de usuario">
                            <span class="admin-avatar"><?= esc(mb_strtoupper(mb_substr((string) $nombreAdmin, 0, 1))) ?></span>
                            <span><?= esc($nombreAdmin) ?></span>
                            <span class="admin-menu-chevron" aria-hidden="true">⌄</span>
                        </summary>
                        <div class="admin-menu-popover">
                            <div class="admin-profile">
                                <span class="admin-profile-avatar" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg>
                                </span>
                                <span class="admin-profile-details">
                                    <strong><?= esc($nombreAdmin) ?></strong>
                                    <span><?= esc($cargoAdmin) ?></span>
                                </span>
                            </div>
                            <a href="<?= base_url('admin/notificaciones') ?>">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                                Notificaciones
                                <?php if ($notificacionesNoLeidas > 0): ?><span class="nav-count"><?= $notificacionesNoLeidas ?></span><?php endif; ?>
                            </a>
                            <?php if (\App\Libraries\AdminAccess::can('usuarios.ver')): ?>
                                <a href="<?= base_url('admin/usuarios') ?>">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M17 8h4M19 6v4"/></svg>
                                    Administrar usuarios
                                </a>
                            <?php endif; ?>
                            <form action="<?= base_url('logout') ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
                                    Cerrar sesión
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>
            <?= $this->renderSection('contenido') ?>
        </main>
    </div>
    <?php if (str_starts_with($rutaActual, 'admin/servicios')): ?>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <?php endif; ?>
    <script src="<?= base_url('js/admin-scroll.js') ?>" defer></script>
</body>
</html>
