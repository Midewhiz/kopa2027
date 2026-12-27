<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");
        if (! $app->environment('testing') || ! ($database === ':memory:' || str_ends_with((string) $database, '_test'))) {
            throw new \RuntimeException('Tests must use an isolated database ending in _test, or in-memory SQLite.');
        }

        return $app;
    }
}
