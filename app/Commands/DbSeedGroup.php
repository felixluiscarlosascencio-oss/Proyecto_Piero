<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use Config\Database;
use Throwable;

/**
 * Ejecuta un seeder sobre un grupo de conexión concreto.
 *
 * Permite poblar `mysql_test` sin cambiar la conexión activa (`default`).
 * Ejemplo: php spark db:seed-group MasterDataSeeder -g mysql_test
 */
class DbSeedGroup extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'db:seed-group';
    protected $description = 'Ejecuta un seeder sobre el grupo de conexión indicado.';
    protected $usage       = 'db:seed-group <seeder> [-g group]';
    protected $arguments   = [
        'seeder' => 'Nombre del seeder (sin namespace).',
    ];
    protected $options = [
        '-g' => 'Grupo de conexión (por defecto: default).',
    ];

    public function run(array $params)
    {
        $seeder = array_shift($params);
        $group  = $params['g'] ?? CLI::getOption('g') ?? config(Database::class)->defaultGroup;

        if ($seeder === null || $seeder === '') {
            CLI::error('Indica el nombre del seeder.');

            return EXIT_ERROR;
        }

        try {
            $runner = new Seeder(config(Database::class), Database::connect($group));
            $runner->call($seeder);

            CLI::write("Seeder {$seeder} ejecutado en el grupo '{$group}'.", 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }
    }
}
