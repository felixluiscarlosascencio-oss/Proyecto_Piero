<?php
$puedeVerAbonos = \App\Libraries\AdminAccess::can('abonos.ver') || \App\Libraries\AdminAccess::can('contratos.ver');
$puedeRegistrarAbonos = \App\Libraries\AdminAccess::can('abonos.registrar');
$puedeCorregirAbonos = \App\Libraries\AdminAccess::can('abonos.corregir');
$abonos = $abonos ?? [];
$resumen = $resumen ?? [];
$urlAbonos = base_url('admin/contratos/' . $contrato['id'] . '/abonos');
?>
<?php if ($puedeVerAbonos): ?>
<section class="panel contract-panel" id="abonos">
    <h2>Abonos</h2>
    <p>Registro administrativo de pagos recibidos. No hay cobro en línea ni devoluciones automáticas.</p>

    <dl class="quote-details contract-details">
        <div><dt>Total contractual vigente</dt><dd>S/ <?= number_format((float) ($resumen['monto_vigente'] ?? $montoVigente ?? 0), 2) ?></dd></div>
        <div><dt>Total abonado</dt><dd>S/ <?= number_format((float) ($resumen['abonado'] ?? 0), 2) ?></dd></div>
        <div><dt>Saldo pendiente</dt><dd><strong>S/ <?= number_format((float) ($resumen['saldo'] ?? 0), 2) ?></strong></dd></div>
        <?php if ((float) ($resumen['excedente'] ?? 0) > 0): ?>
            <div><dt>Excedente a favor</dt><dd><strong>S/ <?= number_format((float) $resumen['excedente'], 2) ?></strong> · no se devuelve automáticamente</dd></div>
        <?php endif; ?>
    </dl>

    <?php if ($abonos === []): ?>
        <p>Aún no hay abonos registrados.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Fecha</th><th>Monto</th><th>Usuario</th><th>Observación</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($abonos as $abono): ?>
                        <?php $valido = ($abono['estado'] ?? '') === 'valido'; ?>
                        <tr>
                            <td><?= esc($abono['fecha_abono'] ? date('d/m/Y', strtotime($abono['fecha_abono'])) : '') ?></td>
                            <td>S/ <?= number_format((float) $abono['monto'], 2) ?></td>
                            <td><?= esc(($abono['usuario_nombre'] ?? '') ?: ($abono['usuario_cuenta'] ?? 'Sin usuario')) ?></td>
                            <td><?= esc($abono['observacion'] ?? '') ?></td>
                            <td>
                                <span class="status stage-status-<?= $valido ? 'completada' : 'pendiente' ?>"><?= $valido ? 'Válido' : 'Anulado' ?></span>
                                <?php if (! $valido && ! empty($abono['motivo_anulacion'])): ?>
                                    <br><small><?= esc($abono['motivo_anulacion']) ?></small>
                                <?php endif; ?>
                                <?php if (! empty($abono['reemplaza_abono_id'])): ?>
                                    <br><small>Reemplaza al abono #<?= (int) $abono['reemplaza_abono_id'] ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($valido && $puedeCorregirAbonos): ?>
                                    <details>
                                        <summary>Corregir</summary>
                                        <form action="<?= $urlAbonos . '/' . (int) $abono['id'] . '/corregir' ?>" method="post" class="form-compact">
                                            <?= csrf_field() ?>
                                            <label>Fecha <input name="fecha_abono" type="date" max="<?= date('Y-m-d') ?>" value="<?= esc($abono['fecha_abono']) ?>" required></label>
                                            <label>Monto <input name="monto" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc(number_format((float) $abono['monto'], 2, '.', '')) ?>" required></label>
                                            <label>Observación <input name="observacion" maxlength="500" value="<?= esc($abono['observacion'] ?? '') ?>"></label>
                                            <label>Motivo de la corrección <input name="motivo_anulacion" minlength="5" maxlength="500" required></label>
                                            <button class="button secondary compact" type="submit">Anular y reemplazar</button>
                                        </form>
                                    </details>
                                    <details>
                                        <summary>Anular</summary>
                                        <form action="<?= $urlAbonos . '/' . (int) $abono['id'] . '/anular' ?>" method="post" class="form-compact">
                                            <?= csrf_field() ?>
                                            <label>Motivo de la anulación <input name="motivo_anulacion" minlength="5" maxlength="500" required></label>
                                            <button class="button secondary compact" type="submit">Anular abono</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($puedeRegistrarAbonos): ?>
        <form class="quote-form contract-adjustment-form form-compact" action="<?= $urlAbonos ?>" method="post">
            <?= csrf_field() ?>
            <h3>Registrar abono</h3>
            <div class="form-grid">
                <label class="form-field">Fecha del abono
                    <input name="fecha_abono" type="date" max="<?= date('Y-m-d') ?>" value="<?= esc(old('fecha_abono', date('Y-m-d'))) ?>" required>
                </label>
                <label class="form-field">Monto (S/)
                    <input class="money-number" name="monto" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc(old('monto')) ?>" required>
                </label>
                <label class="form-field full">Observación
                    <input name="observacion" maxlength="500" value="<?= esc(old('observacion')) ?>" placeholder="N° de operación, medio de pago u referencia">
                </label>
            </div>
            <small class="hint">El primer abono no exige un porcentaje fijo. El acumulado se compara con el 50 % del monto vigente después de las sesiones fotográficas; el resto se paga contraentrega.</small>
            <button class="button primary" type="submit">Registrar abono</button>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>
