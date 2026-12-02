<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditoriaModel extends Model
{
    protected $table            = 'auditoria';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'usuario_id',
        'usuario_nombre',
        'accion',
        'entidad',
        'entidad_id',
        'detalle',
        'ip',
        'creado_en',
    ];

    protected $useTimestamps = false;
}
