<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Sin secciones habilitadas<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<div class="page-heading">
    <div>
        <h1>Tu cuenta aún no tiene secciones habilitadas</h1>
        <p>Un administrador debe asignarte al menos una sección para que puedas usar el panel.</p>
    </div>
</div>
<section class="panel empty-state">
    <p>Si necesitas acceso, pide a un administrador que revise los permisos de tu cuenta.</p>
    <form action="<?= base_url('logout') ?>" method="post">
        <?= csrf_field() ?>
        <button class="button secondary" type="submit">Cerrar sesión</button>
    </form>
</section>
<?= $this->endSection() ?>
