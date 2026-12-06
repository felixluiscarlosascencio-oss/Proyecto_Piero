<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Servicios<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php
$etiquetas = [
    'cuadros-inicial'             => 'Cuadros Inicial',
    'cuadros-primaria-secundaria' => 'Cuadros Primaria y Secundaria',
    'anuarios'                    => 'Anuarios',
];
$renderServicio = static function (array $servicio): void {
    $imagen = imagen_servicio($servicio);
    ?>
    <article class="panel service-admin-card">
        <div class="portfolio-admin-head">
            <h2><?= esc($servicio['nombre_item']) ?></h2>
            <span class="status <?= (int) ($servicio['activo'] ?? 0) === 1 ? 'status-aprobado' : 'status-denegada' ?>">
                <?= (int) ($servicio['activo'] ?? 0) === 1 ? 'Activo' : 'Inactivo' ?>
            </span>
        </div>
        <?php if (! empty($servicio['etiqueta_destacada'])): ?><p><strong>Etiqueta:</strong> <?= esc($servicio['etiqueta_destacada']) ?></p><?php endif; ?>
        <p><?= esc($servicio['descripcion'] ?: 'Sin descripción breve.') ?></p>
        <p><strong>Se muestra en:</strong> <?= esc(($servicio['portafolio_titulo'] ?? null) ? 'Portafolio ' . $servicio['portafolio_titulo'] : 'Servicios adicionales') ?></p>
        <p><strong>Nivel:</strong> <?= esc($servicio['nivel'] ?: 'Sin nivel') ?></p>
        <p><strong>Precio interno:</strong> S/ <?= number_format((float) $servicio['precio_interno'], 2) ?></p>
        <?php if ($imagen !== ''): ?>
            <div class="service-admin-gallery">
                <img src="<?= esc(imagen_url($imagen)) ?>" alt="Imagen de <?= esc($servicio['nombre_item']) ?>" loading="lazy">
            </div>
        <?php endif; ?>
        <div class="action-row">
            <a class="button secondary" href="<?= base_url('admin/servicios/' . $servicio['id'] . '/editar') ?>">Editar</a>
            <form action="<?= base_url('admin/servicios/' . $servicio['id'] . '/eliminar') ?>" method="post" onsubmit="return confirm('¿Eliminar este servicio?');">
                <?= csrf_field() ?>
                <button class="button danger" type="submit">Eliminar</button>
            </form>
        </div>
    </article>
    <?php
};
?>
<div class="page-heading">
    <div>
        <h1>Servicios y catálogo</h1>
        <p>Administra los portafolios y todos sus modelos desde un solo lugar. Los modelos con portafolio se ven en <em>Ver catálogo</em>; los que no tienen portafolio aparecen en <em>Servicios adicionales</em>.</p>
    </div>
    <div class="action-row">
        <a class="button secondary" href="<?= base_url('admin/portafolios/nuevo') ?>">Nuevo portafolio</a>
        <a class="button primary" href="<?= base_url('admin/servicios/nuevo') ?>">Nuevo modelo</a>
    </div>
</div>

<?php if ($mensaje = session()->getFlashdata('mensaje')): ?><div class="alert success"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error = session()->getFlashdata('error')): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<div class="admin-context-help">
    <strong>Un solo lugar para el catálogo:</strong>
    crea primero el portafolio, luego agrega sus modelos con <em>Agregar modelo</em>. Si un modelo no pertenece a ningún portafolio, aparecerá en <em>Servicios adicionales</em>.
</div>

<section class="catalogo-admin-bloque">
    <div class="catalogo-admin-heading">
        <div>
            <h2>Portafolios</h2>
            <p>Cada portafolio agrupa sus modelos, su descripción comercial y sus bloques de “Te ofrecemos”, “Obsequios” y “Condiciones”.</p>
        </div>
    </div>

    <?php if ($portafolios === []): ?>
        <section class="panel empty-state">Aún no hay portafolios creados. Usa “Nuevo portafolio” para comenzar.</section>
    <?php else: ?>
        <div class="service-admin-grid">
            <?php foreach ($portafolios as $portafolio): ?>
                <?php $imagen = imagen_portafolio($portafolio); ?>
                <article class="panel service-admin-card">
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
                    <p class="admin-context-note"><strong>Se muestra en:</strong> Nuestros servicios → <?= esc($etiquetas[$portafolio['categoria']] ?? $portafolio['categoria']) ?></p>
                    <p><strong>Modelos:</strong> <?= (int) $portafolio['total_servicios'] ?></p>
                    <p><strong>Orden público:</strong> <?= (int) $portafolio['orden'] ?></p>
                    <div class="action-row">
                        <a class="button secondary" href="<?= base_url('admin/portafolios/' . $portafolio['id'] . '/editar') ?>">Editar portafolio</a>
                        <a class="button secondary" href="<?= base_url('admin/servicios/nuevo?portafolio=' . $portafolio['id']) ?>">Agregar modelo</a>
                        <?php if ((int) $portafolio['activo'] === 1): ?>
                            <a class="button secondary" href="<?= base_url('catalogo/' . $portafolio['id']) ?>" target="_blank" rel="noopener">Ver catálogo</a>
                        <?php endif; ?>
                        <form action="<?= base_url('admin/portafolios/' . $portafolio['id'] . '/eliminar') ?>" method="post" onsubmit="return confirm('¿Eliminar este portafolio? Sus modelos quedarán como servicios adicionales.');">
                            <?= csrf_field() ?>
                            <button class="button danger" type="submit">Eliminar</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="catalogo-admin-bloque">
    <div class="catalogo-admin-heading">
        <div>
            <h2>Modelos del catálogo</h2>
            <p>Cada modelo pertenece a un portafolio o queda como servicio adicional. Solo los activos se muestran en la web.</p>
        </div>
    </div>

    <?php if ($servicios === []): ?>
        <section class="panel empty-state">Aún no hay modelos cargados.</section>
    <?php else: ?>
        <?php foreach ($portafolios as $portafolio): ?>
            <?php $modelos = $serviciosPorPortafolio[(int) $portafolio['id']] ?? []; ?>
            <?php if ($modelos !== []): ?>
                <div class="catalogo-admin-grupo">
                    <h3>Dentro de <?= esc($portafolio['titulo']) ?> <span>(<?= count($modelos) ?> modelo<?= count($modelos) === 1 ? '' : 's' ?>)</span></h3>
                    <div class="service-admin-grid">
                        <?php foreach ($modelos as $servicio): ?>
                            <?php $renderServicio($servicio); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($serviciosAdicionales !== []): ?>
            <div class="catalogo-admin-grupo">
                <h3>Servicios adicionales <span>(<?= count($serviciosAdicionales) ?>)</span></h3>
                <div class="service-admin-grid">
                    <?php foreach ($serviciosAdicionales as $servicio): ?>
                        <?php $renderServicio($servicio); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
