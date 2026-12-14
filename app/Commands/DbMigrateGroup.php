<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\MigrationRunner;
use Config\Database;
use Config\Migrations;
use Throwable;

/**
 * Ejecuta las migraciones sobre un grupo de conexión concreto.
 *
 * `spark migrate -g` en CI 4.7 solo cambia el filtro de historial, pero
 * mantiene la conexión por defecto. Este comando construye el runner con
 * la conexión real del grupo indicado.
 *
 * Ejemplo: php spark db:migrate-group -g mysql_test
 */
class DbMigrateGroup extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'db:migrate-group';
    protected $description = 'Ejecuta las migraciones en el grupo de conexión indicado.';
    protected $usage       = 'db:migrate-group [-g group]';
    protected $options     = [
        '-g' => 'Grupo de conexión (por defecto: default).',
    ];

    public function run(array $params)
    {
        $group = $params['g'] ?? CLI::getOption('g') ?? config(Database::class)->defaultGroup;

        try {
            $runner = new MigrationRunner(config(Migrations::class), $group);

            if (! $runner->latest()) {
                CLI::error('Las migraciones no se completaron correctamente.');

                return EXIT_ERROR;
            }

            CLI::write("Migraciones ejecutadas en el grupo '{$group}'.", 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }
    }
}
