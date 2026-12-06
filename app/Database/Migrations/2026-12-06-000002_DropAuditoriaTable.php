<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DropAuditoriaTable extends Migration
{
    public function up()
    {
        $this->db->query('DROP TRIGGER IF EXISTS auditoria_no_update');
        $this->db->query('DROP TRIGGER IF EXISTS auditoria_no_delete');
        $this->db->query('DROP TABLE IF EXISTS auditoria');
    }

    public function down()
    {
        // La auditoría se retiró del sistema; no se recrea.
    }
}
