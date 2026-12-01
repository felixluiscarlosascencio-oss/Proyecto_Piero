<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Cambiar contraseña<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<div class="page-heading">
    <div>
        <h1>Cambiar contraseña</h1>
        <p>Debes reemplazar la contraseña temporal antes de continuar.</p>
    </div>
</div>

<?php if ($error = session()->getFlashdata('error')): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<section class="panel quote-form">
    <h2>Nueva contraseña</h2>
    <form action="<?= base_url('admin/cambiar-password') ?>" method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
            <label class="form-field full">Contraseña temporal o actual
                <input name="password_actual" type="password" autocomplete="current-password" required>
            </label>
            <label class="form-field">Nueva contraseña
                <input name="password_nueva" type="password" minlength="10" maxlength="255" autocomplete="new-password" required>
            </label>
            <label class="form-field">Confirmar nueva contraseña
                <input name="password_confirmacion" type="password" minlength="10" maxlength="255" autocomplete="new-password" required>
            </label>
        </div>
        <button class="button primary" type="submit">Actualizar contraseña</button>
    </form>
</section>
<?= $this->endSection() ?>
