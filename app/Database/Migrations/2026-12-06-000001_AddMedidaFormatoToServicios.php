<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMedidaFormatoToServicios extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('medida', 'servicios')) {
            $this->forge->addColumn('servicios', [
                'medida' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            ]);
        }

        if (! $this->db->fieldExists('formato', 'servicios')) {
            $this->forge->addColumn('servicios', [
                'formato' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('formato', 'servicios')) {
            $this->forge->dropColumn('servicios', 'formato');
        }

        if ($this->db->fieldExists('medida', 'servicios')) {
            $this->forge->dropColumn('servicios', 'medida');
        }
    }
}
