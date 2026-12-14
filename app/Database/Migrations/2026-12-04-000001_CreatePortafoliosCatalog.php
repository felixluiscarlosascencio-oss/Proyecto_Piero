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

        // El catálogo inicial de portafolios se carga con MasterDataSeeder.
        // Las migraciones solo definen estructura.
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
