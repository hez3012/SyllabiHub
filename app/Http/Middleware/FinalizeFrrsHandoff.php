<?php

namespace App\Http\Middleware;

use App\Models\AuthContext;
use App\Support\Frrs\SessionPersistenceVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Approach B finalization.
 *
 * Prepended to the global stack, so its response path runs after
 * StartSession has persisted the regenerated session. A pending context is
 * activated only when the authoritative session row is verified.
 */
final class FinalizeFrrsHandoff
{
    public function __construct(private readonly SessionPersistenceVerifier $verifier) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->hasSession()) {
            return $response;
        }

        $contextId = $request->session()->get('frrs_pending_context_id');

        if (! $contextId) {
            return $response;
        }

        $context = AuthContext::find($contextId);

        if (! $context || $context->status !== AuthContext::STATUS_PENDING) {
            $request->session()->forget('frrs_pending_context_id');

            return $response;
        }

        if (! $this->verifier->exists($request->session()->getId())) {
            return $response;
        }

        $context->forceFill([
            'status' => AuthContext::STATUS_ACTIVE,
            'activated_at' => now(),
        ])->save();

        $request->session()->forget('frrs_pending_context_id');

        return $response;
    }
}
