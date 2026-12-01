<?php

namespace App\Libraries;

class AdminAccess
{
    /**
     * Catálogo único de permisos. No duplicar esta lista en controladores.
     */
    public const PERMISSIONS = [
        'cotizaciones.ver'      => 'Ver cotizaciones',
        'cotizaciones.eliminar' => 'Solicitar eliminación de cotizaciones',
        'contratos.ver'         => 'Ver contratos',
        'contratos.editar'      => 'Editar contratos',
        'usuarios.editar'       => 'Administrar cuentas del equipo',
    ];

    private const DEFAULT_PERMISSIONS = [
        'Secretaria' => ['cotizaciones.ver', 'cotizaciones.eliminar', 'contratos.ver', 'contratos.editar'],
        'Encargado'  => ['cotizaciones.ver', 'cotizaciones.eliminar', 'contratos.ver', 'contratos.editar'],
        'Fotografo'  => ['cotizaciones.ver', 'contratos.ver'],
        'Produccion' => ['cotizaciones.ver', 'contratos.ver', 'contratos.editar'],
    ];

    public static function isAdmin(): bool
    {
        return session()->get('rol') === 'Dueno';
    }

    public static function normalizePermissions($permissions): array
    {
        if (! is_array($permissions)) {
            return [];
        }

        $permissions = array_filter($permissions, 'is_string');

        return array_values(array_intersect(array_unique($permissions), array_keys(self::PERMISSIONS)));
    }

    public static function can(string $permission): bool
    {
        if (self::isAdmin()) {
            return true;
        }

        $permissions = session()->get('permisos');
        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true);
        }

        // Un array vacío significa "sin permisos específicos": se usan los
        // permisos predeterminados del rol para no dejar cuentas bloqueadas.
        if (is_array($permissions) && $permissions !== []) {
            return in_array($permission, $permissions, true);
        }

        $role = (string) session()->get('rol');

        return in_array($permission, self::DEFAULT_PERMISSIONS[$role] ?? [], true);
    }
}
