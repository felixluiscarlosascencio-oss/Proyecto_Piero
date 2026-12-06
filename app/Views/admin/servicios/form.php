<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?><?= $servicio === null ? 'Nuevo servicio' : 'Editar servicio' ?><?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php
$error = session()->getFlashdata('error');
$valor = static function (string $campo, mixed $predeterminado = '') use ($servicio): string {
    $anterior = old($campo);
    if ($anterior !== null) {
        return is_scalar($anterior) ? (string) $anterior : '';
    }

    return (string) ($servicio[$campo] ?? $predeterminado);
};
$portafolioSeleccionado = old('portafolio_id');
if ($portafolioSeleccionado === null) {
    $portafolioSeleccionado = $servicio['portafolio_id'] ?? service('request')->getGet('portafolio');
}
$portafolioSeleccionado = (string) ($portafolioSeleccionado ?? '');
$activo = old('activo');
if ($activo === null) {
    $activo = $servicio === null ? '1' : (string) ($servicio['activo'] ?? '0');
}
$imagenActual = $servicio === null ? '' : imagen_servicio($servicio);
?>
<div class="page-heading">
    <div>
        <h1><?= $servicio === null ? 'Nuevo servicio' : 'Editar servicio' ?></h1>
        <p>Asigna el modelo a un portafolio del catálogo.</p>
    </div>
    <a class="button secondary" href="<?= base_url('admin/servicios') ?>">Volver</a>
</div>

<?php if ($error): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<section class="panel service-form-panel">
    <form class="service-form" action="<?= $servicio === null ? base_url('admin/servicios') : base_url('admin/servicios/' . $servicio['id']) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid">
            <label class="form-field full">Nombre del servicio / modelo
                <input name="nombre_item" maxlength="100" value="<?= esc($valor('nombre_item')) ?>" required>
            </label>
            <label class="form-field full">Descripción breve
                <textarea name="descripcion" maxlength="16000" rows="3"><?= esc($valor('descripcion')) ?></textarea>
            </label>
            <label class="form-field full">Detalle largo
                <textarea class="service-long-detail" name="detalle_largo" maxlength="16000"><?= esc($valor('detalle_largo')) ?></textarea>
            </label>
            <label class="form-field">Portafolio
                <select id="portafolio_id" name="portafolio_id" required>
                    <option value="" disabled <?= $portafolioSeleccionado === '' ? 'selected' : '' ?>>Selecciona un portafolio</option>
                    <?php foreach ($portafolios as $portafolio): ?>
                        <option value="<?= (int) $portafolio['id'] ?>" <?= $portafolioSeleccionado === (string) $portafolio['id'] ? 'selected' : '' ?> data-portafolio="<?= esc($portafolio['titulo'], 'attr') ?>">
                            <?= esc($portafolio['titulo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <p class="admin-context-help" id="portafolio-destino"><strong>Se mostrará en:</strong> <span><?= $portafolioSeleccionado === '' ? 'Selecciona un portafolio' : 'Portafolio seleccionado' ?></span></p>
            <label class="form-field">Nivel / categoría
                <select name="nivel">
                    <option value="">Sin nivel</option>
                    <?php foreach (['Inicial', 'Primaria', 'Secundaria', 'General'] as $nivel): ?>
                        <option value="<?= esc($nivel) ?>" <?= $valor('nivel') === $nivel ? 'selected' : '' ?>><?= esc($nivel) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-field">Medida <span>(opcional)</span>
                <input name="medida" maxlength="100" value="<?= esc($valor('medida')) ?>" placeholder="Ej. 40 x 40 cm">
            </label>
            <label class="form-field">Formato <span>(opcional)</span>
                <input name="formato" maxlength="100" value="<?= esc($valor('formato')) ?>" placeholder="Ej. Horizontal">
            </label>
            <label class="form-field">Etiqueta destacada <span>(opcional)</span>
                <input name="etiqueta_destacada" maxlength="100" value="<?= esc($valor('etiqueta_destacada')) ?>">
            </label>
            <label class="form-field">Precio interno (solo administración)
                <input name="precio_interno" type="number" min="0" max="99999999.99" step="1" onfocus="this.select()" value="<?= esc($valor('precio_interno', '0.00')) ?>" required>
            </label>
            <label class="form-field">Orden dentro del portafolio
                <input name="orden" type="number" step="1" value="<?= esc($valor('orden', '0')) ?>">
            </label>
            <label class="form-field checkbox-field">
                <input type="checkbox" name="activo" value="1" <?= $activo === '1' ? 'checked' : '' ?>>
                <span>Visible en la web pública</span>
            </label>
            <div class="form-field full">
                <span>Imagen principal (JPG, PNG o WebP; máximo 5 MB)</span>
                <div class="service-image-picker">
                    <input class="visually-hidden" id="imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp">
                    <label class="button secondary" for="imagen">Elegir imagen</label>
                    <span id="imagen-resumen"><?= $imagenActual !== '' ? 'Imagen actual cargada' : 'Sin imagen seleccionada' ?></span>
                </div>
            </div>
        </div>

        <?php if ($imagenActual !== ''): ?>
            <div class="service-current-image">
                <img src="<?= esc(imagen_url($imagenActual)) ?>" alt="Imagen actual de <?= esc($servicio['nombre_item']) ?>">
                <label class="checkbox-field">
                    <input type="checkbox" name="eliminar_imagen" value="1">
                    <span>Quitar imagen actual</span>
                </label>
            </div>
        <?php endif; ?>

        <div class="action-row form-actions">
            <a class="button secondary" href="<?= base_url('admin/servicios') ?>">Cancelar</a>
            <button class="button primary" type="submit"><?= $servicio === null ? 'Crear servicio' : 'Guardar cambios' ?></button>
        </div>
    </form>
</section>
<script>
    document.getElementById('imagen')?.addEventListener('change', (event) => {
        const file = event.currentTarget.files[0];
        document.getElementById('imagen-resumen').textContent = file ? file.name : 'Sin imagen seleccionada';
    });

    const portafolioSelect = document.getElementById('portafolio_id');
    const destino = document.querySelector('#portafolio-destino span');
    const actualizarDestino = () => {
        const opcion = portafolioSelect?.options[portafolioSelect.selectedIndex];
        if (!opcion || !destino) return;
        destino.textContent = opcion.value === ''
            ? 'Selecciona un portafolio'
            : 'Portafolio ' + (opcion.dataset.portafolio || opcion.textContent.trim());
    };
    portafolioSelect?.addEventListener('change', actualizarDestino);
    actualizarDestino();
</script>
<?= $this->endSection() ?>
