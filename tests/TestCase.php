<?php

namespace Lunar\Nestedset\Tests;

use Illuminate\Support\Facades\DB;
use Lunar\Nestedset\NestedSetServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            NestedSetServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        $connection = env('DB_CONNECTION', 'testbench');

        $app['config']->set('database.default', $connection);

        $app['config']->set('database.connections.testbench', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => 'prfx_',
        ]);

        $app['config']->set('database.connections.mysql', [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'nestedset'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'prefix' => 'prfx_',
        ]);

        $app['config']->set('database.connections.pgsql', [
            'driver' => 'pgsql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'nestedset'),
            'username' => env('DB_USERNAME', 'postgres'),
            'password' => env('DB_PASSWORD', ''),
            'prefix' => 'prfx_',
        ]);
    }

    /**
     * Realign an auto-increment sequence after seeding rows with explicit ids.
     *
     * MySQL and SQLite advance the sequence automatically; PostgreSQL does not.
     */
    protected function resetAutoIncrement(string $table): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        $prefixed = $connection->getTablePrefix().$table;
        $max = (int) $connection->table($table)->max('id');

        $connection->statement(
            "SELECT setval(pg_get_serial_sequence(?, 'id'), ?)",
            [$prefixed, max($max, 1)]
        );
    }
}
