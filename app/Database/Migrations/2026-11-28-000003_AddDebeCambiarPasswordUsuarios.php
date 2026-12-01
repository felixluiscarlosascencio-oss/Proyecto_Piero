<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDebeCambiarPasswordUsuarios extends Migration
{
    public function up()
    {
        if ($this->db->fieldExists('debe_cambiar_password', 'usuarios')) {
            return;
        }

        $this->forge->addColumn('usuarios', [
            'debe_cambiar_password' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => false,
                'default'    => 0,
            ],
        ]);
    }

    public function down()
    {
        if ($this->db->fieldExists('debe_cambiar_password', 'usuarios')) {
            $this->forge->dropColumn('usuarios', 'debe_cambiar_password');
        }
    }
}
