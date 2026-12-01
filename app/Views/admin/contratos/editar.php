<?= $this->extend('layouts/admin') ?>
<?php $codigoContrato = (string) ($contrato['codigo'] ?: ($contrato['numero_contrato'] ?: '#' . $contrato['id'])); ?>
<?= $this->section('titulo') ?>Contrato <?= esc($codigoContrato) ?><?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php $puedeCrearAjustes = \App\Libraries\AdminAccess::can('contratos.editar'); ?>
<?php $puedeEditarEtapas = \App\Libraries\AdminAccess::can('contratos.editar'); ?>
<div class="page-heading contract-heading">
    <div>
        <a class="back-link" href="<?= base_url('admin/contratos') ?>">&larr; Volver a contratos</a>
        <h1>Contrato <?= esc($codigoContrato) ?></h1>
        <p>Estado: <?= esc($contrato['estado_contrato'] ?? 'Activo') ?> · Documento original inmutable</p>
    </div>
    <a class="button primary" href="<?= base_url('admin/contratos/' . $contrato['id'] . '/pdf') ?>">Descargar contrato PDF</a>
</div>

<?php if ($mensaje = session()->getFlashdata('mensaje')): ?><div class="alert success"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error = session()->getFlashdata('error')): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>

<?php if (\App\Libraries\AdminAccess::isAdmin() && $costoInternoEstimado !== null): ?>
    <section class="panel internal-cost-summary">
        <h2>Costo interno estimado del contrato</h2>
        <p>S/ <?= number_format((float) $costoInternoEstimado, 2) ?> para los servicios vinculados al catálogo y la cantidad inicial de alumnos.</p>
        <small>Dato exclusivo de administración; no forma parte del precio ni altera el documento firmado.</small>
    </section>
<?php endif; ?>

<section class="panel contract-panel">
    <h2>Documento original</h2>
    <dl class="quote-details contract-details">
        <div><dt>Institución</dt><dd><?= esc($contrato['nombre_colegio'] ?? 'Sin especificar') ?></dd></div>
        <div><dt>Promoción / sección</dt><dd><?= esc($contrato['nombre_seccion'] ?? 'Sin especificar') ?></dd></div>
        <div><dt>Persona encargada</dt><dd><?= esc($contrato['persona_encargada'] ?? 'Sin especificar') ?></dd></div>
        <div><dt>Teléfono / WhatsApp</dt><dd><?= esc($contrato['telefono_contacto'] ?? 'Sin especificar') ?></dd></div>
        <div><dt>Nivel / aula</dt><dd><?= esc(trim(($contrato['nivel'] ?? '') . ' ' . ($contrato['aula'] ?? '')) ?: 'Sin especificar') ?></dd></div>
        <div><dt>Código</dt><dd><?= esc($codigoContrato) ?></dd></div>
        <div><dt>Alumnos iniciales</dt><dd><?= esc($contrato['cant_alumnos_inicial'] ?? 0) ?></dd></div>
        <div><dt>Monto original</dt><dd>S/ <?= number_format((float) ($contrato['monto_total'] ?? 0), 2) ?></dd></div>
        <div><dt>Monto vigente</dt><dd><strong>S/ <?= number_format((float) ($montoVigente ?? $contrato['monto_total'] ?? 0), 2) ?></strong></dd></div>
        <div>
            <dt>Saldo vigente</dt>
            <dd>
                <?php if (($saldoVigente ?? 0) < 0): ?>
                    <strong>S/ <?= number_format(abs((float) $saldoVigente), 2) ?> a favor</strong>
                <?php else: ?>
                    <strong>S/ <?= number_format((float) ($saldoVigente ?? 0), 2) ?></strong>
                <?php endif; ?>
            </dd>
        </div>
    </dl>
    <?php if (! empty($contrato['observaciones'])): ?><p><strong>Observaciones:</strong> <?= nl2br(esc($contrato['observaciones'])) ?></p><?php endif; ?>
    <h3>Servicios originales</h3>
    <?php if ($contrato['servicios'] === []): ?><p>Sin servicios registrados.</p><?php endif; ?>
    <?php foreach ($contrato['servicios'] as $servicio): ?>
        <p><?= esc($servicio['nombre'] ?? '') ?> · S/ <?= number_format((float) ($servicio['precio_unitario'] ?? 0), 2) ?> por alumno</p>
    <?php endforeach; ?>
    <h3>Agenda original</h3>
    <?php if ($contrato['agenda'] === []): ?><p>Sin agenda registrada.</p><?php endif; ?>
    <?php foreach ($contrato['agenda'] as $sesion): ?><p><?= esc($sesion['fecha'] ?? '') ?> · <?= esc($sesion['detalle'] ?? '') ?></p><?php endforeach; ?>
    <h3>Cuadros originales</h3>
    <?php if ($contrato['cuadros'] === []): ?><p>Sin cuadros registrados.</p><?php endif; ?>
    <?php foreach ($contrato['cuadros'] as $cuadro): ?><p><?= esc($cuadro['detalle'] ?? '') ?> · Cantidad: <?= esc($cuadro['cantidad'] ?? 0) ?></p><?php endforeach; ?>
</section>

<?php
$etapasCompletadas = count(array_filter($etapas, static fn ($etapa) => $etapa['estado'] === 'completada'));
$totalEtapas = count($etapas);
?>
<section class="panel contract-panel">
    <h2>Avance operativo</h2>
    <p class="stage-summary"><?= $etapasCompletadas ?>/<?= $totalEtapas ?> etapas completadas<?= $totalEtapas > 0 && $etapasCompletadas === $totalEtapas ? ' · Fin operativo' : '' ?></p>
    <div class="stage-list">
        <?php foreach ($etapas as $etapa): ?>
            <?php
            $codigoEtapa = (string) $etapa['etapa_codigo'];
            $estadoEtapa = (string) $etapa['estado'];
            $esEntrega = $codigoEtapa === 'entrega';
            ?>
            <article class="stage-row">
                <div class="stage-info">
                    <strong><?= esc($etapa['nombre']) ?></strong>
                    <span class="status stage-status-<?= esc($estadoEtapa) ?>"><?= esc($estadoEtapa === 'completada' ? 'Completada' : ($estadoEtapa === 'en_proceso' ? 'En proceso' : 'Pendiente')) ?></span>
                    <?php if (! empty($etapa['completado_en'])): ?><small><?= esc(date('d/m/Y H:i', strtotime($etapa['completado_en']))) ?></small><?php endif; ?>
                </div>
                <?php if ($puedeEditarEtapas): ?>
                    <?php if ($estadoEtapa === 'completada'): ?>
                        <?php if ($esEntrega && (! empty($etapa['evidencia_url']) || ! empty($etapa['notas']))): ?>
                            <div class="stage-delivery">
                                <?php if (! empty($etapa['evidencia_url'])): ?><a href="<?= esc($etapa['evidencia_url']) ?>" target="_blank" rel="noopener">Drive</a><?php endif; ?>
                                <?php if (! empty($etapa['notas'])): ?><span><?= esc($etapa['notas']) ?></span><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <form class="stage-actions" action="<?= base_url('admin/contratos/' . $contrato['id'] . '/etapas') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="etapa" value="<?= esc($codigoEtapa) ?>">
                            <button class="button secondary compact" type="submit" name="accion" value="reabrir">Reabrir</button>
                        </form>
                    <?php else: ?>
                        <form class="stage-actions" action="<?= base_url('admin/contratos/' . $contrato['id'] . '/etapas') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="etapa" value="<?= esc($codigoEtapa) ?>">
                            <?php if ($esEntrega): ?>
                                <input name="evidencia_url" type="url" maxlength="500" placeholder="Enlace de Drive" value="<?= esc($etapa['evidencia_url'] ?? '') ?>">
                                <input name="notas" maxlength="1000" placeholder="Referencia USB / observación" value="<?= esc($etapa['notas'] ?? '') ?>">
                            <?php endif; ?>
                            <?php if ($estadoEtapa === 'pendiente'): ?>
                                <button class="button secondary compact" type="submit" name="accion" value="iniciar">Iniciar</button>
                            <?php endif; ?>
                            <button class="button primary compact" type="submit" name="accion" value="completar"><?= $esEntrega ? 'Completar entrega' : 'Completar' ?></button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="panel contract-panel">
    <h2>Adendas / ajustes de contrato</h2>
    <p>Las modificaciones posteriores se registran aquí sin sobrescribir los datos del documento original.</p>
    <?php if ($ajustes === []): ?>
        <p>No se han registrado adendas.</p>
    <?php else: ?>
        <?php
        $etiquetasTipo = [
            'alumnos'          => 'Alumnos',
            'servicio'         => 'Servicio',
            'recargo'          => 'Recargo',
            'alumno_excepcion' => 'Excepción por alumno',
        ];
        ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Código</th><th>Fecha</th><th>Tipo</th><th>Motivo</th><th>Detalle</th><th>Impacto financiero</th></tr></thead>
                <tbody>
                    <?php foreach ($ajustes as $ajuste): ?>
                        <?php $detalle = json_decode((string) $ajuste['detalle_json'], true); ?>
                        <tr>
                            <td><strong><?= esc($ajuste['codigo'] ?: 'ADE-' . $ajuste['id']) ?></strong></td>
                            <td><?= esc($ajuste['creado_en'] ? date('d/m/Y H:i', strtotime($ajuste['creado_en'])) : 'Sin fecha') ?></td>
                            <td><?= esc($etiquetasTipo[$ajuste['tipo']] ?? ucfirst((string) $ajuste['tipo'])) ?></td>
                            <td><?= esc($ajuste['motivo']) ?></td>
                            <td>
                                <?php if (is_array($detalle) && $ajuste['tipo'] === 'alumno_excepcion'): ?>
                                    Alumno: <?= esc($detalle['alumno'] ?? '') ?>
                                <?php elseif (is_array($detalle) && $ajuste['tipo'] === 'alumnos'): ?>
                                    Variación: <?= esc($detalle['cantidad_alumnos_delta'] ?? 0) ?> alumnos
                                <?php elseif (is_array($detalle) && $ajuste['tipo'] === 'servicio'): ?>
                                    <?= esc(ucfirst($detalle['accion'] ?? '')) ?> <?= esc($detalle['servicio'] ?? '') ?> · <?= esc($detalle['cantidad'] ?? 0) ?> × S/ <?= number_format((float) ($detalle['precio_unitario'] ?? 0), 2) ?>
                                <?php elseif (is_array($detalle)): ?>
                                    <?= esc($detalle['concepto'] ?? '') ?>
                                <?php endif; ?>
                            </td>
                            <td>S/ <?= number_format((float) $ajuste['impacto_financiero'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($puedeCrearAjustes): ?>
        <?php
        $tipoOld = old('tipo');
        $tipoSeleccionado = is_string($tipoOld) && in_array($tipoOld, ['alumnos', 'servicio', 'recargo'], true) ? $tipoOld : 'alumnos';
        ?>
        <form class="quote-form contract-adjustment-form" action="<?= base_url('admin/contratos/' . $contrato['id'] . '/ajustes') ?>" method="post">
            <?= csrf_field() ?>
            <h3>Registrar nueva adenda</h3>
            <div class="form-grid">
                <label class="form-field">Tipo de ajuste
                    <select id="adjustment-type" name="tipo" required>
                        <option value="alumnos" <?= $tipoSeleccionado === 'alumnos' ? 'selected' : '' ?>>Cambio en cantidad de alumnos</option>
                        <option value="servicio" <?= $tipoSeleccionado === 'servicio' ? 'selected' : '' ?>>Agregar o retirar servicio</option>
                        <option value="recargo" <?= $tipoSeleccionado === 'recargo' ? 'selected' : '' ?>>Recargo</option>
                    </select>
                </label>
                <label class="form-field full">Motivo
                    <input name="motivo" minlength="5" maxlength="500" value="<?= esc(old('motivo')) ?>" required>
                </label>
                <div class="adjustment-fields" data-adjustment="alumnos" <?= $tipoSeleccionado === 'alumnos' ? '' : 'hidden' ?>>
                    <label class="form-field">Variación de alumnos (+ / -)
                        <input class="compact-number" name="cantidad_delta" type="number" min="-10000" max="10000" step="1" onfocus="this.select()" value="<?= esc(old('cantidad_delta')) ?>">
                    </label>
                </div>
                <div class="adjustment-fields" data-adjustment="servicio" <?= $tipoSeleccionado === 'servicio' ? '' : 'hidden' ?>>
                    <label class="form-field">Acción
                        <select name="accion_servicio">
                            <option value="agregar" <?= old('accion_servicio') === 'retirar' ? '' : 'selected' ?>>Agregar</option>
                            <option value="retirar" <?= old('accion_servicio') === 'retirar' ? 'selected' : '' ?>>Retirar</option>
                        </select>
                    </label>
                    <label class="form-field">Servicio
                        <input name="servicio_nombre" maxlength="120" value="<?= esc(old('servicio_nombre')) ?>">
                    </label>
                    <label class="form-field">Cantidad
                        <input class="compact-number" name="servicio_cantidad" type="number" min="1" max="10000" step="1" onfocus="this.select()" value="<?= esc(old('servicio_cantidad') ?: '1') ?>">
                    </label>
                    <label class="form-field">Precio unitario (S/)
                        <input class="compact-number money-number" name="servicio_precio" type="number" min="0" max="99999999.99" step="0.01" onfocus="this.select()" value="<?= esc(old('servicio_precio')) ?>">
                    </label>
                </div>
                <div class="adjustment-fields" data-adjustment="recargo" <?= $tipoSeleccionado === 'recargo' ? '' : 'hidden' ?>>
                    <label class="form-field">Concepto
                        <input name="concepto_recargo" maxlength="150" value="<?= esc(old('concepto_recargo')) ?>">
                    </label>
                </div>
                <label class="form-field">Impacto financiero (S/)
                    <input id="adjustment-impact" class="compact-number money-number" name="impacto_financiero" type="number" min="-99999999.99" max="99999999.99" step="0.01" onfocus="this.select()" value="<?= esc(old('impacto_financiero', '0.00')) ?>" required>
                    <small id="adjustment-impact-help">Importe de la adenda; los servicios se calculan automáticamente y al retirarlos se restan.</small>
                </label>
            </div>
            <button class="button primary" type="submit">Registrar adenda</button>
        </form>
    <?php endif; ?>
</section>

<section class="panel contract-panel">
    <h2>Alumnos del contrato</h2>
    <p class="stage-summary">
        <?= count($alumnos) ?> alumnos registrados · Precio base por alumno: S/ <?= number_format((float) $precioBaseAlumno, 2) ?>
    </p>

    <?php if ($alumnos === []): ?>
        <p>Aún no hay alumnos en el padrón.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table student-table">
                <thead><tr><th>N°</th><th>Alumno</th><th>Tipo</th><th>Estado</th><th>Precio aplicado</th><th>Excepción</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($alumnos as $alumno): ?>
                    <?php
                    $excepcion = (float) ($alumno['excepcion_delta'] ?? 0);
                    $precioAplicado = (float) ($alumno['precio_aplicado'] ?? $precioBaseAlumno);
                    ?>
                    <tr>
                        <td><?= esc($alumno['numero_lista'] ?? '') ?></td>
                        <td>
                            <strong><?= esc($alumno['nombre_completo']) ?></strong>
                            <?php if (! empty($alumno['observaciones'])): ?><br><small><?= esc($alumno['observaciones']) ?></small><?php endif; ?>
                        </td>
                        <td><?= esc($alumno['tipo_registro']) ?></td>
                        <td><span class="status stage-status-<?= $alumno['estado'] === 'Activo' ? 'completada' : 'pendiente' ?>"><?= esc($alumno['estado']) ?></span></td>
                        <td>S/ <?= number_format($precioAplicado, 2) ?></td>
                        <td><?= $excepcion === 0.0 ? '—' : (($excepcion > 0 ? '+' : '−') . ' S/ ' . number_format(abs($excepcion), 2)) ?></td>
                        <td>
                            <?php if ($puedeEditarEtapas): ?>
                                <details class="student-editor">
                                    <summary>Editar / excepción</summary>

                                    <form class="student-form" action="<?= base_url('admin/contratos/' . $contrato['id'] . '/alumnos/' . $alumno['id']) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input name="nombre_completo" maxlength="150" value="<?= esc($alumno['nombre_completo']) ?>" required>
                                        <input name="numero_lista" type="number" min="1" max="9999" value="<?= esc($alumno['numero_lista'] ?? '') ?>" placeholder="N°">
                                        <select name="tipo_registro">
                                            <option value="Regular" <?= $alumno['tipo_registro'] === 'Regular' ? 'selected' : '' ?>>Regular</option>
                                            <option value="Incorporado" <?= $alumno['tipo_registro'] === 'Incorporado' ? 'selected' : '' ?>>Incorporado</option>
                                        </select>
                                        <select name="estado">
                                            <option value="Activo" <?= $alumno['estado'] === 'Activo' ? 'selected' : '' ?>>Activo</option>
                                            <option value="Retirado" <?= $alumno['estado'] === 'Retirado' ? 'selected' : '' ?>>Retirado</option>
                                        </select>
                                        <input name="observaciones" maxlength="255" value="<?= esc($alumno['observaciones'] ?? '') ?>" placeholder="Observaciones">
                                        <label class="student-check"><input type="checkbox" name="incluir_en_cuadro" value="1" <?= (int) $alumno['incluir_en_cuadro'] === 1 ? 'checked' : '' ?>> Incluir en cuadro</label>
                                        <button class="button secondary compact" type="submit">Guardar datos</button>
                                    </form>

                                    <form class="student-form" action="<?= base_url('admin/contratos/' . $contrato['id'] . '/alumnos/' . $alumno['id'] . '/excepcion') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input class="compact-number money-number" name="precio_nuevo" type="number" min="0" max="99999999.99" step="0.01" value="<?= esc(number_format($precioAplicado, 2, '.', '')) ?>" required>
                                        <input name="motivo" minlength="5" maxlength="500" placeholder="Motivo de la excepción" required>
                                        <button class="button primary compact" type="submit">Aplicar excepción</button>
                                    </form>

                                    <?php if ($excepcion === 0.0): ?>
                                        <form class="student-form" action="<?= base_url('admin/contratos/' . $contrato['id'] . '/alumnos/' . $alumno['id'] . '/eliminar') ?>" method="post" onsubmit="return confirm('¿Eliminar este alumno del padrón?')">
                                            <?= csrf_field() ?>
                                            <button class="button danger compact" type="submit">Eliminar</button>
                                        </form>
                                    <?php else: ?>
                                        <small class="hint">Con excepciones registradas solo puede marcarse como Retirado.</small>
                                    <?php endif; ?>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($puedeEditarEtapas): ?>
        <form class="quote-form contract-adjustment-form" action="<?= base_url('admin/contratos/' . $contrato['id'] . '/alumnos') ?>" method="post">
            <?= csrf_field() ?>
            <h3>Agregar alumno</h3>
            <div class="form-grid">
                <label class="form-field">Nombre completo <input name="nombre_completo" maxlength="150" required></label>
                <label class="form-field">N° de lista <input class="compact-number" name="numero_lista" type="number" min="1" max="9999"></label>
                <label class="form-field">Tipo
                    <select name="tipo_registro"><option value="Regular">Regular</option><option value="Incorporado">Incorporado</option></select>
                </label>
                <label class="form-field">Estado
                    <select name="estado"><option value="Activo">Activo</option><option value="Retirado">Retirado</option></select>
                </label>
                <label class="form-field full">Observaciones <input name="observaciones" maxlength="255"></label>
                <label class="form-field full student-check"><input type="checkbox" name="incluir_en_cuadro" value="1" checked> Incluir en cuadro</label>
            </div>
            <button class="button primary" type="submit">Agregar alumno</button>
            <small class="hint">Se agrega con el precio base. Para un precio distinto usa “Editar / excepción”.</small>
        </form>
    <?php endif; ?>
</section>
<script>
(() => {
    const type = document.getElementById('adjustment-type');
    if (!type) return;
    const impact = document.getElementById('adjustment-impact');
    const serviceAction = document.querySelector('[name="accion_servicio"]');
    const serviceQuantity = document.querySelector('[name="servicio_cantidad"]');
    const servicePrice = document.querySelector('[name="servicio_precio"]');
    const updateImpact = () => {
        const isService = type.value === 'servicio';
        impact.readOnly = isService;
        if (isService) {
            const amount = (Number(serviceQuantity.value) || 0) * (Number(servicePrice.value) || 0);
            impact.value = (serviceAction.value === 'retirar' ? -amount : amount).toFixed(2);
        }
    };
    const showFields = () => {
        document.querySelectorAll('.adjustment-fields').forEach((group) => {
            const active = group.dataset.adjustment === type.value;
            group.hidden = !active;
            group.querySelectorAll('input, select').forEach((field) => {
                field.disabled = !active;
                field.required = active && ['cantidad_delta', 'servicio_nombre', 'servicio_cantidad', 'servicio_precio', 'concepto_recargo'].includes(field.name);
            });
        });
        updateImpact();
    };
    type.addEventListener('change', showFields);
    [serviceAction, serviceQuantity, servicePrice].forEach((field) => field.addEventListener('input', updateImpact));
    serviceAction.addEventListener('change', updateImpact);
    showFields();
})();
</script>
<?= $this->endSection() ?>
