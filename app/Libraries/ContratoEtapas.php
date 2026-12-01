<?php

namespace App\Libraries;

class ContratoEtapas
{
    public const ETAPAS = [
        'contrato'   => 'Contrato',
        'fotografia' => 'Fotografía',
        'edicion'    => 'Edición',
        'cuadros'    => 'Cuadros / anuarios',
        'entrega'    => 'Entrega',
    ];

    public static function inicializar($db, int $contratoId, ?string $fechaContrato = null): void
    {
        $fecha = $fechaContrato ?: date('Y-m-d H:i:s');
        $filas = [];

        foreach (array_keys(self::ETAPAS) as $codigo) {
            $completada = $codigo === 'contrato';
            $filas[] = [
                'contrato_id'    => $contratoId,
                'etapa_codigo'   => $codigo,
                'estado'         => $completada ? 'completada' : 'pendiente',
                'iniciado_en'    => $completada ? $fecha : null,
                'completado_en'  => $completada ? $fecha : null,
                'responsable_id' => null,
                'notas'          => null,
                'evidencia_url'  => null,
            ];
        }

        $db->table('contrato_etapas')->insertBatch($filas);
    }
}
