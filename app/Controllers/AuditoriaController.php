<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\Auditoria;

class AuditoriaController extends BaseController
{
    public function index()
    {
        if (! AdminAccess::isAdmin()) {
            return $this->sinPermiso('Solo el administrador puede consultar la auditoría.');
        }

        return view('admin/auditoria/index', [
            'registros' => Auditoria::recientes(300),
        ]);
    }
}
