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
$portafolioFijado = $portafolioFijado ?? null;
$portafolioFijadoId = is_array($portafolioFijado) ? (int) ($portafolioFijado['id'] ?? 0) : 0;
$portafolioFijadoTitulo = $portafolioFijadoId > 0 ? (string) ($portafolioFijado['titulo'] ?? '') : '';
$portafolioSeleccionado = old('portafolio_id');
if ($portafolioFijadoId > 0) {
    $portafolioSeleccionado = (string) $portafolioFijadoId;
} elseif ($portafolioSeleccionado === null) {
    $portafolioSeleccionado = $servicio['portafolio_id'] ?? null;
}
$portafolioSeleccionado = (string) ($portafolioSeleccionado ?? '');
$activo = old('activo');
if ($activo === null) {
    $activo = $servicio === null ? '1' : (string) ($servicio['activo'] ?? '0');
}
$imagenActual = $servicio === null ? '' : imagen_servicio($servicio);
$imagenActualNombre = '';
$imagenActualPeso = '';
if ($imagenActual !== '') {
    $rutaImagen = ltrim(str_replace('\\', '/', $imagenActual), '/');
    $imagenActualNombre = basename($rutaImagen);
    if (! preg_match('#^https?://#i', $imagenActual)) {
        if (str_starts_with($rutaImagen, 'public/')) {
            $rutaImagen = substr($rutaImagen, 7);
        }
        $archivoImagen = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $rutaImagen);
        if (is_file($archivoImagen)) {
            $bytesImagen = (int) filesize($archivoImagen);
            $imagenActualPeso = $bytesImagen >= 1048576
                ? number_format($bytesImagen / 1048576, 1, '.', '') . ' MB'
                : max(1, (int) round($bytesImagen / 1024)) . ' KB';
        }
    }
    if ($imagenActualNombre === '') {
        $imagenActualNombre = 'Imagen actual';
    }
}
$orientacionActual = strtolower(trim($valor('formato')));
if (! in_array($orientacionActual, ['horizontal', 'vertical'], true)) {
    $orientacionActual = '';
}
$maxAdicionales = 5;
$galeriaActual = $servicio === null ? [] : galeria_servicio($servicio['galeria_json'] ?? null);
if (old('galeria_actual_presente') === '1') {
    $enviadas = old('galeria_actual');
    $enviadas = is_array($enviadas) ? $enviadas : [];
    $permitidas = array_flip($galeriaActual);
    $filtradas = [];
    foreach ($enviadas as $ruta) {
        if (is_scalar($ruta) && isset($permitidas[(string) $ruta]) && ! in_array((string) $ruta, $filtradas, true)) {
            $filtradas[] = (string) $ruta;
        }
    }
    $galeriaActual = $filtradas;
}
$nombreArchivo = static function (string $ruta): string {
    $limpia = str_replace('\\', '/', $ruta);
    $nombre = basename($limpia);

    return $nombre !== '' ? $nombre : 'Imagen adicional';
};
?>
<div class="page-heading">
    <div>
        <h1><?= $servicio === null ? 'Nuevo servicio' : 'Editar servicio' ?></h1>
        <?php if ($portafolioFijadoId > 0): ?>
            <p class="service-form-context">Agregando modelo en: <strong><?= esc($portafolioFijadoTitulo) ?></strong></p>
        <?php else: ?>
            <p>Asigna el modelo a un portafolio del catálogo.</p>
        <?php endif; ?>
    </div>
    <a class="button secondary" href="<?= base_url('admin/servicios') ?>">Volver</a>
</div>

<?php if ($error): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<section class="panel service-form-panel">
    <form class="service-form" action="<?= $servicio === null ? base_url('admin/servicios') : base_url('admin/servicios/' . $servicio['id']) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="service-form-top<?= $portafolioFijadoId > 0 ? ' is-fixed' : '' ?>">
                <?php if ($portafolioFijadoId > 0): ?>
                    <input type="hidden" name="portafolio_id" value="<?= $portafolioFijadoId ?>">
                <?php else: ?>
                    <label class="form-field">Portafolio
                        <select id="portafolio_id" name="portafolio_id" required>
                            <option value="" disabled <?= $portafolioSeleccionado === '' ? 'selected' : '' ?>>Selecciona un portafolio</option>
                            <?php foreach ($portafolios as $portafolio): ?>
                                <option value="<?= (int) $portafolio['id'] ?>" <?= $portafolioSeleccionado === (string) $portafolio['id'] ? 'selected' : '' ?>>
                                    <?= esc($portafolio['titulo']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>
                <label class="form-field">Nombre del servicio / modelo
                    <input name="nombre_item" maxlength="100" value="<?= esc($valor('nombre_item')) ?>" required>
                </label>
                <label class="form-field">Etiqueta destacada <span>(opcional)</span>
                    <input name="etiqueta_destacada" maxlength="100" value="<?= esc($valor('etiqueta_destacada')) ?>">
                </label>
            </div>

            <label class="form-field full">Detalles <span>(opcional)</span>
                <textarea class="service-details" name="detalle_largo" maxlength="16000" rows="4" placeholder="Características, medidas o cantidad de fotos que verá el cliente."><?= esc($valor('detalle_largo')) ?></textarea>
            </label>
            <label class="form-field">Medida <span>(opcional)</span>
                <input name="medida" maxlength="100" value="<?= esc($valor('medida')) ?>" placeholder="Ej. 40 x 40 cm">
            </label>
            <label class="form-field">Orientación de imagen
                <select name="formato">
                    <option value="" <?= $orientacionActual === '' ? 'selected' : '' ?>>Automática</option>
                    <option value="horizontal" <?= $orientacionActual === 'horizontal' ? 'selected' : '' ?>>Horizontal</option>
                    <option value="vertical" <?= $orientacionActual === 'vertical' ? 'selected' : '' ?>>Vertical</option>
                </select>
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
                <span class="service-image-title">Imagen principal <small>(JPG, PNG o WebP; máximo 10 MB)</small></span>
                <input class="visually-hidden" id="imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp">
                <input type="hidden" name="eliminar_imagen" id="eliminar-imagen" value="0">

                <div class="service-image-empty" id="service-image-empty" <?= $imagenActual !== '' ? 'hidden' : '' ?>>
                    <span class="service-image-empty__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m4 17 5-5 4 4 2-2 5 5"/></svg>
                    </span>
                    <div class="service-image-empty__info">
                        <strong>Sin imagen seleccionada</strong>
                        <span>JPG, PNG o WebP · máximo 10 MB</span>
                    </div>
                    <label class="service-image-action service-image-btn" for="imagen">Elegir imagen</label>
                </div>

                <div
                    class="service-image-card"
                    id="service-image-card"
                    <?= $imagenActual === '' ? 'hidden' : '' ?>
                    data-existing-src="<?= esc($imagenActual !== '' ? imagen_url($imagenActual) : '', 'attr') ?>"
                    data-existing-name="<?= esc($imagenActualNombre, 'attr') ?>"
                    data-existing-meta="<?= esc($imagenActualPeso !== '' ? 'Imagen actual · ' . $imagenActualPeso : 'Imagen actual', 'attr') ?>"
                >
                    <img class="service-image-card__thumb" id="service-image-thumb" src="<?= esc($imagenActual !== '' ? imagen_url($imagenActual) : '', 'attr') ?>" alt="Imagen del modelo">
                    <div class="service-image-card__info">
                        <strong id="service-image-name"><?= esc($imagenActualNombre) ?></strong>
                        <span id="service-image-meta"><?= esc($imagenActualPeso !== '' ? 'Imagen actual · ' . $imagenActualPeso : 'Imagen actual') ?></span>
                    </div>
                    <div class="service-image-card__actions">
                        <label class="service-image-action service-image-action--change" for="imagen">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h13l-3-3M20 16H7l3 3"/></svg>
                            Cambiar
                        </label>
                        <button class="service-image-action service-image-action--remove" type="button" id="service-image-remove">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                            Quitar
                        </button>
                    </div>
                </div>

                <p class="service-image-note" id="service-image-note" hidden>
                    La imagen actual se eliminará del registro y del servidor al guardar.
                    <button type="button" id="service-image-undo">Deshacer</button>
                </p>
            </div>

            <div class="form-field full service-gallery-field" id="service-gallery-field">
                <span class="service-image-title">Imágenes adicionales <small>(opcional · hasta <?= $maxAdicionales ?>; JPG, PNG o WebP de máximo 10 MB cada una)</small></span>
                <input class="visually-hidden" id="imagenes_adicionales" name="imagenes_adicionales[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                <input type="hidden" name="galeria_actual_presente" value="1">

                <div class="service-gallery-empty" id="service-gallery-empty" <?= $galeriaActual !== [] ? 'hidden' : '' ?>>
                    <span class="service-image-empty__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m4 17 5-5 4 4 2-2 5 5"/></svg>
                    </span>
                    <div class="service-image-empty__info">
                        <strong>Sin imágenes adicionales</strong>
                        <span>Puedes agregar hasta <?= $maxAdicionales ?> fotos más del modelo.</span>
                    </div>
                    <label class="service-image-action service-image-btn" for="imagenes_adicionales">Elegir imágenes</label>
                </div>

                <div class="service-gallery-list" id="service-gallery-list" <?= $galeriaActual === [] ? 'hidden' : '' ?>>
                    <?php foreach ($galeriaActual as $rutaGaleria): ?>
                        <div class="service-gallery-item" data-existing="1">
                            <img class="service-gallery-item__thumb" src="<?= esc(imagen_url($rutaGaleria), 'attr') ?>" alt="Imagen adicional del modelo">
                            <div class="service-gallery-item__info">
                                <strong><?= esc($nombreArchivo($rutaGaleria)) ?></strong>
                                <span>Imagen guardada</span>
                            </div>
                            <input type="hidden" name="galeria_actual[]" value="<?= esc($rutaGaleria, 'attr') ?>">
                            <button class="service-image-action service-image-action--remove" type="button" data-gallery-remove>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                                Quitar
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="service-gallery-actions" id="service-gallery-actions" <?= $galeriaActual === [] ? 'hidden' : '' ?>>
                    <label class="service-image-action service-image-action--add" for="imagenes_adicionales">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        Agregar imágenes
                    </label>
                    <span class="service-gallery-count" id="service-gallery-count"></span>
                </div>

                <p class="service-image-note" id="service-gallery-note" hidden></p>
            </div>
        </div>

        <div class="action-row form-actions">
            <a class="button secondary" href="<?= base_url('admin/servicios') ?>">Cancelar</a>
            <button class="button primary" type="submit"><?= $servicio === null ? 'Crear servicio' : 'Guardar cambios' ?></button>
        </div>
    </form>
</section>
<script>
(() => {
    const input = document.getElementById('imagen');
    const tarjeta = document.getElementById('service-image-card');
    const vacio = document.getElementById('service-image-empty');
    const mini = document.getElementById('service-image-thumb');
    const nombre = document.getElementById('service-image-name');
    const meta = document.getElementById('service-image-meta');
    const quitar = document.getElementById('service-image-remove');
    const eliminar = document.getElementById('eliminar-imagen');
    const nota = document.getElementById('service-image-note');
    const deshacer = document.getElementById('service-image-undo');
    const existente = {
        src: tarjeta?.dataset.existingSrc || '',
        nombre: tarjeta?.dataset.existingName || '',
        meta: tarjeta?.dataset.existingMeta || '',
    };
    const tieneExistente = existente.src !== '';
    let objetoUrl = null;

    const liberarObjeto = () => {
        if (objetoUrl !== null) {
            URL.revokeObjectURL(objetoUrl);
            objetoUrl = null;
        }
    };

    const formatearPeso = (bytes) => {
        if (bytes >= 1048576) {
            return (bytes / 1048576).toFixed(1) + ' MB';
        }

        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    };

    const mostrarVacio = () => {
        liberarObjeto();
        if (tarjeta) tarjeta.hidden = true;
        if (vacio) vacio.hidden = false;
        if (mini) mini.removeAttribute('src');
        if (eliminar) eliminar.value = '0';
        if (nota) nota.hidden = true;
    };

    const mostrarExistente = () => {
        if (!tieneExistente) {
            mostrarVacio();
            return;
        }

        liberarObjeto();
        if (mini) mini.src = existente.src;
        if (nombre) nombre.textContent = existente.nombre || 'Imagen actual';
        if (meta) meta.textContent = existente.meta || 'Imagen actual';
        if (tarjeta) tarjeta.hidden = false;
        if (vacio) vacio.hidden = true;
        if (eliminar) eliminar.value = '0';
        if (nota) nota.hidden = true;
    };

    const mostrarArchivo = (archivo) => {
        liberarObjeto();
        objetoUrl = URL.createObjectURL(archivo);
        if (mini) mini.src = objetoUrl;
        if (nombre) nombre.textContent = archivo.name;
        if (meta) meta.textContent = 'Imagen lista · ' + formatearPeso(archivo.size);
        if (tarjeta) tarjeta.hidden = false;
        if (vacio) vacio.hidden = true;
        if (eliminar) eliminar.value = '0';
        if (nota) nota.hidden = true;
    };

    input?.addEventListener('change', () => {
        const archivo = input.files?.[0] || null;
        if (archivo) {
            mostrarArchivo(archivo);
        } else {
            mostrarExistente();
        }
    });

    quitar?.addEventListener('click', async () => {
        const archivoNuevo = Boolean(input?.files && input.files.length > 0);

        if (archivoNuevo) {
            if (input) input.value = '';
            mostrarExistente();
            return;
        }

        if (!tieneExistente || eliminar?.value === '1') {
            return;
        }

        const mensaje = '¿Seguro que deseas eliminar la imagen actual? Se quitará del registro y del servidor al guardar.';
        let confirmado = false;

        if (window.Swal && typeof window.Swal.fire === 'function') {
            const respuesta = await window.Swal.fire({
                title: '¿Eliminar imagen?',
                text: 'Se quitará del registro y del servidor al guardar.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#9E001F',
            });
            confirmado = respuesta.isConfirmed === true;
        } else {
            confirmado = window.confirm(mensaje);
        }

        if (!confirmado) {
            return;
        }

        if (eliminar) eliminar.value = '1';
        if (tarjeta) tarjeta.hidden = true;
        if (vacio) vacio.hidden = false;
        if (nota) nota.hidden = false;
    });

    deshacer?.addEventListener('click', mostrarExistente);
})();
</script>
<script>
(() => {
    const input = document.getElementById('imagenes_adicionales');
    const lista = document.getElementById('service-gallery-list');
    const vacio = document.getElementById('service-gallery-empty');
    const contador = document.getElementById('service-gallery-count');
    const acciones = document.getElementById('service-gallery-actions');
    const nota = document.getElementById('service-gallery-note');
    if (!input || !lista) {
        return;
    }

    const MAX = <?= (int) $maxAdicionales ?>;
    const MAX_BYTES = 10 * 1024 * 1024;
    const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
    let nuevos = [];
    const urls = new Map();

    const existentes = () => lista.querySelectorAll('[data-existing="1"]').length;
    const total = () => existentes() + nuevos.length;

    const formatearPeso = (bytes) => bytes >= 1048576
        ? (bytes / 1048576).toFixed(1) + ' MB'
        : Math.max(1, Math.round(bytes / 1024)) + ' KB';

    const mostrarNota = (texto) => {
        if (!nota) {
            return;
        }
        nota.textContent = texto || '';
        nota.hidden = !texto;
    };

    const actualizarEstado = () => {
        if (vacio) vacio.hidden = total() > 0;
        lista.hidden = total() === 0;
        if (acciones) acciones.hidden = total() === 0;
        if (contador) {
            contador.textContent = total() + ' de ' + MAX + ' imágenes adicionales';
        }
    };

    const revocar = () => {
        urls.forEach((url) => URL.revokeObjectURL(url));
        urls.clear();
    };

    const renderNuevos = () => {
        lista.querySelectorAll('[data-existing="0"]').forEach((elemento) => elemento.remove());
        revocar();
        nuevos.forEach((archivo, indice) => {
            const url = URL.createObjectURL(archivo);
            urls.set(indice, url);

            const item = document.createElement('div');
            item.className = 'service-gallery-item';
            item.dataset.existing = '0';

            const img = document.createElement('img');
            img.className = 'service-gallery-item__thumb';
            img.src = url;
            img.alt = 'Vista previa de ' + archivo.name;

            const info = document.createElement('div');
            info.className = 'service-gallery-item__info';
            const nombre = document.createElement('strong');
            nombre.textContent = archivo.name;
            const meta = document.createElement('span');
            meta.textContent = 'Nueva · ' + formatearPeso(archivo.size);
            info.append(nombre, meta);

            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'service-image-action service-image-action--remove';
            boton.dataset.galleryRemove = '';
            boton.dataset.nuevo = String(indice);
            boton.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg> Quitar';

            item.append(img, info, boton);
            lista.append(item);
        });
        actualizarEstado();
    };

    const sincronizar = () => {
        const transferencia = new DataTransfer();
        nuevos.forEach((archivo) => transferencia.items.add(archivo));
        input.files = transferencia.files;
    };

    input.addEventListener('change', () => {
        const seleccion = Array.from(input.files || []);
        const mapa = new Map(nuevos.map((archivo) => [archivo.name + '|' + archivo.size + '|' + archivo.lastModified, archivo]));
        let error = '';

        for (const archivo of seleccion) {
            if (!TIPOS.includes(archivo.type)) {
                error = 'Solo se permiten imágenes JPG, PNG o WebP.';
                continue;
            }
            if (archivo.size > MAX_BYTES) {
                error = 'La imagen «' + archivo.name + '» supera el máximo de 10 MB.';
                continue;
            }
            mapa.set(archivo.name + '|' + archivo.size + '|' + archivo.lastModified, archivo);
        }

        nuevos = Array.from(mapa.values());
        if (existentes() + nuevos.length > MAX) {
            nuevos = nuevos.slice(0, Math.max(0, MAX - existentes()));
            error = 'Puedes guardar hasta ' + MAX + ' imágenes adicionales por servicio.';
        }

        renderNuevos();
        sincronizar();
        mostrarNota(error);
    });

    lista.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-gallery-remove]');
        if (!boton) {
            return;
        }

        const item = boton.closest('.service-gallery-item');
        if (!item) {
            return;
        }

        if (item.dataset.existing === '1') {
            item.remove();
            mostrarNota('La imagen se quitará del servicio al guardar.');
        } else {
            const indice = Number(boton.dataset.nuevo);
            nuevos.splice(indice, 1);
            renderNuevos();
            sincronizar();
            mostrarNota('');
        }
        actualizarEstado();
    });

    actualizarEstado();
})();
</script>
<?= $this->endSection() ?>
