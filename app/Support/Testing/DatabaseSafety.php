<?php

namespace App\Support\Testing;

use RuntimeException;

/**
 * Fail-closed guard for the automated test suite.
 *
 * The suite runs against a dedicated MySQL schema. It must never point at the
 * development database, the AI-baseline reference database, or any FRRS database.
 */
final class DatabaseSafety
{
    public const REQUIRED_ENVIRONMENT = 'testing';

    public const REQUIRED_DRIVER = 'mysql';

    public const REQUIRED_DATABASE = 'syllabihub_fresh_test';

    /** @var list<string> */
    private const PROTECTED_DATABASES = [
        'syllabihub_local',
        'syllabihub_fresh',
        'syllabihub_test',
        'frrs_local',
        'frrs_staging_copy',
    ];

    public static function assertSafe(string $environment, string $driver, string $database): void
    {
        $problems = [];

        if ($environment !== self::REQUIRED_ENVIRONMENT) {
            $problems[] = "APP_ENV must be '".self::REQUIRED_ENVIRONMENT."' (got '{$environment}').";
        }

        if ($driver !== self::REQUIRED_DRIVER) {
            $problems[] = "The database driver must be '".self::REQUIRED_DRIVER."' (got '{$driver}').";
        }

        if ($database !== self::REQUIRED_DATABASE) {
            $problems[] = "The database must be '".self::REQUIRED_DATABASE."' (got '{$database}').";
        }

        if (in_array($database, self::PROTECTED_DATABASES, true) || str_contains(strtolower($database), 'frrs')) {
            $problems[] = "Refusing to run against protected database '{$database}'.";
        }

        if ($problems !== []) {
            throw new RuntimeException('Unsafe testing database: '.implode(' ', $problems));
        }
    }
}
