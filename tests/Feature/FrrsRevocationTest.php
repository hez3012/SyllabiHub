<?php

namespace Tests\Feature;

use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Models\FrrsRevocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FrrsRevocationTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-revocation-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.frrs.revocation_secret' => self::SECRET]);
    }

    public function test_a_valid_revocation_is_recorded_and_revokes_the_context(): void
    {
        $context = $this->context();
        [$eventId, $headers, $raw] = $this->signedRequest($context->context_id, 'logout');

        $response = $this->call('POST', '/api/frrs/revocations', [], [], [], $headers, $raw);

        $response->assertNoContent();
        $this->assertDatabaseCount('frrs_revocations', 1);
        $this->assertDatabaseHas('auth_contexts', [
            'id' => $context->id,
            'status' => AuthContext::STATUS_REVOKED,
            'revoked_reason' => 'logout',
        ]);
    }

    public function test_an_invalid_signature_is_rejected(): void
    {
        $context = $this->context();
        [$eventId, $headers, $raw] = $this->signedRequest($context->context_id, 'logout');
        $headers['HTTP_X_FRRS_SIGNATURE'] = 'invalid';

        $response = $this->call('POST', '/api/frrs/revocations', [], [], [], $headers, $raw);

        $response->assertStatus(401);
        $this->assertDatabaseCount('frrs_revocations', 0);
        $this->assertDatabaseHas('auth_contexts', ['id' => $context->id, 'status' => AuthContext::STATUS_ACTIVE]);
    }

    public function test_a_replayed_event_is_idempotent(): void
    {
        $context = $this->context();
        [$eventId, $headers, $raw] = $this->signedRequest($context->context_id, 'logout');

        $this->call('POST', '/api/frrs/revocations', [], [], [], $headers, $raw)->assertNoContent();
        $this->call('POST', '/api/frrs/revocations', [], [], [], $headers, $raw)->assertNoContent();

        $this->assertSame(1, FrrsRevocation::count());
    }

    private function context(): AuthContext
    {
        $identity = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => '12',
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

        return AuthContext::create([
            'external_identity_id' => $identity->id,
            'role_key' => 'faculty',
            'context_id' => str_repeat('d', 32),
            'status' => AuthContext::STATUS_ACTIVE,
            'issued_at' => now(),
            'activated_at' => now(),
        ]);
    }

    /**
     * @return array{0: string, 1: array<string, string>, 2: string}
     */
    private function signedRequest(string $contextId, string $reason): array
    {
        $eventId = (string) Str::uuid();
        $timestamp = (string) now()->timestamp;
        $raw = json_encode([
            'context_id' => $contextId,
            'reason' => $reason,
            'occurred_at' => now()->toIso8601String(),
        ], JSON_THROW_ON_ERROR);

        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $timestamp.'.'.$eventId.'.'.$raw, self::SECRET, true)), '+/', '-_'), '=');

        return [
            $eventId,
            [
                'HTTP_X_FRRS_EVENT_ID' => $eventId,
                'HTTP_X_FRRS_TIMESTAMP' => $timestamp,
                'HTTP_X_FRRS_SIGNATURE' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $raw,
        ];
    }
}
