<?php

namespace App\Models;

use CodeIgniter\Model;

class PortafolioModel extends Model
{
    protected $table            = 'portafolios';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'titulo',
        'categoria',
        'descripcion',
        'te_ofrecemos',
        'obsequios',
        'condiciones',
        'imagen',
        'activo',
        'orden',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'creado_en';
    protected $updatedField  = 'actualizado_en';
    protected $dateFormat    = 'datetime';

    protected $validationRules = [
        'titulo'    => 'required|string|min_length[2]|max_length[120]',
        'categoria' => 'required|in_list[cuadros-inicial,cuadros-primaria-secundaria,anuarios]',
        'activo'    => 'permit_empty|in_list[0,1]',
        'orden'     => 'permit_empty|integer',
    ];
}
