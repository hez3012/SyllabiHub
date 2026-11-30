<?php

namespace App\Http\Middleware;

use App\Models\AuthContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protected-request authorization for the approved FRRS handoff.
 *
 * A session reference to an auth context is never sufficient by itself: the
 * locally stored context must be active and unrevoked, and every protected
 * request performs a fresh FRRS introspection. No positive result is cached
 * (contract D-05), so a revocation takes effect on the next request.
 *
 * Specification: contract sections 5.10.1 and 5.11 (revision 8, D-49/D-05).
 */
final class EnsureFrrsContextIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) config('services.frrs.enabled')) {
            return $this->deny();
        }

        $contextId = $request->session()->get('auth_context_id');

        if (! is_int($contextId) && ! (is_string($contextId) && ctype_digit($contextId))) {
            return $this->deny();
        }

        // The active() scope is the local authorization boundary: pending,
        // failed, missing and revoked contexts can never satisfy it.
        $context = AuthContext::query()
            ->active()
            ->whereKey((int) $contextId)
            ->first();

        if ($context === null || ! $context->isActive()) {
            return $this->deny();
        }

        if ((int) config('services.frrs.introspection_ttl', 0) !== 0) {
            // This implementation deliberately has no positive cache. A
            // non-zero configured TTL is treated as unsafe rather than silently
            // changing the authorization model.
            return $this->deny();
        }

        try {
            $response = Http::withBasicAuth(
                (string) config('services.frrs.client_id'),
                (string) config('services.frrs.client_secret')
            )->timeout((int) config('services.frrs.timeout', 10))->post(
                rtrim((string) config('services.frrs.base_url'), '/').'/api/syllabihub/introspect',
                ['context_id' => $context->context_id]
            );
        } catch (\Throwable) {
            return $this->deny();
        }

        if (! $response->successful() || $response->json('active') !== true) {
            return $this->deny();
        }

        // Observability only; never an authorization input (contract 5.11.1).
        $context->forceFill(['last_checked_at' => now()])->save();

        // Resolve the actor and the effective permission set exactly once per
        // protected request. Every downstream check reads these request
        // attributes, so a single request can never mix two permission states.
        // Nothing is cached across requests (D-05 freshness policy).
        $evaluator = app(\App\Support\Rbac\PermissionEvaluator::class);
        $actor = $evaluator->subjectFromRequest($request);

        $request->attributes->set('syllabihub.actor', $actor);
        $request->attributes->set('syllabihub.effective', $evaluator->effectivePermissions($actor));

        return $next($request);
    }

    private function deny(): Response
    {
        return response()->view('auth.frrs-status', [
            'title' => 'Access not authorized',
            'message' => 'The FRRS handoff context is not active. Start a new handoff.',
        ], 403);
    }
}
