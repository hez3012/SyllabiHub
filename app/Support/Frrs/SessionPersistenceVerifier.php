<?php

namespace App\Support\Frrs;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Driver-aware authoritative read-after-write verification of a SyllabiHub session.
 *
 * Implements the mandatory safeguard in contract revision 8 / D-49: a pending
 * authentication context may only become active after the newly generated
 * session is confirmed to exist and still be valid in the authoritative session
 * store. A returned response cookie, an in-memory session object or a
 * potentially stale read replica is never sufficient evidence.
 *
 * Source of truth: 09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md
 * sections 5.10.1 and 6.3.
 */
final class SessionPersistenceVerifier
{
    /**
     * Confirm that a session id is persisted and unexpired.
     *
     * Returns false when the row is missing or expired. Throws when the
     * configured driver has no authoritative read path, so a misconfiguration
     * fails closed instead of silently skipping the check.
     */
    public function verify(string $sessionId): bool
    {
        if (! (bool) config('syllabihub.session.verification.enabled', true)) {
            return false;
        }

        if ($sessionId === '') {
            return false;
        }

        $driver = (string) config('session.driver');

        return match ($driver) {
            'database' => $this->verifyDatabaseSession($sessionId),
            default => throw new RuntimeException(
                "Session driver [{$driver}] has no authoritative read-after-write "
                .'verification path; refusing to activate an authentication context.'
            ),
        };
    }

    /**
     * Read the actual `sessions` row through the authoritative write connection.
     */
    private function verifyDatabaseSession(string $sessionId): bool
    {
        $connectionName = config('session.connection') ?: config('database.default');
        $table = (string) config('session.table', 'sessions');
        $lifetime = (int) config('session.lifetime', 120);

        // useWritePdo() forces the primary/write connection even when the
        // connection is configured with a read replica.
        $row = DB::connection($connectionName)
            ->table($table)
            ->useWritePdo()
            ->where('id', $sessionId)
            ->first(['id', 'last_activity']);

        if ($row === null) {
            return false;
        }

        $oldestValid = now()->subMinutes($lifetime)->getTimestamp();

        return (int) $row->last_activity >= $oldestValid;
    }
}
