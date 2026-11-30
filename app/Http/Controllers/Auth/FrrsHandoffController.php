<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuthContext;
use App\Models\AuthTransaction;
use App\Models\ExternalIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * SyllabiHub receiver for the approved FRRS handoff.
 *
 * Specification: contract sections 5.3, 5.4, 5.8, 5.10 and 5.10.1 (revision 8).
 * No FRRS file or database is touched here. Approach B is implemented: the
 * context is created pending and is only activated by FinalizeFrrsHandoff after
 * an authoritative read-after-write check of the saved SyllabiHub session.
 */
class FrrsHandoffController extends Controller
{
    private const ROLES = ['faculty', 'admin', 'director', 'superadmin'];

    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function redirect(Request $request): RedirectResponse|Response
    {
        if (! (bool) config('services.frrs.enabled')) {
            return $this->status('Integration unavailable', 'FRRS authentication is not enabled on this installation.', 404);
        }

        $state = $this->base64Url(random_bytes((int) config('syllabihub.handoff.state_bytes')));
        $nonce = $this->base64Url(random_bytes(32));
        $verifier = $this->base64Url(random_bytes(32));
        $entry = $request->query('entry');
        $entry = in_array($entry, ['homepage', 'workspace'], true) ? $entry : 'homepage';

        AuthTransaction::create([
            'state_hash' => hash('sha256', $state),
            'nonce_digest' => $this->base64Url(hash('sha256', $nonce, true)),
            'code_verifier' => $verifier,
            'redirect_uri' => (string) config('services.frrs.redirect'),
            'entry' => $entry,
            'session_id_hash' => hash('sha256', $request->session()->getId()),
            'expires_at' => now()->addSeconds((int) config('syllabihub.handoff.transaction_lifetime')),
            'created_at' => now(),
        ]);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => (string) config('services.frrs.client_id'),
            'redirect_uri' => (string) config('services.frrs.redirect'),
            'state' => $state,
            'nonce_digest' => $this->base64Url(hash('sha256', $nonce, true)),
            'code_challenge' => $this->base64Url(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
            'entry' => $entry,
        ]);

        return redirect(rtrim((string) config('services.frrs.base_url'), '/').'/syllabihub/authorize?'.$query);
    }

    public function callback(Request $request): RedirectResponse|Response
    {
        if (! (bool) config('services.frrs.enabled')) {
            return $this->status('Integration unavailable', 'FRRS authentication is not enabled on this installation.', 404);
        }

        if ($request->query('error')) {
            return $this->status('Handoff denied', 'FRRS could not complete the handoff.', 403);
        }

        $state = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($state === '' || $code === '') {
            return $this->status('Invalid handoff', 'The authorization response is incomplete.', 400);
        }

        $transaction = AuthTransaction::where('state_hash', hash('sha256', $state))->first();

        if ($transaction === null
            || $transaction->consumed_at !== null
            || $transaction->expires_at->isPast()
            || ! hash_equals($transaction->session_id_hash, hash('sha256', $request->session()->getId()))
        ) {
            return $this->status('Invalid handoff', 'This handoff is unknown, expired or belongs to another browser session.', 400);
        }

        // One-time guard for the server-to-server step; consumed_at is cleared
        // atomically with the local context creation below.
        $claimed = AuthTransaction::whereKey($transaction->id)
            ->whereNull('nonce_consumed_at')
            ->update(['nonce_consumed_at' => now()]);

        if ($claimed !== 1) {
            return $this->status('Invalid handoff', 'This handoff has already been used.', 400);
        }

        $token = Http::withBasicAuth(
            (string) config('services.frrs.client_id'),
            (string) config('services.frrs.client_secret')
        )->timeout((int) config('services.frrs.timeout'))->post(
            rtrim((string) config('services.frrs.base_url'), '/').'/api/syllabihub/token',
            [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => (string) config('services.frrs.redirect'),
                'client_id' => (string) config('services.frrs.client_id'),
                'code_verifier' => $transaction->code_verifier,
            ]
        );

        if (! $token->successful()) {
            return $this->status('Handoff unavailable', 'The code could not be redeemed. Start again from the SyllabiHub home page.', 502);
        }

        $data = $token->json();

        if (! is_array($data) || ! $this->validClaims($data, $transaction)) {
            return $this->status('Invalid handoff', 'The identity response failed validation.', 502);
        }

        // D-25 is resolved for all four mapped roles. The SyllabiHub receiver
        // independently enforces effective launch.access before creating a
        // local authentication context; sidebar visibility is never authority.
        if (! $this->permissions->allowsFor(
            (string) $data['iss'],
            (string) $data['sub'],
            (string) $data['role'],
            'launch.access'
        )) {
            return $this->status('Launch not permitted', 'This SyllabiHub profile does not grant launch access.', 403);
        }

        $context = DB::transaction(function () use ($data, $transaction): AuthContext {
            $identity = ExternalIdentity::firstOrCreate(
                ['issuer' => (string) $data['iss'], 'subject' => (string) $data['sub']],
                ['first_seen_at' => now(), 'last_seen_at' => now()]
            );
            $identity->update(['last_seen_at' => now()]);

            $context = AuthContext::create([
                'external_identity_id' => $identity->id,
                'role_key' => (string) $data['role'],
                'context_id' => (string) $data['context_id'],
                'status' => AuthContext::STATUS_PENDING,
                'issued_at' => now(),
            ]);

            $transaction->update(['consumed_at' => now()]);

            return $context;
        });

        $request->session()->put([
            'auth_context_id' => $context->id,
            'external_identity_id' => $context->external_identity_id,
            'role_key' => $context->role_key,
            'last_checked_at' => now()->toIso8601String(),
        ]);
        $request->session()->regenerate();

        // FinalizeFrrsHandoff reads this after StartSession has persisted the
        // regenerated session and performs the authoritative read-after-write
        // check before activating the context.
        $request->attributes->set('frrs_handoff_context_id', $context->context_id);

        return redirect('/workspace')->with('status', 'Authenticated through FRRS.');
    }

    public function back(): RedirectResponse
    {
        // Navigation only: no revocation, no session creation, no access change.
        return redirect((string) config('services.frrs.base_url'));
    }

    /** @param array<string, mixed> $data */
    private function validClaims(array $data, AuthTransaction $transaction): bool
    {
        $nonceDigest = isset($data['nonce_digest']) ? (string) $data['nonce_digest'] : '';

        return ($data['iss'] ?? null) === config('services.frrs.issuer')
            && ($data['aud'] ?? null) === config('services.frrs.client_id')
            && isset($data['sub'])
            && ctype_digit((string) $data['sub'])
            && isset($data['role'])
            && in_array($data['role'], self::ROLES, true)
            && isset($data['exp'])
            && (int) $data['exp'] > now()->getTimestamp()
            && isset($data['context_id'])
            && (bool) preg_match('/^[a-f0-9]{32,64}$/', (string) $data['context_id'])
            && $nonceDigest !== ''
            && hash_equals($transaction->nonce_digest, $nonceDigest);
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private function status(string $title, string $message, int $code): Response
    {
        return response()->view('auth.frrs-status', [
            'title' => $title,
            'message' => $message,
        ], $code);
    }
}
