<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Servicios<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<div class="page-heading">
    <div>
        <h1>Servicios</h1>
        <p>Administra los modelos individuales y los que pertenecen a un portafolio. Solo los activos se muestran en la web.</p>
    </div>
    <div class="action-row">
        <a class="button secondary" href="<?= base_url('admin/portafolios') ?>">Portafolios</a>
        <a class="button primary" href="<?= base_url('admin/servicios/nuevo') ?>">Nuevo servicio</a>
    </div>
</div>

<?php if ($mensaje = session()->getFlashdata('mensaje')): ?><div class="alert success"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error = session()->getFlashdata('error')): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<?php if ($servicios === []): ?>
    <section class="panel empty-state">Aún no hay servicios en el catálogo.</section>
<?php else: ?>
    <div class="service-admin-grid">
        <?php foreach ($servicios as $servicio): ?>
            <?php $imagen = imagen_servicio($servicio); ?>
            <article class="panel service-admin-card">
                <div class="portfolio-admin-head">
                    <h2><?= esc($servicio['nombre_item']) ?></h2>
                    <span class="status <?= (int) ($servicio['activo'] ?? 0) === 1 ? 'status-aprobado' : 'status-denegada' ?>">
                        <?= (int) ($servicio['activo'] ?? 0) === 1 ? 'Activo' : 'Inactivo' ?>
                    </span>
                </div>
                <?php if (! empty($servicio['etiqueta_destacada'])): ?><p><strong>Etiqueta:</strong> <?= esc($servicio['etiqueta_destacada']) ?></p><?php endif; ?>
                <p><?= esc($servicio['descripcion'] ?: 'Sin descripción breve.') ?></p>
                <p><strong>Tipo:</strong> <?= esc(($servicio['portafolio_titulo'] ?? null) ? 'Dentro de ' . $servicio['portafolio_titulo'] : 'Servicio individual') ?></p>
                <p><strong>Nivel:</strong> <?= esc($servicio['nivel'] ?: 'Sin nivel') ?></p>
                <p><strong>Precio interno:</strong> S/ <?= number_format((float) $servicio['precio_interno'], 2) ?></p>
                <?php if ($imagen !== ''): ?>
                    <div class="service-admin-gallery">
                        <img src="<?= esc(base_url(ltrim($imagen, '/'))) ?>" alt="Imagen de <?= esc($servicio['nombre_item']) ?>" loading="lazy">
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
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
