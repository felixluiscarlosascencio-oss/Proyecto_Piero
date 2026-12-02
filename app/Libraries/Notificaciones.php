<?php

namespace App\Libraries;

use App\Models\NotificacionModel;
use Throwable;

/**
 * Creación centralizada de notificaciones persistentes.
 *
 * Nunca guarda datos sensibles: solo un título, un mensaje breve y un enlace
 * interno del panel. Si la tabla aún no existe (instalación nueva sin migrar)
 * la operación se ignora para no romper el flujo principal.
 */
class Notificaciones
{
    public static function crear(
        ?int $usuarioId,
        string $tipo,
        string $titulo,
        ?string $mensaje = null,
        ?string $enlace = null,
        ?string $entidad = null,
        ?int $entidadId = null
    ): void {
        if ($usuarioId === null || $usuarioId < 1) {
            return;
        }

        try {
            $db = db_connect();
            if (! $db->tableExists('notificaciones')) {
                return;
            }

            (new NotificacionModel())->insert([
                'usuario_id' => $usuarioId,
                'tipo'       => mb_substr($tipo, 0, 50),
                'titulo'     => mb_substr($titulo, 0, 160),
                'mensaje'    => $mensaje !== null ? mb_substr($mensaje, 0, 1000) : null,
                'enlace'     => $enlace,
                'entidad'    => $entidad,
                'entidad_id' => $entidadId,
                'leida'      => 0,
                'creado_en'  => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $exception) {
            log_message('error', 'No se pudo crear la notificación: ' . $exception->getMessage());
        }
    }

    /**
     * Notifica a todos los administradores activos.
     */
    public static function paraAdmins(
        string $tipo,
        string $titulo,
        ?string $mensaje = null,
        ?string $enlace = null,
        ?string $entidad = null,
        ?int $entidadId = null
    ): void {
        try {
            $db = db_connect();
            if (! $db->tableExists('notificaciones') || ! $db->tableExists('usuarios')) {
                return;
            }
            $admins = $db->table('usuarios')
                ->select('id')
                ->where('rol', 'Dueno')
                ->where('activo', 1)
                ->get()
                ->getResultArray();
            foreach ($admins as $admin) {
                self::crear((int) $admin['id'], $tipo, $titulo, $mensaje, $enlace, $entidad, $entidadId);
            }
        } catch (Throwable $exception) {
            log_message('error', 'No se pudieron notificar a los administradores: ' . $exception->getMessage());
        }
    }

    /**
     * Notifica a un permiso concreto (por ejemplo contratos.ver).
     */
    public static function paraPermiso(
        string $permiso,
        string $tipo,
        string $titulo,
        ?string $mensaje = null,
        ?string $enlace = null,
        ?string $entidad = null,
        ?int $entidadId = null
    ): void {
        try {
            $db = db_connect();
            if (! $db->tableExists('notificaciones') || ! $db->tableExists('usuarios')) {
                return;
            }
            foreach ($db->table('usuarios')
                ->select('id, rol, permisos_json')
                ->where('activo', 1)
                ->get()
                ->getResultArray() as $usuario) {
                if (self::usuarioTienePermiso($usuario, $permiso)) {
                    self::crear((int) $usuario['id'], $tipo, $titulo, $mensaje, $enlace, $entidad, $entidadId);
                }
            }
        } catch (Throwable $exception) {
            log_message('error', 'No se pudo notificar por permiso: ' . $exception->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $usuario
     */
    private static function usuarioTienePermiso(array $usuario, string $permiso): bool
    {
        if (($usuario['rol'] ?? '') === 'Dueno') {
            return true;
        }

        $permisos = $usuario['permisos_json'] ?? null;
        if (is_string($permisos)) {
            $permisos = json_decode($permisos, true);
        }
        if (is_array($permisos) && $permisos !== []) {
            return in_array($permiso, $permisos, true);
        }

        $porDefecto = [
            'Secretaria' => ['cotizaciones.ver', 'cotizaciones.eliminar', 'contratos.ver', 'contratos.editar'],
            'Encargado'  => ['cotizaciones.ver', 'cotizaciones.eliminar', 'contratos.ver', 'contratos.editar'],
            'Fotografo'  => ['cotizaciones.ver', 'contratos.ver'],
            'Produccion' => ['cotizaciones.ver', 'contratos.ver', 'contratos.editar'],
        ];

        return in_array($permiso, $porDefecto[(string) ($usuario['rol'] ?? '')] ?? [], true);
    }
}
