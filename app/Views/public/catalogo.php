<?= $this->extend('layouts/main') ?>
<?= $this->section('titulo') ?>Catálogo <?= esc($portafolio['titulo']) ?><?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php
$categorias = [
    'cuadros-inicial'             => 'Cuadros Inicial',
    'cuadros-primaria-secundaria' => 'Cuadros Primaria y Secundaria',
    'anuarios'                    => 'Anuarios',
];
$categoria = (string) ($portafolio['categoria'] ?? '');
$subtitulo = $categorias[$categoria] ?? $portafolio['titulo'];
$tipoServicio = $categoria === 'anuarios' ? 'Anuario' : 'Cuadros';
?>
<section class="seccion seccion--servicios catalogo-publico">
    <div class="contenedor">
        <a class="catalogo-volver" href="<?= base_url('?vista=servicios&categoria=' . rawurlencode($categoria) . '#portafolio-' . (int) $portafolio['id']) ?>">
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
            <div class="catalogo-grid">
                <?php foreach ($servicios as $servicio): ?>
                    <?php
                    $imagen = imagen_servicio($servicio);
                    $detalles = lista_desde_texto($servicio['detalle_largo'] ?? null);
                    $nivel = trim((string) ($servicio['nivel'] ?? ''));
                    $parametros = ['servicio' => (int) $servicio['id']];
                    if (in_array($nivel, ['Inicial', 'Primaria', 'Secundaria'], true)) {
                        $parametros['nivel'] = $nivel;
                    }
                    $parametros['tipo'] = $tipoServicio;
                    $urlCotizacion = base_url() . '?' . http_build_query($parametros) . '#cotizador';
                    ?>
                    <article class="catalogo-card">
                        <div class="catalogo-card__media">
                            <?php if ($imagen !== ''): ?>
                                <img src="<?= esc(imagen_url($imagen)) ?>" alt="<?= esc($servicio['nombre_item'], 'attr') ?>" loading="lazy">
                            <?php else: ?>
                                <i class="fa-solid fa-camera-retro" aria-hidden="true"></i>
                            <?php endif; ?>

                            <?php if (trim((string) ($servicio['etiqueta_destacada'] ?? '')) !== '' || trim((string) ($servicio['medida'] ?? '')) !== '' || trim((string) ($servicio['formato'] ?? '')) !== ''): ?>
                                <div class="catalogo-card__badges">
                                    <?php if (trim((string) ($servicio['etiqueta_destacada'] ?? '')) !== ''): ?>
                                        <span class="catalogo-badge catalogo-badge--principal"><?= esc($servicio['etiqueta_destacada']) ?></span>
                                    <?php endif; ?>
                                    <?php if (trim((string) ($servicio['medida'] ?? '')) !== ''): ?>
                                        <span class="catalogo-badge catalogo-badge--dato"><?= esc($servicio['medida']) ?></span>
                                    <?php endif; ?>
                                    <?php if (trim((string) ($servicio['formato'] ?? '')) !== ''): ?>
                                        <span class="catalogo-badge catalogo-badge--dato"><?= esc($servicio['formato']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="catalogo-card__body">
                            <span class="catalogo-card__subtitulo"><?= esc($subtitulo) ?></span>
                            <h2><?= esc($servicio['nombre_item']) ?></h2>
                            <?php if (trim((string) ($servicio['descripcion'] ?? '')) !== ''): ?>
                                <p class="catalogo-card__descripcion"><?= nl2br(esc($servicio['descripcion'])) ?></p>
                            <?php endif; ?>

                            <?php if ($detalles !== []): ?>
                                <ul class="catalogo-card__detalles">
                                    <?php foreach ($detalles as $detalle): ?>
                                        <li><?= esc($detalle) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>

                        <footer class="catalogo-card__pie">
                            <span>Sin precios públicos</span>
                            <a class="catalogo-card__boton" href="<?= esc($urlCotizacion, 'attr') ?>">Solicitar cotización <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
