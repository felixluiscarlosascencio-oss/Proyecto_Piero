<?= $this->extend('layouts/main') ?>
<?= $this->section('titulo') ?>Catálogo <?= esc($portafolio['titulo']) ?><?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php
$categoria = (string) ($portafolio['categoria'] ?? '');
?>
<section class="seccion seccion--servicios catalogo-publico">
    <div class="contenedor">
        <a class="catalogo-volver" href="<?= base_url('?vista=servicios&categoria=' . rawurlencode($categoria) . '#portafolio-' . (int) $portafolio['id']) ?>">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a Servicios
        </a>

        <div class="catalogo-publico__head">
            <span class="seccion-etiqueta">Catálogo</span>
            <h1><?= esc($portafolio['titulo']) ?></h1>
            <p><?= count($servicios) ?> modelo<?= count($servicios) === 1 ? '' : 's' ?> disponible<?= count($servicios) === 1 ? '' : 's' ?>.</p>
        </div>

        <?php if ($servicios === []): ?>
            <p class="servicio-vacio">Este portafolio todavía no tiene modelos cargados.</p>
        <?php else: ?>
            <div class="catalogo-grid">
                <?php foreach ($servicios as $indice => $servicio): ?>
                    <?php
                    $numeroTexto = str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT);
                    $imagen = imagen_servicio($servicio);
                    $imagenUrl = $imagen !== '' ? imagen_url($imagen) : '';
                    $descripcion = trim((string) ($servicio['descripcion'] ?? ''));
                    $detalles = lista_desde_texto($servicio['detalle_largo'] ?? null);
                    $medida = trim((string) ($servicio['medida'] ?? ''));
                    $orientacion = strtolower(trim((string) ($servicio['formato'] ?? '')));
                    $orientacion = in_array($orientacion, ['horizontal', 'vertical'], true) ? $orientacion : '';
                    $orientacionTexto = $orientacion === 'horizontal' ? 'Horizontal' : ($orientacion === 'vertical' ? 'Vertical' : '');
                    $etiqueta = trim((string) ($servicio['etiqueta_destacada'] ?? ''));
                    $galeria = array_values(array_filter(
                        array_map('imagen_url', galeria_servicio($servicio['galeria_json'] ?? null)),
                        static fn (string $url): bool => $url !== '' && $url !== $imagenUrl
                    ));
                    $tieneDetalles = $descripcion !== '' || $detalles !== [] || $medida !== ''
                        || $orientacionTexto !== '' || $etiqueta !== '';
                    $nivel = trim((string) ($servicio['nivel'] ?? ''));
                    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
                    ?>
                    <article class="catalogo-card">
                        <div class="catalogo-card__media<?= $orientacion !== '' ? ' is-' . $orientacion : '' ?>">
                            <?php if ($etiqueta !== ''): ?>
                                <span class="catalogo-card__etiqueta"><?= esc($etiqueta) ?></span>
                            <?php endif; ?>
                            <?php if ($imagenUrl !== ''): ?>
                                <img src="<?= esc($imagenUrl, 'attr') ?>" alt="<?= esc($servicio['nombre_item'], 'attr') ?>" loading="lazy">
                            <?php else: ?>
                                <i class="fa-solid fa-camera-retro" aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>

                        <div class="catalogo-card__body">
                            <span class="catalogo-card__modelo">Modelo <?= esc($numeroTexto) ?></span>
                            <h2><?= esc($servicio['nombre_item']) ?></h2>
                        </div>

                        <footer class="catalogo-card__pie">
                            <button
                                class="catalogo-card__boton catalogo-card__ver"
                                type="button"
                                data-modelo-open
                                data-modelo-numero="<?= esc($numeroTexto, 'attr') ?>"
                                data-modelo-nombre="<?= esc($servicio['nombre_item'], 'attr') ?>"
                                data-modelo-imagen="<?= esc($imagenUrl, 'attr') ?>"
                                data-modelo-tiene-detalles="<?= $tieneDetalles ? '1' : '0' ?>"
                                data-modelo-descripcion="<?= esc($descripcion, 'attr') ?>"
                                data-modelo-medida="<?= esc($medida, 'attr') ?>"
                                data-modelo-orientacion="<?= esc($orientacion, 'attr') ?>"
                                data-modelo-orientacion-texto="<?= esc($orientacionTexto, 'attr') ?>"
                                data-modelo-etiqueta="<?= esc($etiqueta, 'attr') ?>"
                                data-modelo-detalles="<?= esc(json_encode($detalles, $jsonFlags), 'attr') ?>"
                                data-modelo-galeria="<?= esc(json_encode($galeria, $jsonFlags), 'attr') ?>"
                            >Ver más... <i class="fa-solid fa-expand" aria-hidden="true"></i></button>
                            <label class="catalogo-card__agregar">
                                <input
                                    type="checkbox"
                                    class="catalogo-card__check"
                                    data-servicio-id="<?= (int) $servicio['id'] ?>"
                                    data-servicio-nombre="<?= esc($servicio['nombre_item'], 'attr') ?>"
                                    data-servicio-categoria="<?= esc($categoria, 'attr') ?>"
                                    data-servicio-portafolio="<?= esc($portafolio['titulo'], 'attr') ?>"
                                >
                                <span>Añadir a cotización</span>
                            </label>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="catalogo-seleccion" id="catalogo-seleccion" hidden data-base-url="<?= esc(base_url(), 'attr') ?>">
    <div class="catalogo-seleccion__resumen">
        <span class="catalogo-seleccion__icono" aria-hidden="true"><i class="fa-solid fa-list-check"></i></span>
        <div>
            <strong><span id="catalogo-seleccion-count">0</span> modelo(s) seleccionado(s)</strong>
            <span>Cuando termines, pulsa “Listo” para completar tu cotización.</span>
        </div>
    </div>
    <div class="catalogo-seleccion__acciones">
        <button type="button" class="catalogo-seleccion__limpiar" id="catalogo-seleccion-limpiar">Limpiar</button>
        <button type="button" class="catalogo-seleccion__listo" id="catalogo-seleccion-listo">Listo</button>
    </div>
</div>

<div class="catalogo-modal" id="catalogo-modelo-modal" hidden>
    <div class="catalogo-modal__backdrop" data-modelo-close></div>
    <div class="catalogo-modal__dialog" role="dialog" aria-modal="true" aria-label="Vista del modelo">
        <button class="catalogo-modal__cerrar" type="button" aria-label="Cerrar vista del modelo" data-modelo-close>
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
        <div class="catalogo-modal__media" id="catalogo-modelo-media">
            <span class="catalogo-modal__etiqueta" id="catalogo-modelo-etiqueta" hidden></span>
            <div class="catalogo-modal__stage">
                <img id="catalogo-modelo-imagen" src="" alt="">
                <i class="fa-solid fa-camera-retro" id="catalogo-modelo-sin-imagen" aria-hidden="true" hidden></i>
            </div>
            <button class="catalogo-modal__nav catalogo-modal__nav--prev" type="button" id="catalogo-modelo-prev" aria-label="Imagen anterior" hidden>
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            </button>
            <button class="catalogo-modal__nav catalogo-modal__nav--next" type="button" id="catalogo-modelo-next" aria-label="Imagen siguiente" hidden>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </button>
            <div class="catalogo-modal__controles" id="catalogo-modelo-controles" hidden>
                <div class="catalogo-modal__dots" id="catalogo-modelo-dots"></div>
                <span class="catalogo-modal__contador" id="catalogo-modelo-contador" aria-live="polite"></span>
            </div>
        </div>
        <div class="catalogo-modal__info" id="catalogo-modelo-info">
            <span class="catalogo-modal__numero" id="catalogo-modelo-numero"></span>
            <h2 id="catalogo-modelo-titulo"></h2>
            <p class="catalogo-modal__descripcion" id="catalogo-modelo-descripcion"></p>
            <dl class="catalogo-modal__datos" id="catalogo-modelo-datos"></dl>
            <ul class="catalogo-modal__detalles" id="catalogo-modelo-detalles"></ul>
        </div>
    </div>
</div>

<script>
(() => {
    const modal = document.getElementById('catalogo-modelo-modal');
    if (!modal) {
        return;
    }

    const dialog = modal.querySelector('.catalogo-modal__dialog');
    const media = document.getElementById('catalogo-modelo-media');
    const imagen = document.getElementById('catalogo-modelo-imagen');
    const sinImagen = document.getElementById('catalogo-modelo-sin-imagen');
    const etiquetaModal = document.getElementById('catalogo-modelo-etiqueta');
    const info = document.getElementById('catalogo-modelo-info');
    const numero = document.getElementById('catalogo-modelo-numero');
    const titulo = document.getElementById('catalogo-modelo-titulo');
    const descripcion = document.getElementById('catalogo-modelo-descripcion');
    const datos = document.getElementById('catalogo-modelo-datos');
    const detalles = document.getElementById('catalogo-modelo-detalles');
    const anterior = document.getElementById('catalogo-modelo-prev');
    const siguiente = document.getElementById('catalogo-modelo-next');
    const controles = document.getElementById('catalogo-modelo-controles');
    const dots = document.getElementById('catalogo-modelo-dots');
    const contador = document.getElementById('catalogo-modelo-contador');
    let focoAnterior = null;
    let imagenesModal = [];
    let indiceActual = 0;

    const listaJson = (valor) => {
        if (!valor) {
            return [];
        }
        try {
            const lista = JSON.parse(valor);
            return Array.isArray(lista) ? lista.filter((item) => typeof item === 'string' && item.trim() !== '') : [];
        } catch (error) {
            return [];
        }
    };

    const agregarDato = (etiqueta, valor) => {
        if (!valor || !valor.trim()) {
            return;
        }
        const grupo = document.createElement('div');
        grupo.className = 'catalogo-modal__dato';
        const termino = document.createElement('dt');
        termino.textContent = etiqueta;
        const definicion = document.createElement('dd');
        definicion.textContent = valor;
        grupo.append(termino, definicion);
        datos.append(grupo);
    };

    const pintarControles = () => {
        const total = imagenesModal.length;
        const multiple = total > 1;
        anterior.hidden = !multiple;
        siguiente.hidden = !multiple;
        controles.hidden = !multiple;
        if (contador) {
            contador.textContent = multiple ? (indiceActual + 1) + ' / ' + total : '';
        }
        if (dots) {
            dots.querySelectorAll('.catalogo-modal__dot').forEach((dot, indice) => {
                dot.setAttribute('aria-current', indice === indiceActual ? 'true' : 'false');
            });
        }
    };

    const pintarImagen = (indice) => {
        if (imagenesModal.length === 0) {
            imagen.hidden = true;
            imagen.removeAttribute('src');
            sinImagen.hidden = false;
            pintarControles();
            return;
        }

        indiceActual = (indice + imagenesModal.length) % imagenesModal.length;
        imagen.src = imagenesModal[indiceActual];
        imagen.hidden = false;
        sinImagen.hidden = true;
        pintarControles();
    };

    const construirPuntos = (nombre) => {
        if (!dots) {
            return;
        }
        dots.replaceChildren();
        if (imagenesModal.length < 2) {
            return;
        }

        imagenesModal.forEach((url, indice) => {
            const punto = document.createElement('button');
            punto.type = 'button';
            punto.className = 'catalogo-modal__dot';
            punto.setAttribute('aria-label', 'Ver imagen ' + (indice + 1) + ' de ' + imagenesModal.length + ' de ' + nombre);
            punto.setAttribute('aria-current', indice === 0 ? 'true' : 'false');
            punto.addEventListener('click', () => pintarImagen(indice));
            dots.append(punto);
        });
    };

    const abrir = (boton) => {
        const datosModelo = boton.dataset;
        const imagenUrl = datosModelo.modeloImagen || '';
        const tieneDetalles = datosModelo.modeloTieneDetalles === '1';
        const nombre = datosModelo.modeloNombre || 'el modelo';

        imagenesModal = [imagenUrl, ...listaJson(datosModelo.modeloGaleria)]
            .filter((url, indice, lista) => typeof url === 'string' && url.trim() !== '' && lista.indexOf(url) === indice);
        indiceActual = 0;
        construirPuntos(nombre);
        pintarImagen(0);
        imagen.alt = datosModelo.modeloNombre || 'Modelo del catálogo';

        const orientacion = datosModelo.modeloOrientacion || '';
        media.classList.toggle('is-horizontal', orientacion === 'horizontal');
        media.classList.toggle('is-vertical', orientacion === 'vertical');
        etiquetaModal.textContent = datosModelo.modeloEtiqueta || '';
        etiquetaModal.hidden = etiquetaModal.textContent === '';
        info.hidden = !tieneDetalles;
        dialog.classList.toggle('is-solo-imagen', !tieneDetalles);

        if (tieneDetalles) {
            numero.textContent = 'Modelo ' + (datosModelo.modeloNumero || '');
            titulo.textContent = datosModelo.modeloNombre || '';
            descripcion.textContent = datosModelo.modeloDescripcion || '';
            descripcion.hidden = descripcion.textContent === '';
            datos.replaceChildren();
            detalles.replaceChildren();

            agregarDato('Medida', datosModelo.modeloMedida || '');
            agregarDato('Orientación', datosModelo.modeloOrientacionTexto || '');

            listaJson(datosModelo.modeloDetalles).forEach((linea) => {
                const item = document.createElement('li');
                item.textContent = linea;
                detalles.append(item);
            });

            datos.hidden = datos.children.length === 0;
            detalles.hidden = detalles.children.length === 0;
        }

        focoAnterior = document.activeElement;
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('catalogo-modal-abierto');
        modal.querySelector('.catalogo-modal__cerrar').focus();
    };

    const cerrar = () => {
        if (modal.hidden) {
            return;
        }
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('catalogo-modal-abierto');
        if (focoAnterior && typeof focoAnterior.focus === 'function') {
            focoAnterior.focus();
        }
    };

    document.querySelectorAll('[data-modelo-open]').forEach((boton) => {
        boton.addEventListener('click', () => abrir(boton));
    });

    modal.querySelectorAll('[data-modelo-close]').forEach((elemento) => {
        elemento.addEventListener('click', cerrar);
    });

    anterior?.addEventListener('click', () => pintarImagen(indiceActual - 1));
    siguiente?.addEventListener('click', () => pintarImagen(indiceActual + 1));

    document.addEventListener('keydown', (event) => {
        if (modal.hidden) {
            return;
        }
        if (event.key === 'Escape') {
            cerrar();
            return;
        }
        if (imagenesModal.length > 1 && event.key === 'ArrowLeft') {
            pintarImagen(indiceActual - 1);
        } else if (imagenesModal.length > 1 && event.key === 'ArrowRight') {
            pintarImagen(indiceActual + 1);
        }
    });
})();
</script>

<script>
(() => {
    const barra = document.getElementById('catalogo-seleccion');
    if (!barra) {
        return;
    }

    const CLAVE = 'piero_cotizacion_servicios';
    const BASE = barra.dataset.baseUrl || '';
    const checks = Array.from(document.querySelectorAll('.catalogo-card__check'));
    const contador = document.getElementById('catalogo-seleccion-count');
    const limpiar = document.getElementById('catalogo-seleccion-limpiar');
    const listo = document.getElementById('catalogo-seleccion-listo');

    const leer = () => {
        try {
            const valor = JSON.parse(window.localStorage.getItem(CLAVE) || '[]');
            return Array.isArray(valor)
                ? valor.filter((item) => item && (item.id || item.servicio_id))
                : [];
        } catch (error) {
            return [];
        }
    };

    const guardar = (seleccion) => {
        try {
            window.localStorage.setItem(CLAVE, JSON.stringify(seleccion));
        } catch (error) {
            // Si el navegador bloquea el almacenamiento, la selección no persiste.
        }
    };

    const idDe = (item) => String(item.id ?? item.servicio_id);

    const sincronizar = () => {
        const seleccion = leer();
        const ids = new Set(seleccion.map(idDe));

        checks.forEach((check) => {
            const activo = ids.has(check.dataset.servicioId);
            check.checked = activo;
            check.closest('.catalogo-card')?.classList.toggle('is-seleccionado', activo);
        });

        if (contador) {
            contador.textContent = String(seleccion.length);
        }
        barra.hidden = seleccion.length === 0;
    };

    checks.forEach((check) => {
        check.addEventListener('change', () => {
            const id = check.dataset.servicioId;
            let seleccion = leer();

            if (check.checked) {
                if (!seleccion.some((item) => idDe(item) === id)) {
                    seleccion.push({
                        id,
                        nombre: check.dataset.servicioNombre || 'Modelo del catálogo',
                        categoria: check.dataset.servicioCategoria || '',
                        portafolio: check.dataset.servicioPortafolio || ''
                    });
                }
            } else {
                seleccion = seleccion.filter((item) => idDe(item) !== id);
            }

            guardar(seleccion);
            sincronizar();
        });
    });

    limpiar?.addEventListener('click', () => {
        guardar([]);
        sincronizar();
    });

    listo?.addEventListener('click', () => {
        if (leer().length === 0) {
            return;
        }
        window.location.href = BASE + '#cotizador';
    });

    sincronizar();
})();
</script>
<?= $this->endSection() ?>
