<?php
helper('contacto');

$vistaServicios = service('request')->getGet('vista') === 'servicios';
$opcionesServicio = [
    'anuarios' => 'Anuarios',
    'cuadros-inicial' => 'Cuadros Inicial',
    'cuadros-primaria-secundaria' => 'Cuadros Primaria y Secundaria',
];
$opcionActiva = service('request')->getGet('opcion');

if (! is_string($opcionActiva) || ! isset($opcionesServicio[$opcionActiva])) {
    $opcionActiva = 'cuadros-inicial';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('titulo') ?> | Piero Producciones</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>
<body>
    <header class="cabecera">
        <div class="contenedor cabecera__interior">
            <a class="logo" href="<?= base_url() ?>">Piero <span>Producciones</span></a>

            <button class="menu-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="menu-principal">
                <span></span><span></span><span></span>
            </button>

            <nav class="menu" id="menu-principal" aria-label="Menú principal">
                <a href="<?= base_url() ?>"<?= $vistaServicios ? '' : ' class="is-active"' ?>>Inicio</a>
                <div class="menu-desplegable">
                    <a href="<?= base_url() . '?vista=servicios#servicios' ?>" class="<?= $vistaServicios ? 'is-active' : '' ?>" aria-haspopup="true">
                        Servicios <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </a>
                    <div class="menu-submenu">
                        <?php foreach ($opcionesServicio as $clave => $titulo): ?>
                            <a href="<?= base_url() . '?vista=servicios&amp;opcion=' . $clave . '#servicios' ?>" class="<?= $vistaServicios && $opcionActiva === $clave ? 'is-active' : '' ?>"><?= esc($titulo) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <a href="<?= base_url() . '#nosotros' ?>">Nosotros</a>
                <a href="<?= base_url() . '#portafolio' ?>">Portafolio</a>
                <a href="<?= base_url() . '#cotizador' ?>">Cotización</a>
                <?php if (session()->get('logged_in')): ?>
                    <div class="menu-admin">
                        <a href="<?= base_url('admin/cotizaciones') ?>">Administración</a>
                        <span class="menu-user"><i class="fa-solid fa-user-gear" aria-hidden="true"></i> <?= esc(session()->get('username') ?? 'admin') ?></span>
                        <form action="<?= base_url('logout') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="menu-logout">Salir</button>
                        </form>
                    </div>
                <?php else: ?>
                    <a class="menu-login" href="<?= base_url('login') ?>">
                        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Ingresar
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main>
        <?= $this->renderSection('contenido') ?>
    </main>

    <footer class="pie">
        <div class="contenedor pie__interior">
            <div>
                <strong>Piero Producciones</strong>
                <p>Fotografía y video escolar para promociones inolvidables.</p>
            </div>
            <p>&copy; <?= date('Y') ?> Piero Producciones. Todos los derechos reservados.</p>
        </div>
    </footer>

    <a class="wsp-flotante" href="<?= base_url('#cotizador') ?>" aria-label="Solicitar cotización" title="Solicitar cotización">
        <?= icono_wsp() ?>
    </a>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script>
        (() => {
            const toggle = document.querySelector('.menu-toggle');
            const menu = document.getElementById('menu-principal');
            if (!toggle || !menu) return;
            toggle.addEventListener('click', () => {
                const abierto = menu.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', String(abierto));
            });
            menu.querySelectorAll('a').forEach((enlace) => enlace.addEventListener('click', () => {
                menu.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }));
        })();
    </script>
</body>
</html>
