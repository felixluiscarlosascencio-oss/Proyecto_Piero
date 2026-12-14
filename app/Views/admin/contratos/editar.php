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
        <div><dt>Persona encargada original</dt><dd><?= esc($contrato['persona_encargada'] ?? 'Sin especificar') ?></dd></div>
        <div><dt>Teléfono / WhatsApp original</dt><dd><?= esc($contrato['telefono_contacto'] ?? 'Sin especificar') ?></dd></div>
        <div><dt>Nivel / aula</dt><dd><?= esc(trim(($contrato['nivel'] ?? '') . ' ' . ($contrato['aula'] ?? '')) ?: 'Sin especificar') ?></dd></div>
        <div><dt>Código</dt><dd><?= esc($codigoContrato) ?></dd></div>
        <div><dt>Alumnos iniciales</dt><dd><?= esc($contrato['cant_alumnos_inicial'] ?? 0) ?></dd></div>
        <div><dt>Monto original</dt><dd>S/ <?= number_format((float) ($contrato['monto_total'] ?? 0), 2) ?></dd></div>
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

<section class="panel contract-panel">
    <h2>Datos vigentes</h2>
    <?php
    $saldoActual = (float) ($saldoVigente ?? 0);
    $resumen = $resumen ?? [];
    $cantidadInicial = (int) ($resumen['cantidad_inicial'] ?? $contrato['cant_alumnos_inicial'] ?? 0);
    $cantidadVigente = (int) ($resumen['cantidad_vigente'] ?? $cantidadInicial);
    $precioUnitario = (float) ($resumen['precio_unitario'] ?? $precioBaseAlumno ?? 0);
    ?>
    <dl class="quote-details contract-details">
        <div><dt>Persona encargada vigente</dt><dd><?= esc(($personaVigente['persona_encargada'] ?? '') ?: 'Sin especificar') ?></dd></div>
        <div><dt>Teléfono / WhatsApp vigente</dt><dd><?= esc(($personaVigente['telefono_contacto'] ?? '') ?: 'Sin especificar') ?></dd></div>
        <div><dt>Alumnos iniciales</dt><dd><?= esc($cantidadInicial) ?></dd></div>
        <div><dt>Alumnos vigentes</dt><dd><strong><?= esc($cantidadVigente) ?></strong></dd></div>
        <div><dt>Precio unitario acordado</dt><dd>S/ <?= number_format($precioUnitario, 2) ?></dd></div>
        <div><dt>Monto original</dt><dd>S/ <?= number_format((float) ($contrato['monto_total'] ?? 0), 2) ?></dd></div>
        <div><dt>Monto vigente</dt><dd><strong>S/ <?= number_format((float) ($montoVigente ?? $contrato['monto_total'] ?? 0), 2) ?></strong></dd></div>
        <div><dt>Total abonado</dt><dd>S/ <?= number_format((float) ($resumen['abonado'] ?? $montoPagado ?? 0), 2) ?></dd></div>
        <div>
            <dt>Saldo vigente</dt>
            <dd>
                <?php if ($saldoActual < 0): ?>
                    <strong>S/ <?= number_format(abs($saldoActual), 2) ?> a favor (excedente)</strong>
                <?php elseif ($saldoActual === 0.0): ?>
                    <strong>S/ 0.00 · sin saldo pendiente</strong>
                <?php else: ?>
                    <strong>S/ <?= number_format($saldoActual, 2) ?></strong>
                <?php endif; ?>
            </dd>
        </div>
        <div>
            <dt>Avance del 50 %</dt>
            <dd>
                <?php if (! empty($resumen['cumple_50'])): ?>
                    <strong>Cumplido</strong> · umbral S/ <?= number_format((float) ($resumen['umbral_50'] ?? 0), 2) ?>
                <?php else: ?>
                    Faltan S/ <?= number_format(max(0, (float) ($resumen['umbral_50'] ?? 0) - (float) ($resumen['abonado'] ?? 0)), 2) ?>
                    para el umbral de S/ <?= number_format((float) ($resumen['umbral_50'] ?? 0), 2) ?>
                <?php endif; ?>
            </dd>
        </div>
    </dl>
    <small>Monto vigente = monto original + suma de adendas. Saldo = monto vigente − abonos válidos. El 50 % acumulado es un indicador posterior a las sesiones fotográficas y no bloquea etapas. El saldo restante se paga contraentrega.</small>
</section>

<?= $this->include('admin/contratos/_abonos') ?>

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
            'alumno_alta'      => 'Alta de alumno',
            'alumno_retiro'    => 'Retiro de alumno',
            'alumno_excepcion' => 'Excepción de monto',
            'alumnos_cantidad' => 'Variación de alumnos',
            'persona'          => 'Persona encargada',
            'servicio'         => 'Servicio adicional',
            'alumnos'          => 'Alumnos (anterior)',
            'recargo'          => 'Recargo (anterior)',
        ];
        ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Código</th><th>Fecha</th><th>Tipo</th><th>Motivo</th><th>Detalle</th><th>Impacto financiero</th><th>PDF</th></tr></thead>
                <tbody>
                    <?php foreach ($ajustes as $ajuste): ?>
                        <?php $detalle = json_decode((string) $ajuste['detalle_json'], true); ?>
                        <tr>
                            <td><strong><?= esc($ajuste['codigo'] ?: 'ADE-' . $ajuste['id']) ?></strong></td>
                            <td><?= esc($ajuste['creado_en'] ? date('d/m/Y H:i', strtotime($ajuste['creado_en'])) : 'Sin fecha') ?></td>
                            <td><?= esc($etiquetasTipo[$ajuste['tipo']] ?? ucfirst((string) $ajuste['tipo'])) ?></td>
                            <td><?= esc($ajuste['motivo']) ?></td>
                            <td>
                                <?php if (is_array($detalle) && $ajuste['tipo'] === 'alumno_alta'): ?>
                                    <?= esc($detalle['alumno'] ?? '') ?> · alta por S/ <?= number_format((float) ($detalle['monto'] ?? 0), 2) ?>
                                <?php elseif (is_array($detalle) && $ajuste['tipo'] === 'alumno_retiro'): ?>
                                    <?= esc($detalle['alumno'] ?? '') ?> · descuento S/ <?= number_format((float) ($detalle['monto_descontado'] ?? 0), 2) ?>
                                <?php elseif (is_array($detalle) && $ajuste['tipo'] === 'alumno_excepcion'): ?>
                                    <?= esc($detalle['alumno'] ?? '') ?> · S/ <?= number_format((float) ($detalle['precio_anterior'] ?? 0), 2) ?>
                                    → S/ <?= number_format((float) ($detalle['precio_nuevo'] ?? 0), 2) ?>
                                <?php elseif (is_array($detalle) && $ajuste['tipo'] === 'persona'): ?>
                                    <?= esc($detalle['persona_nueva'] ?? '') ?> · <?= esc($detalle['telefono_nuevo'] ?? '') ?>
                                <?php elseif (is_array($detalle) && $ajuste['tipo'] === 'alumnos_cantidad'): ?>
                                    <?= esc($detalle['cantidad_anterior'] ?? 0) ?> → <?= esc($detalle['cantidad_nueva'] ?? 0) ?> alumnos
                                    (<?= (int) ($detalle['delta'] ?? 0) >= 0 ? '+' : '' ?><?= esc($detalle['delta'] ?? 0) ?> × S/ <?= number_format((float) ($detalle['precio_unitario'] ?? 0), 2) ?>)
                                <?php elseif (is_array($detalle) && $ajuste['tipo'] === 'servicio' && ! isset($detalle['cantidad'])): ?>
                                    <?= esc($detalle['servicio'] ?? '') ?> · S/ <?= number_format((float) ($detalle['monto_servicio'] ?? 0), 2) ?>
                                    + ajuste S/ <?= number_format((float) ($detalle['ajuste_extra'] ?? 0), 2) ?>
                                <?php elseif (is_array($detalle) && $ajuste['tipo'] === 'alumnos'): ?>
                                    Variación: <?= esc($detalle['cantidad_alumnos_delta'] ?? 0) ?> alumnos
                                <?php elseif (is_array($detalle) && $ajuste['tipo'] === 'servicio' && isset($detalle['cantidad'])): ?>
                                    <?= esc(ucfirst($detalle['accion'] ?? '')) ?> <?= esc($detalle['servicio'] ?? '') ?> · <?= esc($detalle['cantidad'] ?? 0) ?> × S/ <?= number_format((float) ($detalle['precio_unitario'] ?? 0), 2) ?>
                                <?php elseif (is_array($detalle)): ?>
                                    <?= esc($detalle['concepto'] ?? '') ?>
                                <?php endif; ?>
                            </td>
                            <td>S/ <?= number_format((float) $ajuste['impacto_financiero'], 2) ?></td>
                            <td>
                                <a class="button secondary compact" href="<?= base_url('admin/contratos/' . $contrato['id'] . '/adendas/' . $ajuste['id'] . '/pdf') ?>">PDF adenda</a>
                                <?php if (! empty($ajuste['pdf_generado_en'])): ?><br><small>Generado <?= esc(date('d/m/Y H:i', strtotime($ajuste['pdf_generado_en']))) ?></small><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($puedeCrearAjustes): ?>
        <form id="cambio-form" class="quote-form contract-adjustment-form form-compact" action="<?= base_url('admin/contratos/' . $contrato['id'] . '/cambios') ?>" method="post">
            <?= csrf_field() ?>
            <h3>Registrar cambio posterior</h3>
            <p class="hint">Un solo flujo para alumno, persona encargada y servicio adicional. No modifica el documento original.</p>
            <div class="form-grid">
                <label class="form-field">Tipo de cambio
                    <select id="cambio-tipo" name="tipo_cambio" required>
                        <option value="alumno_alta">Alumno: alta</option>
                        <option value="alumno_retiro">Alumno: retiro</option>
                        <option value="alumno_excepcion">Alumno: excepción de monto</option>
                        <option value="alumnos_cantidad">Alumnos: variación de cantidad</option>
                        <option value="persona">Persona encargada</option>
                        <option value="servicio">Servicio adicional</option>
                    </select>
                </label>

                <label class="form-field full">Motivo
                    <input name="motivo" minlength="5" maxlength="500" value="<?= esc(old('motivo')) ?>" required>
                </label>

                <div class="adjustment-fields" data-cambio="alumno_alta">
                    <label class="form-field">Nombre completo
                        <input name="nombre_completo" maxlength="150" value="<?= esc(old('nombre_completo')) ?>">
                    </label>
                    <label class="form-field">N° de lista
                        <input class="compact-number" name="numero_lista" type="number" min="1" max="9999" value="<?= esc(old('numero_lista')) ?>">
                    </label>
                    <label class="form-field">Tipo
                        <select name="tipo_registro">
                            <option value="Regular">Regular</option>
                            <option value="Incorporado">Incorporado</option>
                        </select>
                    </label>
                    <label class="form-field">Monto base de alta (S/)
                        <input id="monto-alta" class="compact-number money-number" name="monto_alta" type="number" min="0" max="99999999.99" step="0.01" onfocus="this.select()" value="<?= esc(old('monto_alta', number_format((float) $precioBaseAlumno, 2, '.', ''))) ?>">
                    </label>
                    <label class="form-field full student-check">
                        <input type="checkbox" name="incluir_en_cuadro" value="1" checked> Incluir en cuadro
                    </label>
                    <label class="form-field full">Observaciones
                        <input name="observaciones" maxlength="255" value="<?= esc(old('observaciones')) ?>">
                    </label>
                </div>

                <div class="adjustment-fields" data-cambio="alumno_retiro alumno_excepcion">
                    <label class="form-field">Alumno
                        <select id="cambio-alumno" name="alumno_id">
                            <option value="">Selecciona</option>
                            <?php foreach ($alumnos as $alumno): ?>
                                <?php if (($alumno['estado'] ?? '') === 'Retirado') { continue; } ?>
                                <option value="<?= (int) $alumno['id'] ?>" data-precio="<?= number_format((float) ($alumno['precio_aplicado'] ?? $precioBaseAlumno), 2, '.', '') ?>">
                                    <?= esc($alumno['nombre_completo']) ?> · S/ <?= number_format((float) ($alumno['precio_aplicado'] ?? $precioBaseAlumno), 2) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="form-field"><span id="monto-alumno-label">Monto exacto a descontar (S/)</span>
                        <input id="monto-alumno" class="compact-number money-number" name="monto_alumno" type="number" min="0" max="99999999.99" step="0.01" onfocus="this.select()">
                    </label>
                </div>

                <div class="adjustment-fields" data-cambio="alumnos_cantidad">
                    <label class="form-field">Cantidad vigente
                        <input readonly value="<?= esc($resumen['cantidad_vigente'] ?? $contrato['cant_alumnos_inicial'] ?? 0) ?>">
                    </label>
                    <label class="form-field">Nueva cantidad
                        <input id="cantidad-nueva" class="compact-number" name="cantidad_nueva" type="number" min="1" max="999" value="<?= esc(old('cantidad_nueva', $resumen['cantidad_vigente'] ?? $contrato['cant_alumnos_inicial'] ?? 0)) ?>">
                    </label>
                    <small class="hint full">Impacto = diferencia de alumnos × precio unitario acordado (S/ <?= number_format((float) ($precioBaseAlumno ?? 0), 2) ?>). No se registran nombres ni datos personales.</small>
                </div>

                <div class="adjustment-fields" data-cambio="persona">
                    <label class="form-field">Persona encargada vigente
                        <input name="persona_encargada" maxlength="150" value="<?= esc(old('persona_encargada', $personaVigente['persona_encargada'] ?? '')) ?>">
                    </label>
                    <label class="form-field">Teléfono / WhatsApp vigente
                        <input name="telefono_contacto" type="tel" inputmode="numeric" pattern="[0-9]{9}" maxlength="9" value="<?= esc(old('telefono_contacto', $personaVigente['telefono_contacto'] ?? '')) ?>">
                    </label>
                    <small class="hint full">Este cambio actualiza los datos vigentes con impacto S/ 0.00. El documento original conserva la persona y teléfono originales.</small>
                </div>

                <div class="adjustment-fields" data-cambio="servicio">
                    <label class="form-field full">Servicio del catálogo
                        <select id="cambio-servicio" name="servicio_id">
                            <option value="">Selecciona</option>
                            <?php foreach ($serviciosCatalogo as $servicio): ?>
                                <option value="<?= (int) $servicio['id'] ?>" data-referencia="<?= number_format((float) $servicio['precio_interno'], 2, '.', '') ?>">
                                    <?= esc($servicio['nombre_item']) ?> · ref. S/ <?= number_format((float) $servicio['precio_interno'], 2) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="form-field">Importe del servicio (S/)
                        <input class="compact-number money-number" name="monto_servicio" type="number" min="0" max="99999999.99" step="0.01" value="0.00" onfocus="this.select()">
                        <small class="hint">Monto total del ajuste. No se multiplica por la cantidad de alumnos.</small>
                    </label>
                    <label class="form-field">Cobro extra / ajuste de último momento (S/)
                        <input class="compact-number money-number" name="ajuste_extra" type="number" min="-99999999.99" max="99999999.99" step="0.01" value="0.00" onfocus="this.select()">
                        <small class="hint">Se suma o resta al importe anterior. Tampoco se multiplica por alumnos.</small>
                    </label>
                </div>

                <p class="form-field full" id="cambio-impacto"><strong>Impacto financiero: S/ 0.00</strong></p>
            </div>
            <button class="button primary" type="submit">Registrar cambio</button>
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
                                    <summary>Editar datos</summary>

                                    <form class="student-form" action="<?= base_url('admin/contratos/' . $contrato['id'] . '/alumnos/' . $alumno['id']) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input name="nombre_completo" maxlength="150" value="<?= esc($alumno['nombre_completo']) ?>" required>
                                        <input name="numero_lista" type="number" min="1" max="9999" value="<?= esc($alumno['numero_lista'] ?? '') ?>" placeholder="N°">
                                        <select name="tipo_registro">
                                            <option value="Regular" <?= $alumno['tipo_registro'] === 'Regular' ? 'selected' : '' ?>>Regular</option>
                                            <option value="Incorporado" <?= $alumno['tipo_registro'] === 'Incorporado' ? 'selected' : '' ?>>Incorporado</option>
                                        </select>
                                        <input name="observaciones" maxlength="255" value="<?= esc($alumno['observaciones'] ?? '') ?>" placeholder="Observaciones">
                                        <label class="student-check"><input type="checkbox" name="incluir_en_cuadro" value="1" <?= (int) $alumno['incluir_en_cuadro'] === 1 ? 'checked' : '' ?>> Incluir en cuadro</label>
                                        <button class="button secondary compact" type="submit">Guardar datos</button>
                                    </form>

                                    <small class="hint">
                                        Altas, retiros y excepciones se registran arriba en “Registrar cambio posterior”.
                                        El precio no se edita aquí.
                                    </small>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</section>
<script>
(() => {
    const tipo = document.getElementById('cambio-tipo');
    if (!tipo) return;

    const alumno = document.getElementById('cambio-alumno');
    const montoAlumno = document.getElementById('monto-alumno');
    const montoAlta = document.getElementById('monto-alta');
    const servicio = document.getElementById('cambio-servicio');
    const montoServicio = document.querySelector('[name="monto_servicio"]');
    const extra = document.querySelector('[name="ajuste_extra"]');
    const salida = document.getElementById('cambio-impacto');
    const labelAlumno = document.getElementById('monto-alumno-label');
    const cantidadNueva = document.getElementById('cantidad-nueva');
    const cantidadVigente = Number('<?= (int) ($resumen['cantidad_vigente'] ?? $contrato['cant_alumnos_inicial'] ?? 0) ?>') || 0;
    const precioUnitario = Number('<?= number_format((float) ($precioBaseAlumno ?? 0), 2, '.', '') ?>') || 0;
    const requeridos = {
        alumno_alta: ['nombre_completo', 'tipo_registro', 'monto_alta'],
        alumno_retiro: ['alumno_id', 'monto_alumno'],
        alumno_excepcion: ['alumno_id', 'monto_alumno'],
        alumnos_cantidad: ['cantidad_nueva'],
        persona: ['persona_encargada', 'telefono_contacto'],
        servicio: ['servicio_id', 'monto_servicio'],
    };

    const precioSeleccionado = () => {
        const opcion = alumno && alumno.selectedOptions[0];
        const precio = opcion && opcion.dataset ? opcion.dataset.precio : '';
        return precio === undefined || precio === '' ? '' : precio;
    };

    const setMontoAlumno = () => {
        if (!alumno || !montoAlumno) return;
        const aplica = tipo.value === 'alumno_retiro' || tipo.value === 'alumno_excepcion';
        if (!aplica) return;
        if (!alumno.value) {
            const primera = Array.from(alumno.options).find((opcion) => opcion.value !== '');
            if (primera) alumno.value = primera.value;
        }
        const precio = precioSeleccionado();
        montoAlumno.value = precio === '' ? '0.00' : precio;
    };

    const sync = () => {
        const activos = requeridos[tipo.value] || [];

        document.querySelectorAll('[data-cambio]').forEach((grupo) => {
            const activo = grupo.dataset.cambio.split(' ').includes(tipo.value);
            grupo.hidden = !activo;
            grupo.querySelectorAll('input, select').forEach((campo) => {
                campo.disabled = !activo;
                if (campo.type !== 'checkbox') {
                    campo.required = activo && activos.includes(campo.name);
                }
            });
        });

        if (labelAlumno) {
            labelAlumno.textContent = tipo.value === 'alumno_retiro'
                ? 'Monto exacto a descontar (S/)'
                : 'Nuevo precio (S/)';
        }

        let impacto = 0;
        if (tipo.value === 'alumno_alta') impacto = Number(montoAlta && montoAlta.value) || 0;
        if (tipo.value === 'alumno_retiro') impacto = -(Number(montoAlumno && montoAlumno.value) || 0);
        if (tipo.value === 'alumno_excepcion') {
            impacto = (Number(montoAlumno && montoAlumno.value) || 0) - (Number(precioSeleccionado()) || 0);
        }
        if (tipo.value === 'servicio') {
            impacto = (Number(montoServicio && montoServicio.value) || 0) + (Number(extra && extra.value) || 0);
        }
        if (tipo.value === 'alumnos_cantidad') {
            const nueva = Number(cantidadNueva && cantidadNueva.value) || cantidadVigente;
            impacto = (nueva - cantidadVigente) * precioUnitario;
        }

        if (salida) {
            salida.innerHTML = '<strong>Impacto financiero: S/ ' + impacto.toFixed(2) + '</strong>';
        }
    };

    tipo.addEventListener('change', () => { setMontoAlumno(); sync(); });
    if (alumno) alumno.addEventListener('change', () => { setMontoAlumno(); sync(); });
    [montoAlta, montoAlumno, montoServicio, extra, cantidadNueva].forEach((campo) => {
        if (campo) campo.addEventListener('input', sync);
    });
    if (servicio) {
        servicio.addEventListener('change', () => {
            const referencia = servicio.selectedOptions[0] && servicio.selectedOptions[0].dataset
                ? servicio.selectedOptions[0].dataset.referencia
                : '';
            if (referencia && montoServicio && (!montoServicio.value || Number(montoServicio.value) === 0)) {
                montoServicio.value = referencia;
            }
            sync();
        });
    }

    setMontoAlumno();
    sync();
})();
</script>
<?= $this->endSection() ?>
