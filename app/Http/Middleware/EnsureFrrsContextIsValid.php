<?php

namespace App\Http\Middleware;

use App\Models\AuthContext;
use App\Support\Frrs\FrrsClient;
use App\Support\Rbac\PermissionEvaluator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureFrrsContextIsValid
{
    public function __construct(
        private readonly FrrsClient $frrs,
        private readonly PermissionEvaluator $permissions,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('services.frrs.enabled')) {
            abort(404);
        }

        $contextId = $request->session()->get('frrs_auth_context_id');

        if (! $contextId) {
            return redirect()
                ->route('home')
                ->with('status', 'Sign in through FRRS to continue.');
        }

        $context = AuthContext::with('externalIdentity')->find($contextId);

        if (! $context || ! $context->isActive()) {
            $this->clearSession($request);
            abort(403, 'Your SyllabiHub session is no longer active.');
        }

        if (! $this->permissions->allows([
            'issuer' => (string) $context->externalIdentity->issuer,
            'subject' => (string) $context->externalIdentity->subject,
            'role_key' => (string) $context->role_key,
        ], 'launch.access')) {
            $this->clearSession($request);
            abort(403, 'This FRRS profile is not enabled for SyllabiHub.');
        }

        try {
            $result = $this->frrs->introspect($context->context_id);
        } catch (\Throwable) {
            abort(503, 'FRRS context cannot be verified right now. Please try again.');
        }

        if (($result['active'] ?? false) !== true) {
            $context->forceFill([
                'status' => AuthContext::STATUS_REVOKED,
                'revoked_at' => now(),
                'revoked_reason' => (string) ($result['reason'] ?? 'context_invalid'),
            ])->save();

            $this->clearSession($request);
            abort(403, 'Your FRRS session is no longer valid.');
        }

        $context->forceFill(['last_checked_at' => now()])->save();

        $request->attributes->set('frrs_context', $context);
        $request->attributes->set('frrs_identity', $context->externalIdentity);

        return $next($request);
    }

    private function clearSession(Request $request): void
    {
        $request->session()->forget([
            'frrs_auth_context_id',
            'frrs_pending_context_id',
            'frrs_identity_id',
            'frrs_role_key',
        ]);
    }
}
