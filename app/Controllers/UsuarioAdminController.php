<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\Auditoria;
use App\Libraries\Notificaciones;
use App\Libraries\Text;
use Config\Database;

class UsuarioAdminController extends BaseController
{
    private const ROLES = ['Secretaria', 'Encargado', 'Fotografo', 'Produccion'];

    public function index()
    {
        if (! AdminAccess::can('usuarios.editar')) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $usuarios = Database::connect()->table('usuarios')
            ->select('id, nombre, usuario, cargo, rol, activo, debe_cambiar_password, creado_por, permisos_json')
            ->orderBy('nombre', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/usuarios/index', [
            'usuarios'    => $usuarios,
            'permissions' => AdminAccess::PERMISSIONS,
            'roles'       => self::ROLES,
            'esAdmin'     => AdminAccess::isAdmin(),
        ]);
    }

    public function crear()
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $rules = [
            'nombre'    => 'required|string|min_length[2]|max_length[100]',
            'usuario'   => 'required|alpha_numeric_punct|min_length[3]|max_length[50]',
            'cargo'     => 'required|string|min_length[2]|max_length[80]',
            'rol'       => 'required|in_list[' . implode(',', self::ROLES) . ']',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $password = (string) $this->request->getPost('password');
        $passwordLength = Text::length($password);
        if ($passwordLength < 10 || $passwordLength > 255) {
            return redirect()->back()->withInput()->with('error', 'La contraseña debe tener entre 10 y 255 caracteres.');
        }

        $permissions = AdminAccess::normalizePermissions($this->request->getPost('permisos'));

        $db = Database::connect();
        $exists = $db->table('usuarios')->where('usuario', trim($this->request->getPost('usuario')))->countAllResults();
        if ($exists > 0) {
            return redirect()->back()->withInput()->with('error', 'Ese nombre de usuario ya está registrado.');
        }

        $db->table('usuarios')->insert([
            'nombre'        => trim($this->request->getPost('nombre')),
            'usuario'       => trim($this->request->getPost('usuario')),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'cargo'         => trim($this->request->getPost('cargo')),
            'rol'           => $this->request->getPost('rol'),
            'permisos_json' => json_encode($permissions, JSON_THROW_ON_ERROR),
            'creado_por'    => (int) session()->get('id_usuario'),
            'activo'        => 1,
            'debe_cambiar_password' => 0,
        ]);
        $nuevoId = (int) $db->insertID();
        Auditoria::registrar('usuario_creado', 'usuario', $nuevoId, [
            'usuario' => trim($this->request->getPost('usuario')),
            'rol'     => $this->request->getPost('rol'),
        ]);
        Notificaciones::paraPermiso(
            'usuarios.editar',
            'usuario_creado',
            'Nueva cuenta del equipo',
            trim($this->request->getPost('nombre')) . ' · ' . $this->request->getPost('rol'),
            'admin/usuarios',
            'usuario',
            $nuevoId
        );

        return redirect()->to(base_url('admin/usuarios'))->with('mensaje', 'Cuenta del equipo creada.');
    }

    public function actualizar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $rules = [
            'nombre' => 'required|string|min_length[2]|max_length[100]',
            'cargo'  => 'required|string|min_length[2]|max_length[80]',
            'rol'    => 'required|in_list[' . implode(',', self::ROLES) . ']',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db = Database::connect();
        $usuario = $db->table('usuarios')->where('id', $id)->get()->getRowArray();
        if ($usuario === null) {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'No se encontró la cuenta.');
        }
        if ($usuario['rol'] === 'Dueno') {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'Las cuentas administrativas están protegidas.');
        }

        $permissions = AdminAccess::normalizePermissions($this->request->getPost('permisos'));

        $db->table('usuarios')->where('id', $id)->update([
            'nombre'        => trim($this->request->getPost('nombre')),
            'cargo'         => trim($this->request->getPost('cargo')),
            'rol'           => $this->request->getPost('rol'),
            'permisos_json' => json_encode($permissions, JSON_THROW_ON_ERROR),
        ]);
        Auditoria::registrar('usuario_actualizado', 'usuario', $id, [
            'usuario' => $usuario['usuario'],
            'rol'     => $this->request->getPost('rol'),
        ]);
        Notificaciones::crear(
            $id,
            'usuario_actualizado',
            'Tu cuenta fue actualizada',
            'Un administrador actualizó tu cargo, rol o permisos.',
            'admin/usuarios',
            'usuario',
            $id
        );

        return redirect()->to(base_url('admin/usuarios'))->with('mensaje', 'Cuenta actualizada.');
    }

    public function resetPassword(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        if ($id === 1) {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'La cuenta raíz (ID 1) está protegida.');
        }

        if ($id === (int) session()->get('id_usuario')) {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'Usa el cambio de contraseña para tu propia cuenta.');
        }

        $db = Database::connect();
        $usuario = $db->table('usuarios')->where('id', $id)->get()->getRowArray();
        if ($usuario === null || $usuario['rol'] === 'Dueno') {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'Esa cuenta está protegida.');
        }

        $claveTemporal = 'Tmp-' . strtoupper(bin2hex(random_bytes(4))) . '#' . random_int(1000, 9999);

        $db->table('usuarios')->where('id', $id)->update([
            'password_hash'         => password_hash($claveTemporal, PASSWORD_DEFAULT),
            'debe_cambiar_password' => 1,
        ]);
        Auditoria::registrar('password_restablecida', 'usuario', $id, [
            'usuario' => $usuario['usuario'],
        ]);
        Notificaciones::crear(
            $id,
            'password_restablecida',
            'Contraseña restablecida',
            'Un administrador generó una contraseña temporal. Deberás cambiarla al ingresar.',
            'admin/notificaciones',
            'usuario',
            $id
        );

        return redirect()->to(base_url('admin/usuarios'))->with('clave_temporal', [
            'usuario' => $usuario['usuario'],
            'clave'   => $claveTemporal,
        ]);
    }

    public function cambiarEstado(int $id)
    {
        if (! AdminAccess::can('usuarios.editar')) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        if ($id === 1) {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'La cuenta raíz (ID 1) está protegida y no se puede desactivar.');
        }

        if ($id === (int) session()->get('id_usuario')) {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'No puedes cambiar el estado de tu propia cuenta.');
        }

        $db = Database::connect();
        $usuario = $db->table('usuarios')->where('id', $id)->get()->getRowArray();
        if ($usuario === null || $usuario['rol'] === 'Dueno') {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'Esa cuenta está protegida.');
        }

        $nuevoEstado = (int) $usuario['activo'] === 1 ? 0 : 1;
        $db->table('usuarios')->where('id', $id)->update(['activo' => $nuevoEstado]);
        Auditoria::registrar($nuevoEstado === 1 ? 'usuario_activado' : 'usuario_desactivado', 'usuario', $id, [
            'usuario' => $usuario['usuario'],
        ]);
        Notificaciones::paraPermiso(
            'usuarios.editar',
            $nuevoEstado === 1 ? 'usuario_activado' : 'usuario_desactivado',
            $nuevoEstado === 1 ? 'Cuenta reactivada' : 'Cuenta desactivada',
            $usuario['usuario'] . ' · ' . $usuario['rol'],
            'admin/usuarios',
            'usuario',
            $id
        );

        return redirect()->to(base_url('admin/usuarios'))->with(
            'mensaje',
            $nuevoEstado === 1 ? 'Cuenta reactivada.' : 'Cuenta desactivada.'
        );
    }

    public function eliminar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        if ($id === 1) {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'La cuenta raíz (ID 1) está protegida y no se puede eliminar.');
        }

        if ($id === (int) session()->get('id_usuario')) {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        $db = Database::connect();
        $usuario = $db->table('usuarios')->where('id', $id)->get()->getRowArray();
        if ($usuario === null || (int) ($usuario['creado_por'] ?? 0) !== (int) session()->get('id_usuario')) {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'Solo puedes eliminar las cuentas que tú creaste.');
        }
        if ($usuario['rol'] === 'Dueno') {
            return redirect()->to(base_url('admin/usuarios'))->with('error', 'Las cuentas administrativas están protegidas.');
        }

        $db->table('usuarios')->where('id', $id)->delete();
        Auditoria::registrar('usuario_eliminado', 'usuario', $id, [
            'usuario' => $usuario['usuario'],
            'rol'     => $usuario['rol'],
        ]);
        Notificaciones::paraPermiso(
            'usuarios.editar',
            'usuario_eliminado',
            'Cuenta del equipo eliminada',
            $usuario['usuario'] . ' · ' . $usuario['rol'],
            'admin/usuarios',
            'usuario',
            $id
        );

        return redirect()->to(base_url('admin/usuarios'))->with('mensaje', 'Cuenta eliminada.');
    }
}
