<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Auditoría<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<div class="page-heading">
    <div>
        <h1>Auditoría</h1>
        <p>Bitácora inmutable de las operaciones importantes del panel.</p>
    </div>
    <span class="status status-version">Solo lectura</span>
</div>

<section class="panel">
    <p class="hint">Los registros no pueden editarse ni eliminarse desde la aplicación ni desde la base de datos. Cada operación conserva usuario, fecha, IP y detalle.</p>
    <?php if ($registros === []): ?>
        <p class="empty-state">Aún no hay operaciones registradas.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table audit-table">
                <thead>
                    <tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Entidad</th><th>Detalle</th><th>IP</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $registro): ?>
                        <tr>
                            <td><?= esc($registro['creado_en'] ? date('d/m/Y H:i:s', strtotime($registro['creado_en'])) : '—') ?></td>
                            <td><?= esc($registro['usuario_nombre'] ?: 'Sistema') ?></td>
                            <td><code><?= esc($registro['accion']) ?></code></td>
                            <td><?= esc($registro['entidad']) ?><?= $registro['entidad_id'] !== null ? ' #' . (int) $registro['entidad_id'] : '' ?></td>
                            <td class="cell-wrap"><small><?= esc((string) ($registro['detalle'] ?? '')) ?></small></td>
                            <td><?= esc($registro['ip'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
