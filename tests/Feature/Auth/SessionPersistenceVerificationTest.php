<?php

namespace Tests\Feature\Auth;

use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Support\Frrs\AuthContextActivator;
use App\Support\Frrs\SessionPersistenceVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/**
 * Acceptance for the mandatory read-after-write session-persistence safeguard
 * (contract revision 8, D-49 and TEST-130).
 */
class SessionPersistenceVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function persistSession(string $id, ?int $lastActivity = null): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => base64_encode(serialize([])),
            'last_activity' => $lastActivity ?? now()->getTimestamp(),
        ]);
    }

    private function pendingContext(): AuthContext
    {
        $identity = ExternalIdentity::create(['issuer' => 'frrs', 'subject' => '99']);

        return AuthContext::create([
            'external_identity_id' => $identity->id,
            'role_key' => 'faculty',
            'context_id' => 'ctx-rw-1',
            'issued_at' => now(),
        ]);
    }

    public function test_verifier_accepts_a_persisted_unexpired_session(): void
    {
        config(['session.driver' => 'database']);
        $this->persistSession('valid-session-id');

        $this->assertTrue(app(SessionPersistenceVerifier::class)->verify('valid-session-id'));
    }

    public function test_verifier_rejects_a_missing_session_row(): void
    {
        config(['session.driver' => 'database']);

        $this->assertFalse(app(SessionPersistenceVerifier::class)->verify('never-persisted'));
    }

    public function test_verifier_rejects_an_expired_session_row(): void
    {
        config(['session.driver' => 'database', 'session.lifetime' => 120]);
        $this->persistSession('expired-session-id', now()->subMinutes(121)->getTimestamp());

        $this->assertFalse(app(SessionPersistenceVerifier::class)->verify('expired-session-id'));
    }

    public function test_verifier_rejects_when_verification_is_disabled(): void
    {
        config(['session.driver' => 'database', 'syllabihub.session.verification.enabled' => false]);
        $this->persistSession('valid-session-id');

        $this->assertFalse(app(SessionPersistenceVerifier::class)->verify('valid-session-id'));
    }

    public function test_verifier_fails_closed_for_a_driver_without_an_authoritative_read(): void
    {
        config(['session.driver' => 'array']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no authoritative read-after-write');

        app(SessionPersistenceVerifier::class)->verify('any-session-id');
    }

    public function test_context_activates_only_after_persisted_session_is_confirmed(): void
    {
        config(['session.driver' => 'database']);
        $context = $this->pendingContext();
        $this->persistSession('persisted-after-start-session');

        $activated = app(AuthContextActivator::class)->activate($context, 'persisted-after-start-session');

        $this->assertTrue($activated);
        $this->assertSame(AuthContext::STATUS_ACTIVE, $context->status);
        $this->assertNotNull($context->activated_at);
        $this->assertTrue($context->isActive());
    }

    public function test_context_stays_pending_without_a_persisted_session(): void
    {
        config(['session.driver' => 'database']);
        $context = $this->pendingContext();

        $activated = app(AuthContextActivator::class)->activate($context, 'cookie-only-no-row');

        $this->assertFalse($activated);
        $this->assertSame(AuthContext::STATUS_PENDING, $context->status);
        $this->assertNull($context->activated_at);
        $this->assertSame(0, AuthContext::query()->active()->count());
    }

    public function test_a_revoked_context_cannot_be_activated(): void
    {
        config(['session.driver' => 'database']);
        $context = $this->pendingContext();
        $context->update([
            'status' => AuthContext::STATUS_REVOKED,
            'revoked_at' => now(),
            'revoked_reason' => 'logout',
        ]);
        $this->persistSession('persisted-but-revoked');

        $activated = app(AuthContextActivator::class)->activate($context, 'persisted-but-revoked');

        $this->assertFalse($activated);
        $this->assertSame(AuthContext::STATUS_REVOKED, $context->status);
    }

    public function test_an_expired_session_cannot_activate_a_context(): void
    {
        config(['session.driver' => 'database', 'session.lifetime' => 120]);
        $context = $this->pendingContext();
        $this->persistSession('expired-before-activation', now()->subMinutes(121)->getTimestamp());

        $activated = app(AuthContextActivator::class)->activate($context, 'expired-before-activation');

        $this->assertFalse($activated);
        $this->assertSame(AuthContext::STATUS_PENDING, $context->status);
        $this->assertNull($context->activated_at);
        $this->assertSame(0, AuthContext::query()->active()->count());
    }

    public function test_activation_fails_closed_when_the_authoritative_read_throws(): void
    {
        config([
            'session.driver' => 'database',
            'session.table' => 'sessions_unavailable_for_test',
        ]);
        $context = $this->pendingContext();

        $activated = app(AuthContextActivator::class)->activate($context, 'any-session-id');

        $this->assertFalse($activated);
        $this->assertSame(AuthContext::STATUS_PENDING, $context->status);
        $this->assertNull($context->activated_at);
        $this->assertSame(0, AuthContext::query()->active()->count());
    }

    public function test_activation_fails_closed_when_the_context_row_is_no_longer_available(): void
    {
        config(['session.driver' => 'database']);
        $context = $this->pendingContext();
        $this->persistSession('persisted-but-context-removed');
        DB::table('auth_contexts')->where('id', $context->id)->delete();

        $activated = app(AuthContextActivator::class)->activate($context, 'persisted-but-context-removed');

        $this->assertFalse($activated);
        $this->assertSame(0, AuthContext::query()->active()->count());
    }

    public function test_repeated_finalization_cannot_revive_a_revoked_context(): void
    {
        config(['session.driver' => 'database']);
        $context = $this->pendingContext();
        $this->persistSession('repeated-finalization-session');

        $this->assertTrue(app(AuthContextActivator::class)->activate($context, 'repeated-finalization-session'));
        $this->assertSame(1, AuthContext::query()->active()->count());

        $context->update([
            'status' => AuthContext::STATUS_REVOKED,
            'revoked_at' => now(),
            'revoked_reason' => 'logout',
        ]);

        $repeated = app(AuthContextActivator::class)->activate($context, 'repeated-finalization-session');

        $this->assertFalse($repeated);
        $this->assertSame(AuthContext::STATUS_REVOKED, $context->status);
        $this->assertNotNull($context->activated_at, 'Activation history must not be erased by revocation.');
        $this->assertSame(0, AuthContext::query()->active()->count());
        $this->assertSame(1, AuthContext::count());
    }
}
