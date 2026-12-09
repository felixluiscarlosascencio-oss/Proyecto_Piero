<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Servicios<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php
$puedeGestionar = \App\Libraries\AdminAccess::isAdmin();
$etiquetas = [
    'cuadros-inicial'             => 'Cuadros Inicial',
    'cuadros-primaria-secundaria' => 'Cuadros Primaria y Secundaria',
    'anuarios'                    => 'Anuarios',
];
$icono = static function (string $tipo): string {
    return match ($tipo) {
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'eye'  => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="2.5"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/>',
        default => '',
    };
};
?>
<div class="page-heading">
    <h1>Servicios y catálogo</h1>
    <?php if ($puedeGestionar): ?>
    <div class="action-row">
        <a class="button secondary compact" href="<?= base_url('admin/portafolios/nuevo') ?>">+ Portafolio</a>
        <a class="button primary compact" href="<?= base_url('admin/servicios/nuevo') ?>">+ Modelo</a>
    </div>
    <?php endif; ?>
</div>

<?php if ($mensaje = session()->getFlashdata('mensaje')): ?><div class="alert success"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error = session()->getFlashdata('error')): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<?php if ($portafolios === []): ?>
    <section class="panel empty-state">Aún no hay portafolios creados. Usa “+ Portafolio” para comenzar.</section>
<?php else: ?>
    <div class="service-admin-grid">
        <?php foreach ($portafolios as $portafolio): ?>
            <?php $imagen = imagen_portafolio($portafolio); ?>
            <?php $totalModelos = (int) $portafolio['total_servicios']; ?>
            <article class="panel service-admin-card" data-card-portafolio="<?= (int) $portafolio['id'] ?>">
                <div class="portfolio-admin-head">
                    <h2><?= esc($portafolio['titulo']) ?></h2>
                    <span class="status <?= (int) $portafolio['activo'] === 1 ? 'status-aprobado' : 'status-denegada' ?>">
                        <?= (int) $portafolio['activo'] === 1 ? 'Activo' : 'Inactivo' ?>
                    </span>
                </div>

                <?php if ($imagen !== ''): ?>
                    <div class="portfolio-admin-thumb">
                        <img src="<?= esc(imagen_url($imagen)) ?>" alt="Portada de <?= esc($portafolio['titulo']) ?>" loading="lazy">
                    </div>
                <?php endif; ?>

                <p><strong>Categoría:</strong> <?= esc($etiquetas[$portafolio['categoria']] ?? $portafolio['categoria']) ?></p>
                <p><strong>Modelos:</strong> <?= $totalModelos ?></p>

                <div class="portfolio-actions">
                    <?php if ($puedeGestionar): ?>
                    <a class="icon-button" href="<?= base_url('admin/servicios/nuevo?portafolio=' . $portafolio['id']) ?>" title="Agregar modelo a <?= esc($portafolio['titulo'], 'attr') ?>" aria-label="Agregar modelo a <?= esc($portafolio['titulo'], 'attr') ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icono('plus') ?></svg>
                    </a>
                    <?php endif; ?>
                    <button class="icon-button ver-portafolio" type="button" data-ver-portafolio="<?= (int) $portafolio['id'] ?>" title="Ver modelos de <?= esc($portafolio['titulo'], 'attr') ?>" aria-label="Ver modelos de <?= esc($portafolio['titulo'], 'attr') ?>" aria-expanded="false" aria-controls="modelos-portafolio-<?= (int) $portafolio['id'] ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icono('eye') ?></svg>
                    </button>
                    <?php if ($puedeGestionar): ?>
                    <form action="<?= base_url('admin/portafolios/' . $portafolio['id'] . '/eliminar') ?>" method="post" onsubmit="return confirm('¿Eliminar este portafolio?');">
                        <?= csrf_field() ?>
                        <button class="icon-button danger" type="submit" title="Eliminar" aria-label="Eliminar <?= esc($portafolio['titulo'], 'attr') ?>">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icono('trash') ?></svg>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php foreach ($portafolios as $portafolio): ?>
        <?php $modelos = $serviciosPorPortafolio[(int) $portafolio['id']] ?? []; ?>
        <section class="modelos-panel" id="modelos-portafolio-<?= (int) $portafolio['id'] ?>" data-panel-portafolio="<?= (int) $portafolio['id'] ?>" hidden>
            <div class="modelos-panel__head">
                <div>
                    <h2>Modelos de <?= esc($portafolio['titulo']) ?></h2>
                    <span><?= count($modelos) ?> modelo<?= count($modelos) === 1 ? '' : 's' ?></span>
                </div>
                <?php if ($puedeGestionar): ?>
                <a class="button secondary compact" href="<?= base_url('admin/portafolios/' . $portafolio['id'] . '/editar') ?>">Editar portafolio</a>
                <?php endif; ?>
            </div>

            <?php if ($modelos === []): ?>
                <p class="modelos-panel__vacio">Este portafolio aún no tiene modelos.</p>
            <?php else: ?>
                <div class="modelos-panel__lista">
                    <?php foreach ($modelos as $servicio): ?>
                        <?php $imagen = imagen_servicio($servicio); ?>
                        <article class="modelo-admin-card">
                            <?php if ($imagen !== ''): ?>
                                <img class="modelo-admin-card__thumb" src="<?= esc(imagen_url($imagen)) ?>" alt="<?= esc($servicio['nombre_item'], 'attr') ?>" loading="lazy">
                            <?php else: ?>
                                <span class="modelo-admin-card__thumb modelo-admin-card__thumb--vacio" aria-hidden="true"></span>
                            <?php endif; ?>
                            <div class="modelo-admin-card__info">
                                <strong><?= esc($servicio['nombre_item']) ?></strong>
                                <span class="status <?= (int) ($servicio['activo'] ?? 0) === 1 ? 'status-aprobado' : 'status-denegada' ?>">
                                    <?= (int) ($servicio['activo'] ?? 0) === 1 ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </div>
                            <?php if ($puedeGestionar): ?>
                            <div class="modelo-admin-card__acciones">
                                <a class="button secondary compact" href="<?= base_url('admin/servicios/' . $servicio['id'] . '/editar') ?>">Editar</a>
                                <form action="<?= base_url('admin/servicios/' . $servicio['id'] . '/eliminar') ?>" method="post" onsubmit="return confirm('¿Eliminar este modelo?');">
                                    <?= csrf_field() ?>
                                    <button class="icon-button danger" type="submit" title="Eliminar" aria-label="Eliminar <?= esc($servicio['nombre_item'], 'attr') ?>">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icono('trash') ?></svg>
                                    </button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

<script>
    (() => {
        const botones = Array.from(document.querySelectorAll('[data-ver-portafolio]'));
        const paneles = Array.from(document.querySelectorAll('[data-panel-portafolio]'));
        const tarjetas = Array.from(document.querySelectorAll('[data-card-portafolio]'));

        const mostrar = (id) => {
            botones.forEach((boton) => {
                const activo = boton.dataset.verPortafolio === id;
                boton.classList.toggle('is-active', activo);
                boton.setAttribute('aria-expanded', activo ? 'true' : 'false');
            });

            tarjetas.forEach((tarjeta) => {
                tarjeta.classList.toggle('is-selected', tarjeta.dataset.cardPortafolio === id);
            });

            paneles.forEach((panel) => {
                panel.hidden = panel.dataset.panelPortafolio !== id;
            });
        };

        botones.forEach((boton) => {
            boton.addEventListener('click', () => {
                const id = boton.dataset.verPortafolio;
                const panel = document.querySelector('[data-panel-portafolio="' + id + '"]');
                if (!panel) return;

                if (!panel.hidden) {
                    panel.hidden = true;
                    boton.classList.remove('is-active');
                    boton.setAttribute('aria-expanded', 'false');
                    document.querySelector('[data-card-portafolio="' + id + '"]')?.classList.remove('is-selected');
                    return;
                }

                mostrar(id);
                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    })();
</script>
<?= $this->endSection() ?>
