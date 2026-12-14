<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Refuerza la integridad referencial para el destino MySQL 8.4 LTS.
 *
 * - RESTRICT en la cadena comercial (cotizaciones, contratos, etapas,
 *   adendas y alumnos): nunca se pierde trazabilidad.
 * - SET NULL en referencias de cuenta/auditoría/catálogo: el registro
 *   histórico se conserva aunque desaparezca el referenciado.
 * - No-op en SQLite: SQLite no permite agregar FKs con ALTER TABLE.
 *
 * Requiere una base limpia (sin huérfanos).
 */
class AddIntegrityConstraints extends Migration
{
    public function up()
    {
        if ($this->db->getPlatform() !== 'MySQLi') {
            return;
        }

        // Necesario para poder aplicar ON DELETE SET NULL.
        $this->makeNullable('solicitudes_admin', 'solicitado_por');

        // `notificaciones.usuario_id` se creó como INTEGER (con signo) y debe
        // coincidir exactamente con `usuarios.id` (INT UNSIGNED) para la FK.
        $this->makeUnsigned('notificaciones', 'usuario_id');

        // Trazabilidad comercial: RESTRICT.
        $this->addFk('solicitudes_cotizacion', 'cotizacion_origen_id', 'solicitudes_cotizacion', 'id', 'RESTRICT', 'fk_cotizacion_origen');
        $this->addFk('contratos', 'cotizacion_id', 'solicitudes_cotizacion', 'id', 'RESTRICT', 'fk_contratos_cotizacion');
        $this->addFk('contrato_etapas', 'contrato_id', 'contratos', 'id', 'RESTRICT', 'fk_etapas_contrato');
        $this->addFk('contrato_ajustes', 'contrato_id', 'contratos', 'id', 'RESTRICT', 'fk_ajustes_contrato');
        $this->addFk('alumnos', 'contrato_id', 'contratos', 'id', 'RESTRICT', 'fk_alumnos_contrato');
        $this->addFk('ajuste_alumnos', 'ajuste_id', 'contrato_ajustes', 'id', 'RESTRICT', 'fk_ajuste_alumnos_ajuste');
        $this->addFk('ajuste_alumnos', 'alumno_id', 'alumnos', 'id', 'RESTRICT', 'fk_ajuste_alumnos_alumno');

        // Cuenta, catálogo y auditoría: SET NULL.
        $this->addFk('servicios', 'portafolio_id', 'portafolios', 'id', 'SET NULL', 'fk_servicios_portafolio');
        $this->addFk('notificaciones', 'usuario_id', 'usuarios', 'id', 'SET NULL', 'fk_notificaciones_usuario');
        $this->addFk('eventos_comerciales', 'cotizacion_id', 'solicitudes_cotizacion', 'id', 'SET NULL', 'fk_eventos_cotizacion');
        $this->addFk('eventos_comerciales', 'contrato_id', 'contratos', 'id', 'SET NULL', 'fk_eventos_contrato');
        $this->addFk('eventos_comerciales', 'usuario_id', 'usuarios', 'id', 'SET NULL', 'fk_eventos_usuario');
        $this->addFk('solicitudes_admin', 'solicitado_por', 'usuarios', 'id', 'SET NULL', 'fk_solicitudes_admin_solicitante');
        $this->addFk('solicitudes_admin', 'resuelto_por', 'usuarios', 'id', 'SET NULL', 'fk_solicitudes_admin_resolutor');
    }

    public function down()
    {
        // Las restricciones no se eliminan automáticamente para no
        // comprometer la trazabilidad ya asegurada.
    }

    private function addFk(
        string $table,
        string $field,
        string $refTable,
        string $refField,
        string $onDelete,
        string $name
    ): void {
        if (! $this->db->tableExists($table)
            || ! $this->db->tableExists($refTable)
            || ! $this->columnExists($table, $field)) {
            return;
        }

        foreach ($this->db->getForeignKeyData($table) as $fk) {
            if (($fk->constraint_name ?? null) === $name) {
                return;
            }
        }

        // SQL explícito: Forge puede arrastrar estado de migraciones previas
        // cuando se ejecuta dentro del lote completo y fallar en silencio.
        $sql = sprintf(
            'ALTER TABLE `%s` ADD CONSTRAINT `%s` FOREIGN KEY (`%s`) REFERENCES `%s` (`%s`) ON DELETE %s ON UPDATE CASCADE',
            $table,
            $name,
            $field,
            $refTable,
            $refField,
            $onDelete
        );

        if ($this->db->query($sql) === false) {
            $error = $this->db->error();

            throw new \RuntimeException(sprintf(
                'No se pudo crear la FK %s: %s',
                $name,
                $error['message'] ?? 'error desconocido'
            ));
        }
    }

    /**
     * `fieldExists()` usa una caché que puede quedar obsoleta para columnas
     * creadas con `addColumn` en migraciones anteriores del mismo lote.
     */
    private function columnExists(string $table, string $field): bool
    {
        $row = $this->db->query(
            'SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            [$table, $field]
        )->getRow();

        return $row !== null;
    }

    private function makeNullable(string $table, string $field): void
    {
        if (! $this->db->tableExists($table) || ! $this->columnExists($table, $field)) {
            return;
        }

        $this->forge->modifyColumn($table, [
            $field => [
                'name'     => $field,
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
        ]);
    }

    private function makeUnsigned(string $table, string $field): void
    {
        if (! $this->db->tableExists($table) || ! $this->columnExists($table, $field)) {
            return;
        }

        $this->forge->modifyColumn($table, [
            $field => [
                'name'     => $field,
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
        ]);
    }
}
