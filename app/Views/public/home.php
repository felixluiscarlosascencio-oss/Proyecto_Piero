<?= $this->extend('layouts/main') ?>

<?php
$vistaServicios = service('request')->getGet('vista') === 'servicios';
$categoriasPortafolio = [
    'cuadros-inicial'             => 'Cuadros Inicial',
    'cuadros-primaria-secundaria' => 'Cuadros Primaria y Secundaria',
    'anuarios'                    => 'Anuarios',
];
$catalogosPorCategoria = $catalogosPorCategoria ?? [];
$recaptchaSiteKey = $recaptchaSiteKey ?? '';
$recaptchaMisconfigured = $recaptchaMisconfigured ?? false;
?>

<?= $this->section('titulo') ?><?= $vistaServicios ? 'Servicios' : 'Inicio' ?><?= $this->endSection() ?>

<?= $this->section('contenido') ?>

<?php if (! $vistaServicios): ?>
<section class="editorial-hero" id="inicio">
    <div class="contenedor editorial-hero__grid">
        <div class="editorial-hero__copy">
            <span class="editorial-eyebrow">Fotografía y video escolar</span>
            <h1>Historias escolares que se quedan <span>para siempre.</span></h1>
            <p>Fotografía, video, cuadros y anuarios personalizados para promociones de inicial, primaria y secundaria en todo el Perú.</p>
            <div class="editorial-hero__acciones">
                <a class="boton boton--rojo" href="#cotizador">Solicitar cotización <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                <a class="boton boton--outline" href="<?= base_url() . '?vista=servicios#servicios' ?>">Ver servicios</a>
            </div>
            <div class="editorial-metricas">
                <div><strong class="is-red">+10</strong><span>años creando recuerdos</span></div>
                <div><strong>100%</strong><span>atención personalizada</span></div>
                <div><strong class="is-text">Lima</strong><span>y provincias</span></div>
            </div>
        </div>
        <div class="editorial-hero__media">
            <div class="editorial-hero__frame">
                <img src="https://lh3.googleusercontent.com/aida/ALJJyrASjnDZfiZSsEDrrBxn5aK1tBcGOp3DOUYiZ75hiqYZwzZtc1et11AHHOnh6Pl9d_hz6Guu-VHWy5RbiKS0mSdL8QUq5c8IoBH9vGY6mGcXk41tEzVXphwXmy-D3S7zrsaHBueEuDifYZqNac0ZsmAGXf1e4OsxrdGbbR6Veo1NzbugWCBQIelgehethepoSB9-Wz5WpxOvhRFfpQy--J5qfReNuGeq51tnn2A_EaBlTJ8PwhemXu-ZG7jrQzwfiy5D" alt="Estudiantes graduados con cuadros conmemorativos" loading="eager">
            </div>
        </div>
    </div>
</section>

<section class="editorial-beneficios" aria-label="Beneficios de Piero Producciones">
    <div class="contenedor editorial-beneficios__grid">
        <article>
            <span class="editorial-beneficios__icon"><i class="fa-solid fa-camera" aria-hidden="true"></i></span>
            <div><h2>Cobertura completa</h2><p>Sesiones, actuaciones y promociones.</p></div>
        </article>
        <article>
            <span class="editorial-beneficios__icon is-dark"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
            <div><h2>Diseño a medida</h2><p>Anuarios y cuadros personalizados.</p></div>
        </article>
        <article>
            <span class="editorial-beneficios__icon"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i></span>
            <div><h2>Respuesta directa</h2><p>Te atendemos rápido por WhatsApp.</p></div>
        </article>
    </div>
</section>

<section class="editorial-nosotros" id="nosotros">
    <div class="contenedor editorial-nosotros__grid">
        <div class="editorial-nosotros__media">
            <img src="https://lh3.googleusercontent.com/aida/ALJJyrDUsoHbclfK9-yhZmrX2Ra2v2qv5AQ-47Xc_33roxUwM7SDrQ2FfWSBlUPNVKVmmBShxPXmPsAsIsqYM6ZJCLVDaDKz3Y5sK2DAl8cLIB3RbY6v_eUY7lgoIiL9soAkdvfgOO5QWk_5h6z2CRGUbGqJRaR43PNaXEsvjaciwDSxY5AmzdRzwEM1A_pTZtL59WYq7-j4X2NLcwVSEm5UmUaUOZoexUo8nDXdklSl6N9CYvNZEF5eJnD76zBpbVGnjSQ" alt="Anuario escolar y cuadro de graduación personalizado" loading="lazy">
        </div>
        <div class="editorial-nosotros__copy">
            <span class="editorial-eyebrow">Quiénes somos</span>
            <h2>Productores de historias que se quedan</h2>
            <p class="editorial-nosotros__lead">En Piero Producciones no somos solo fotógrafos y videógrafos; convertimos cada etapa escolar en recuerdos tangibles con acabados de estudio.</p>
            <p>Diseñamos cuadros y anuarios de graduación y promoción para inicial, primaria y secundaria, cuidando cada detalle desde la sesión hasta la entrega final.</p>
            <div class="editorial-chips">
                <span><i class="fa-solid fa-video" aria-hidden="true"></i> Foto y video</span>
                <span><i class="fa-solid fa-image" aria-hidden="true"></i> Cuadros</span>
                <span><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> 3 niveles</span>
            </div>
        </div>
    </div>
</section>

<section class="editorial-razones" id="porque">
    <div class="contenedor">
        <div class="editorial-razones__head">
            <div>
                <h2>¿Por qué elegirnos?</h2>
                <p>Cada promoción es única; cuidamos los detalles que hacen la diferencia.</p>
            </div>
            <span class="editorial-badge"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Calidad garantizada</span>
        </div>
        <div class="editorial-razones__grid">
            <article class="editorial-razon">
                <span class="editorial-razon__icon"><i class="fa-solid fa-handshake-angle" aria-hidden="true"></i></span>
                <h3>Confianza cercana</h3>
                <p>Acompañamos a las familias durante todo el proceso, con trato humano y respuesta directa.</p>
            </article>
            <article class="editorial-razon">
                <span class="editorial-razon__icon"><i class="fa-solid fa-heart" aria-hidden="true"></i></span>
                <h3>Momentos especiales</h3>
                <p>Capturamos la emoción genuina de cada promoción con sesiones dinámicas y cuidadas.</p>
            </article>
            <article class="editorial-razon">
                <span class="editorial-razon__icon"><i class="fa-solid fa-award" aria-hidden="true"></i></span>
                <h3>Calidad y puntualidad</h3>
                <p>Fotografía, video y acabados entregados con el cuidado y los tiempos acordados.</p>
            </article>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($vistaServicios): ?>
<section class="seccion seccion--servicios" id="servicios">
    <div class="contenedor">
        <span class="seccion-etiqueta">Catálogo 2026</span>
        <h2>Nuestros servicios</h2>
        <p class="servicios-intro">Explora nuestros modelos de cuadros y anuarios por nivel educativo, elige tu favorito y solicita una cotización personalizada para tu promoción.</p>

        <?php
        $portafoliosPorCategoria = [];
        foreach ($portafolios as $portafolio) {
            $portafoliosPorCategoria[$portafolio['categoria']][] = $portafolio;
        }
        $categoriaInicial = null;
        $categoriaSolicitada = (string) service('request')->getGet('categoria');
        if ($categoriaSolicitada !== '' && ! empty($portafoliosPorCategoria[$categoriaSolicitada])) {
            $categoriaInicial = $categoriaSolicitada;
        }
        if ($categoriaInicial === null) {
            foreach (array_keys($categoriasPortafolio) as $categoria) {
                if (! empty($portafoliosPorCategoria[$categoria])) {
                    $categoriaInicial = $categoria;
                    break;
                }
            }
        }
        ?>

        <?php if ($portafolios === []): ?>
            <p class="servicio-vacio">Estamos actualizando nuestro catálogo. Contáctanos para recibir información.</p>
        <?php else: ?>
            <nav class="catalogo-tabs" role="tablist" aria-label="Secciones del catálogo">
                <?php foreach ($categoriasPortafolio as $categoria => $etiqueta): ?>
                    <?php $disponible = ! empty($portafoliosPorCategoria[$categoria]); ?>
                    <?php if ($disponible): ?>
                        <button type="button" class="catalogo-tab<?= $categoria === $categoriaInicial ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $categoria === $categoriaInicial ? 'true' : 'false' ?>" data-categoria="<?= esc($categoria, 'attr') ?>"><?= esc($etiqueta) ?></button>
                    <?php else: ?>
                        <button type="button" class="catalogo-tab is-disabled" disabled><?= esc($etiqueta) ?></button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <?php foreach ($portafolios as $portafolio): ?>
                <?php $portada = imagen_portafolio($portafolio); ?>
                <?php $categoriaPortafolio = (string) ($portafolio['categoria'] ?? ''); ?>
                <article class="servicios-grupo catalogo-seccion" id="portafolio-<?= (int) $portafolio['id'] ?>" data-categoria="<?= esc($categoriaPortafolio, 'attr') ?>"<?= $categoriaPortafolio !== $categoriaInicial ? ' hidden' : '' ?>>
                    <header class="portafolio-card">
                        <div class="portafolio-card__media">
                            <?php if ($portada !== ''): ?>
                                <img src="<?= esc(imagen_url($portada)) ?>" alt="Portada de <?= esc($portafolio['titulo'], 'attr') ?>" loading="lazy">
                            <?php else: ?>
                                <i class="fa-regular fa-images" aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>
                        <div class="portafolio-card__body">
                            <span class="portafolio-card__subtitulo">Portafolio <?= esc($categoriasPortafolio[$portafolio['categoria']] ?? $portafolio['titulo']) ?></span>
                            <h3><?= esc($portafolio['titulo']) ?></h3>
                            <?php if (trim((string) ($portafolio['descripcion'] ?? '')) !== ''): ?>
                                <p class="portafolio-card__descripcion"><?= nl2br(esc($portafolio['descripcion'])) ?></p>
                            <?php endif; ?>
                            <a class="boton" href="<?= base_url('catalogo/' . (int) $portafolio['id']) ?>">Ver catálogo</a>
                        </div>
                    </header>

                    <div class="servicios-paneles">
                        <article class="panel-claro">
                            <span class="panel-etiqueta"><?= esc($portafolio['titulo']) ?></span>
                            <h4><i class="fa-regular fa-image" aria-hidden="true"></i> Te ofrecemos</h4>
                            <?php if ($portafolio['te_ofrecemos_lista'] === []): ?>
                                <p class="panel-vacio">Información pendiente de completar.</p>
                            <?php else: ?>
                                <ul>
                                    <?php foreach ($portafolio['te_ofrecemos_lista'] as $item): ?><li><?= esc($item) ?></li><?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </article>
                        <article class="panel-oscuro">
                            <span class="panel-etiqueta">Beneficios</span>
                            <h4><i class="fa-solid fa-gift" aria-hidden="true"></i> Obsequios</h4>
                            <?php if ($portafolio['obsequios_lista'] === []): ?>
                                <p class="panel-vacio">Información pendiente de completar.</p>
                            <?php else: ?>
                                <ul>
                                    <?php foreach ($portafolio['obsequios_lista'] as $item): ?>
                                        <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span><?= esc($item) ?></span></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <div class="panel-oscuro__pie">
                                <span>¿Listo para reservar fecha?</span>
                                <a class="boton" href="<?= base_url() . '#cotizador' ?>">Cotizar ahora</a>
                            </div>
                        </article>
                    </div>

                    <article class="condiciones">
                        <span class="panel-etiqueta"><?= esc($portafolio['titulo']) ?></span>
                        <h3><span aria-hidden="true"></span>Condiciones</h3>
                        <?php if ($portafolio['condiciones_lista'] === []): ?>
                            <p class="panel-vacio">Información pendiente de completar.</p>
                        <?php else: ?>
                            <ol>
                                <?php foreach ($portafolio['condiciones_lista'] as $i => $texto): ?>
                                    <li><span class="condicion-num"><?= sprintf('%02d', $i + 1) ?></span><p><?= esc($texto) ?></p></li>
                                <?php endforeach; ?>
                            </ol>
                        <?php endif; ?>
                    </article>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<script>
    (() => {
        const tabs = Array.from(document.querySelectorAll('.catalogo-tab[data-categoria]'));
        const secciones = Array.from(document.querySelectorAll('.catalogo-seccion[data-categoria]'));

        const activar = (categoria) => {
            tabs.forEach((tab) => {
                const activa = tab.dataset.categoria === categoria;
                tab.classList.toggle('is-active', activa);
                tab.setAttribute('aria-selected', activa ? 'true' : 'false');
            });

            secciones.forEach((seccion) => {
                seccion.hidden = seccion.dataset.categoria !== categoria;
            });
        };

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => activar(tab.dataset.categoria));
        });
    })();
</script>
<?php endif; ?>

<?php if (! $vistaServicios): ?>
<section class="editorial-cotizador" id="cotizador">
    <div class="contenedor editorial-cotizador__grid">
        <div class="editorial-form-card">
            <span class="editorial-eyebrow">Empecemos a crear recuerdos</span>
            <h2>Solicita una cotización</h2>
            <p class="editorial-form-card__intro">Cuéntanos sobre tu promoción. Nuestro equipo te responderá por WhatsApp.</p>

            <form id="solicitud-cotizacion" class="solicitud-form" action="<?= base_url('cotizaciones/solicitar') ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="persona_encargada">Tu nombre</label>
                        <input class="form-control" id="persona_encargada" name="persona_encargada" type="text" maxlength="150" placeholder="Nombre y apellido de quien escribe" autocomplete="name" required>
                    </div>
                    <div class="form-group">
                        <label for="nombre_colegio">Nombre de la institución</label>
                        <input class="form-control" id="nombre_colegio" name="nombre_colegio" type="text" maxlength="150" placeholder="Ej. Colegio Santa Rosa de San Borja" autocomplete="organization" required>
                    </div>
                    <div class="form-group">
                        <label for="distrito">Distrito</label>
                        <input class="form-control" id="distrito" name="distrito" type="text" maxlength="100" placeholder="Ej. San Borja" required>
                    </div>
                    <div class="form-group">
                        <label for="cantidad_estudiantes">Cantidad de estudiantes</label>
                        <input class="form-control" id="cantidad_estudiantes" name="cantidad_estudiantes" type="number" min="1" max="999" maxlength="3" step="1" oninput="this.value=this.value.replace(/[^0-9]/g, '').slice(0,3)" onfocus="this.select()" placeholder="Ej. 24" required>
                    </div>
                    <div class="form-group">
                        <label for="nivel">Nivel</label>
                        <select class="form-control" id="nivel" name="nivel" required>
                            <option value="" selected disabled>Elige el nivel</option>
                            <option value="Inicial">Inicial</option>
                            <option value="Primaria">Primaria</option>
                            <option value="Secundaria">Secundaria</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tipo_servicio">Servicio a elegir</label>
                        <select class="form-control" id="tipo_servicio" name="tipo_servicio" required>
                            <option value="" selected disabled>Elige un servicio</option>
                            <option value="Anuario">Anuario</option>
                            <option value="Cuadros">Cuadros</option>
                        </select>
                    </div>
                    <div class="form-group form-group--wide">
                        <span class="form-label">Servicios seleccionados</span>
                        <div class="cotizacion-servicios" id="cotizacion-servicios">
                            <div class="cotizacion-servicios__head">
                                <div>
                                    <strong>Modelos para tu cotización</strong>
                                    <span id="cotizacion-servicios-count">Ninguno todavía</span>
                                </div>
                                <a class="cotizacion-servicios__link" href="<?= base_url() . '?vista=servicios#servicios' ?>">Elegir del catálogo</a>
                            </div>
                            <ul class="cotizacion-servicios__lista" id="cotizacion-servicios-lista"></ul>
                            <p class="cotizacion-servicios__vacio" id="cotizacion-servicios-vacio">Aún no agregaste modelos. Explora el catálogo y pulsa “Añadir a cotización”.</p>
                            <div id="cotizacion-servicios-hidden"></div>
                        </div>
                    </div>
                    <div class="form-group form-group--wide">
                        <label for="telefono_contacto">Teléfono / WhatsApp</label>
                        <input class="form-control" id="telefono_contacto" name="telefono_contacto" type="tel" inputmode="numeric" pattern="[0-9]{9}" maxlength="9" oninput="this.value=this.value.replace(/[^0-9]/g, '').slice(0,9)" autocomplete="tel" placeholder="Ej. 987654321" required>
                    </div>
                    <div class="form-group form-group--wide">
                        <label for="observaciones">Observaciones o mensaje adicional <span>(opcional)</span></label>
                        <textarea class="form-control" id="observaciones" name="observaciones" rows="4" maxlength="1000" placeholder="Fechas que tienen en mente, dónde les gustaría la sesión, cualquier detalle que quieras contarnos"></textarea>
                    </div>
                </div>
                <input class="campo-oculto" name="website" type="text" tabindex="-1" autocomplete="off" aria-hidden="true">
                <?php if ($recaptchaSiteKey !== ''): ?>
                    <div class="g-recaptcha" data-sitekey="<?= esc($recaptchaSiteKey) ?>"></div>
                <?php elseif ($recaptchaMisconfigured): ?>
                    <p class="captcha-aviso" role="status">El formulario está temporalmente no disponible. Inténtalo más tarde.</p>
                <?php endif; ?>
                <button class="boton boton--rojo" type="submit" <?= $recaptchaMisconfigured ? 'disabled' : '' ?>>Enviar por WhatsApp <i class="fa-brands fa-whatsapp" aria-hidden="true"></i></button>
                <p id="solicitud-mensaje" role="status" aria-live="polite"></p>
            </form>
        </div>
        <aside class="editorial-aside">
            <img src="https://lh3.googleusercontent.com/aida/ALJJyrAIwhNQeti3cHV7kmTQwqMt88mIM_bF30hKzWWGImBKydjuXi-Dg3fcV_1qB15FJs2gzYpiOJd63iizlDvzkXhqw_k-tDPs8LF_ebW82AFQi9lUCHLvRrw-HASwCGfmCuyj6rgxB6lfeE5f5FB5uR5sm7iechbrmJCHzD-4IZ3QVwFDIgFHnzUM_B2Hjn_POu9Zq5ioc3-BmwHHE2eU_gpg1BS9CqOZ91HAWIkZQ57s2kC66Gnd-1o8I2zTtiOA" alt="Fotógrafo profesional en ceremonia escolar" loading="lazy">
            <div class="editorial-aside__body">
                <span class="banner-etiqueta">Atención directa</span>
                <h3>Atención directa para comités y colegios</h3>
                <p>Preparamos una propuesta a medida según la cantidad de alumnos, nivel y paquetes de cuadros o anuarios que necesiten.</p>
                <ul class="editorial-aside__lista">
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i> Paquetes a tu medida</li>
                    <li><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Respuesta directa por WhatsApp</li>
                </ul>
                <div class="editorial-aside__pie">
                    <i class="fa-solid fa-clock" aria-hidden="true"></i>
                    <span>Respuesta el mismo día en Lima y provincias</span>
                </div>
            </div>
        </aside>
    </div>
</section>

<div class="cotizacion-modal" id="cotizacion-modal" hidden aria-hidden="true">
    <div class="cotizacion-modal__backdrop" data-modal-close></div>
    <div class="cotizacion-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="cotizacion-modal-titulo">
        <span class="cotizacion-modal__icon"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
        <h3 id="cotizacion-modal-titulo">Falta elegir un servicio</h3>
        <p>Para cotizar debe elegir al menos 1 servicio.</p>
        <div class="cotizacion-modal__acciones">
            <button type="button" class="boton boton--rojo" id="cotizacion-modal-vamos">Vamos</button>
            <button type="button" class="boton boton--outline" id="cotizacion-modal-cancelar">Cancelar</button>
        </div>
    </div>
</div>

<?php if ($recaptchaSiteKey !== ''): ?>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
<script>
    (() => {
        const form = document.getElementById('solicitud-cotizacion');
        if (!form) {
            return;
        }

        const CLAVE = 'piero_cotizacion_servicios';
        const BASE = <?= json_encode(base_url(), JSON_UNESCAPED_SLASHES) ?>;
        const CATALOGOS = <?= json_encode($catalogosPorCategoria, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

        const message = document.getElementById('solicitud-mensaje');
        const submitButton = form.querySelector('[type="submit"]');
        const lista = document.getElementById('cotizacion-servicios-lista');
        const vacio = document.getElementById('cotizacion-servicios-vacio');
        const contador = document.getElementById('cotizacion-servicios-count');
        const ocultos = document.getElementById('cotizacion-servicios-hidden');
        const modal = document.getElementById('cotizacion-modal');
        const btnVamos = document.getElementById('cotizacion-modal-vamos');
        const btnCancelar = document.getElementById('cotizacion-modal-cancelar');
        const nivelSelect = document.getElementById('nivel');
        const tipoSelect = document.getElementById('tipo_servicio');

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
                // Sin almacenamiento disponible: la lista seguirá funcionando en esta vista.
            }
        };

        const idDe = (item) => String(item.id ?? item.servicio_id);

        const render = () => {
            const seleccion = leer();
            lista.replaceChildren();
            ocultos.replaceChildren();

            seleccion.forEach((item) => {
                const id = idDe(item);
                const fila = document.createElement('li');
                fila.className = 'cotizacion-servicios__item';

                const info = document.createElement('div');
                info.className = 'cotizacion-servicios__info';
                const nombre = document.createElement('strong');
                nombre.textContent = item.nombre || ('Servicio ' + id);
                const meta = document.createElement('span');
                meta.textContent = item.portafolio || item.categoria || 'Catálogo Piero';
                info.append(nombre, meta);

                const quitar = document.createElement('button');
                quitar.type = 'button';
                quitar.className = 'cotizacion-servicios__quitar';
                quitar.setAttribute('aria-label', 'Quitar ' + (item.nombre || 'servicio'));
                quitar.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
                quitar.addEventListener('click', () => {
                    guardar(leer().filter((otro) => idDe(otro) !== id));
                    render();
                });

                fila.append(info, quitar);
                lista.append(fila);

                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'servicios[]';
                input.value = id;
                ocultos.append(input);
            });

            vacio.hidden = seleccion.length > 0;
            contador.textContent = seleccion.length === 0
                ? 'Ninguno todavía'
                : (seleccion.length === 1 ? '1 modelo seleccionado' : seleccion.length + ' modelos seleccionados');
        };

        const abrirModal = () => {
            if (!modal) {
                return;
            }
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('cotizacion-modal-abierto');
            btnVamos?.focus();
        };

        const cerrarModal = () => {
            if (!modal) {
                return;
            }
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('cotizacion-modal-abierto');
        };

        const destinoCatalogo = () => {
            const tipo = tipoSelect?.value || '';
            const nivel = nivelSelect?.value || '';
            let categoria = '';

            if (tipo === 'Anuario') {
                categoria = 'anuarios';
            } else if (tipo === 'Cuadros') {
                categoria = nivel === 'Inicial' ? 'cuadros-inicial' : 'cuadros-primaria-secundaria';
            }

            return (categoria && CATALOGOS[categoria])
                ? CATALOGOS[categoria]
                : BASE + '?vista=servicios#servicios';
        };

        btnVamos?.addEventListener('click', () => {
            window.location.href = destinoCatalogo();
        });
        btnCancelar?.addEventListener('click', cerrarModal);
        modal?.querySelectorAll('[data-modal-close]').forEach((elemento) => {
            elemento.addEventListener('click', cerrarModal);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal && !modal.hidden) {
                cerrarModal();
            }
        });

        render();

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (leer().length === 0) {
                abrirModal();
                return;
            }

            message.textContent = '';
            const whatsapp = window.open('', '_blank');

            if (!whatsapp) {
                message.textContent = 'Permite las ventanas emergentes para abrir WhatsApp.';
                return;
            }

            submitButton.disabled = true;
            try {
                const formData = new FormData(form);
                if (window.grecaptcha) {
                    const captchaToken = window.grecaptcha.getResponse();
                    if (captchaToken) {
                        formData.set('g-recaptcha-response', captchaToken);
                    }
                }

                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'Accept': 'application/json' }
                });
                const result = await response.json();
                const csrfField = form.querySelector('input[type="hidden"]');
                if (csrfField && result.csrf_hash) {
                    csrfField.value = result.csrf_hash;
                }

                if (!response.ok) {
                    throw new Error(result.message || 'No se pudo registrar la solicitud.');
                }

                whatsapp.opener = null;
                whatsapp.location.href = result.whatsapp_url;
                message.textContent = 'Solicitud registrada. Completa el envío del mensaje en WhatsApp.';
                guardar([]);
                render();
                form.reset();
                if (csrfField && result.csrf_hash) {
                    csrfField.value = result.csrf_hash;
                }
                if (window.grecaptcha) {
                    window.grecaptcha.reset();
                }
                submitButton.disabled = false;
            } catch (error) {
                whatsapp.close();
                message.textContent = error.message || 'Ocurrió un error al enviar la solicitud.';
                if (window.grecaptcha) {
                    window.grecaptcha.reset();
                }
                submitButton.disabled = false;
            }
        });

        const params = new URLSearchParams(window.location.search);
        const nivel = params.get('nivel');
        const tipo = params.get('tipo');

        if (nivel && nivelSelect && Array.from(nivelSelect.options).some((item) => item.value === nivel)) {
            nivelSelect.value = nivel;
        }
        if (tipo && tipoSelect && Array.from(tipoSelect.options).some((item) => item.value === tipo)) {
            tipoSelect.value = tipo;
        }
    })();
</script>
<?php endif; ?>

<?= $this->endSection() ?>
