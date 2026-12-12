<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    public function createApplication()
    {
        $app = require dirname(__DIR__).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        $connection = $app['config']['database.default'];
        $database = $app['config']['database.connections.'.$connection.'.database'];
        if (! $app->environment('testing') || ! ($connection === 'sqlite' && $database === ':memory:') && ! ($connection === 'mysql' && str_ends_with($database, '_test'))) {
            throw new \RuntimeException('Tests require isolated :memory: SQLite or a MySQL database ending in _test.');
        }

        return $app;
    }
}
