<?php

namespace App\Controllers;

use App\Models\NotificacionModel;

class NotificacionController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $usuarioId = (int) session()->get('id_usuario');

        $notificaciones = [];
        if ($db->tableExists('notificaciones')) {
            $notificaciones = $db->table('notificaciones')
                ->where('usuario_id', $usuarioId)
                ->orderBy('leida', 'ASC')
                ->orderBy('creado_en', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(200)
                ->get()
                ->getResultArray();
        }

        return view('admin/notificaciones/index', [
            'notificaciones' => $notificaciones,
        ]);
    }

    public function marcarLeida(int $id)
    {
        $db = db_connect();
        $usuarioId = (int) session()->get('id_usuario');

        if ($db->tableExists('notificaciones')) {
            $db->table('notificaciones')
                ->where('id', $id)
                ->where('usuario_id', $usuarioId)
                ->update([
                    'leida'    => 1,
                    'leida_en' => date('Y-m-d H:i:s'),
                ]);
        }

        $destino = $this->request->getPost('destino');
        if (is_string($destino) && str_starts_with($destino, 'admin/')) {
            return redirect()->to(base_url($destino));
        }

        return redirect()->back();
    }

    public function marcarTodas()
    {
        $db = db_connect();
        $usuarioId = (int) session()->get('id_usuario');

        if ($db->tableExists('notificaciones')) {
            $db->table('notificaciones')
                ->where('usuario_id', $usuarioId)
                ->where('leida', 0)
                ->update([
                    'leida'    => 1,
                    'leida_en' => date('Y-m-d H:i:s'),
                ]);
        }

        return redirect()->back()->with('mensaje', 'Todas las notificaciones fueron marcadas como leídas.');
    }
}
