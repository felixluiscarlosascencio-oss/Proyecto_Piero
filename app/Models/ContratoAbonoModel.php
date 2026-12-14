<?php

namespace App\Models;

use CodeIgniter\Model;

class ContratoAbonoModel extends Model
{
    protected $table            = 'contrato_abonos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'contrato_id',
        'fecha_abono',
        'monto',
        'usuario_id',
        'observacion',
        'estado',
        'huella',
        'anulado_en',
        'anulado_por',
        'motivo_anulacion',
        'reemplaza_abono_id',
        'creado_en',
    ];

    protected $useTimestamps = false;

    /**
     * @return list<array<string,mixed>>
     */
    public function porContrato(int $contratoId): array
    {
        return $this->db->table('contrato_abonos a')
            ->select('a.*, u.nombre AS usuario_nombre, u.usuario AS usuario_cuenta')
            ->join('usuarios u', 'u.id = a.usuario_id', 'left')
            ->where('a.contrato_id', $contratoId)
            ->orderBy('a.fecha_abono', 'DESC')
            ->orderBy('a.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function totalValido(int $contratoId): float
    {
        $fila = $this->db->table('contrato_abonos')
            ->selectSum('monto', 'total')
            ->where('contrato_id', $contratoId)
            ->where('estado', 'valido')
            ->get()
            ->getRowArray();

        return round((float) ($fila['total'] ?? 0), 2);
    }
}
