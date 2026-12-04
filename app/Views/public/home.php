<?= $this->extend('layouts/main') ?>

<?php
$vistaServicios = service('request')->getGet('vista') === 'servicios';

$tabsServicio = [
    'cuadros-inicial' => 'Cuadros Inicial',
    'cuadros-primaria-secundaria' => 'Cuadros Primaria y Secundaria',
    'anuarios' => 'Anuarios 2026',
];

$opcionActiva = service('request')->getGet('opcion');
if (! is_string($opcionActiva) || ! isset($tabsServicio[$opcionActiva])) {
    $opcionActiva = 'cuadros-inicial';
}

$detallesServicio = [
    'cuadros-inicial' => [
        'badge' => 'Inicial 2026',
        'marca' => 'Super Biomadera 3D',
        'modelo' => 'CAPY PRINCESS',
        'eyebrow' => 'Portafolio Cuadros Inicial',
        'titulo' => 'Cuadros Promoción Inicial 2026',
        'descripcion' => 'Modelos exclusivos en Super Biomadera 3D, Cuadro giratorio y Arte Glass con temáticas infantiles personalizadas para tu aula.',
        'items' => [
            'Piezas en relieve 3D con acabado ultra brillo',
            'Incluye foto con toga, foto familiar y foto grupal',
            'Temáticas: Capy Princess, Supercapy, Mariposa, Robots y más',
        ],
        'beneficios' => 'Beneficios Inicial',
        'imagen' => '',
    ],
    'cuadros-primaria-secundaria' => [
        'badge' => 'Cuadros Primaria y Secundaria',
        'marca' => '',
        'modelo' => '',
        'eyebrow' => '',
        'titulo' => '',
        'descripcion' => '',
        'items' => [],
        'beneficios' => 'Beneficios',
        'imagen' => '',
    ],
    'anuarios' => [
        'badge' => 'Anuarios 2026',
        'marca' => '',
        'modelo' => '',
        'eyebrow' => '',
        'titulo' => '',
        'descripcion' => '',
        'items' => [],
        'beneficios' => 'Beneficios',
        'imagen' => '',
    ],
];

$detalle = $detallesServicio[$opcionActiva];

$ofrecemos = [
    '02 locaciones (colegio y parque o playa). NO INCLUYE MOVILIDAD DEL PERSONAL EN SESIÓN EXTERIOR.',
    'Duración de sesión de fotos aprox. 02 horas (varía de acuerdo a la cantidad de alumnos).',
    'Toga para foto personalizada, NO PARA FOTO GRUPAL.',
];

$obsequios = [
    'CUADRO FOTOGRAMA PARA DOCENTE.',
    'REEL DEL VIDEO DETRÁS DE CÁMARA, SÓLO APLICA SI TU SESIÓN DE FOTOS ES ANTES DE OCTUBRE.',
    'DRIVE DE TODAS LAS FOTOS QUE SE TOMAN, RECLAMAR AL MOMENTO DE ENTREGA DE PRODUCTO FINAL.',
];

$condiciones = [
    'El CONTRATO ES CON UNA PERSONA ENCARGADA O COMITÉ DE AULA, la cancelación y entrega del producto se hará solo con la persona con la que se firma el contrato.',
    'La APROBACIÓN DEL DISEÑO FINAL QUEDA A RESPONSABILIDAD DEL CLIENTE, POR ESO SE PIDE REVISAR EL MATERIAL DIGITAL ENVIADO para evitar inconvenientes.',
    'Si ALGUIEN NO PUEDE ESTAR PRESENTE EN LA SESIÓN FOTOGRÁFICA SE DA LA ÚNICA OPCIÓN DE HACER LAS FOTOS EN ESTUDIO, PREVIA COORDINACIÓN TANTO DE PARTE DEL CONTRATANTE COMO DE NUESTRA EMPRESA.',
    'entrega de FOTOS DIGITALES NO IMPRESAS AL FINAL DEL TRABAJO, reclamar al momento de entrega del producto final, el enlace drive. Para obtener el drive impreso tendrás la obligación de acercarse a nuestras oficinas para poder obtener un contrato personal y poder subir su video.',
    'Si tiene contrato de filmación con nosotros, la entrega de éste es después de un mes de realizado el evento aproximadamente, previa coordinación del contratante con nuestra empresa.',
];

// PORTAFOLIO: pega aquí las URLs públicas de Google Drive cuando el dueño las entregue.
// Deja 'url' vacío para ocultar esa tarjeta. No se suben imágenes al servidor.
$trabajos = [
    ['titulo' => 'Promoción 2026',          'tipo' => 'Anuario',           'descripcion' => 'Anuario de promoción y sesión de fotos.',        'url' => ''],
    ['titulo' => 'Graduación de inicial',   'tipo' => 'Cuadro',            'descripcion' => 'Cuadro de graduación personalizado.',           'url' => ''],
    ['titulo' => 'Promoción de primaria',   'tipo' => 'Fotografía y video', 'descripcion' => 'Cobertura de actuación y promoción escolar.', 'url' => ''],
];
?>

<?= $this->section('titulo') ?><?= $vistaServicios ? 'Servicios' : 'Inicio' ?><?= $this->endSection() ?>

<?= $this->section('contenido') ?>

<?php if (! $vistaServicios): ?>
<section class="hero">
    <div class="contenedor hero__interior">
        <div class="hero__copy">
            <span class="hero-eyebrow">Fotografía y video escolar</span>
            <h1>Recuerdos que acompañan toda una vida</h1>
            <p>Capturamos cada etapa de tus estudiantes: promociones, actuaciones y momentos que se convierten en recuerdos para siempre.</p>
            <div class="hero-actions">
                <a class="boton" href="#cotizador">Solicitar cotización</a>
                <a class="boton boton--ghost" href="<?= base_url() . '?vista=servicios#servicios' ?>">Ver servicios</a>
            </div>
            <ul class="hero-stats">
                <li><strong>+10</strong><span>años creando recuerdos</span></li>
                <li><strong>100%</strong><span>atención personalizada</span></li>
                <li><strong>Lima</strong><span>y provincias</span></li>
            </ul>
        </div>
        <div class="hero__visual" aria-hidden="true">
            <div class="hero-card"><i class="fa-solid fa-camera-retro"></i><span>Sesión de promoción</span></div>
            <div class="hero-card hero-card--alt"><i class="fa-solid fa-images"></i><span>Álbumes y anuarios</span></div>
        </div>
    </div>
</section>

<section class="benefits" aria-label="Beneficios de Piero Producciones">
    <div class="contenedor benefits__grid">
        <article><i class="fa-solid fa-camera" aria-hidden="true"></i><div><strong>Cobertura completa</strong><span>Sesiones, actuaciones y promociones.</span></div></article>
        <article><i class="fa-solid fa-pen-ruler" aria-hidden="true"></i><div><strong>Diseño a medida</strong><span>Anuarios y cuadros personalizados.</span></div></article>
        <article><i class="fa-brands fa-whatsapp" aria-hidden="true"></i><div><strong>Respuesta directa</strong><span>Te atendemos por WhatsApp.</span></div></article>
    </div>
</section>

<section class="seccion seccion--suave" id="nosotros">
    <div class="contenedor">
        <span class="seccion-etiqueta">¿Quiénes Somos?</span>
        <h2>Productores de historias que se quedan</h2>
        <p class="nosotros-texto">En Piero Producciones, no somos solo fotógrafos y videógrafos; somos productores de historias. Cada clic de nuestra cámara, o cada vez que grabamos una escena especial para nuestros videos, es una pieza cuidadosamente elaborada de tus memorias personales.</p>
        <p class="nosotros-texto">Con años de experiencia en la captura de momentos significativos, ampliamos nuestros servicios y te ofrecemos cuadros y anuarios para graduaciones y promoción de inicial, primaria y secundaria, con la finalidad de que puedas admirar esos recuerdos inolvidables de cada etapa alcanzada.</p>
        <ul class="nosotros-puntos">
            <li><i class="fa-solid fa-camera-retro" aria-hidden="true"></i> Fotografía y video escolar</li>
            <li><i class="fa-solid fa-images" aria-hidden="true"></i> Cuadros y anuarios personalizados</li>
            <li><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Inicial, primaria y secundaria</li>
        </ul>
    </div>
</section>

<section class="seccion" id="porque">
    <div class="contenedor">
        <h2>¿Por qué elegirnos?</h2>
        <p class="seccion-intro">Porque entendemos que tu historia y cada etapa de tu vida, merece ser contada de la manera más hermosa. Confía en nosotros para hacer de tus momentos especiales recuerdos que perdurarán toda la vida.</p>
        <div class="tarjetas">
            <article class="tarjeta">
                <i class="fa-solid fa-handshake-angle" aria-hidden="true"></i>
                <h3>Confianza cercana</h3>
                <p>Acompañamos a las familias durante todo el proceso, con trato humano y respuesta directa.</p>
            </article>
            <article class="tarjeta">
                <i class="fa-solid fa-heart" aria-hidden="true"></i>
                <h3>Momentos especiales</h3>
                <p>Sabemos que cada promoción es única; cuidamos los detalles que hacen la diferencia.</p>
            </article>
            <article class="tarjeta">
                <i class="fa-solid fa-award" aria-hidden="true"></i>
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
        <h2>Nuestros servicios</h2>
        <p class="servicios-intro">Explora nuestros modelos de cuadros y anuarios 2026 por nivel educativo, elige tu favorito y solicita una cotización personalizada para tu promoción.</p>

        <nav class="servicios-tabs" aria-label="Tipos de servicio">
            <?php foreach ($tabsServicio as $clave => $titulo): ?>
                <a class="servicios-tab<?= $opcionActiva === $clave ? ' is-active' : '' ?>"
                   href="<?= base_url() . '?vista=servicios&opcion=' . $clave . '#servicios' ?>"
                   <?= $opcionActiva === $clave ? 'aria-current="page"' : '' ?>><?= esc($titulo) ?></a>
            <?php endforeach; ?>
        </nav>

        <article class="servicio-principal">
            <div class="servicio-principal__visual">
                <span class="servicio-visual__badge"><?= esc($detalle['badge']) ?></span>
                <?php if ($detalle['imagen'] !== ''): ?>
                    <img class="servicio-visual__img" src="<?= esc($detalle['imagen'], 'url') ?>" alt="<?= esc($detalle['titulo'] ?: $tabsServicio[$opcionActiva]) ?>" loading="lazy">
                <?php else: ?>
                    <i class="fa-solid fa-camera-retro servicio-visual__icono" aria-hidden="true"></i>
                    <?php if ($detalle['marca'] !== ''): ?><span class="servicio-visual__marca"><?= esc($detalle['marca']) ?></span><?php endif; ?>
                    <?php if ($detalle['modelo'] !== ''): ?><strong class="servicio-visual__modelo"><?= esc($detalle['modelo']) ?></strong><?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="servicio-principal__info">
                <?php if ($detalle['eyebrow'] !== ''): ?><span class="servicio-principal__eyebrow"><?= esc($detalle['eyebrow']) ?></span><?php endif; ?>
                <h3><?= esc($detalle['titulo'] ?: $tabsServicio[$opcionActiva]) ?></h3>
                <?php if ($detalle['descripcion'] !== ''): ?><p><?= esc($detalle['descripcion']) ?></p><?php endif; ?>
                <?php if ($detalle['items'] !== []): ?>
                    <ul class="servicio-principal__lista">
                        <?php foreach ($detalle['items'] as $item): ?><li><?= esc($item) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <div class="servicio-principal__pie">
                    <span>Cotización personalizada por aula</span>
                    <a class="boton" href="<?= base_url() . '#cotizador' ?>">Solicitar cotización <span aria-hidden="true">&rarr;</span></a>
                </div>
            </div>
        </article>

        <div class="servicios-paneles">
            <article class="panel-claro">
                <span class="panel-etiqueta"><?= esc($tabsServicio[$opcionActiva]) ?></span>
                <h3><i class="fa-regular fa-image" aria-hidden="true"></i> Te ofrecemos</h3>
                <ul>
                    <?php foreach ($ofrecemos as $item): ?><li><?= esc($item) ?></li><?php endforeach; ?>
                </ul>
            </article>
            <article class="panel-oscuro">
                <span class="panel-etiqueta"><?= esc($detalle['beneficios']) ?></span>
                <h3><i class="fa-solid fa-gift" aria-hidden="true"></i> Obsequios:</h3>
                <ul>
                    <?php foreach ($obsequios as $item): ?>
                        <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span><?= esc($item) ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <div class="panel-oscuro__pie">
                    <span>¿Listo para reservar fecha?</span>
                    <a class="boton" href="<?= base_url() . '#cotizador' ?>">Cotizar ahora</a>
                </div>
            </article>
        </div>

        <article class="condiciones">
            <h3><span aria-hidden="true"></span>Condiciones</h3>
            <ol>
                <?php foreach ($condiciones as $i => $texto): ?>
                    <li><span class="condicion-num"><?= sprintf('%02d', $i + 1) ?></span><p><?= esc($texto) ?></p></li>
                <?php endforeach; ?>
            </ol>
        </article>
    </div>
</section>
<?php endif; ?>

<?php if (! $vistaServicios): ?>
<section class="seccion seccion--suave" id="portafolio">
    <div class="contenedor">
        <h2>Trabajos y portafolio</h2>
        <p class="seccion-intro">Una selección de nuestros trabajos. Abre cada enlace de Google Drive para ver el material completo.</p>
        <?php $trabajosVisibles = array_filter($trabajos, static fn ($t) => trim((string) ($t['url'] ?? '')) !== ''); ?>
        <?php if ($trabajosVisibles === []): ?>
            <p class="portafolio-vacio">Estamos preparando esta galería. Muy pronto podrás ver nuestros trabajos aquí.</p>
        <?php else: ?>
            <div class="tarjetas">
                <?php foreach ($trabajosVisibles as $trabajo): ?>
                    <article class="tarjeta trabajo-card">
                        <span class="trabajo-tipo"><?= esc($trabajo['tipo']) ?></span>
                        <h3><?= esc($trabajo['titulo']) ?></h3>
                        <p><?= esc($trabajo['descripcion']) ?></p>
                        <a class="boton trabajo-enlace" href="<?= esc($trabajo['url'], 'url') ?>" target="_blank" rel="noopener noreferrer">Ver en Google Drive</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="seccion" id="cotizador">
    <div class="contenedor">
        <div class="cotizador-encabezado">
            <span class="seccion-etiqueta">Empecemos a crear recuerdos</span>
            <h2>Solicita una cotización</h2>
            <p>Cuéntanos sobre tu promoción. Nuestro equipo te atenderá por WhatsApp.</p>
        </div>
        <div class="cotizador-layout">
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
                        <label for="provincia">Provincia</label>
                        <input class="form-control" id="provincia" name="provincia" type="text" maxlength="100" placeholder="Ej. Lima" required>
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
                    <?php if ($servicios !== []): ?>
                        <div class="form-group form-group--wide">
                            <label for="servicios">Servicios a incluir</label>
                            <select class="form-control" id="servicios" name="servicios[]" multiple size="<?= max(2, min(4, count($servicios))) ?>" required>
                                <?php foreach ($servicios as $servicio): ?>
                                    <option value="<?= (int) $servicio['id'] ?>"><?= esc($servicio['nombre_item']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="telefono_contacto">Teléfono / WhatsApp</label>
                        <input class="form-control" id="telefono_contacto" name="telefono_contacto" type="tel" inputmode="numeric" pattern="[0-9]{9}" maxlength="9" oninput="this.value=this.value.replace(/[^0-9]/g, '').slice(0,9)" autocomplete="tel" required>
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
                <button class="boton" type="submit" <?= $recaptchaMisconfigured ? 'disabled' : '' ?>>Enviar por WhatsApp</button>
                <p id="solicitud-mensaje" role="status" aria-live="polite"></p>
            </form>
            <aside class="cotizador-banner">
                <span class="banner-icono" aria-hidden="true"><i class="fa-solid fa-camera-retro"></i></span>
                <p class="banner-etiqueta">Piero Producciones</p>
                <h3>Momentos únicos y recuerdos para siempre.</h3>
                <p>Fotografía y video escolar hechos con dedicación para acompañar cada etapa de su promoción.</p>
                <ul>
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i> Atención personalizada</li>
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i> Paquetes a tu medida</li>
                    <li><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Respuesta directa por WhatsApp</li>
                </ul>
            </aside>
        </div>
    </div>
</section>

<?php if ($recaptchaSiteKey !== ''): ?>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
<script>
    document.getElementById('solicitud-cotizacion').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const message = document.getElementById('solicitud-mensaje');
        const submitButton = form.querySelector('[type="submit"]');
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
                if (captchaToken) formData.set('g-recaptcha-response', captchaToken);
            }

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();
            const csrfField = form.querySelector('input[type="hidden"]');
            if (csrfField && result.csrf_hash) csrfField.value = result.csrf_hash;

            if (!response.ok) {
                throw new Error(result.message || 'No se pudo registrar la solicitud.');
            }

            whatsapp.opener = null;
            whatsapp.location.href = result.whatsapp_url;
            message.textContent = 'Solicitud registrada. Completa el envío del mensaje en WhatsApp.';
            form.reset();
            if (csrfField && result.csrf_hash) csrfField.value = result.csrf_hash;
            if (window.grecaptcha) window.grecaptcha.reset();
            submitButton.disabled = false;
        } catch (error) {
            whatsapp.close();
            message.textContent = error.message || 'Ocurrió un error al enviar la solicitud.';
            if (window.grecaptcha) window.grecaptcha.reset();
            submitButton.disabled = false;
        }
    });
</script>

<?php endif; ?>

<?= $this->endSection() ?>
