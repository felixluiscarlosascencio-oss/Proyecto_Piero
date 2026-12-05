<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?><?= $portafolio === null ? 'Nuevo portafolio' : 'Editar portafolio' ?><?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php
$error = session()->getFlashdata('error');
$valor = static function (string $campo, mixed $predeterminado = '') use ($portafolio): string {
    $anterior = old($campo);
    if ($anterior !== null) {
        return is_scalar($anterior) ? (string) $anterior : '';
    }

    return (string) ($portafolio[$campo] ?? $predeterminado);
};
$categorias = [
    'cuadros-inicial'             => 'Cuadros Inicial',
    'cuadros-primaria-secundaria' => 'Cuadros Primaria y Secundaria',
    'anuarios'                    => 'Anuarios',
];
$categoriaActual = $valor('categoria', 'cuadros-inicial');
?>
<div class="page-heading">
    <div>
        <h1><?= $portafolio === null ? 'Nuevo portafolio' : 'Editar portafolio' ?></h1>
        <p>Define el título público, la categoría y los bloques editables de “Te ofrecemos” y “Obsequios”.</p>
    </div>
    <a class="button secondary" href="<?= base_url('admin/portafolios') ?>">Volver</a>
</div>

<?php if ($error): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<section class="panel portfolio-form-panel">
    <form action="<?= $portafolio === null ? base_url('admin/portafolios') : base_url('admin/portafolios/' . $portafolio['id']) ?>" method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
            <label class="form-field">Título público
                <input name="titulo" maxlength="120" value="<?= esc($valor('titulo')) ?>" required>
            </label>
            <label class="form-field">Categoría
                <select name="categoria" required>
                    <?php foreach ($categorias as $clave => $titulo): ?>
                        <option value="<?= esc($clave) ?>" <?= $categoriaActual === $clave ? 'selected' : '' ?>><?= esc($titulo) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-field full">Te ofrecemos <span>(un elemento por línea)</span>
                <textarea name="te_ofrecemos" rows="6" maxlength="16000" placeholder="Escribe cada beneficio en una línea"><?= esc($valor('te_ofrecemos')) ?></textarea>
            </label>
            <label class="form-field full">Obsequios <span>(un elemento por línea)</span>
                <textarea name="obsequios" rows="6" maxlength="16000" placeholder="Escribe cada obsequio en una línea"><?= esc($valor('obsequios')) ?></textarea>
            </label>
            <label class="form-field">Orden público
                <input name="orden" type="number" step="1" value="<?= esc($valor('orden', '0')) ?>">
            </label>
            <label class="form-field checkbox-field">
                <input type="checkbox" name="activo" value="1" <?= (int) $valor('activo', '1') === 1 ? 'checked' : '' ?>>
                <span>Visible en la web pública</span>
            </label>
        </div>
        <div class="action-row form-actions">
            <a class="button secondary" href="<?= base_url('admin/portafolios') ?>">Cancelar</a>
            <button class="button primary" type="submit"><?= $portafolio === null ? 'Crear portafolio' : 'Guardar cambios' ?></button>
        </div>
    </form>
</section>

<?php if ($portafolio !== null): ?>
    <section class="panel portfolio-services-panel">
        <div class="page-heading">
            <div>
                <h2>Modelos de este portafolio</h2>
                <p>Servicios que se muestran dentro de esta carpeta.</p>
            </div>
            <a class="button primary" href="<?= base_url('admin/servicios/nuevo?portafolio=' . $portafolio['id']) ?>">Agregar modelo</a>
        </div>
        <?php if (($servicios ?? []) === []): ?>
            <p class="empty-state">Este portafolio todavía no tiene modelos.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Modelo</th><th>Nivel</th><th>Imagen</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($servicios as $servicio): ?>
                            <tr>
                                <td><?= esc($servicio['nombre_item']) ?></td>
                                <td><?= esc($servicio['nivel'] ?: '—') ?></td>
                                <td><?= imagen_servicio($servicio) !== '' ? 'Sí' : '—' ?></td>
                                <td><?= (int) ($servicio['activo'] ?? 0) === 1 ? 'Activo' : 'Inactivo' ?></td>
                                <td><a class="back-link" href="<?= base_url('admin/servicios/' . $servicio['id'] . '/editar') ?>">Editar</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?= $this->endSection() ?>
