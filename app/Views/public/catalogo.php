<?= $this->extend('layouts/main') ?>
<?= $this->section('titulo') ?>Catálogo <?= esc($portafolio['titulo']) ?><?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<section class="seccion seccion--servicios catalogo-publico">
    <div class="contenedor">
        <a class="catalogo-volver" href="<?= base_url('?vista=servicios&categoria=' . rawurlencode((string) $portafolio['categoria']) . '#portafolio-' . (int) $portafolio['id']) ?>">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a Servicios
        </a>

        <div class="catalogo-publico__head">
            <span class="seccion-etiqueta">Catálogo</span>
            <h1><?= esc($portafolio['titulo']) ?></h1>
            <p><?= count($servicios) ?> modelo<?= count($servicios) === 1 ? '' : 's' ?> disponible<?= count($servicios) === 1 ? '' : 's' ?>.</p>
        </div>

        <?php if ($servicios === []): ?>
            <p class="servicio-vacio">Este portafolio todavía no tiene modelos cargados.</p>
        <?php else: ?>
            <div class="catalogo-modelos">
                <?php foreach ($servicios as $servicio): ?>
                    <?php $imagen = imagen_servicio($servicio); ?>
                    <article class="catalogo-modelo">
                        <div class="catalogo-modelo__media">
                            <?php if ($imagen !== ''): ?>
                                <img src="<?= esc(imagen_url($imagen)) ?>" alt="<?= esc($servicio['nombre_item'], 'attr') ?>" loading="lazy">
                            <?php else: ?>
                                <i class="fa-solid fa-camera-retro" aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>
                        <div class="catalogo-modelo__body">
                            <?php if (! empty($servicio['etiqueta_destacada'])): ?>
                                <span class="catalogo-modelo__etiqueta"><?= esc($servicio['etiqueta_destacada']) ?></span>
                            <?php endif; ?>
                            <h2><?= esc($servicio['nombre_item']) ?></h2>
                            <?php if (trim((string) ($servicio['descripcion'] ?? '')) !== ''): ?>
                                <p class="catalogo-modelo__descripcion"><?= nl2br(esc($servicio['descripcion'])) ?></p>
                            <?php endif; ?>
                            <?php if (trim((string) ($servicio['detalle_largo'] ?? '')) !== ''): ?>
                                <div class="catalogo-modelo__detalle"><?= nl2br(esc($servicio['detalle_largo'])) ?></div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
