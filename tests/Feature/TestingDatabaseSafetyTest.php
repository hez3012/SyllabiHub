<?php

namespace Tests\Feature;

use App\Support\Testing\DatabaseSafety;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class TestingDatabaseSafetyTest extends TestCase
{
    public function test_suite_uses_the_dedicated_testing_database(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('syllabihub_fresh_test', config('database.connections.mysql.database'));
    }

    public function test_testing_account_cannot_see_development_database(): void
    {
        $this->assertSame(0, $this->schemaVisibility('syllabihub_local'));
    }

    public function test_testing_account_cannot_see_reference_database(): void
    {
        $this->assertSame(0, $this->schemaVisibility('syllabihub_fresh'));
    }

    public function test_testing_account_cannot_see_frrs_databases(): void
    {
        $this->assertSame(0, $this->schemaVisibility('frrs_local'));
        $this->assertSame(0, $this->schemaVisibility('frrs_staging_copy'));
    }

    public function test_guard_accepts_the_approved_testing_target(): void
    {
        DatabaseSafety::assertSafe('testing', 'mysql', 'syllabihub_fresh_test');

        $this->addToAssertionCount(1);
    }

    public function test_guard_rejects_development_database(): void
    {
        $this->expectException(RuntimeException::class);

        DatabaseSafety::assertSafe('testing', 'mysql', 'syllabihub_local');
    }

    public function test_guard_rejects_reference_database(): void
    {
        $this->expectException(RuntimeException::class);

        DatabaseSafety::assertSafe('testing', 'mysql', 'syllabihub_fresh');
    }

    public function test_guard_rejects_frrs_database(): void
    {
        $this->expectException(RuntimeException::class);

        DatabaseSafety::assertSafe('testing', 'mysql', 'frrs_staging_copy');
    }

    public function test_guard_rejects_arbitrary_database(): void
    {
        $this->expectException(RuntimeException::class);

        DatabaseSafety::assertSafe('testing', 'mysql', 'some_other_database');
    }

    public function test_guard_rejects_sqlite_driver(): void
    {
        $this->expectException(RuntimeException::class);

        DatabaseSafety::assertSafe('testing', 'sqlite', 'syllabihub_fresh_test');
    }

    public function test_guard_rejects_non_testing_environment(): void
    {
        $this->expectException(RuntimeException::class);

        DatabaseSafety::assertSafe('local', 'mysql', 'syllabihub_fresh_test');
    }

    private function schemaVisibility(string $schema): int
    {
        $statement = DB::connection()->getPdo()->prepare(
            'SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?'
        );
        $statement->execute([$schema]);

        return (int) $statement->fetchColumn();
    }
}
