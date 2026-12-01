<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAjusteAlumnos extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('ajuste_alumnos')) {
            return;
        }

        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'ajuste_id'       => ['type' => 'INT', 'unsigned' => true],
            'alumno_id'       => ['type' => 'INT', 'unsigned' => true],
            'precio_anterior' => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'precio_nuevo'    => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'delta'           => ['type' => 'DECIMAL', 'constraint' => '12,2'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('ajuste_id');
        $this->forge->addKey('alumno_id');
        $this->forge->addKey(['ajuste_id', 'alumno_id'], false, true);
        $this->forge->createTable('ajuste_alumnos');
    }

    public function down()
    {
        // El detalle es historial de auditoría y se conserva.
    }
}
