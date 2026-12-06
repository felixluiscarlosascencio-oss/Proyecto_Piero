<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDescripcionToPortafolios extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('descripcion', 'portafolios')) {
            $this->forge->addColumn('portafolios', [
                'descripcion' => ['type' => 'TEXT', 'null' => true],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('descripcion', 'portafolios')) {
            $this->forge->dropColumn('portafolios', 'descripcion');
        }
    }
}
