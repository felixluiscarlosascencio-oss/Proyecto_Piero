<?php

/**
 * Helper del panel administrativo: contadores del sidebar y campana.
 */

if (! function_exists('panel_contar_solicitudes_pendientes')) {
    /**
     * Solicitudes públicas pendientes de revisión. Disminuye en cuanto el
     * administrador las marca como revisadas o las convierte en cotización.
     */
    function panel_contar_solicitudes_pendientes(): int
    {
        static $total = null;
        if ($total !== null) {
            return $total;
        }

        try {
            $db = db_connect();
            if (! $db->tableExists('solicitudes_cotizacion')) {
                return $total = 0;
            }

            $total = (int) $db->table('solicitudes_cotizacion')
                ->where('codigo_cotizacion', null)
                ->whereIn('estado_revision', [
                    \App\Models\CotizacionModel::REVISION_SIN_REVISAR,
                    \App\Models\CotizacionModel::REVISION_EN_REVISION,
                ])
                ->countAllResults();
        } catch (\Throwable $exception) {
            $total = 0;
        }

        return $total;
    }
}

if (! function_exists('panel_notificaciones_no_leidas')) {
    function panel_notificaciones_no_leidas(): int
    {
        static $total = null;
        if ($total !== null) {
            return $total;
        }

        try {
            $db = db_connect();
            $usuarioId = (int) session()->get('id_usuario');
            if ($usuarioId < 1 || ! $db->tableExists('notificaciones')) {
                return $total = 0;
            }

            $total = (int) $db->table('notificaciones')
                ->where('usuario_id', $usuarioId)
                ->where('leida', 0)
                ->countAllResults();
        } catch (\Throwable $exception) {
            $total = 0;
        }

        return $total;
    }
}

if (! function_exists('panel_notificaciones')) {
    /**
     * @return list<array<string, mixed>>
     */
    function panel_notificaciones(int $limite = 8): array
    {
        try {
            $db = db_connect();
            $usuarioId = (int) session()->get('id_usuario');
            if ($usuarioId < 1 || ! $db->tableExists('notificaciones')) {
                return [];
            }

            return $db->table('notificaciones')
                ->where('usuario_id', $usuarioId)
                ->orderBy('leida', 'ASC')
                ->orderBy('creado_en', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit($limite)
                ->get()
                ->getResultArray();
        } catch (\Throwable $exception) {
            return [];
        }
    }
}
