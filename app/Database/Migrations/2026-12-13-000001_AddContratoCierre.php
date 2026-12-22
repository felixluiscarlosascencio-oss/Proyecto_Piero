<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cierre contractual: solo agrega columnas de trazabilidad.
 *
 * No elimina tablas, columnas ni movimientos. Reutiliza `estado_contrato`
 * con el valor `Finalizado`. Los contratos ya finalizados conservan su
 * historial y quedan bloqueados a nivel de aplicación.
 */
class AddContratoCierre extends Migration
{
    public function up()
    {
        if ($this->db->getPlatform() !== 'MySQLi') {
            return;
        }

        if (! $this->columnExists('contratos', 'cerrado_en')) {
            $this->db->query('ALTER TABLE `contratos` ADD COLUMN `cerrado_en` datetime NULL AFTER `estado_contrato`');
        }

        if (! $this->columnExists('contratos', 'cerrado_por')) {
            $this->db->query('ALTER TABLE `contratos` ADD COLUMN `cerrado_por` int unsigned NULL AFTER `cerrado_en`');
        }

        if (! $this->columnExists('contratos', 'cierre_observacion')) {
            $this->db->query('ALTER TABLE `contratos` ADD COLUMN `cierre_observacion` varchar(500) NULL AFTER `cerrado_por`');
        }
    }

    public function down()
    {
        if ($this->db->getPlatform() !== 'MySQLi') {
            return;
        }

        if ($this->columnExists('contratos', 'cierre_observacion')) {
            $this->db->query('ALTER TABLE `contratos` DROP COLUMN `cierre_observacion`');
        }

        if ($this->columnExists('contratos', 'cerrado_por')) {
            $this->db->query('ALTER TABLE `contratos` DROP COLUMN `cerrado_por`');
        }

        if ($this->columnExists('contratos', 'cerrado_en')) {
            $this->db->query('ALTER TABLE `contratos` DROP COLUMN `cerrado_en`');
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        return $this->db->fieldExists($column, $table);
    }
}
