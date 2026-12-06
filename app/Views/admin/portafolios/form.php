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
$imagenActual = $portafolio === null ? '' : imagen_portafolio($portafolio);
?>
<div class="page-heading">
    <div>
        <h1><?= $portafolio === null ? 'Nuevo portafolio' : 'Editar portafolio' ?></h1>
        <p>Define el título público, la descripción comercial, la imagen, la categoría y sus bloques independientes de “Te ofrecemos”, “Obsequios” y “Condiciones”.</p>
    </div>
    <a class="button secondary" href="<?= base_url('admin/servicios') ?>">Volver</a>
</div>

<?php if ($error): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<div class="admin-context-help">
    <strong>Dónde se muestra:</strong>
    en <em>Nuestros servicios</em>, dentro de <strong id="categoria-destino"><?= esc($categorias[$categoriaActual] ?? $categoriaActual) ?></strong>, con su imagen y el botón <em>Ver catálogo</em>.
    Los modelos asociados se muestran al pulsar <em>Ver catálogo</em>.
</div>

<section class="panel portfolio-form-panel">
    <form action="<?= $portafolio === null ? base_url('admin/portafolios') : base_url('admin/portafolios/' . $portafolio['id']) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid">
            <label class="form-field">Título público
                <input name="titulo" maxlength="120" value="<?= esc($valor('titulo')) ?>" required>
            </label>
            <label class="form-field">Categoría
                <select id="categoria" name="categoria" required>
                    <?php foreach ($categorias as $clave => $titulo): ?>
                        <option value="<?= esc($clave) ?>" data-etiqueta="<?= esc($titulo, 'attr') ?>" <?= $categoriaActual === $clave ? 'selected' : '' ?>><?= esc($titulo) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-field full">Descripción comercial <span>(se muestra en la tarjeta pública del portafolio)</span>
                <textarea name="descripcion" rows="4" maxlength="16000" placeholder="Describe brevemente los modelos y beneficios de este portafolio"><?= esc($valor('descripcion')) ?></textarea>
            </label>
            <label class="form-field full">Te ofrecemos <span>(un elemento por línea)</span>
                <textarea name="te_ofrecemos" rows="6" maxlength="16000" placeholder="Escribe cada beneficio en una línea"><?= esc($valor('te_ofrecemos')) ?></textarea>
            </label>
            <label class="form-field full">Obsequios <span>(un elemento por línea)</span>
                <textarea name="obsequios" rows="6" maxlength="16000" placeholder="Escribe cada obsequio en una línea"><?= esc($valor('obsequios')) ?></textarea>
            </label>
            <label class="form-field full">Condiciones <span>(un elemento por línea)</span>
                <textarea name="condiciones" rows="6" maxlength="16000" placeholder="Escribe cada condición en una línea"><?= esc($valor('condiciones')) ?></textarea>
            </label>
            <div class="form-field full">
                <span>Imagen de portada (JPG, PNG o WebP; máximo 5 MB)</span>
                <div class="service-image-picker">
                    <input class="visually-hidden" id="portafolio_imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp">
                    <label class="button secondary" for="portafolio_imagen">Elegir imagen</label>
                    <span id="portafolio-imagen-resumen"><?= $imagenActual !== '' ? 'Imagen actual cargada' : 'Sin imagen seleccionada' ?></span>
                </div>
            </div>
            <label class="form-field">Orden público
                <input name="orden" type="number" step="1" value="<?= esc($valor('orden', '0')) ?>">
            </label>
            <label class="form-field checkbox-field">
                <input type="checkbox" name="activo" value="1" <?= (int) $valor('activo', '1') === 1 ? 'checked' : '' ?>>
                <span>Visible en la web pública</span>
            </label>
        </div>

        <?php if ($imagenActual !== ''): ?>
            <div class="service-current-image">
                <img src="<?= esc(imagen_url($imagenActual)) ?>" alt="Imagen actual de <?= esc($valor('titulo', 'portafolio')) ?>">
                <label class="checkbox-field">
                    <input type="checkbox" name="eliminar_imagen" value="1">
                    <span>Quitar imagen actual</span>
                </label>
            </div>
        <?php endif; ?>

        <div class="action-row form-actions">
            <a class="button secondary" href="<?= base_url('admin/servicios') ?>">Cancelar</a>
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
                                <td>
                                    <?php $imagenServicio = imagen_servicio($servicio); ?>
                                    <?php if ($imagenServicio !== ''): ?>
                                        <img class="service-table-thumb" src="<?= esc(imagen_url($imagenServicio)) ?>" alt="Imagen de <?= esc($servicio['nombre_item']) ?>" loading="lazy">
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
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
<script>
    document.getElementById('portafolio_imagen')?.addEventListener('change', (event) => {
        const file = event.currentTarget.files[0];
        document.getElementById('portafolio-imagen-resumen').textContent = file ? file.name : 'Sin imagen seleccionada';
    });

    const categoriaSelect = document.getElementById('categoria');
    const categoriaDestino = document.getElementById('categoria-destino');
    categoriaSelect?.addEventListener('change', () => {
        const opcion = categoriaSelect.options[categoriaSelect.selectedIndex];
        if (categoriaDestino && opcion) {
            categoriaDestino.textContent = opcion.dataset.etiqueta || opcion.textContent.trim();
        }
    });
</script>
<?= $this->endSection() ?>
