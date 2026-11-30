<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Models\AuthContext;
use App\Models\AuthTransaction;
use App\Models\ExternalIdentity;
use App\Support\Frrs\SessionPersistenceVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * SyllabiHub receiver acceptance for the approved FRRS handoff contract.
 *
 * Specification: 09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md
 * sections 5.3, 5.4, 5.8, 5.10 and 5.10.1 (revision 8).
 */
class FrrsHandoffFlowTest extends TestCase
{
    use RefreshDatabase;

    private function enableIntegration(): void
    {
        config([
            'services.frrs.enabled' => true,
            'services.frrs.client_id' => 'syllabihub-local',
            'services.frrs.client_secret' => 'test-only-secret',
            'services.frrs.issuer' => 'http://localhost:8000',
            'services.frrs.base_url' => 'http://localhost:8000',
            'services.frrs.redirect' => 'http://localhost:8001/auth/frrs/callback',
        ]);
    }

    /** @return array<string, string> */
    private function tokenPayload(string $nonceDigest, string $role = 'faculty', ?string $contextId = null): array
    {
        return [
            'iss' => 'http://localhost:8000',
            'aud' => 'syllabihub-local',
            'sub' => '12',
            'role' => $role,
            'context_id' => $contextId ?? 'b7f1c0e0a9d34e0f9d0f6f0a1c2b3d4e',
            'nonce_digest' => $nonceDigest,
            'iat' => now()->getTimestamp(),
            'exp' => now()->addSeconds(60)->getTimestamp(),
        ];
    }

    /** Start a real redirect so the transaction and browser session are bound. */
    private function beginHandoff(): array
    {
        $start = $this->get('/auth/frrs/redirect')->assertRedirect();
        parse_str((string) parse_url((string) $start->headers->get('Location'), PHP_URL_QUERY), $query);

        $cookies = [];
        foreach ($start->headers->getCookies() as $cookie) {
            $cookies[$cookie->getName()] = $cookie->getValue();
        }

        $cookieName = (string) config('session.cookie');
        $this->assertArrayHasKey($cookieName, $cookies);

        return [$query, $cookieName, $cookies[$cookieName]];
    }

    /** @return array{0:string,1:string} session cookie name and value */
    private function sessionCookieFromResponse($response, string $cookieName): array
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === $cookieName) {
                return [$cookieName, $cookie->getValue()];
            }
        }

        $this->fail('Response did not carry the expected SyllabiHub session cookie.');
    }

    private function createContext(string $status, bool $revoked = false): AuthContext
    {
        $identity = ExternalIdentity::create([
            'issuer' => 'http://localhost:8000',
            'subject' => 'test-'.bin2hex(random_bytes(8)),
        ]);

        return AuthContext::create([
            'external_identity_id' => $identity->id,
            'role_key' => 'faculty',
            'context_id' => bin2hex(random_bytes(16)),
            'status' => $status,
            'issued_at' => now(),
            'activated_at' => $status === AuthContext::STATUS_ACTIVE ? now() : null,
            'revoked_at' => $revoked ? now() : null,
            'revoked_reason' => $revoked ? 'logout' : null,
        ]);
    }

    /** Test-only route that sets the finalization attribute inside the web group. */
    private function registerFinalizationProbe(string $contextId, bool $setAttribute = true): void
    {
        Route::middleware('web')->get('/_test/finalize', function (Request $request) use ($contextId, $setAttribute) {
            if ($setAttribute) {
                $request->attributes->set('frrs_handoff_context_id', $contextId);
            }

            return response('downstream-ok');
        });
    }

    /** Test-only route protected by the actual context authorization gate. */
    private function registerProtectedRoute(): void
    {
        Route::middleware(['web', 'frrs.context'])->get('/_test/protected', fn () => response('authorized'));
    }

    public function test_finalization_middleware_wraps_start_session(): void
    {
        $this->get('/')->assertOk();

        $web = $this->app['router']->getMiddlewareGroups()['web'];

        $this->assertContains(FinalizeFrrsHandoff::class, $web);
        $this->assertContains(StartSession::class, $web);
        $this->assertLessThan(
            array_search(StartSession::class, $web, true),
            array_search(FinalizeFrrsHandoff::class, $web, true),
            'Finalization must run after StartSession on the response path.'
        );
    }

    public function test_disabled_integration_returns_safe_statuses(): void
    {
        $this->get('/auth/frrs/redirect')->assertNotFound();
        $this->get('/auth/frrs/callback?state=x&code=y')->assertNotFound();
        $this->get('/auth/frrs/back')->assertRedirect('http://localhost:8000');
        $this->assertSame(0, AuthTransaction::count());
        $this->assertSame(0, AuthContext::count());
    }

    public function test_redirect_creates_a_bound_transaction_and_builds_the_authorize_url(): void
    {
        $this->enableIntegration();

        $response = $this->get('/auth/frrs/redirect?entry=workspace')->assertRedirect();
        $target = $response->headers->get('Location');
        $this->assertStringStartsWith('http://localhost:8000/syllabihub/authorize?', $target);

        parse_str((string) parse_url($target, PHP_URL_QUERY), $query);
        $this->assertSame('code', $query['response_type']);
        $this->assertSame('syllabihub-local', $query['client_id']);
        $this->assertSame('http://localhost:8001/auth/frrs/callback', $query['redirect_uri']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame('workspace', $query['entry']);
        $this->assertSame(43, strlen($query['nonce_digest']));

        $transaction = AuthTransaction::firstOrFail();
        $this->assertSame(hash('sha256', $query['state']), $transaction->state_hash);
        $this->assertSame($query['nonce_digest'], $transaction->nonce_digest);
        $this->assertNotSame(str_repeat('v', 43), $transaction->code_verifier);
    }

    public function test_unknown_state_is_rejected_without_a_context(): void
    {
        $this->enableIntegration();

        $this->get('/auth/frrs/callback?state=unknown&code=abc')->assertStatus(400);

        $this->assertSame(0, AuthContext::count());
    }

    public function test_nonce_mismatch_is_rejected_even_with_valid_state(): void
    {
        $this->enableIntegration();
        [$query, $cookieName, $cookie] = $this->beginHandoff();

        AuthTransaction::firstOrFail()->update(['nonce_digest' => str_repeat('b', 43)]);
        Http::fake(['*' => Http::response($this->tokenPayload($query['nonce_digest']), 200)]);

        $this->withUnencryptedCookies([$cookieName => $cookie])
            ->get('/auth/frrs/callback?state='.urlencode($query['state']).'&code=abc')
            ->assertStatus(502);

        $this->assertSame(0, AuthContext::count());
    }

    public function test_all_four_mapped_roles_can_complete_handoff_under_resolved_d_25(): void
    {
        $this->enableIntegration();
        config(['session.driver' => 'database', 'syllabihub.session.verification.enabled' => true]);

        // One stub is installed for the whole loop; each iteration changes only
        // the payload it returns. Repeated Http::fake() calls would append
        // stubs, leaving the first role's payload in front.
        $payload = null;
        Http::fake(function () use (&$payload) {
            return Http::response($payload, 200);
        });

        foreach (['faculty', 'admin', 'director', 'superadmin'] as $role) {
            [$query, $cookieName, $cookie] = $this->beginHandoff();
            $contextId = bin2hex(random_bytes(16));
            $payload = $this->tokenPayload($query['nonce_digest'], $role, $contextId);

            $this->withUnencryptedCookies([$cookieName => $cookie])
                ->get('/auth/frrs/callback?state='.urlencode($query['state']).'&code=abc')
                ->assertRedirect('/workspace');
        }

        $this->assertSame(4, AuthContext::count());
        $this->assertSame(4, AuthContext::query()->active()->count());
        $this->assertEqualsCanonicalizing(
            ['faculty', 'admin', 'director', 'superadmin'],
            AuthContext::query()->pluck('role_key')->all()
        );
    }

    public function test_unknown_role_and_disabled_launch_access_are_denied_at_callback(): void
    {
        $this->enableIntegration();

        $payload = null;
        Http::fake(function () use (&$payload) {
            return Http::response($payload, 200);
        });

        [$query, $cookieName, $cookie] = $this->beginHandoff();
        $payload = $this->tokenPayload($query['nonce_digest'], 'unknown', bin2hex(random_bytes(16)));
        $this->withUnencryptedCookies([$cookieName => $cookie])
            ->get('/auth/frrs/callback?state='.urlencode($query['state']).'&code=abc')
            ->assertStatus(502);
        $this->assertSame(0, AuthContext::count());

        \App\Models\RolePermissionDefault::query()
            ->where('profile_key', 'director')
            ->where('permission_key', 'launch.access')
            ->update(['effect' => 'deny']);

        [$query, $cookieName, $cookie] = $this->beginHandoff();
        $payload = $this->tokenPayload($query['nonce_digest'], 'director', bin2hex(random_bytes(16)));
        $this->withUnencryptedCookies([$cookieName => $cookie])
            ->get('/auth/frrs/callback?state='.urlencode($query['state']).'&code=abc')
            ->assertStatus(403);
        $this->assertSame(0, AuthContext::count());
    }

    public function test_successful_callback_activates_only_after_session_row_is_verified(): void
    {
        $this->enableIntegration();
        config(['session.driver' => 'database', 'syllabihub.session.verification.enabled' => true]);

        [$query, $cookieName, $cookie] = $this->beginHandoff();

        Http::fake(['*' => Http::response($this->tokenPayload($query['nonce_digest']), 200)]);

        $this->withUnencryptedCookies([$cookieName => $cookie])
            ->get('/auth/frrs/callback?state='.urlencode($query['state']).'&code=abc')
            ->assertRedirect('/workspace');

        $context = AuthContext::firstOrFail();
        $this->assertSame(AuthContext::STATUS_ACTIVE, $context->status);
        $this->assertNotNull($context->activated_at);
        $this->assertNotNull(AuthTransaction::firstOrFail()->consumed_at);

        // The authoritative read-after-write check must be able to see the row
        // that StartSession persisted for the regenerated browser session.
        $sessionId = app('session')->getId();
        $this->assertSame(1, DB::table('sessions')->where('id', $sessionId)->count());
        $this->assertTrue(app(SessionPersistenceVerifier::class)->verify($sessionId));
    }

    public function test_callback_never_activates_with_an_unverifiable_session(): void
    {
        $this->enableIntegration();
        config(['session.driver' => 'array', 'syllabihub.session.verification.enabled' => true]);
        [$query, $cookieName, $cookie] = $this->beginHandoff();

        Http::fake(['*' => Http::response($this->tokenPayload($query['nonce_digest']), 200)]);

        $this->withUnencryptedCookies([$cookieName => $cookie])
            ->get('/auth/frrs/callback?state='.urlencode($query['state']).'&code=abc')
            ->assertStatus(403);

        $context = AuthContext::firstOrFail();
        $this->assertSame(AuthContext::STATUS_PENDING, $context->status);
        $this->assertNull($context->activated_at);
        $this->assertSame(0, AuthContext::query()->active()->count());
    }

    public function test_finalization_activates_only_after_start_session_persisted_the_row(): void
    {
        config(['session.driver' => 'database', 'syllabihub.session.verification.enabled' => true]);
        $context = $this->createContext(AuthContext::STATUS_PENDING);
        $this->registerFinalizationProbe($context->context_id);

        $this->get('/_test/finalize')->assertOk()->assertSee('downstream-ok');

        $context->refresh();
        $this->assertSame(AuthContext::STATUS_ACTIVE, $context->status);
        $this->assertNotNull($context->activated_at);

        $sessionId = app('session')->getId();
        $this->assertSame(1, DB::table('sessions')->where('id', $sessionId)->count());
        $this->assertTrue(app(SessionPersistenceVerifier::class)->verify($sessionId));
    }

    public function test_missing_context_at_finalization_fails_closed(): void
    {
        config(['session.driver' => 'database', 'syllabihub.session.verification.enabled' => true]);
        $this->registerFinalizationProbe('deadbeefdeadbeefdeadbeefdeadbeef');

        $this->get('/_test/finalize')->assertStatus(403);

        $this->assertSame(0, AuthContext::count());
        $this->assertSame(0, AuthContext::query()->active()->count());
    }

    public function test_interrupted_finalization_keeps_the_context_pending_and_unauthorized(): void
    {
        $this->enableIntegration();
        config(['session.driver' => 'database', 'syllabihub.session.verification.enabled' => true]);
        $context = $this->createContext(AuthContext::STATUS_PENDING);
        $this->registerFinalizationProbe($context->context_id, false);
        $this->registerProtectedRoute();

        $this->get('/_test/finalize')->assertOk();
        $this->withSession(['auth_context_id' => $context->id])
            ->get('/_test/protected')
            ->assertStatus(403);

        $this->assertSame(AuthContext::STATUS_PENDING, $context->fresh()->status);
        $this->assertNull($context->fresh()->activated_at);
        $this->assertSame(0, AuthContext::query()->active()->count());
    }

    public function test_repeated_finalization_cannot_revive_a_revoked_context(): void
    {
        config(['session.driver' => 'database', 'syllabihub.session.verification.enabled' => true]);
        $context = $this->createContext(AuthContext::STATUS_PENDING);
        $this->registerFinalizationProbe($context->context_id);

        $this->get('/_test/finalize')->assertOk();
        $this->assertSame(AuthContext::STATUS_ACTIVE, $context->fresh()->status);

        $context->update([
            'status' => AuthContext::STATUS_REVOKED,
            'revoked_at' => now(),
            'revoked_reason' => 'logout',
        ]);

        $this->get('/_test/finalize')->assertStatus(403);

        $this->assertSame(AuthContext::STATUS_REVOKED, $context->fresh()->status);
        $this->assertSame(0, AuthContext::query()->active()->count());
        $this->assertSame(1, AuthContext::count());
    }

    public function test_repeated_callback_does_not_duplicate_authorization_or_revive_a_revoked_context(): void
    {
        $this->enableIntegration();
        config(['session.driver' => 'database', 'syllabihub.session.verification.enabled' => true]);

        [$query, $cookieName, $cookie] = $this->beginHandoff();
        Http::fake(['*' => Http::response($this->tokenPayload($query['nonce_digest']), 200)]);

        $url = '/auth/frrs/callback?state='.urlencode($query['state']).'&code=abc';
        $first = $this->withUnencryptedCookies([$cookieName => $cookie])->get($url);
        $first->assertRedirect('/workspace');

        [, $nextCookie] = $this->sessionCookieFromResponse($first, $cookieName);
        $context = AuthContext::firstOrFail();
        $this->assertSame(AuthContext::STATUS_ACTIVE, $context->status);

        $this->withUnencryptedCookies([$cookieName => $nextCookie])->get($url)->assertStatus(400);

        $this->assertSame(1, AuthContext::count());
        $this->assertSame(1, AuthContext::query()->active()->count());
        $this->assertNotNull(AuthTransaction::firstOrFail()->consumed_at);

        $context->update([
            'status' => AuthContext::STATUS_REVOKED,
            'revoked_at' => now(),
            'revoked_reason' => 'logout',
        ]);

        $this->withUnencryptedCookies([$cookieName => $nextCookie])->get($url)->assertStatus(400);

        $this->assertSame(AuthContext::STATUS_REVOKED, $context->fresh()->status);
        $this->assertSame(0, AuthContext::query()->active()->count());
        $this->assertSame(1, AuthContext::count());
    }

    public function test_protected_request_accepts_only_an_active_context_with_fresh_introspection(): void
    {
        $this->enableIntegration();
        $this->registerProtectedRoute();
        $context = $this->createContext(AuthContext::STATUS_ACTIVE);

        Http::fake(['*' => Http::response([
            'active' => true,
            'sub' => '12',
            'role' => 'faculty',
            'context_id' => $context->context_id,
            'checked_at' => now()->toIso8601String(),
        ], 200)]);

        $this->withSession(['auth_context_id' => $context->id])
            ->get('/_test/protected')
            ->assertOk()
            ->assertSee('authorized');

        $this->assertNotNull($context->fresh()->last_checked_at);
    }

    public function test_protected_request_denies_pending_missing_expired_and_revoked_contexts(): void
    {
        $this->enableIntegration();
        $this->registerProtectedRoute();

        $pending = $this->createContext(AuthContext::STATUS_PENDING);
        $active = $this->createContext(AuthContext::STATUS_ACTIVE);
        $revoked = $this->createContext(AuthContext::STATUS_REVOKED, true);

        $positive = ['active' => true, 'context_id' => 'ok', 'checked_at' => now()->toIso8601String()];
        $introspection = $positive;
        Http::fake(function () use (&$introspection) {
            return Http::response($introspection, 200);
        });

        $cases = [
            'pending' => [$pending->id, $positive],
            'missing' => [99999999, $positive],
            'expired' => [$active->id, ['active' => false, 'reason' => 'session_expired']],
            'revoked' => [$revoked->id, $positive],
        ];

        foreach ($cases as $name => [$contextId, $caseResponse]) {
            $introspection = $caseResponse;

            $this->withSession(['auth_context_id' => $contextId])
                ->get('/_test/protected')
                ->assertStatus(403, 'Case: '.$name);
        }

        $this->assertSame(AuthContext::STATUS_PENDING, $pending->fresh()->status);
        $this->assertSame(AuthContext::STATUS_ACTIVE, $active->fresh()->status);
        $this->assertNull($active->fresh()->last_checked_at, 'A denied request must not record a positive check.');
        $this->assertSame(AuthContext::STATUS_REVOKED, $revoked->fresh()->status);
    }

    public function test_protected_request_fails_closed_when_frrs_introspection_is_unavailable(): void
    {
        $this->enableIntegration();
        $this->registerProtectedRoute();
        $context = $this->createContext(AuthContext::STATUS_ACTIVE);

        Http::fake(function () {
            throw new \RuntimeException('simulated offline FRRS');
        });

        $this->withSession(['auth_context_id' => $context->id])
            ->get('/_test/protected')
            ->assertStatus(403);

        $this->assertNull($context->fresh()->last_checked_at);
    }

    public function test_context_authorization_middleware_alias_is_registered(): void
    {
        $kernel = $this->app[\Illuminate\Contracts\Http\Kernel::class];

        $this->assertArrayHasKey('frrs.context', $kernel->getMiddlewareAliases());
        $this->assertSame(
            \App\Http\Middleware\EnsureFrrsContextIsValid::class,
            $kernel->getMiddlewareAliases()['frrs.context']
        );
    }
}
