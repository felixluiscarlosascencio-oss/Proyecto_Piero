<?php

namespace App\Controllers;

use App\Libraries\Auditoria;
use App\Libraries\Notificaciones;
use App\Libraries\Text;
use Config\Database;

class AuthController extends BaseController
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_WINDOW_SECONDS = 300;

    public function login()
    {
        if (session()->get('logged_in') === true) {
            return redirect()->to(base_url('admin/dashboard'));
        }

        return view('admin/login');
    }

    public function processLogin()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->to('/login')->with('error', 'Usuario o contraseña incorrectos.');
        }

        $throttler = service('throttler');
        $throttleKey = 'login-' . md5(strtolower($username) . '|' . $this->request->getIPAddress());

        if ($throttler->check($throttleKey, self::MAX_LOGIN_ATTEMPTS, self::LOGIN_WINDOW_SECONDS) === false) {
            return redirect()->to('/login')
                ->with('error', 'Demasiados intentos. Espera unos minutos antes de volver a intentarlo.');
        }

        $db = Database::connect();
        $user = $db->table('usuarios')->where('usuario', $username)->get()->getRowArray();

        if ($user === null || ! password_verify($password, (string) ($user['password_hash'] ?? ''))) {
            Auditoria::registrar('login_fallido', 'usuario', null, [
                'usuario_intentado' => $username,
            ], null, 'Sistema');

            return redirect()->to('/login')->with('error', 'Usuario o contraseña incorrectos.');
        }

        if ((int) ($user['activo'] ?? 0) !== 1) {
            return redirect()->to('/login')->with('error', 'El usuario se encuentra inactivo.');
        }

        $throttler->remove($throttleKey);
        session()->regenerate(true);

        $userId = (int) ($user['id'] ?? 0);
        if ($userId > 0) {
            $db->table('usuarios')->where('id', $userId)->update([
                'ultimo_acceso' => date('Y-m-d H:i:s'),
            ]);
        }

        $permisos = json_decode((string) ($user['permisos_json'] ?? 'null'), true);
        Auditoria::registrar('sesion_iniciada', 'usuario', $userId, [], $userId, (string) ($user['usuario'] ?? 'Usuario'));

        session()->set([
            'id_usuario' => $userId,
            'usuario'    => $user['usuario'],
            'username'   => $user['usuario'],
            'nombre'     => ($user['nombre'] ?? '') !== '' ? $user['nombre'] : $user['usuario'],
            'cargo'      => $user['cargo'] ?? '',
            'rol'        => $user['rol'],
            'permisos'   => is_array($permisos) ? $permisos : null,
            'isLoggedIn' => true,
            'logged_in'  => true,
        ]);

        if ((int) ($user['debe_cambiar_password'] ?? 0) === 1) {
            return redirect()->to(base_url('admin/cambiar-password'))
                ->with('error', 'Debes cambiar la contraseña temporal antes de continuar.');
        }

        return redirect()->to(base_url('admin/dashboard'));
    }

    public function mostrarCambioPassword()
    {
        if (session()->get('logged_in') !== true) {
            return redirect()->to(base_url('login'));
        }

        return view('admin/cambiar_password');
    }

    public function cambiarPassword()
    {
        if (session()->get('logged_in') !== true) {
            return redirect()->to(base_url('login'));
        }

        $actual = (string) $this->request->getPost('password_actual');
        $nueva = (string) $this->request->getPost('password_nueva');
        $confirmacion = (string) $this->request->getPost('password_confirmacion');
        $longitud = Text::length($nueva);

        if ($longitud < 10
            || $longitud > 255
            || $nueva !== $confirmacion
            || $nueva === $actual) {
            return redirect()->to(base_url('admin/cambiar-password'))
                ->with('error', 'La nueva contraseña debe tener al menos 10 caracteres, coincidir con la confirmación y ser distinta de la actual.');
        }

        $db = Database::connect();
        $userId = (int) session()->get('id_usuario');
        $user = $db->table('usuarios')->where('id', $userId)->get()->getRowArray();

        if ($user === null || ! password_verify($actual, (string) ($user['password_hash'] ?? ''))) {
            return redirect()->to(base_url('admin/cambiar-password'))
                ->with('error', 'La contraseña temporal o actual no es correcta.');
        }

        $db->table('usuarios')->where('id', $userId)->update([
            'password_hash'         => password_hash($nueva, PASSWORD_DEFAULT),
            'debe_cambiar_password' => 0,
        ]);

        session()->regenerate();

        Auditoria::registrar('password_cambiada', 'usuario', $userId, [], $userId, (string) ($user['usuario'] ?? 'Usuario'));
        Notificaciones::crear(
            $userId,
            'password_cambiada',
            'Contraseña actualizada',
            'Tu contraseña de acceso al panel fue actualizada correctamente.',
            'admin/notificaciones',
            'usuario',
            $userId
        );

        return redirect()->to(base_url('admin/dashboard'))->with('mensaje', 'Contraseña actualizada.');
    }

    public function logout()
    {
        Auditoria::registrar('sesion_cerrada', 'usuario', (int) session()->get('id_usuario'));
        session()->destroy();

        return redirect()->to('/login');
    }
}
