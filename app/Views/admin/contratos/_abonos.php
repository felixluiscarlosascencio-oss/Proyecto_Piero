<?php
$puedeVerAbonos = \App\Libraries\AdminAccess::can('abonos.ver');
$estaCerrado = $estaCerrado ?? false;
$abonosDisponibles = $abonosDisponibles ?? true;
$puedeRegistrarAbonos = \App\Libraries\AdminAccess::can('abonos.registrar') && ! $estaCerrado && $abonosDisponibles;
$puedeCorregirAbonos = \App\Libraries\AdminAccess::can('abonos.corregir') && ! $estaCerrado && $abonosDisponibles;
$abonos = $abonos ?? [];
$resumen = $resumen ?? [];
$urlAcciones = base_url('admin/contratos/' . $contrato['id'] . '/abonos');
$urlAbonos = $urlAcciones . '?tab=abonos';

$montoVigenteAbonos = (float) ($resumen['monto_vigente'] ?? $montoVigente ?? 0);
$abonado = (float) ($resumen['abonado'] ?? 0);
$saldo = (float) ($resumen['saldo'] ?? 0);
$excedente = (float) ($resumen['excedente'] ?? 0);
$umbral50 = (float) ($resumen['umbral_50'] ?? ($montoVigenteAbonos * 0.5));
$porcentaje = $montoVigenteAbonos > 0 ? min(100, round(($abonado / $montoVigenteAbonos) * 100, 1)) : 0;
$faltante50 = max(0, round($umbral50 - $abonado, 2));
$faltante100 = max(0, $saldo);

$validos = array_values(array_filter($abonos, static fn ($abono) => ($abono['estado'] ?? '') === 'valido'));
usort($validos, static function ($a, $b) {
    return [(string) ($a['fecha_abono'] ?? ''), (int) ($a['id'] ?? 0)]
        <=> [(string) ($b['fecha_abono'] ?? ''), (int) ($b['id'] ?? 0)];
});
$primerAbono = $validos[0] ?? null;
$ultimoAbono = $validos === [] ? null : $validos[count($validos) - 1];
$fechaContrato = (string) ($contrato['fecha_contrato'] ?? '');
?>
<?php if ($puedeVerAbonos): ?>
<section class="panel contract-panel" id="abonos">
    <h2>Abonos y saldos</h2>
    <p>Registro administrativo de pagos recibidos. No hay cobro en línea ni devoluciones automáticas.</p>

    <?php if (! $abonosDisponibles): ?>
        <div class="alert error">
            <strong>Actualización de base de datos pendiente.</strong>
            La funcionalidad de abonos requiere la tabla <code>contrato_abonos</code>. No se pueden registrar, anular ni corregir abonos y no se ha modificado ningún dato. Los importes siguientes provienen del saldo heredado del contrato.
        </div>
    <?php endif; ?>

    <div class="contract-progress" role="img" aria-label="Avance de abonos <?= esc($porcentaje) ?> por ciento">
        <span style="width: <?= esc($porcentaje) ?>%"></span>
    </div>

    <dl class="quote-details contract-details contract-economics">
        <div><dt>Total contractual vigente</dt><dd>S/ <?= number_format($montoVigenteAbonos, 2) ?></dd></div>
        <div><dt>Total abonado</dt><dd>S/ <?= number_format($abonado, 2) ?></dd></div>
        <div>
            <dt>Saldo pendiente</dt>
            <dd>
                <?php if ($saldo < 0): ?>
                    <strong>S/ <?= number_format(abs($saldo), 2) ?> a favor</strong>
                <?php elseif ($saldo === 0.0): ?>
                    <strong>S/ 0.00 · sin saldo pendiente</strong>
                <?php else: ?>
                    <strong>S/ <?= number_format($saldo, 2) ?></strong>
                <?php endif; ?>
            </dd>
        </div>
        <div><dt>Avance de abonos</dt><dd><strong><?= number_format($porcentaje, 1) ?> %</strong></dd></div>
        <div><dt>Faltante para el 50 %</dt><dd><?= $faltante50 > 0 ? 'S/ ' . number_format($faltante50, 2) : 'Cumplido' ?></dd></div>
        <div><dt>Faltante para el 100 %</dt><dd><?= $faltante100 > 0 ? 'S/ ' . number_format($faltante100, 2) : 'Sin saldo pendiente' ?></dd></div>
        <?php if ($excedente > 0): ?>
            <div><dt>Excedente a favor</dt><dd><strong>S/ <?= number_format($excedente, 2) ?></strong> · no se devuelve automáticamente</dd></div>
        <?php endif; ?>
    </dl>

    <?php if ($abonosDisponibles): ?>
    <h3>Tres momentos derivados de movimientos válidos</h3>
    <div class="contract-moments">
        <article>
            <small>Contrato original</small>
            <strong>S/ <?= number_format((float) ($resumen['total_original'] ?? $contrato['monto_total'] ?? 0), 2) ?></strong>
            <span><?= $fechaContrato !== '' ? esc(date('d/m/Y', strtotime($fechaContrato))) : 'Sin fecha' ?></span>
        </article>
        <article>
            <small>Después de adendas</small>
            <strong>S/ <?= number_format($montoVigenteAbonos, 2) ?></strong>
            <span>Impacto acumulado S/ <?= number_format((float) ($resumen['total_ajustes'] ?? 0), 2) ?></span>
        </article>
        <article>
            <small>Abonos válidos</small>
            <strong>S/ <?= number_format($abonado, 2) ?></strong>
            <span>
                <?php if ($primerAbono === null): ?>
                    Aún sin abonos
                <?php else: ?>
                    <?= esc(date('d/m/Y', strtotime($primerAbono['fecha_abono']))) ?>
                    <?php if ($ultimoAbono !== null && $ultimoAbono['id'] !== $primerAbono['id']): ?>
                        → <?= esc(date('d/m/Y', strtotime($ultimoAbono['fecha_abono']))) ?>
                    <?php endif; ?>
                <?php endif; ?>
            </span>
        </article>
    </div>
    <small>No se crean cuotas ficticias: los momentos se derivan del contrato, las adendas y los abonos realmente registrados.</small>

    <div class="panel-section-heading contract-abonos-heading">
        <h3>Historial de abonos</h3>
        <?php if ($puedeRegistrarAbonos): ?>
            <button type="button" class="button primary" data-open-dialog="abono-dialog">Registrar abono</button>
        <?php endif; ?>
    </div>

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
                                        <form action="<?= $urlAcciones . '/' . (int) $abono['id'] . '/corregir' ?>" method="post" class="form-compact">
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
                                        <form action="<?= $urlAcciones . '/' . (int) $abono['id'] . '/anular' ?>" method="post" class="form-compact">
                                            <?= csrf_field() ?>
                                            <label>Motivo de la anulación <input name="motivo_anulacion" minlength="5" maxlength="500" required></label>
                                            <button class="button secondary compact" type="submit">Anular abono</button>
                                        </form>
                                    </details>
                                <?php else: ?>
                                    <small><?= $estaCerrado ? 'Bloqueado por cierre' : 'Sin acciones' ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php endif; ?>
</section>

<?php if ($puedeRegistrarAbonos): ?>
<dialog id="abono-dialog" class="contract-modal" aria-labelledby="abono-dialog-title">
    <form class="quote-form contract-adjustment-form form-compact contract-modal-form" action="<?= $urlAbonos ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="abonos">
        <header class="contract-modal-head">
            <div>
                <h2 id="abono-dialog-title">Registrar abono</h2>
                <p>El abono se descuenta del saldo vigente y queda en el historial.</p>
            </div>
            <button type="button" class="contract-modal-close" data-close-dialog aria-label="Cerrar">&times;</button>
        </header>
        <div class="contract-modal-body">
            <dl class="quote-details contract-details">
                <div><dt>Importe vigente</dt><dd>S/ <?= number_format($montoVigenteAbonos, 2) ?></dd></div>
                <div><dt>Saldo actual</dt><dd>S/ <?= number_format($saldo, 2) ?></dd></div>
            </dl>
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
        </div>
        <footer class="contract-modal-foot">
            <button type="button" class="button secondary" data-close-dialog>Cancelar</button>
            <button class="button primary" type="submit">Registrar abono</button>
        </footer>
    </form>
</dialog>
<?php endif; ?>
<?php else: ?>
<section class="panel contract-panel" id="abonos">
    <h2>Abonos y saldos</h2>
    <p>No tienes permiso para ver los abonos ni los indicadores económicos de este contrato.</p>
</section>
<?php endif; ?>
