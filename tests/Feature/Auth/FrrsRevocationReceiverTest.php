<?php

namespace Tests\Feature\Auth;

use App\Models\AuthContext;
use App\Models\ExternalIdentity;
use App\Models\FrrsRevocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Receiver acceptance for the approved FRRS revocation contract (section 5.12).
 */
class FrrsRevocationReceiverTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'revocation-receiver-test-secret';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.frrs.revocation_secret', self::SECRET);
        config()->set('services.frrs.enabled', false);
    }

    public function test_valid_signed_revocation_is_persisted_and_acknowledged(): void
    {
        $context = $this->activeContext();
        $body = $this->eventBody($context->context_id);
        $eventId = 'rev-event-valid';

        $response = $this->signedPost($eventId, $body);

        $response->assertStatus(204);
        $this->assertSame(1, FrrsRevocation::query()->where('event_id', $eventId)->count());
        $this->assertSame($context->context_id, FrrsRevocation::query()->where('event_id', $eventId)->value('context_id'));

        $context->refresh();
        $this->assertSame(AuthContext::STATUS_REVOKED, $context->status);
        $this->assertNotNull($context->revoked_at);
    }

    public function test_duplicate_revocation_is_idempotent(): void
    {
        $context = $this->activeContext();
        $body = $this->eventBody($context->context_id);
        $eventId = 'rev-event-duplicate';

        $this->signedPost($eventId, $body)->assertStatus(204);
        $this->signedPost($eventId, $body)->assertStatus(204);

        $this->assertSame(1, FrrsRevocation::query()->where('event_id', $eventId)->count());
    }

    public function test_invalid_signature_and_malformed_event_are_rejected_without_state_change(): void
    {
        $context = $this->activeContext();
        $body = $this->eventBody($context->context_id);
        $timestamp = (string) time();

        $badSignature = $this->postRaw('rev-event-bad-signature', $body, $timestamp, str_repeat('A', 43));
        $badSignature->assertStatus(401);

        $modifiedEventId = $this->postRaw(
            'rev-event-tampered',
            $body,
            $timestamp,
            $this->signature($timestamp, 'rev-event-signed', $body)
        );
        $modifiedEventId->assertStatus(401);

        $malformed = '{"context_id":"'.$context->context_id.'"}';
        $this->signedPost('rev-event-malformed', $malformed)->assertStatus(400);

        $this->assertSame(0, FrrsRevocation::count());
        $this->assertSame(AuthContext::STATUS_ACTIVE, $context->fresh()->status);
    }

    private function activeContext(): AuthContext
    {
        $identity = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => 'revocation-test-subject',
        ]);

        return AuthContext::create([
            'external_identity_id' => $identity->id,
            'role_key' => 'faculty',
            'context_id' => 'revocation-test-context',
            'status' => AuthContext::STATUS_ACTIVE,
            'issued_at' => now(),
            'activated_at' => now(),
        ]);
    }

    private function eventBody(string $contextId): string
    {
        return json_encode([
            'context_id' => $contextId,
            'reason' => 'logout',
            'occurred_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_SLASHES);
    }

    private function signedPost(string $eventId, string $body): TestResponse
    {
        $timestamp = (string) time();

        return $this->postRaw($eventId, $body, $timestamp, $this->signature($timestamp, $eventId, $body));
    }

    private function postRaw(
        string $eventId,
        string $body,
        string $timestamp,
        string $signature
    ): TestResponse {
        return $this->call('POST', '/api/frrs/revocations', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FRRS_EVENT_ID' => $eventId,
            'HTTP_X_FRRS_TIMESTAMP' => $timestamp,
            'HTTP_X_FRRS_SIGNATURE' => $signature,
        ], $body);
    }

    private function signature(string $timestamp, string $eventId, string $body): string
    {
        $mac = hash_hmac('sha256', $timestamp.'.'.$eventId.'.'.$body, self::SECRET, true);

        return rtrim(strtr(base64_encode($mac), '+/', '-_'), '=');
    }
}
