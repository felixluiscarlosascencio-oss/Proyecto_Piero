<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Libraries\AdminAccess;
use Config\Database;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('logged_in') !== true) {
            return redirect()->to(base_url('login'))->with('error', 'Inicia sesión para acceder al panel.');
        }

        $userId = (int) session()->get('id_usuario');
        $usuario = $userId > 0
            ? Database::connect()->table('usuarios')
                ->select('id, activo, debe_cambiar_password')
                ->where('id', $userId)
                ->get()
                ->getRowArray()
            : null;

        if ($usuario === null || (int) $usuario['activo'] !== 1) {
            session()->remove([
                'id_usuario', 'usuario', 'username', 'nombre',
                'cargo', 'rol', 'permisos', 'isLoggedIn', 'logged_in',
            ]);

            return redirect()->to(base_url('login'))
                ->with('error', 'Tu cuenta fue desactivada. Contacta al administrador.');
        }

        $rutaCambio = trim((string) parse_url(base_url('admin/cambiar-password'), PHP_URL_PATH), '/');
        $rutaActual = trim($request->getUri()->getPath(), '/');

        if ((int) ($usuario['debe_cambiar_password'] ?? 0) === 1 && ! str_ends_with($rutaActual, $rutaCambio)) {
            return redirect()->to(base_url('admin/cambiar-password'))
                ->with('error', 'Debes cambiar la contraseña temporal antes de continuar.');
        }

        foreach ($arguments ?? [] as $argument) {
            if (! is_string($argument) || $argument === '') {
                continue;
            }
            if ($argument === 'admin' && ! AdminAccess::isAdmin()) {
                return redirect()->to(AdminAccess::landingUrl())->with('error', 'No tienes permisos para realizar esta acción.');
            }
            if ($argument !== 'admin' && ! AdminAccess::can($argument)) {
                return redirect()->to(AdminAccess::landingUrl())
                    ->with('error', 'No tienes permisos para acceder a esa sección.');
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
