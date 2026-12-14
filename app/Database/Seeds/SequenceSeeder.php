<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Inicializa los consecutivos documentales del año en curso.
 *
 * Idempotente: no modifica una secuencia existente (evita reutilizar
 * códigos ya emitidos). Para una instalación limpia crea SOL/COT/CON/ADE
 * con `ultimo = 0`.
 */
class SequenceSeeder extends Seeder
{
    public function run()
    {
        $anio = (int) date('Y');

        foreach (['SOL', 'COT', 'CON', 'ADE'] as $tipo) {
            $existente = $this->db->table('documentos_secuencia')
                ->where('tipo', $tipo)
                ->where('anio', $anio)
                ->get()
                ->getRowArray();

            if ($existente !== null) {
                continue;
            }

            $this->db->table('documentos_secuencia')->insert([
                'tipo'   => $tipo,
                'anio'   => $anio,
                'ultimo' => 0,
            ]);
        }
    }
}
