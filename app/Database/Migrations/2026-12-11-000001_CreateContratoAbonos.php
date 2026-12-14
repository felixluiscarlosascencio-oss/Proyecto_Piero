<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Registro administrativo de abonos y cachés de cantidades.
 *
 * Solo agrega estructura: no elimina tablas ni columnas existentes.
 * Los abonos son un historial; las correcciones se hacen por anulación y
 * reemplazo, nunca por borrado silencioso.
 */
class CreateContratoAbonos extends Migration
{
    public function up()
    {
        if ($this->db->getPlatform() !== 'MySQLi') {
            return;
        }

        if (! $this->db->tableExists('contrato_abonos')) {
            $this->db->query(<<<'SQL'
CREATE TABLE `contrato_abonos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `contrato_id` int unsigned NOT NULL,
  `fecha_abono` date NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `usuario_id` int unsigned NULL,
  `observacion` varchar(500) NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'valido',
  `huella` char(64) NOT NULL,
  `anulado_en` datetime NULL,
  `anulado_por` int unsigned NULL,
  `motivo_anulacion` varchar(500) NULL,
  `reemplaza_abono_id` bigint unsigned NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contrato_abonos_huella_unique` (`huella`),
  KEY `contrato_abonos_contrato_estado_fecha` (`contrato_id`,`estado`,`fecha_abono`),
  KEY `contrato_abonos_usuario` (`usuario_id`),
  KEY `contrato_abonos_anulado_por` (`anulado_por`),
  KEY `contrato_abonos_reemplaza` (`reemplaza_abono_id`),
  CONSTRAINT `fk_contrato_abonos_contrato` FOREIGN KEY (`contrato_id`) REFERENCES `contratos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_contrato_abonos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_contrato_abonos_anulado_por` FOREIGN KEY (`anulado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_contrato_abonos_reemplaza` FOREIGN KEY (`reemplaza_abono_id`) REFERENCES `contrato_abonos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_contrato_abonos_monto` CHECK (`monto` > 0),
  CONSTRAINT `chk_contrato_abonos_estado` CHECK (`estado` IN ('valido','anulado'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
SQL);
        }

        if (! $this->columnExists('contratos', 'cant_alumnos_vigente')) {
            $this->db->query('ALTER TABLE `contratos` ADD COLUMN `cant_alumnos_vigente` int unsigned NOT NULL DEFAULT 0 AFTER `cant_alumnos_inicial`');
            $this->db->query('UPDATE `contratos` SET `cant_alumnos_vigente` = `cant_alumnos_inicial` WHERE `cant_alumnos_vigente` = 0');
        }

        if (! $this->columnExists('contrato_ajustes', 'pdf_generado_en')) {
            $this->db->query('ALTER TABLE `contrato_ajustes` ADD COLUMN `pdf_generado_en` datetime NULL AFTER `creado_en`');
        }
    }

    public function down()
    {
        if ($this->db->getPlatform() !== 'MySQLi') {
            return;
        }

        $this->db->query('DROP TABLE IF EXISTS `contrato_abonos`');

        if ($this->columnExists('contratos', 'cant_alumnos_vigente')) {
            $this->db->query('ALTER TABLE `contratos` DROP COLUMN `cant_alumnos_vigente`');
        }

        if ($this->columnExists('contrato_ajustes', 'pdf_generado_en')) {
            $this->db->query('ALTER TABLE `contrato_ajustes` DROP COLUMN `pdf_generado_en`');
        }
    }

    private function columnExists(string $table, string $field): bool
    {
        $row = $this->db->query(
            'SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            [$table, $field]
        )->getRow();

        return $row !== null;
    }
}
