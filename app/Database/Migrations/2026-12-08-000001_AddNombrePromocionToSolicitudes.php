<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNombrePromocionToSolicitudes extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('solicitudes_cotizacion')
            && ! $this->db->fieldExists('nombre_promocion', 'solicitudes_cotizacion')) {
            $this->forge->addColumn('solicitudes_cotizacion', [
                'nombre_promocion' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('solicitudes_cotizacion')
            && $this->db->fieldExists('nombre_promocion', 'solicitudes_cotizacion')) {
            $this->forge->dropColumn('solicitudes_cotizacion', 'nombre_promocion');
        }
    }
}
