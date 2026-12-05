<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Portafolios<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php
$etiquetas = [
    'cuadros-inicial'              => 'Cuadros Inicial',
    'cuadros-primaria-secundaria'  => 'Cuadros Primaria y Secundaria',
    'anuarios'                     => 'Anuarios',
];
?>
<div class="page-heading">
    <div>
        <h1>Portafolios</h1>
        <p>Carpetas públicas que agrupan los modelos/servicios de cada nivel. Cada portafolio tiene su propio “Te ofrecemos” y “Obsequios”.</p>
    </div>
    <div class="action-row">
        <a class="button secondary" href="<?= base_url('admin/servicios') ?>">Servicios</a>
        <a class="button primary" href="<?= base_url('admin/portafolios/nuevo') ?>">Nuevo portafolio</a>
    </div>
</div>

<?php if ($mensaje = session()->getFlashdata('mensaje')): ?><div class="alert success"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error = session()->getFlashdata('error')): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<?php if ($portafolios === []): ?>
    <section class="panel empty-state">Aún no hay portafolios creados.</section>
<?php else: ?>
    <div class="service-admin-grid">
        <?php foreach ($portafolios as $portafolio): ?>
            <article class="panel service-admin-card">
                <div class="portfolio-admin-head">
                    <h2><?= esc($portafolio['titulo']) ?></h2>
                    <span class="status <?= (int) $portafolio['activo'] === 1 ? 'status-aprobado' : 'status-denegada' ?>">
                        <?= (int) $portafolio['activo'] === 1 ? 'Activo' : 'Inactivo' ?>
                    </span>
                </div>
                <p><strong>Categoría:</strong> <?= esc($etiquetas[$portafolio['categoria']] ?? $portafolio['categoria']) ?></p>
                <p><strong>Modelos:</strong> <?= (int) $portafolio['total_servicios'] ?></p>
                <p><strong>Orden público:</strong> <?= (int) $portafolio['orden'] ?></p>
                <div class="action-row">
                    <a class="button secondary" href="<?= base_url('admin/portafolios/' . $portafolio['id'] . '/editar') ?>">Editar</a>
                    <a class="button secondary" href="<?= base_url('admin/servicios/nuevo?portafolio=' . $portafolio['id']) ?>">Agregar modelo</a>
                    <form action="<?= base_url('admin/portafolios/' . $portafolio['id'] . '/eliminar') ?>" method="post" onsubmit="return confirm('¿Eliminar este portafolio? Los modelos quedarán como servicios individuales.');">
                        <?= csrf_field() ?>
                        <button class="button danger" type="submit">Eliminar</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
