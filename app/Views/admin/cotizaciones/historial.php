<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Historial de versiones<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<div class="page-heading">
    <div>
        <h1>Historial de versiones</h1>
        <p>Una fila por cotización con su versión más reciente. Despliega cada cotización para consultar sus versiones anteriores.</p>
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

<?php if ($cotizaciones === []): ?>
    <section class="panel empty-state">No hay cotizaciones registradas.</section>
<?php else: ?>
    <section class="panel table-wrap">
        <table class="data-table version-history-table">
            <thead>
                <tr><th>Código</th><th>Institución</th><th>Versión</th><th>Total</th><th>Estado</th><th>Revisión</th><th>Fecha</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php foreach ($cotizaciones as $cotizacion): ?>
                    <?php
                    $codigo = (string) $cotizacion['codigo_cotizacion'];
                    $estado = (string) $cotizacion['estado_efectivo'];
                    $revision = (string) ($cotizacion['estado_revision'] ?? 'SIN_REVISAR');
                    $totalVersiones = (int) ($cotizacion['total_versiones'] ?? 1);
                    $versiones = $versionesPorCodigo[$codigo] ?? [];
                    $detalleId = 'versiones-' . (int) $cotizacion['id'];
                    ?>
                    <tr class="is-current-row">
                        <td><strong><?= esc($codigo) ?></strong></td>
                        <td><?= esc($cotizacion['nombre_colegio']) ?></td>
                        <td>
                            <span class="status status-version">v<?= (int) $cotizacion['version'] ?></span>
                            <span class="version-count"><?= $totalVersiones ?> <?= $totalVersiones === 1 ? 'versión' : 'versiones' ?></span>
                            <?php if (! empty($cotizacion['contrato_id'])): ?><br><small>Contrato <?= esc($cotizacion['contrato_codigo'] ?? '#' . $cotizacion['contrato_id']) ?></small><?php endif; ?>
                        </td>
                        <td>S/ <?= number_format((float) $cotizacion['total_seccion'], 2) ?></td>
                        <td><span class="status status-<?= esc($estado) ?>"><?= esc(\App\Models\CotizacionModel::etiquetaEstado($estado)) ?></span></td>
                        <td><span class="status status-revision-<?= esc(strtolower($revision)) ?>"><?= esc(\App\Models\CotizacionModel::etiquetaRevision($revision)) ?></span></td>
                        <td><?= esc($cotizacion['created_at'] ? date('d/m/Y H:i', strtotime($cotizacion['created_at'])) : 'Sin fecha') ?></td>
                        <td>
                            <div class="icon-actions">
                                <button class="icon-button version-toggle" type="button"
                                    data-version-toggle="<?= esc($detalleId) ?>"
                                    aria-expanded="false" aria-controls="<?= esc($detalleId) ?>"
                                    title="Ver versiones de <?= esc($codigo) ?>"
                                    aria-label="Ver las <?= $totalVersiones ?> versiones de <?= esc($codigo) ?>">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                </button>
                                <?php if ((float) $cotizacion['total_seccion'] > 0): ?>
                                    <a class="icon-button" href="<?= base_url('admin/cotizaciones/' . $cotizacion['id'] . '/pdf') ?>" title="Descargar PDF de la versión <?= (int) $cotizacion['version'] ?>" aria-label="Descargar PDF de la versión actual de <?= esc($codigo) ?>">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <tr class="version-detail-row" id="<?= esc($detalleId) ?>" hidden>
                        <td colspan="8">
                            <div class="version-detail-panel">
                                <div class="version-detail-heading">
                                    <strong>Versiones de <?= esc($codigo) ?></strong>
                                    <span><?= $totalVersiones ?> <?= $totalVersiones === 1 ? 'registro' : 'registros' ?> · la más reciente se conserva como actual</span>
                                </div>
                                <?php if ($versiones === []): ?>
                                    <p class="empty-state">No se encontraron versiones para esta cotización.</p>
                                <?php else: ?>
                                    <ul class="version-list">
                                        <?php foreach ($versiones as $version): ?>
                                            <?php
                                            $versionId = (int) $version['id'];
                                            $esActual = ! empty($version['es_ultima']);
                                            $estadoVersion = (string) $version['estado_efectivo'];
                                            ?>
                                            <li class="version-item<?= $esActual ? ' is-current' : '' ?>">
                                                <span class="version-tag">v<?= (int) $version['version'] ?></span>
                                                <span class="version-state"><?= $esActual ? 'Versión actual' : 'Versión anterior' ?></span>
                                                <span class="version-meta"><?= esc($version['created_at'] ? date('d/m/Y H:i', strtotime($version['created_at'])) : 'Sin fecha') ?></span>
                                                <span class="version-meta">S/ <?= number_format((float) $version['total_seccion'], 2) ?></span>
                                                <span class="status status-<?= esc($estadoVersion) ?>"><?= esc(\App\Models\CotizacionModel::etiquetaEstado($estadoVersion)) ?></span>
                                                <span class="version-actions">
                                                    <a class="button secondary compact" href="<?= base_url('admin/cotizaciones/' . $versionId . '/ver') ?>">Ver</a>
                                                    <?php if ((float) $version['total_seccion'] > 0): ?>
                                                        <a class="button secondary compact" href="<?= base_url('admin/cotizaciones/' . $versionId . '/pdf') ?>">PDF</a>
                                                    <?php endif; ?>
                                                </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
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
        <span>Mostrando <?= count($cotizaciones) ?> de <?= (int) $total ?> cotizaciones</span>
        <div class="pagination-links">
            <?php if ($pagina > 1): ?><a class="button secondary compact" href="<?= esc($enlacePagina($pagina - 1)) ?>">Anterior</a><?php endif; ?>
            <span>Página <?= (int) $pagina ?> de <?= (int) $totalPaginas ?></span>
            <?php if ($pagina < $totalPaginas): ?><a class="button secondary compact" href="<?= esc($enlacePagina($pagina + 1)) ?>">Siguiente</a><?php endif; ?>
        </div>
    </nav>
<?php endif; ?>

<script>
    (() => {
        document.querySelectorAll('[data-version-toggle]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const detalle = document.getElementById(toggle.dataset.versionToggle);
                if (!detalle) return;
                const abierto = detalle.hidden;
                detalle.hidden = !abierto;
                toggle.setAttribute('aria-expanded', String(abierto));
            });
        });
    })();
</script>
<?= $this->endSection() ?>
