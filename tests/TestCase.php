<?php

namespace Tests;

use App\Support\Testing\DatabaseSafety;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Guard before any database-refreshing trait can migrate or truncate.
     */
    protected function setUpTraits()
    {
        $this->guardDatabase();

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->guardDatabase();
    }

    private function guardDatabase(): void
    {
        $driver = (string) config('database.default');
        $database = (string) config("database.connections.{$driver}.database");

        DatabaseSafety::assertSafe(app()->environment(), $driver, $database);
    }
}
