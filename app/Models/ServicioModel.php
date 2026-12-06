<?php

namespace App\Models;

use CodeIgniter\Model;

class ServicioModel extends Model
{
    protected $table            = 'servicios';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'nombre_item',
        'descripcion',
        'detalle_largo',
        'galeria_json',
        'etiqueta_destacada',
        'medida',
        'formato',
        'precio_interno',
        'portafolio_id',
        'nivel',
        'imagen',
        'activo',
        'orden',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'nombre_item'    => 'required|string|min_length[2]|max_length[100]',
        'medida'         => 'permit_empty|string|max_length[100]',
        'formato'        => 'permit_empty|string|max_length[100]',
        'precio_interno' => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[99999999.99]',
        'portafolio_id'  => 'required|integer|greater_than[0]',
        'nivel'          => 'permit_empty|in_list[Inicial,Primaria,Secundaria,General]',
        'activo'         => 'permit_empty|in_list[0,1]',
        'orden'          => 'permit_empty|integer',
    ];
}
