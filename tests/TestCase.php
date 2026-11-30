<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The only database the automated test suite is allowed to touch.
     */
    public const TESTING_DATABASE = 'syllabihub_test';

    /**
     * Database names that must never be reachable from an automated test.
     */
    public const FORBIDDEN_DATABASES = ['syllabihub_local', 'frrs_local', 'frrs_staging_copy'];

    /**
     * Run the safety guard before any test trait (RefreshDatabase,
     * DatabaseMigrations, DatabaseTruncation) can drop or migrate tables.
     */
    protected function setUpTraits()
    {
        $this->guardAgainstUnsafeTestingDatabase();

        return parent::setUpTraits();
    }

    /**
     * Fail closed unless the suite is pointed at the dedicated testing database.
     *
     * This runs after the application has booted but before any database
     * refreshing trait executes, so a misconfiguration can never truncate or
     * migrate the development or FRRS database.
     */
    protected function guardAgainstUnsafeTestingDatabase(): void
    {
        if (! app()->environment('testing')) {
            $this->abortUnsafeDatabase(
                'APP_ENV is "'.app()->environment().'" but automated tests require "testing".'
            );
        }

        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");
        $database = (string) config("database.connections.{$connection}.database");

        if ($driver !== 'mysql') {
            $this->abortUnsafeDatabase(
                "Database driver is \"{$driver}\" but the test suite requires \"mysql\" "
                .'(pdo_sqlite is not installed and SQLite would hide isolation mistakes).'
            );
        }

        if (in_array($database, self::FORBIDDEN_DATABASES, true) || stripos($database, 'frrs') !== false) {
            $this->abortUnsafeDatabase(
                "Database \"{$database}\" is a development or FRRS database and must never be used by tests."
            );
        }

        if ($database !== self::TESTING_DATABASE) {
            $this->abortUnsafeDatabase(
                "Database \"{$database}\" is not the approved testing database \"".self::TESTING_DATABASE.'".'
            );
        }
    }

    private function abortUnsafeDatabase(string $reason): void
    {
        throw new RuntimeException(
            'Refusing to run automated tests. '.$reason.PHP_EOL
            .'Expected: DB_CONNECTION=mysql, DB_DATABASE='.self::TESTING_DATABASE.PHP_EOL
            .'Check phpunit.xml and .env.testing, then see '
            .'09_DEVELOPMENT_OPERATIONS/10_TESTING_DATABASE_SETUP.md.'
        );
    }
}
