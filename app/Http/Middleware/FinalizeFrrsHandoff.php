<?php

namespace App\Http\Middleware;

use App\Models\AuthContext;
use App\Support\Frrs\AuthContextActivator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Finalization point for the approved Approach B pending-to-active lifecycle.
 *
 * This middleware is PREPENDED to the web group, so it wraps StartSession. Its
 * response-path code therefore runs only after StartSession has persisted the
 * regenerated SyllabiHub session. It activates the pending context only after
 * an authoritative read-after-write verification succeeds, and fails closed
 * with a safe status response otherwise.
 *
 * Specification: contract 5.10.1, D-49, S03-OPEN-11.
 */
final class FinalizeFrrsHandoff
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $contextId = $request->attributes->get('frrs_handoff_context_id');

        if (! is_string($contextId) || $contextId === '') {
            return $response;
        }

        $context = AuthContext::where('context_id', $contextId)->first();

        if ($context !== null) {
            try {
                if (app(AuthContextActivator::class)->activate($context, $request->session()->getId())) {
                    return $response;
                }
            } catch (\Throwable) {
                // Unsupported driver, unreachable store or any verification
                // error must fail closed rather than leak an active context.
            }
        }

        // No active context: the browser may hold a pending session, but it can
        // never authorize a protected request. Require a fresh handoff.
        return response()->view('auth.frrs-status', [
            'title' => 'Handoff not confirmed',
            'message' => 'The SyllabiHub session could not be verified. Start a new FRRS handoff.',
        ], 403);
    }
}
