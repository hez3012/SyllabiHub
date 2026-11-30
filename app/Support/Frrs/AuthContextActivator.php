<?php

namespace App\Support\Frrs;

use App\Models\AuthContext;
use Throwable;

/**
 * Activates a pending SyllabiHub authentication context only after an
 * authoritative read-after-write confirmation of the persisted session.
 *
 * The update is conditional on the context still being pending and unrevoked,
 * so a concurrent revocation or a second activation cannot be overwritten.
 *
 * Source of truth: contract sections 5.10.1 and 6.3 (revision 8, D-49).
 */
final class AuthContextActivator
{
    public function __construct(
        private readonly SessionPersistenceVerifier $verifier,
    ) {}

    /**
     * Verify persistence and, only then, move the context to `active`.
     *
     * Returns false when persistence cannot be confirmed or when the context is
     * no longer pending. The caller must treat false as denial and require a
     * fresh handoff when recovery is unsafe.
     */
    public function activate(AuthContext $context, string $sessionId): bool
    {
        try {
            if (! $this->verifier->verify($sessionId)) {
                return false;
            }
        } catch (Throwable) {
            // An unavailable store, authoritative read error or unsupported
            // driver is never proof of persistence.
            return false;
        }

        $updated = AuthContext::query()
            ->whereKey($context->getKey())
            ->where('status', AuthContext::STATUS_PENDING)
            ->whereNull('revoked_at')
            ->update([
                'status' => AuthContext::STATUS_ACTIVE,
                'activated_at' => now(),
            ]);

        if ($updated !== 1) {
            return false;
        }

        $context->refresh();

        return $context->isActive();
    }
}
