<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Notificaciones persistentes por usuario y bitácora de auditoría inmutable.
 *
 * La auditoría se protege a nivel de motor con disparadores que impiden
 * UPDATE y DELETE sobre la tabla. La aplicación solo puede insertar.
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

        if (! $this->db->tableExists('auditoria')) {
            $this->forge->addField([
                'id'             => ['type' => 'INTEGER', 'auto_increment' => true],
                'usuario_id'     => ['type' => 'INTEGER', 'null' => true],
                'usuario_nombre' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'accion'         => ['type' => 'VARCHAR', 'constraint' => 80],
                'entidad'        => ['type' => 'VARCHAR', 'constraint' => 40],
                'entidad_id'     => ['type' => 'INTEGER', 'null' => true],
                'detalle'        => ['type' => 'TEXT', 'null' => true],
                'ip'             => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'creado_en'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('entidad');
            $this->forge->addKey('creado_en');
            $this->forge->createTable('auditoria');
        }

        // Inmutabilidad real: solo INSERT está permitido sobre auditoría.
        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->query(
                "CREATE TRIGGER IF NOT EXISTS auditoria_no_update BEFORE UPDATE ON auditoria "
                . "BEGIN SELECT RAISE(ABORT, 'La auditoria es inmutable'); END"
            );
            $this->db->query(
                "CREATE TRIGGER IF NOT EXISTS auditoria_no_delete BEFORE DELETE ON auditoria "
                . "BEGIN SELECT RAISE(ABORT, 'La auditoria es inmutable'); END"
            );
        }
    }

    public function down()
    {
        // Los registros de auditoría se conservan; solo se retiran los disparadores.
        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->query('DROP TRIGGER IF EXISTS auditoria_no_update');
            $this->db->query('DROP TRIGGER IF EXISTS auditoria_no_delete');
        }
    }
}
