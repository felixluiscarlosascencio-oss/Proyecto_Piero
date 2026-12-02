<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Historial de versiones<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<div class="page-heading">
    <div>
        <h1>Historial de versiones</h1>
        <p>Todas las versiones de cada cotización. Las versiones anteriores se conservan para auditoría.</p>
    </div>
</div>

<?php if ($mensaje = session()->getFlashdata('mensaje')): ?><div class="alert success"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error = session()->getFlashdata('error')): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<form class="panel filter-bar" action="<?= base_url('admin/cotizaciones/historial') ?>" method="get" role="search">
    <label class="filter-field filter-search">
        <span>Buscar</span>
        <input type="search" name="q" value="<?= esc($texto) ?>" placeholder="Código, institución o encargado">
    </label>
    <div class="filter-actions">
        <button class="button primary compact" type="submit">Filtrar</button>
        <a class="button secondary compact" href="<?= base_url('admin/cotizaciones/historial') ?>">Limpiar</a>
    </div>
</form>

<?php if ($versiones === []): ?>
    <section class="panel empty-state">No hay versiones registradas.</section>
<?php else: ?>
    <section class="panel table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Código</th><th>Versión</th><th>Institución</th><th>Total</th><th>Estado</th><th>Revisión</th><th>Fecha</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php foreach ($versiones as $version): ?>
                    <?php
                    $estado = (string) $version['estado_efectivo'];
                    $revision = (string) ($version['estado_revision'] ?? 'SIN_REVISAR');
                    ?>
                    <tr class="<?= ! empty($version['es_ultima']) ? 'is-current-row' : '' ?>">
                        <td><strong><?= esc($version['codigo_cotizacion']) ?></strong></td>
                        <td>
                            <span class="status status-version">v<?= (int) $version['version'] ?></span>
                            <?php if (! empty($version['es_ultima'])): ?><br><small>Vigente en el historial</small><?php endif; ?>
                        </td>
                        <td><?= esc($version['nombre_colegio']) ?></td>
                        <td>S/ <?= number_format((float) $version['total_seccion'], 2) ?></td>
                        <td><span class="status status-<?= esc($estado) ?>"><?= esc(\App\Models\CotizacionModel::etiquetaEstado($estado)) ?></span></td>
                        <td><span class="status status-revision-<?= esc(strtolower($revision)) ?>"><?= esc(\App\Models\CotizacionModel::etiquetaRevision($revision)) ?></span></td>
                        <td><?= esc($version['created_at'] ? date('d/m/Y H:i', strtotime($version['created_at'])) : 'Sin fecha') ?></td>
                        <td>
                            <div class="icon-actions">
                                <a class="icon-button" href="<?= base_url('admin/cotizaciones/' . $version['id'] . '/ver') ?>" title="Ver versión" aria-label="Ver versión <?= (int) $version['version'] ?>">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                </a>
                                <?php if ((float) $version['total_seccion'] > 0): ?>
                                    <a class="icon-button" href="<?= base_url('admin/cotizaciones/' . $version['id'] . '/pdf') ?>" title="Descargar PDF" aria-label="Descargar PDF">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>

<?php if (($totalPaginas ?? 1) > 1): ?>
    <?php
    $queryBase = array_filter(['q' => $texto], static fn ($valor): bool => $valor !== '' && $valor !== null);
    $enlacePagina = static function (int $numero) use ($queryBase): string {
        return base_url('admin/cotizaciones/historial') . '?' . http_build_query(array_merge($queryBase, ['pagina' => $numero]));
    };
    ?>
    <nav class="pagination" aria-label="Paginación del historial">
        <span>Mostrando <?= count($versiones) ?> de <?= (int) $total ?> versiones</span>
        <div class="pagination-links">
            <?php if ($pagina > 1): ?><a class="button secondary compact" href="<?= esc($enlacePagina($pagina - 1)) ?>">Anterior</a><?php endif; ?>
            <span>Página <?= (int) $pagina ?> de <?= (int) $totalPaginas ?></span>
            <?php if ($pagina < $totalPaginas): ?><a class="button secondary compact" href="<?= esc($enlacePagina($pagina + 1)) ?>">Siguiente</a><?php endif; ?>
        </div>
    </nav>
<?php endif; ?>
<?= $this->endSection() ?>
