<?php

namespace Tests\Feature;

use EllGreen\LaravelLoadFile\Laravel\Providers\LaravelLoadFileServiceProvider;
use Illuminate\Contracts\Config\Repository;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use PDO;
use Pdo\Mysql;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            LaravelLoadFileServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        /** @var Repository $config */
        $config = $app['config'];

        $config->set('database.default', 'mysql');

        $config->set('database.connections.mysql', [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', 3306),
            'database' => 'loadfile',
            'username' => 'loadfile',
            'password' => 'loadfile-testing',
            'options' => [
                // The PDO constant is deprecated as of PHP 8.5
                (PHP_VERSION_ID >= 80400 ? Mysql::ATTR_LOCAL_INFILE : PDO::MYSQL_ATTR_LOCAL_INFILE) => true,
            ],
        ]);
    }

    protected function defineDatabaseMigrations()
    {
        $this->loadMigrationsFrom(realpath(__DIR__.'/../migrations'));
    }
}
