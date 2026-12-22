<?php

namespace App\Libraries;

class AdminAccess
{
    /**
     * Cargos visibles en el panel. "Otro" habilita un texto libre.
     */
    public const CARGOS = [
        'Camarógrafo',
        'Asistente',
        'Editor',
        'Sonidista',
        'Fotógrafo',
        'Otro',
    ];

    /**
     * Catálogo de permisos agrupados por módulo visible en el panel.
     *
     * @var array<string, array{label: string, permissions: array<string, string>}>
     */
    public const PERMISSION_GROUPS = [
        'dashboard' => [
            'label'       => 'Dashboard',
            'permissions' => [
                'dashboard.ver' => 'Dashboard',
            ],
        ],
        'cotizaciones' => [
            'label'       => 'Cotizaciones',
            'permissions' => [
                'cotizaciones.solicitudes' => 'Solicitudes recibidas',
                'cotizaciones.creadas'     => 'Cotizaciones creadas',
                'cotizaciones.vigentes'    => 'Cotizaciones vigentes',
                'cotizaciones.historial'   => 'Historial de versiones',
                'cotizaciones.eliminar'    => 'Solicitar eliminación de cotizaciones',
            ],
        ],
        'servicios' => [
            'label'       => 'Servicios',
            'permissions' => [
                'servicios.ver' => 'Servicios',
            ],
        ],
        'contratos' => [
            'label'       => 'Contratos',
            'permissions' => [
                'contratos.ver'    => 'Contratos',
                'contratos.editar' => 'Editar contratos y adendas',
                'contratos.cerrar' => 'Finalizar (cerrar) contratos',
            ],
        ],
        'abonos' => [
            'label'       => 'Abonos',
            'permissions' => [
                'abonos.ver'       => 'Ver abonos y saldos',
                'abonos.registrar' => 'Registrar abonos',
                'abonos.corregir'  => 'Anular y corregir abonos',
            ],
        ],
        'usuarios' => [
            'label'       => 'Usuarios',
            'permissions' => [
                'usuarios.ver' => 'Usuarios',
            ],
        ],
        'reportes' => [
            'label'       => 'Reportes',
            'permissions' => [
                'reportes.ver' => 'Reportes',
            ],
        ],
    ];

    /**
     * @return array<string, string>
     */
    public static function permissions(): array
    {
        $permissions = [];
        foreach (self::PERMISSION_GROUPS as $group) {
            foreach ($group['permissions'] as $permission => $label) {
                $permissions[$permission] = $label;
            }
        }

        return $permissions;
    }

    /**
     * @return list<string>
     */
    public static function permissionKeys(): array
    {
        return array_keys(self::permissions());
    }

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

        // Compatibilidad con permisos antiguos que ya no se muestran en la UI.
        $legacy = [
            'cotizaciones.ver' => ['cotizaciones.solicitudes', 'cotizaciones.creadas', 'cotizaciones.vigentes', 'cotizaciones.historial'],
            'usuarios.editar'  => ['usuarios.ver'],
        ];
        foreach ($legacy as $old => $replacements) {
            if (in_array($old, $permissions, true)) {
                $permissions = array_merge($permissions, $replacements);
            }
        }

        return array_values(array_intersect(array_unique($permissions), self::permissionKeys()));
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

        $permissions = self::normalizePermissions(is_array($permissions) ? $permissions : []);

        return in_array($permission, $permissions, true);
    }

    /**
     * @param list<string> $permissions
     */
    public static function canAny(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::can($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Primera sección habilitada para la cuenta, respetando el orden del menú.
     */
    public static function landingUrl(): string
    {
        if (self::isAdmin()) {
            return base_url('admin/dashboard');
        }

        $destinos = [
            'dashboard.ver'            => 'admin/dashboard',
            'cotizaciones.solicitudes' => 'admin/cotizaciones?vista=solicitudes',
            'cotizaciones.creadas'     => 'admin/cotizaciones?vista=creadas',
            'cotizaciones.vigentes'    => 'admin/cotizaciones/vigentes',
            'cotizaciones.historial'   => 'admin/cotizaciones/historial',
            'servicios.ver'            => 'admin/servicios',
            'contratos.ver'            => 'admin/contratos',
            'usuarios.ver'             => 'admin/usuarios',
            'reportes.ver'             => 'admin/reportes',
        ];

        foreach ($destinos as $permission => $path) {
            if (self::can($permission)) {
                return base_url($path);
            }
        }

        return base_url('admin/sin-acceso');
    }

    /**
     * Primera vista de Cotizaciones que la cuenta puede abrir.
     */
    public static function firstCotizacionPath(): ?string
    {
        $destinos = [
            'cotizaciones.solicitudes' => 'admin/cotizaciones?vista=solicitudes',
            'cotizaciones.creadas'     => 'admin/cotizaciones?vista=creadas',
            'cotizaciones.vigentes'    => 'admin/cotizaciones/vigentes',
            'cotizaciones.historial'   => 'admin/cotizaciones/historial',
        ];

        foreach ($destinos as $permission => $path) {
            if (self::can($permission)) {
                return base_url($path);
            }
        }

        return null;
    }
}
