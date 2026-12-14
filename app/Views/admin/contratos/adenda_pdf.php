<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { color: #222; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        h1 { color: #9c7512; font-size: 22px; margin-bottom: 4px; }
        h2 { border-bottom: 1px solid #ccc; font-size: 14px; margin: 20px 0 8px; padding-bottom: 4px; }
        p { margin: 5px 0; }
        table { border-collapse: collapse; margin-top: 8px; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 7px; text-align: left; }
        th { background: #f2f2f2; width: 32%; }
        .meta { color: #555; margin-bottom: 18px; }
        .total { font-size: 13px; font-weight: bold; text-align: right; }
        .signatures { margin-top: 70px; width: 100%; }
        .signatures td { border: 0; padding: 8px 18px; text-align: center; vertical-align: bottom; width: 50%; }
        .signature-line { border-top: 1px solid #555; padding-top: 7px; }
    </style>
</head>
<body>
    <?php
    $codigoContrato = (string) ($contrato['codigo'] ?: ($contrato['numero_contrato'] ?: '#' . $contrato['id']));
    $codigoAdenda = (string) (($ajuste['codigo'] ?? '') ?: ('ADE-' . $ajuste['id']));
    $etiquetasTipo = [
        'alumno_alta'      => 'Alta de alumno',
        'alumno_retiro'    => 'Retiro de alumno',
        'alumno_excepcion' => 'Excepción de monto por alumno',
        'alumnos_cantidad' => 'Variación de cantidad de alumnos',
        'alumnos'          => 'Variación de cantidad de alumnos (anterior)',
        'persona'          => 'Cambio de persona encargada',
        'servicio'         => 'Servicio adicional / ajuste',
        'recargo'          => 'Recargo (anterior)',
    ];
    $impacto = (float) ($ajuste['impacto_financiero'] ?? 0);
    ?>
    <h1>PIERO PRODUCCIONES</h1>
    <p><strong>ADENDA <?= esc($codigoAdenda) ?></strong></p>
    <p class="meta">Documento independiente del contrato <?= esc($codigoContrato) ?>. No sobrescribe el contrato original.</p>

    <table>
        <tr><th>Contrato</th><td><?= esc($codigoContrato) ?></td></tr>
        <tr><th>Institución</th><td><?= esc($contrato['nombre_colegio'] ?? 'Sin especificar') ?></td></tr>
        <tr><th>Promoción / sección</th><td><?= esc($contrato['nombre_seccion'] ?? 'Sin especificar') ?></td></tr>
        <tr><th>Adenda</th><td><?= esc($codigoAdenda) ?></td></tr>
        <tr><th>Fecha de registro</th><td><?= esc(! empty($ajuste['creado_en']) ? date('d/m/Y H:i', strtotime($ajuste['creado_en'])) : 'Sin fecha') ?></td></tr>
        <tr><th>Tipo</th><td><?= esc($etiquetasTipo[$ajuste['tipo'] ?? ''] ?? ucfirst((string) ($ajuste['tipo'] ?? ''))) ?></td></tr>
        <tr><th>Motivo</th><td><?= esc($ajuste['motivo'] ?? '') ?></td></tr>
        <tr><th>Registrado por</th><td><?= esc(($creadoPor['nombre'] ?? '') ?: (($creadoPor['usuario'] ?? '') ?: 'Sin especificar')) ?></td></tr>
    </table>

    <h2>Detalle de la adenda</h2>
    <table>
        <?php if (($ajuste['tipo'] ?? '') === 'alumnos_cantidad'): ?>
            <tr><th>Cantidad anterior</th><td><?= esc($detalle['cantidad_anterior'] ?? '') ?></td></tr>
            <tr><th>Cantidad nueva</th><td><?= esc($detalle['cantidad_nueva'] ?? '') ?></td></tr>
            <tr><th>Diferencia</th><td><?= esc($detalle['delta'] ?? '') ?> alumnos</td></tr>
            <tr><th>Precio unitario acordado</th><td>S/ <?= number_format((float) ($detalle['precio_unitario'] ?? 0), 2) ?></td></tr>
        <?php elseif (($ajuste['tipo'] ?? '') === 'persona'): ?>
            <tr><th>Persona anterior</th><td><?= esc($detalle['persona_anterior'] ?? '') ?></td></tr>
            <tr><th>Teléfono anterior</th><td><?= esc($detalle['telefono_anterior'] ?? '') ?></td></tr>
            <tr><th>Persona nueva</th><td><?= esc($detalle['persona_nueva'] ?? '') ?></td></tr>
            <tr><th>Teléfono nuevo</th><td><?= esc($detalle['telefono_nuevo'] ?? '') ?></td></tr>
        <?php elseif (($ajuste['tipo'] ?? '') === 'servicio'): ?>
            <tr><th>Servicio</th><td><?= esc($detalle['servicio'] ?? '') ?></td></tr>
            <tr><th>Importe del servicio</th><td>S/ <?= number_format((float) ($detalle['monto_servicio'] ?? 0), 2) ?></td></tr>
            <tr><th>Ajuste adicional</th><td>S/ <?= number_format((float) ($detalle['ajuste_extra'] ?? 0), 2) ?></td></tr>
        <?php elseif (in_array(($ajuste['tipo'] ?? ''), ['alumno_alta', 'alumno_retiro', 'alumno_excepcion'], true)): ?>
            <tr><th>Alumno</th><td><?= esc($detalle['alumno'] ?? '') ?></td></tr>
            <tr><th>Acción</th><td><?= esc($detalle['accion'] ?? '') ?></td></tr>
            <?php if (isset($detalle['monto'])): ?><tr><th>Monto</th><td>S/ <?= number_format((float) $detalle['monto'], 2) ?></td></tr><?php endif; ?>
            <?php if (isset($detalle['monto_descontado'])): ?><tr><th>Monto descontado</th><td>S/ <?= number_format((float) $detalle['monto_descontado'], 2) ?></td></tr><?php endif; ?>
            <?php if (isset($detalle['precio_anterior'], $detalle['precio_nuevo'])): ?>
                <tr><th>Precio anterior</th><td>S/ <?= number_format((float) $detalle['precio_anterior'], 2) ?></td></tr>
                <tr><th>Precio nuevo</th><td>S/ <?= number_format((float) $detalle['precio_nuevo'], 2) ?></td></tr>
            <?php endif; ?>
        <?php else: ?>
            <tr><th>Detalle</th><td><pre style="white-space: pre-wrap; margin: 0;"><?= esc(json_encode($detalle, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre></td></tr>
        <?php endif; ?>
    </table>
    <p class="total">Impacto financiero: S/ <?= number_format($impacto, 2) ?></p>

    <h2>Condiciones</h2>
    <p>El contrato <?= esc($codigoContrato) ?> conserva sus condiciones originales. Esta adenda registra únicamente el cambio descrito y su impacto económico. El monto vigente y el saldo se calculan con la suma de adendas y los abonos válidos registrados.</p>

    <table class="signatures">
        <tr>
            <td><div class="signature-line">Piero Producciones</div></td>
            <td><div class="signature-line"><?= esc($contrato['persona_encargada'] ?: 'Representante de la institución') ?></div></td>
        </tr>
    </table>
</body>
</html>
