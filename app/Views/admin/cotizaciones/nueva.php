<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?><?= $duplicada !== null ? 'Duplicar cotización #' . esc($duplicada['id']) : 'Nueva cotización' ?><?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php
$error = session()->getFlashdata('error');
$urlCerrar = $duplicada !== null
    ? base_url('admin/cotizaciones/' . $duplicada['id'] . '/ver')
    : base_url('admin/cotizaciones');

$serviciosAnteriores = old(
    'servicios',
    $duplicada !== null
        ? array_map(static fn ($indice): string => 'origen-' . $indice, array_keys($duplicada['servicios']))
        : []
);
$serviciosAnteriores = is_array($serviciosAnteriores) ? array_map('strval', $serviciosAnteriores) : [];

$portafolios = is_array($portafolios ?? null) ? $portafolios : [];
$serviciosOrigen = $duplicada !== null ? ($duplicada['servicios'] ?? []) : [];
$haySeleccionables = $serviciosOrigen !== [];
foreach ($portafolios as $portafolio) {
    foreach ($portafolio['servicios'] as $servicio) {
        if ((float) $servicio['precio_interno'] > 0) {
            $haySeleccionables = true;
            break 2;
        }
    }
}
$idsOriginales = [];
foreach ($serviciosOrigen as $servicioOrigen) {
    if (isset($servicioOrigen['servicio_id'])) {
        $idsOriginales[(string) $servicioOrigen['servicio_id']] = true;
    }
}
?>
<div class="modal show quote-modal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="quote-modal-title" style="display:block">
    <div class="modal-dialog modal-dialog-centered quote-modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="quote-modal-title"><?= $duplicada !== null ? 'Duplicar cotización #' . esc($duplicada['id']) : 'Crear cotización' ?></h1>
                <a class="btn-close" href="<?= $urlCerrar ?>" aria-label="Cerrar"></a>
            </div>
<form class="quote-form quote-create-form form-compact" action="<?= base_url('admin/cotizaciones/crear') ?>" method="post">
    <?= csrf_field() ?>
    <?php if ($duplicada !== null): ?><input type="hidden" name="duplicar_de" value="<?= esc($duplicada['id']) ?>"><?php endif; ?>
    <div class="modal-body">
        <?php if ($error): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>
        <?php if ($duplicada !== null): ?><div class="alert success">Se creará una nueva versión vinculada a la cotización original. Los servicios existentes conservarán sus precios copiados y podrás agregar servicios del catálogo.</div><?php endif; ?>

        <h2>Datos de la cotización</h2>
        <div class="form-grid quote-data-grid">
            <label class="form-field">Nombre de la institución
                <input name="nombre_colegio" maxlength="150" value="<?= esc(old('nombre_colegio', $duplicada['nombre_colegio'] ?? '')) ?>" required>
            </label>
            <label class="form-field">Grado y sección
                <input name="nombre_seccion" maxlength="120" placeholder="Ej. 5° A" value="<?= esc(old('nombre_seccion', $duplicada['nombre_seccion'] ?? '')) ?>">
            </label>
            <label class="form-field">Persona encargada
                <input name="persona_encargada" maxlength="150" value="<?= esc(old('persona_encargada', $duplicada['persona_encargada'] ?? '')) ?>" required>
            </label>
            <label class="form-field">Número de celular
                <input name="telefono_contacto" type="tel" inputmode="numeric" pattern="[0-9]{9}" maxlength="9" oninput="this.value=this.value.replace(/[^0-9]/g, '').slice(0,9)" value="<?= esc(old('telefono_contacto', $duplicada['telefono_contacto'] ?? '')) ?>" required>
            </label>
            <label class="form-field">Nombre de la promoción (opcional)
                <input name="nombre_promocion" maxlength="120" placeholder="Ej. Promoción 2026" value="<?= esc(old('nombre_promocion', $duplicada['nombre_promocion'] ?? '')) ?>">
            </label>
            <label class="form-field">Cantidad de alumnos
                <input id="cantidad-estudiantes" name="cantidad_estudiantes" type="number" min="1" max="999" maxlength="3" step="1" oninput="this.value=this.value.replace(/[^0-9]/g, '').slice(0,3)" onfocus="this.select()" value="<?= esc(old('cantidad_estudiantes', $duplicada['cantidad_estudiantes'] ?? 1)) ?>" required>
            </label>
        </div>

        <h2>Selección de servicios por portafolio</h2>
        <?php if (! $haySeleccionables): ?>
            <p>No hay servicios activos con precio configurado. Configura el catálogo antes de crear cotizaciones.</p>
        <?php endif; ?>

        <?php if ($serviciosOrigen !== []): ?>
            <section class="quote-origin-services">
                <div class="panel-section-heading">
                    <div>
                        <h3>Servicios de la versión original</h3>
                        <p>Conservan el precio copiado de la cotización que estás duplicando.</p>
                    </div>
                </div>
                <div class="service-selection">
                    <?php foreach ($serviciosOrigen as $indice => $servicio): ?>
                        <?php
                        $clave = 'origen-' . $indice;
                        $precioCopiado = (float) ($servicio['precio_unitario'] ?? 0);
                        ?>
                        <div class="service-selection-row">
                            <label><input class="service-checkbox" type="checkbox" name="servicios[]" value="<?= esc($clave) ?>" data-price="<?= esc((string) $precioCopiado) ?>" <?= in_array($clave, $serviciosAnteriores, true) ? 'checked' : '' ?>> <?= esc($servicio['nombre'] ?? '') ?></label>
                            <span>Precio congelado copiado: S/ <?= number_format($precioCopiado, 2) ?> por alumno</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($portafolios !== []): ?>
            <div class="portfolio-picker" role="tablist" aria-label="Portafolios disponibles">
                <?php foreach ($portafolios as $indice => $portafolio): ?>
                    <?php $imagenPortafolio = imagen_portafolio($portafolio); ?>
                    <button class="portfolio-tab<?= $indice === 0 ? ' is-active' : '' ?>" type="button" role="tab" id="portafolio-tab-<?= (int) $portafolio['id'] ?>" aria-selected="<?= $indice === 0 ? 'true' : 'false' ?>" aria-controls="portafolio-panel-<?= (int) $portafolio['id'] ?>" data-portafolio-tab="<?= (int) $portafolio['id'] ?>">
                        <?php if ($imagenPortafolio !== ''): ?>
                            <img src="<?= esc(imagen_url($imagenPortafolio)) ?>" alt="" loading="lazy">
                        <?php endif; ?>
                        <span>
                            <strong><?= esc($portafolio['titulo']) ?></strong>
                            <small><?= count($portafolio['servicios']) ?> modelo<?= count($portafolio['servicios']) === 1 ? '' : 's' ?></small>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="portfolio-panels">
                <?php foreach ($portafolios as $indice => $portafolio): ?>
                    <section class="portfolio-panel" id="portafolio-panel-<?= (int) $portafolio['id'] ?>" role="tabpanel" aria-labelledby="portafolio-tab-<?= (int) $portafolio['id'] ?>" data-portafolio-panel="<?= (int) $portafolio['id'] ?>" <?= $indice === 0 ? '' : 'hidden' ?>>
                        <?php if ($portafolio['servicios'] === []): ?>
                            <p class="empty-state">Este portafolio aún no tiene modelos disponibles.</p>
                        <?php else: ?>
                            <div class="catalog-service-grid">
                                <?php foreach ($portafolio['servicios'] as $servicio): ?>
                                    <?php
                                    $idServicio = (string) $servicio['id'];
                                    $precioInterno = (float) $servicio['precio_interno'];
                                    $seleccionable = $precioInterno > 0 && ! isset($idsOriginales[$idServicio]);
                                    $marcado = $seleccionable && in_array($idServicio, $serviciosAnteriores, true);
                                    $imagenServicio = imagen_servicio($servicio);
                                    ?>
                                    <article class="catalog-service-card<?= $seleccionable ? '' : ' is-disabled' ?><?= $marcado ? ' is-selected' : '' ?>" data-service-card>
                                        <label class="catalog-service-check" title="Seleccionar <?= esc($servicio['nombre_item'], 'attr') ?>">
                                            <input class="service-checkbox" type="checkbox" name="servicios[]" value="<?= esc($idServicio) ?>" <?= $marcado ? 'checked' : '' ?> <?= $seleccionable ? '' : 'disabled' ?>>
                                        </label>
                                        <?php if ($imagenServicio !== ''): ?>
                                            <img class="catalog-service-thumb" src="<?= esc(imagen_url($imagenServicio)) ?>" alt="<?= esc($servicio['nombre_item'], 'attr') ?>" loading="lazy">
                                        <?php else: ?>
                                            <span class="catalog-service-thumb catalog-service-thumb--vacio" aria-hidden="true"></span>
                                        <?php endif; ?>
                                        <div class="catalog-service-body">
                                            <strong><?= esc($servicio['nombre_item']) ?></strong>
                                            <p><?= esc($servicio['descripcion'] ?: 'Sin descripción registrada.') ?></p>
                                            <div class="catalog-service-meta">
                                                <span class="catalog-service-price">
                                                    <?php if ($precioInterno > 0): ?>
                                                        S/ <?= number_format($precioInterno, 2) ?> <small>por alumno</small>
                                                    <?php else: ?>
                                                        <small>Precio no configurado</small>
                                                    <?php endif; ?>
                                                </span>
                                                <?php if ($seleccionable): ?>
                                                    <label class="catalog-price-input">Precio de cotización (S/)
                                                        <input class="service-price" name="precios[<?= esc($idServicio) ?>]" type="number" min="<?= $precioInterno >= 1 ? '1' : '0' ?>" max="<?= esc($servicio['precio_interno']) ?>" step="1" onfocus="this.select()" value="<?= esc(old('precios.' . $idServicio, $precioInterno)) ?>">
                                                    </label>
                                                <?php elseif (isset($idsOriginales[$idServicio])): ?>
                                                    <small class="catalog-service-note">Ya incluido en la versión original.</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php elseif ($serviciosOrigen === []): ?>
            <p class="empty-state">Aún no hay portafolios activos. Crea un portafolio y agrega modelos para cotizar.</p>
        <?php endif; ?>

        <div class="quote-estimate" aria-live="polite">
            <span>Servicios seleccionados: <strong id="servicios-seleccionados">0</strong></span>
            <span>Total estimado: S/ <strong id="total-estimado">0.00</strong></span>
        </div>
    </div>
    <div class="modal-footer">
        <a class="button secondary" href="<?= $urlCerrar ?>">Cancelar</a>
        <button class="button primary" type="submit" <?= ! $haySeleccionables ? 'disabled' : '' ?>><?= $duplicada !== null ? 'Crear nueva versión' : 'Crear cotización' ?></button>
    </div>
</form>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
<script>
(() => {
    const form = document.querySelector('.quote-form');
    const cantidadInput = document.getElementById('cantidad-estudiantes');
    const totalOutput = document.getElementById('total-estimado');
    const seleccionadosOutput = document.getElementById('servicios-seleccionados');

    if (!form || !cantidadInput || !totalOutput) {
        return;
    }

    const precioDe = (checkbox) => {
        if (checkbox.dataset.price !== undefined) {
            return Number(checkbox.dataset.price) || 0;
        }
        const tarjeta = checkbox.closest('.catalog-service-card') || checkbox.closest('.service-selection-row');
        const precioInput = tarjeta ? tarjeta.querySelector('.service-price') : null;
        return Number(precioInput ? precioInput.value : 0) || 0;
    };

    const actualizarTotal = () => {
        const cantidad = Math.max(0, Number(cantidadInput.value) || 0);
        const seleccionados = Array.from(form.querySelectorAll('.service-checkbox:checked'));
        const precioTotal = seleccionados.reduce((total, checkbox) => total + Math.max(0, precioDe(checkbox)), 0);

        totalOutput.textContent = (Math.round(precioTotal * cantidad * 100) / 100).toFixed(2);
        if (seleccionadosOutput) {
            seleccionadosOutput.textContent = String(seleccionados.length);
        }
        form.querySelectorAll('[data-service-card]').forEach((tarjeta) => {
            const checkbox = tarjeta.querySelector('.service-checkbox');
            tarjeta.classList.toggle('is-selected', Boolean(checkbox && checkbox.checked));
        });
    };

    form.addEventListener('input', actualizarTotal);
    form.addEventListener('change', actualizarTotal);
    actualizarTotal();

    const tabs = Array.from(form.querySelectorAll('[data-portafolio-tab]'));
    const paneles = Array.from(form.querySelectorAll('[data-portafolio-panel]'));
    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const id = tab.dataset.portafolioTab;
            tabs.forEach((otro) => {
                const activo = otro === tab;
                otro.classList.toggle('is-active', activo);
                otro.setAttribute('aria-selected', activo ? 'true' : 'false');
            });
            paneles.forEach((panel) => {
                panel.hidden = panel.dataset.portafolioPanel !== id;
            });
        });
    });

    form.querySelectorAll('[data-service-card]').forEach((tarjeta) => {
        tarjeta.addEventListener('click', (event) => {
            if (event.target.closest('input, label, button, a')) {
                return;
            }
            const checkbox = tarjeta.querySelector('.service-checkbox');
            if (checkbox && !checkbox.disabled) {
                checkbox.checked = !checkbox.checked;
                checkbox.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });

    form.addEventListener('submit', (event) => {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = 'true';
        form.classList.add('form-submitting');
        form.setAttribute('aria-busy', 'true');
        form.querySelectorAll('input[type="checkbox"][name]').forEach((checkbox) => {
            if (checkbox.checked) {
                const selectedService = document.createElement('input');
                selectedService.type = 'hidden';
                selectedService.name = checkbox.name;
                selectedService.value = checkbox.value;
                form.append(selectedService);
            }
            checkbox.disabled = true;
        });
        form.querySelectorAll('input:not([type="checkbox"]):not([type="hidden"])').forEach((input) => { input.readOnly = true; });
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = true;
            button.textContent = 'Guardando…';
        });
    });
})();
</script>
<?= $this->endSection() ?>
