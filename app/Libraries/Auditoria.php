<?php

namespace App\Libraries;

use Throwable;

/**
 * Bitácora de auditoría de solo inserción.
 *
 * La tabla está protegida con disparadores de base de datos que rechazan
 * UPDATE y DELETE. Esta clase nunca modifica registros existentes.
 */
class Auditoria
{
    /**
     * @param array<string, mixed> $detalle
     */
    public static function registrar(
        string $accion,
        string $entidad,
        ?int $entidadId = null,
        array $detalle = [],
        ?int $usuarioId = null,
        ?string $usuarioNombre = null
    ): void {
        try {
            $db = db_connect();
            if (! $db->tableExists('auditoria')) {
                return;
            }

            $request = service('request');
            $ip = null;
            if ($request !== null && method_exists($request, 'getIPAddress')) {
                $ip = $request->getIPAddress();
            }

            $db->table('auditoria')->insert([
                'usuario_id'     => $usuarioId ?? (int) session()->get('id_usuario'),
                'usuario_nombre' => mb_substr(
                    $usuarioNombre ?? (string) (session()->get('nombre') ?: session()->get('usuario') ?: 'Sistema'),
                    0,
                    150
                ),
                'accion'         => mb_substr($accion, 0, 80),
                'entidad'        => mb_substr($entidad, 0, 40),
                'entidad_id'     => $entidadId,
                'detalle'        => $detalle === [] ? null : json_encode($detalle, JSON_UNESCAPED_UNICODE),
                'ip'             => $ip,
                'creado_en'      => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $exception) {
            log_message('error', 'No se pudo registrar la auditoría: ' . $exception->getMessage());
        }
    }

    /**
     * Registros recientes para la vista de auditoría.
     *
     * @return list<array<string, mixed>>
     */
    public static function recientes(int $limite = 100): array
    {
        try {
            $db = db_connect();
            if (! $db->tableExists('auditoria')) {
                return [];
            }

            return $db->table('auditoria')
                ->orderBy('creado_en', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit($limite)
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            log_message('error', 'No se pudo leer la auditoría: ' . $exception->getMessage());

            return [];
        }
    }
}
