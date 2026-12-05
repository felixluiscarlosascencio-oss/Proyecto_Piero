<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePortafoliosCatalog extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('portafolios')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'titulo'         => ['type' => 'VARCHAR', 'constraint' => 120],
                'categoria'      => ['type' => 'VARCHAR', 'constraint' => 60],
                'te_ofrecemos'   => ['type' => 'TEXT', 'null' => true],
                'obsequios'      => ['type' => 'TEXT', 'null' => true],
                'activo'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'orden'          => ['type' => 'INT', 'default' => 0],
                'creado_en'      => ['type' => 'DATETIME', 'null' => true],
                'actualizado_en' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('portafolios');
        }

        $columnas = [
            'portafolio_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'nivel'         => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'imagen'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'activo'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'orden'         => ['type' => 'INT', 'default' => 0],
        ];
        foreach ($columnas as $nombre => $definicion) {
            if (! $this->db->fieldExists($nombre, 'servicios')) {
                $this->forge->addColumn('servicios', [$nombre => $definicion]);
            }
        }

        if ($this->db->table('portafolios')->countAllResults() === 0) {
            $ahora = date('Y-m-d H:i:s');
            $this->db->table('portafolios')->insertBatch([
                [
                    'titulo'         => 'Cuadros Inicial',
                    'categoria'      => 'cuadros-inicial',
                    'te_ofrecemos'   => implode("\n", [
                        '02 locaciones (colegio y parque o playa). NO INCLUYE MOVILIDAD DEL PERSONAL EN SESIÓN EXTERIOR.',
                        'Duración de sesión de fotos aprox. 02 horas (varía de acuerdo a la cantidad de alumnos).',
                        'Toga para foto personalizada, NO PARA FOTO GRUPAL.',
                    ]),
                    'obsequios'      => implode("\n", [
                        'CUADRO FOTOGRAMA PARA DOCENTE.',
                        'REEL DEL VIDEO DETRÁS DE CÁMARA, SÓLO APLICA SI TU SESIÓN DE FOTOS ES ANTES DE OCTUBRE.',
                        'DRIVE DE TODAS LAS FOTOS QUE SE TOMAN, RECLAMAR AL MOMENTO DE ENTREGA DE PRODUCTO FINAL.',
                    ]),
                    'activo'         => 1,
                    'orden'          => 1,
                    'creado_en'      => $ahora,
                    'actualizado_en' => $ahora,
                ],
                [
                    'titulo'         => 'Cuadros Primaria y Secundaria',
                    'categoria'      => 'cuadros-primaria-secundaria',
                    'te_ofrecemos'   => null,
                    'obsequios'      => null,
                    'activo'         => 1,
                    'orden'          => 2,
                    'creado_en'      => $ahora,
                    'actualizado_en' => $ahora,
                ],
                [
                    'titulo'         => 'Anuarios',
                    'categoria'      => 'anuarios',
                    'te_ofrecemos'   => null,
                    'obsequios'      => null,
                    'activo'         => 1,
                    'orden'          => 3,
                    'creado_en'      => $ahora,
                    'actualizado_en' => $ahora,
                ],
            ]);
        }

        // Elimina únicamente los registros de prueba conocidos (ids 3 y 4).
        $basura = $this->db->table('servicios')
            ->whereIn('id', [3, 4])
            ->where('nombre_item LIKE', '%ehrttrtr%')
            ->get()
            ->getResultArray();
        foreach ($basura as $registro) {
            $this->db->table('servicios')->where('id', (int) $registro['id'])->delete();
        }

        $inicial = $this->db->table('portafolios')->where('categoria', 'cuadros-inicial')->get()->getRowArray();
        $servicio = $this->db->table('servicios')->where('id', 1)->get()->getRowArray();
        if ($inicial !== null && $servicio !== null) {
            $imagen = null;
            $galeria = json_decode((string) ($servicio['galeria_json'] ?? ''), true);
            if (is_array($galeria) && isset($galeria[0]) && is_string($galeria[0]) && $galeria[0] !== '') {
                $imagen = $galeria[0];
            }

            $this->db->table('servicios')->where('id', (int) $servicio['id'])->update([
                'portafolio_id' => (int) $inicial['id'],
                'nivel'         => 'Inicial',
                'imagen'        => ! empty($servicio['imagen']) ? $servicio['imagen'] : $imagen,
                'activo'        => 1,
                'orden'         => 0,
            ]);
        }
    }

    public function down()
    {
        // No se eliminan los datos de portafolios ni los servicios al revertir.
        foreach (['portafolio_id', 'nivel', 'imagen', 'activo', 'orden'] as $columna) {
            if ($this->db->fieldExists($columna, 'servicios')) {
                $this->forge->dropColumn('servicios', $columna);
            }
        }

        if ($this->db->tableExists('portafolios')) {
            $this->forge->dropTable('portafolios');
        }
    }
}
