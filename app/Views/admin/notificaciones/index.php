<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Notificaciones<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<div class="page-heading">
    <div>
        <h1>Notificaciones</h1>
        <p>Movimientos importantes de tu cuenta y del panel.</p>
    </div>
    <?php if (panel_notificaciones_no_leidas() > 0): ?>
        <form action="<?= base_url('admin/notificaciones/leer-todas') ?>" method="post">
            <?= csrf_field() ?>
            <button class="button secondary compact" type="submit">Marcar todas como leídas</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($mensaje = session()->getFlashdata('mensaje')): ?><div class="alert success"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error = session()->getFlashdata('error')): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<?php if ($notificaciones === []): ?>
    <section class="panel empty-state">Todavía no tienes notificaciones.</section>
<?php else: ?>
    <div class="notification-history">
        <?php foreach ($notificaciones as $notificacion): ?>
            <?php $destino = (string) ($notificacion['enlace'] ?: 'admin/notificaciones'); ?>
            <article class="panel notification-item<?= (int) $notificacion['leida'] === 0 ? ' is-unread' : '' ?>">
                <div class="notification-item-main">
                    <span class="notification-dot" aria-hidden="true"></span>
                    <div>
                        <h2><?= esc($notificacion['titulo']) ?></h2>
                        <?php if (! empty($notificacion['mensaje'])): ?><p><?= esc($notificacion['mensaje']) ?></p><?php endif; ?>
                        <small><?= esc($notificacion['creado_en'] ? date('d/m/Y H:i', strtotime($notificacion['creado_en'])) : 'Sin fecha') ?></small>
                    </div>
                </div>
                <div class="notification-item-actions">
                    <?php if ((int) $notificacion['leida'] === 0): ?>
                        <form action="<?= base_url('admin/notificaciones/' . (int) $notificacion['id'] . '/leer') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="destino" value="<?= esc($destino) ?>">
                            <button class="button primary compact" type="submit">Abrir</button>
                        </form>
                    <?php else: ?>
                        <a class="button secondary compact" href="<?= esc(base_url($destino)) ?>">Abrir</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
