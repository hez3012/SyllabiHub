<?php

namespace App\Support\Frrs;

use Illuminate\Support\Facades\DB;

final class SessionPersistenceVerifier
{
    /**
     * Confirm that the regenerated SyllabiHub session row exists on the
     * authoritative write connection before the context is activated.
     */
    public function exists(string $sessionId): bool
    {
        if ($sessionId === '' || config('session.driver') !== 'database') {
            return false;
        }

        $connection = config('session.connection') ?: config('database.default');
        $table = (string) config('session.table', 'sessions');
        $lifetime = (int) config('session.lifetime', 120);

        return DB::connection($connection)
            ->table($table)
            ->useWritePdo()
            ->where('id', $sessionId)
            ->where('last_activity', '>=', now()->subMinutes($lifetime)->getTimestamp())
            ->exists();
    }
}
