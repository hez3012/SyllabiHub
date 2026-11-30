<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * Proves the automated test suite is connected to the dedicated MySQL testing
 * database and that its account cannot reach the development or FRRS databases.
 *
 * Specification: 09_DEVELOPMENT_OPERATIONS/10_TESTING_DATABASE_SETUP.md
 * Open item: OPEN-011 (testing database strategy).
 */
class TestingDatabaseSafetyTest extends TestCase
{
    public function test_the_suite_uses_the_dedicated_testing_database(): void
    {
        $this->requireTestingConnection();

        $charset = DB::connection()->selectOne(
            'select default_character_set_name as charset, default_collation_name as collation
             from information_schema.schemata where schema_name = database()'
        );

        $this->assertSame('utf8mb4', $charset->charset);
        $this->assertSame('utf8mb4_unicode_ci', $charset->collation);
    }

    public function test_the_testing_account_cannot_read_the_development_database(): void
    {
        $this->requireTestingConnection();

        $this->assertReadIsDenied('syllabihub_local');
    }

    public function test_the_testing_account_cannot_read_an_frrs_database(): void
    {
        $this->requireTestingConnection();

        $this->assertReadIsDenied('frrs_staging_copy');
    }

    public function test_the_guard_rejects_the_development_database(): void
    {
        config(['database.connections.mysql.database' => 'syllabihub_local']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must never be used by tests');

        $this->guardAgainstUnsafeTestingDatabase();
    }

    public function test_the_guard_rejects_any_unapproved_database(): void
    {
        config(['database.connections.mysql.database' => 'laravel']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is not the approved testing database');

        $this->guardAgainstUnsafeTestingDatabase();
    }

    public function test_the_guard_rejects_an_frrs_database(): void
    {
        config(['database.connections.mysql.database' => 'frrs_staging_copy']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must never be used by tests');

        $this->guardAgainstUnsafeTestingDatabase();
    }

    public function test_the_guard_rejects_a_sqlite_driver(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('requires "mysql"');

        $this->guardAgainstUnsafeTestingDatabase();
    }

    /**
     * Confirm the live connection really is the dedicated testing database.
     */
    private function requireTestingConnection(): void
    {
        $connection = DB::connection();

        $this->assertSame('mysql', $connection->getDriverName(), 'Tests must run on MySQL.');

        try {
            $current = $connection->selectOne('select database() as name')->name;
        } catch (Throwable $e) {
            throw new RuntimeException(
                'The automated testing database is not reachable: '.$e->getMessage().PHP_EOL
                .'Create `syllabihub_test` and its least-privilege account, copy '
                .'`.env.testing.example` to `.env.testing`, then re-run the suite. See '
                .'09_DEVELOPMENT_OPERATIONS/10_TESTING_DATABASE_SETUP.md.',
                0,
                $e
            );
        }

        $this->assertSame(
            TestCase::TESTING_DATABASE,
            $current,
            'Tests must run against the dedicated testing database.'
        );

        $this->assertNotContains(
            $current,
            TestCase::FORBIDDEN_DATABASES,
            'The testing database must not be a development or FRRS database.'
        );
    }

    /**
     * The testing account must hold privileges on `syllabihub_test` only.
     */
    private function assertReadIsDenied(string $foreignDatabase): void
    {
        try {
            DB::connection()->select("select 1 from `{$foreignDatabase}`.`migrations` limit 1");
        } catch (Throwable $e) {
            $this->assertStringContainsStringIgnoringCase(
                'denied',
                $e->getMessage(),
                "Reading `{$foreignDatabase}` failed for an unexpected reason."
            );

            return;
        }

        $this->fail(
            "The testing database account can read `{$foreignDatabase}`. The account is over-privileged; "
            .'it must only hold privileges on `syllabihub_test`.'
        );
    }
}
