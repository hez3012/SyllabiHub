<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuthContext;
use App\Models\AuthTransaction;
use App\Models\ExternalIdentity;
use App\Support\Frrs\FrrsClient;
use App\Support\Http\ActorContext;
use App\Support\Modules\ModuleRegistry;
use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class FrrsHandoffController extends Controller
{
    private const ROLES = ['faculty', 'admin', 'director', 'superadmin'];

    private const TRANSACTION_MINUTES = 10;

    public function __construct(
        private readonly FrrsClient $frrs,
        private readonly PermissionEvaluator $permissions,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->frrs->enabled()) {
            abort(404);
        }

        $state = $this->randomToken();
        $nonceDigest = $this->base64Url(hash('sha256', random_bytes(32), true));
        $verifier = $this->randomToken();
        $challenge = $this->base64Url(hash('sha256', $verifier, true));
        $entry = $request->query('entry') === 'workspace' ? 'workspace' : 'homepage';

        AuthTransaction::create([
            'state_hash' => hash('sha256', $state),
            'nonce_digest' => $nonceDigest,
            'code_verifier' => Crypt::encryptString($verifier),
            'redirect_uri' => $this->frrs->redirectUri(),
            'entry' => $entry,
            'session_id_hash' => hash('sha256', $request->session()->getId()),
            'expires_at' => now()->addMinutes(self::TRANSACTION_MINUTES),
        ]);

        $request->session()->put('frrs_state', $state);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => (string) config('services.frrs.client_id'),
            'redirect_uri' => $this->frrs->redirectUri(),
            'state' => $state,
            'nonce_digest' => $nonceDigest,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'entry' => $entry,
        ]);

        return redirect()->away($this->frrs->baseUrl().'/syllabihub/authorize?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->frrs->enabled()) {
            abort(404);
        }

        $state = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');
        $sessionState = (string) $request->session()->pull('frrs_state', '');

        if ($state === '' || $code === '' || ! hash_equals($sessionState, $state)) {
            return $this->fail('The sign-in request could not be verified. Please try again.');
        }

        $transaction = AuthTransaction::where('state_hash', hash('sha256', $state))->first();

        if (! $transaction || ! $transaction->isLive()) {
            return $this->fail('The sign-in request expired. Please try again.');
        }

        if (! hash_equals((string) $transaction->session_id_hash, hash('sha256', $request->session()->getId()))) {
            return $this->fail('The sign-in request does not match this browser.');
        }

        try {
            $verifier = Crypt::decryptString($transaction->code_verifier);
            $claims = $this->frrs->exchangeCode($code, $verifier, $transaction->redirect_uri);
        } catch (\Throwable) {
            return $this->fail('FRRS could not confirm the sign-in. Please try again.');
        }

        if (! $this->claimsAreValid($claims, $transaction)) {
            return $this->fail('The FRRS response could not be verified.');
        }

        if (! $this->permissions->allows([
            'issuer' => (string) $claims['iss'],
            'subject' => (string) $claims['sub'],
            'role_key' => (string) $claims['role'],
        ], 'launch.access')) {
            return $this->fail('This FRRS profile is not enabled for SyllabiHub.');
        }

        $consumed = AuthTransaction::whereKey($transaction->id)
            ->whereNull('consumed_at')
            ->update([
                'consumed_at' => now(),
                'nonce_consumed_at' => now(),
            ]);

        if ($consumed !== 1) {
            return $this->fail('This sign-in request was already used.');
        }

        if (AuthContext::where('context_id', (string) $claims['context_id'])->exists()) {
            return $this->fail('This FRRS context was already used.');
        }

        try {
            [$identity, $context] = DB::transaction(function () use ($claims): array {
                $identity = ExternalIdentity::firstOrCreate(
                    [
                        'issuer' => (string) $claims['iss'],
                        'subject' => (string) $claims['sub'],
                    ],
                    [
                        'first_seen_at' => now(),
                        'last_seen_at' => now(),
                    ]
                );

                $identity->forceFill(['last_seen_at' => now()])->save();

                $context = AuthContext::create([
                    'external_identity_id' => $identity->id,
                    'role_key' => (string) $claims['role'],
                    'context_id' => (string) $claims['context_id'],
                    'status' => AuthContext::STATUS_PENDING,
                    'issued_at' => now(),
                ]);

                return [$identity, $context];
            });
        } catch (\Throwable) {
            return $this->fail('The SyllabiHub session could not be created.');
        }

        $request->session()->put([
            'frrs_auth_context_id' => $context->id,
            'frrs_pending_context_id' => $context->id,
            'frrs_identity_id' => $identity->id,
            'frrs_role_key' => $context->role_key,
        ]);

        $request->session()->regenerate();

        // No intermediate "signed in" page: land on the first module this role
        // can actually open, and play the short sign-in scene there (DEC-191).
        $actor = ActorContext::fromRequest($request);
        $landing = $actor !== null
            ? ModuleRegistry::landingFor($actor, $this->permissions)
            : route('modules.index');

        return redirect()->to($landing)->with('just_signed_in', true);
    }

    public function back(): RedirectResponse
    {
        // Return to the FRRS workspace, not the public landing page. FRRS keeps
        // its own session, so the user stays signed in there.
        $path = '/'.ltrim((string) config('services.frrs.return_path', '/dashboard'), '/');

        return redirect()->away($this->frrs->baseUrl().$path);
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function claimsAreValid(array $claims, AuthTransaction $transaction): bool
    {
        if (($claims['iss'] ?? null) !== config('services.frrs.issuer')) {
            return false;
        }

        if (($claims['aud'] ?? null) !== config('services.frrs.client_id')) {
            return false;
        }

        if (! hash_equals((string) $transaction->nonce_digest, (string) ($claims['nonce_digest'] ?? ''))) {
            return false;
        }

        if (! in_array(($claims['role'] ?? null), self::ROLES, true)) {
            return false;
        }

        if (! is_string($claims['sub'] ?? null) || $claims['sub'] === '') {
            return false;
        }

        if (! is_string($claims['context_id'] ?? null) || $claims['context_id'] === '') {
            return false;
        }

        return true;
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('home')->with('status', $message);
    }

    private function randomToken(): string
    {
        return $this->base64Url(random_bytes(32));
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
