<?php

namespace App\Database\Migrations;

use App\Libraries\ContratoEtapas;
use CodeIgniter\Database\Migration;

class CreateContratoEtapas extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('contrato_etapas')) {
            return;
        }

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'contrato_id'    => ['type' => 'INT', 'unsigned' => true],
            'etapa_codigo'   => ['type' => 'VARCHAR', 'constraint' => 20],
            'estado'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pendiente'],
            'iniciado_en'    => ['type' => 'DATETIME', 'null' => true],
            'completado_en'  => ['type' => 'DATETIME', 'null' => true],
            'responsable_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'notas'          => ['type' => 'TEXT', 'null' => true],
            'evidencia_url'  => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('contrato_id');
        $this->forge->addKey(['contrato_id', 'etapa_codigo'], false, true);
        $this->forge->createTable('contrato_etapas');

        $contratos = $this->db->table('contratos')
            ->select('id, creado_en, fecha_contrato')
            ->get()
            ->getResultArray();

        foreach ($contratos as $contrato) {
            $fecha = $contrato['creado_en'] ?: null;
            if ($fecha === null && ! empty($contrato['fecha_contrato'])) {
                $fecha = $contrato['fecha_contrato'] . ' 00:00:00';
            }
            ContratoEtapas::inicializar($this->db, (int) $contrato['id'], $fecha);
        }
    }

    public function down()
    {
        // Las etapas son historial operativo y se conservan.
    }
}
