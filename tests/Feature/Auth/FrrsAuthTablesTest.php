<?php

namespace Tests\Feature\Auth;

use App\Models\AuthContext;
use App\Models\AuthTransaction;
use App\Models\ExternalIdentity;
use App\Models\FrrsRevocation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Storage-layer acceptance for the approved FRRS handoff contract (revision 8).
 *
 * Specification: 09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md
 * sections 5.10.1, 6.3 and D-47/D-48/D-49.
 */
class FrrsAuthTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_four_contract_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('external_identities'));
        $this->assertTrue(Schema::hasTable('auth_transactions'));
        $this->assertTrue(Schema::hasTable('auth_contexts'));
        $this->assertTrue(Schema::hasTable('frrs_revocations'));
    }

    public function test_external_identity_is_unique_per_issuer_and_subject(): void
    {
        ExternalIdentity::create(['issuer' => 'frrs', 'subject' => '42']);

        $this->expectException(QueryException::class);

        ExternalIdentity::create(['issuer' => 'frrs', 'subject' => '42']);
    }

    public function test_the_code_verifier_is_encrypted_at_rest(): void
    {
        $plain = 'verifier-value-that-must-not-be-stored-plaintext';

        AuthTransaction::create([
            'state_hash' => str_repeat('a', 64),
            'nonce_digest' => str_repeat('b', 64),
            'code_verifier' => $plain,
            'redirect_uri' => 'http://localhost:8001/auth/frrs/callback',
            'entry' => 'entry_a',
            'session_id_hash' => hash('sha256', 'syllabihub-session-id'),
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
        ]);

        $stored = DB::table('auth_transactions')->value('code_verifier');

        $this->assertNotSame($plain, $stored);
        $this->assertStringNotContainsString($plain, (string) $stored);
        $this->assertSame(
            $plain,
            AuthTransaction::firstOrFail()->code_verifier,
            'The encrypted cast must round-trip the verifier.'
        );
    }

    public function test_state_and_nonce_commitments_are_unique(): void
    {
        $row = [
            'state_hash' => str_repeat('c', 64),
            'nonce_digest' => str_repeat('d', 64),
            'code_verifier' => 'verifier',
            'redirect_uri' => 'http://localhost:8001/auth/frrs/callback',
            'entry' => 'entry_a',
            'session_id_hash' => hash('sha256', 'session'),
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
        ];

        AuthTransaction::create($row);

        $this->expectException(QueryException::class);

        AuthTransaction::create($row);
    }

    public function test_contexts_start_pending_and_only_active_contexts_authorize(): void
    {
        $identity = ExternalIdentity::create(['issuer' => 'frrs', 'subject' => '7']);

        $context = AuthContext::create([
            'external_identity_id' => $identity->id,
            'role_key' => 'faculty',
            'context_id' => 'ctx-0001',
            'issued_at' => now(),
        ]);

        $this->assertSame(AuthContext::STATUS_PENDING, $context->status);
        $this->assertTrue($context->isPending());
        $this->assertFalse($context->isActive());
        $this->assertSame(0, AuthContext::query()->active()->count());

        $context->update([
            'status' => AuthContext::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $this->assertTrue($context->fresh()->isActive());
        $this->assertSame(1, AuthContext::query()->active()->count());

        $context->update([
            'status' => AuthContext::STATUS_REVOKED,
            'revoked_at' => now(),
            'revoked_reason' => 'logout',
        ]);

        $this->assertFalse($context->fresh()->isActive());
        $this->assertSame(0, AuthContext::query()->active()->count());
    }

    public function test_revocation_event_ids_are_idempotent_by_uniqueness(): void
    {
        $attributes = [
            'event_id' => 'evt-0001',
            'context_id' => 'ctx-0001',
            'reason' => 'logout',
            'received_at' => now(),
        ];

        FrrsRevocation::create($attributes);

        $this->expectException(QueryException::class);

        FrrsRevocation::create($attributes);
    }

    public function test_frrs_configuration_is_present_and_disabled_by_default(): void
    {
        $this->assertSame('http://localhost:8000', config('services.frrs.base_url'));
        $this->assertSame('http://localhost:8000', config('services.frrs.issuer'));
        $this->assertFalse(config('services.frrs.enabled'));
        $this->assertSame(0, config('services.frrs.introspection_ttl'));
        $this->assertTrue(config('syllabihub.session.verification.enabled'));
        $this->assertSame('database', config('syllabihub.session.verification.driver'));
    }
}
