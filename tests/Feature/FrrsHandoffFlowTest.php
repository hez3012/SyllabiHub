<?php

namespace Tests\Feature;

use App\Models\AuthContext;
use App\Models\AuthTransaction;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FrrsHandoffFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.frrs.enabled' => true,
            'services.frrs.base_url' => 'http://localhost:8000',
            'services.frrs.issuer' => 'http://localhost:8000',
            'services.frrs.client_id' => 'syllabihub-local',
            'services.frrs.client_secret' => 'test-client-secret',
            'services.frrs.redirect' => 'http://localhost:8001/auth/frrs/callback',
            'services.frrs.timeout' => 5,
        ]);

        // The array session driver cannot persist a session id across test
        // requests; the handoff browser binding needs the database driver.
        config(['session.driver' => 'database']);

        $this->seed(RbacPermissionSeeder::class);
    }

    public function test_redirect_creates_a_transaction_and_goes_to_frrs(): void
    {
        $response = $this->get('/auth/frrs/redirect');

        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('http://localhost:8000/syllabihub/authorize?', $location);
        $this->assertStringContainsString('response_type=code', $location);
        $this->assertStringContainsString('code_challenge_method=S256', $location);
        $this->assertStringContainsString('nonce_digest=', $location);

        $this->assertDatabaseCount('auth_transactions', 1);
    }

    public function test_callback_rejects_an_invalid_state(): void
    {
        $this->startRedirect();

        $response = $this->get('/auth/frrs/callback?state=wrong&code=wrong');

        $response->assertRedirect('/');
        $this->assertDatabaseCount('auth_contexts', 0);
    }

    public function test_callback_rejects_a_nonce_mismatch(): void
    {
        [$state] = $this->startRedirect();

        Http::fake([
            'http://localhost:8000/api/syllabihub/token' => Http::response([
                'iss' => 'http://localhost:8000',
                'aud' => 'syllabihub-local',
                'sub' => '12',
                'role' => 'faculty',
                'context_id' => str_repeat('a', 32),
                'nonce_digest' => 'different-digest',
            ]),
        ]);

        $response = $this->get('/auth/frrs/callback?state='.$state.'&code=code-1');

        $response->assertRedirect('/');
        $this->assertDatabaseCount('auth_contexts', 0);
        $this->assertDatabaseCount('external_identities', 0);
    }

    public function test_callback_accepts_a_valid_response_and_activates_the_context(): void
    {
        [$state, $nonceDigest] = $this->startRedirect();

        Http::fake([
            'http://localhost:8000/api/syllabihub/token' => Http::response([
                'iss' => 'http://localhost:8000',
                'aud' => 'syllabihub-local',
                'sub' => '12',
                'role' => 'faculty',
                'context_id' => str_repeat('b', 32),
                'nonce_digest' => $nonceDigest,
            ]),
        ]);

        $response = $this->get('/auth/frrs/callback?state='.$state.'&code=code-2');

        $response->assertRedirect(route('workspace.index'));

        $this->assertDatabaseCount('external_identities', 1);
        $this->assertDatabaseCount('auth_contexts', 1);
        $this->assertDatabaseHas('auth_contexts', [
            'role_key' => 'faculty',
            'status' => AuthContext::STATUS_ACTIVE,
        ]);
        $this->assertSame(AuthContext::STATUS_ACTIVE, AuthContext::first()->status);
        $this->assertNotNull(session('frrs_auth_context_id'));
    }

    public function test_callback_rejects_a_replayed_transaction(): void
    {
        [$state, $nonceDigest] = $this->startRedirect();

        Http::fake([
            'http://localhost:8000/api/syllabihub/token' => Http::response([
                'iss' => 'http://localhost:8000',
                'aud' => 'syllabihub-local',
                'sub' => '12',
                'role' => 'faculty',
                'context_id' => str_repeat('c', 32),
                'nonce_digest' => $nonceDigest,
            ]),
        ]);

        $this->get('/auth/frrs/callback?state='.$state.'&code=code-3')
            ->assertRedirect(route('workspace.index'));

        $this->get('/auth/frrs/callback?state='.$state.'&code=code-3')
            ->assertRedirect('/');

        $this->assertDatabaseCount('auth_contexts', 1);
        $this->assertNotNull(AuthTransaction::first()->consumed_at);
    }

    /**
     * Start the real redirect flow and keep its session cookie for the
     * following callback request.
     *
     * @return array{0: string, 1: string}
     */
    private function startRedirect(): array
    {
        $response = $this->get('/auth/frrs/redirect')->assertRedirect();

        $location = (string) $response->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $params);

        $cookieName = (string) config('session.cookie');
        $cookie = $response->getCookie($cookieName, false);

        if ($cookie !== null) {
            $this->withUnencryptedCookie($cookieName, $cookie->getValue());
        }

        return [(string) $params['state'], (string) $params['nonce_digest']];
    }
}
