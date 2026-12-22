<?php

namespace App\Libraries;

/**
 * Comprueba si la base de datos activa ya tiene el esquema requerido.
 *
 * Permite informar una actualización pendiente sin lanzar excepciones de
 * base de datos y sin simular operaciones exitosas. No modifica el esquema.
 */
class SchemaCompat
{
    public const MSG_ABONOS = 'La funcionalidad de abonos requiere actualizar la base de datos (falta la tabla contrato_abonos). No se registró ni modificó ningún dato.';
    public const MSG_CIERRE = 'El cierre contractual requiere actualizar la base de datos (faltan columnas de cierre en contratos). No se modificó el contrato.';
    public const MSG_CANTIDAD = 'El ajuste de cantidad de alumnos requiere actualizar la base de datos (falta la columna cant_alumnos_vigente). No se registró ningún cambio.';

    public static function tieneAbonos($db): bool
    {
        return $db->tableExists('contrato_abonos');
    }

    public static function tieneCierre($db): bool
    {
        return $db->fieldExists('cerrado_en', 'contratos')
            && $db->fieldExists('cerrado_por', 'contratos')
            && $db->fieldExists('cierre_observacion', 'contratos');
    }

    public static function tieneCantidadVigente($db): bool
    {
        return $db->fieldExists('cant_alumnos_vigente', 'contratos');
    }

    public static function tienePdfAjuste($db): bool
    {
        return $db->fieldExists('pdf_generado_en', 'contrato_ajustes');
    }

    /**
     * @return list<string>
     */
    public static function pendientes($db): array
    {
        $pendientes = [];
        if (! self::tieneAbonos($db)) {
            $pendientes[] = 'Tabla contrato_abonos';
        }
        if (! self::tieneCantidadVigente($db)) {
            $pendientes[] = 'Columna contratos.cant_alumnos_vigente';
        }
        if (! self::tienePdfAjuste($db)) {
            $pendientes[] = 'Columna contrato_ajustes.pdf_generado_en';
        }
        if (! self::tieneCierre($db)) {
            $pendientes[] = 'Columnas de cierre en contratos';
        }

        return $pendientes;
    }
}
