<?php
$etapa = (string) ($etapa ?? 'solicitud');
$clases = [
    'solicitud'   => 'status-revision-sin_revisar',
    'revisada'    => 'status-revision-revisada',
    'borrador'    => 'status-borrador',
    'vigente'     => 'status-enviada',
    'vencida'     => 'status-vencida',
    'aceptada'    => 'status-aceptada',
    'contrato'    => 'status-convertida',
    'rechazada'   => 'status-rechazada',
    'reemplazada' => 'status-reemplazada',
];
$clase = $clases[$etapa] ?? 'status-borrador';
?>
<span class="status status-etapa <?= esc($clase, 'attr') ?>">
    <?php if ($etapa === 'vigente'): ?>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
    <?php endif; ?>
    <?= esc(\App\Models\CotizacionModel::etiquetaEtapa($etapa)) ?>
</span>
