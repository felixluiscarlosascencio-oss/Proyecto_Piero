<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Notificaciones persistentes por usuario.
 */
class CreateNotificacionesAndAuditoria extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('notificaciones')) {
            $this->forge->addField([
                'id'          => ['type' => 'INTEGER', 'auto_increment' => true],
                'usuario_id'  => ['type' => 'INTEGER', 'null' => true],
                'tipo'        => ['type' => 'VARCHAR', 'constraint' => 50],
                'titulo'      => ['type' => 'VARCHAR', 'constraint' => 160],
                'mensaje'     => ['type' => 'TEXT', 'null' => true],
                'enlace'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'entidad'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'entidad_id'  => ['type' => 'INTEGER', 'null' => true],
                'leida'       => ['type' => 'INTEGER', 'constraint' => 1, 'default' => 0],
                'leida_en'    => ['type' => 'DATETIME', 'null' => true],
                'creado_en'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('usuario_id');
            $this->forge->addKey('leida');
            $this->forge->createTable('notificaciones');
        }

    }

    public function down()
    {
        // La tabla de notificaciones se conserva por compatibilidad con datos existentes.
    }
}
